<?php

namespace App\Http\Controllers;

use App\Models\Session;
use App\Models\Term;
use App\Models\Subject;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\ReportCard;
use App\Models\User;
use App\Models\FormTeacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeacherScoreController extends Controller
{
    // ========== SCORE ENTRY DASHBOARD ==========
    
    public function dashboard()
    {
        $teacher = Auth::user();
        [$activeSession, $activeTerm, $usedFallback] = $this->resolveActiveSessionAndTerm();
        $selectedSessionId = request('session_id', $activeSession?->id);
        $selectedTermId = request('term_id', $activeTerm?->id);
        
        $teacherSubjects = $this->availableSubjectsFor($teacher);
        $classes = $this->availableClassesFor($teacher);
        $canUsePaperScores = $this->canUsePaperScoresForClasses($teacher, $classes);
        $earlyPrimaryFormTeacherClasses = $this->earlyPrimaryFormTeacherClassesFor($teacher);
        $sessions = Session::orderByDesc('start_date')->get();
        $terms = Term::with('session')->orderByDesc('start_date')->get();
        
        // Get statistics
        $totalScoresEntered = Score::where('teacher_id', $teacher->id)
            ->when($selectedSessionId, fn ($query) => $query->where('session_id', $selectedSessionId))
            ->when($selectedTermId, fn ($query) => $query->where('term_id', $selectedTermId))
            ->count();
        
        $pendingScores = Score::where('teacher_id', $teacher->id)
            ->when($selectedSessionId, fn ($query) => $query->where('session_id', $selectedSessionId))
            ->when($selectedTermId, fn ($query) => $query->where('term_id', $selectedTermId))
            ->where('status', 'draft')
            ->count();
        
        $submittedScores = Score::where('teacher_id', $teacher->id)
            ->when($selectedSessionId, fn ($query) => $query->where('session_id', $selectedSessionId))
            ->when($selectedTermId, fn ($query) => $query->where('term_id', $selectedTermId))
            ->where('status', 'submitted')
            ->count();

        $selectedSession = $sessions->firstWhere('id', (int) $selectedSessionId);
        $selectedTerm = $terms->firstWhere('id', (int) $selectedTermId);
        
        return view('teacher.scores.dashboard', compact(
            'activeSession', 
            'activeTerm', 
            'selectedSession',
            'selectedTerm',
            'teacherSubjects', 
            'classes',
            'canUsePaperScores',
            'earlyPrimaryFormTeacherClasses',
            'sessions',
            'terms',
            'totalScoresEntered',
            'pendingScores',
            'submittedScores'
        ));
    }
    
    // ========== SELECT CLASS & SUBJECT ==========
    
    public function selectClassSubject()
    {
        [$activeSession, $activeTerm, $usedFallback] = $this->resolveActiveSessionAndTerm();

        if (!$activeSession || !$activeTerm) {
            return redirect()->back()->with('error', 'No active session or term found. Please contact admin.');
        }
        
        $teacher = Auth::user();
        $classes = $this->availableClassesFor($teacher);
        $subjects = $this->availableSubjectsFor($teacher);
        $studentsByClass = $classes
            ->mapWithKeys(fn (SchoolClass $class) => [
                $class->id => User::where('class_id', $class->id)
                    ->where('role', 'student')
                    ->orderBy('name')
                    ->get(['id', 'name', 'registration_number'])
                    ->map(fn ($u) => [
                        'id' => $u->id,
                        'name' => $u->name,
                        'registration_number' => $u->registration_number,
                    ])
                    ->values(),
            ]);
        $subjectsByClass = $classes
            ->mapWithKeys(fn (SchoolClass $class) => [
                $class->id => $this->availableSubjectsForClass($teacher, $class, $subjects)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->values(),
            ]);
        
        return view('teacher.scores.select', compact('classes', 'subjects', 'subjectsByClass', 'studentsByClass', 'activeSession', 'activeTerm'));
    }
    
    // ========== ENTER SCORES ==========
    
    public function enterScores(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'student_id' => 'nullable|exists:users,id',
            'score_mode' => 'nullable|in:all,first_test,notes,exam',
            'score_source' => 'nullable|in:paper,manual',
        ]);
        
        $teacher = Auth::user();
        [$activeSession, $activeTerm, $usedFallback] = $this->resolveActiveSessionAndTerm();

        if (!$activeSession || !$activeTerm) {
            return redirect()->route('teacher.scores.select')
                ->with('error', 'No active session or term found. Please contact admin.');
        }

        if (!empty($usedFallback)) {
            session()->flash('warning', 'No active session/term configured — using latest available. Please set an active session/term in Admin → Sessions & Terms.');
        }

        $scoreMode = $request->input('score_mode', 'all');
        $scoreFields = $this->scoreFieldsForMode($scoreMode);
        
        $class = SchoolClass::findOrFail($request->class_id);
        $subject = Subject::findOrFail($request->subject_id);
        $this->authorizeScoreEntry($teacher, (int) $request->class_id, (int) $request->subject_id);
        $this->authorizePaperScoreEntry($teacher, $class, $request->input('score_source', 'manual'));
        
        // Get all students in the class
        $students = User::where('class_id', $request->class_id)
            ->where('role', 'student')
            ->orderBy('name')
            ->get();

        // If a specific student was selected, restrict to that student only
        if ($request->filled('student_id')) {
            $students = $students->filter(fn ($s) => (int) $s->id === (int) $request->student_id)->values();

            if ($students->isEmpty()) {
                return redirect()->back()->with('error', 'Selected student not found in the chosen class.');
            }
        }
        
        // Get existing scores
        $scores = Score::where('class_id', $request->class_id)
            ->where('subject_id', $request->subject_id)
            ->where('session_id', $activeSession->id)
            ->where('term_id', $activeTerm->id)
            ->get()
            ->keyBy('student_id');
        
        return view('teacher.scores.enter', compact(
            'class', 
            'subject', 
            'students', 
            'scores', 
            'activeSession', 
            'activeTerm',
            'scoreMode',
            'scoreFields'
        ));
    }
    
    // ========== SAVE SCORES ==========
    
    public function saveScores(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'score_mode' => 'nullable|in:all,first_test,notes,exam',
            'score_source' => 'nullable|in:paper,manual',
            'scores' => 'required|array',
            'scores.*.student_id' => 'required|exists:users,id',
            'scores.*.ca1' => 'nullable|numeric|min:0|max:30',
            'scores.*.ca2' => 'nullable|numeric|min:0|max:10',
            'scores.*.exam' => 'nullable|numeric|min:0|max:60',
        ], $this->scoreValidationMessages());
        
        $teacher = Auth::user();
        [$activeSession, $activeTerm, $usedFallback] = $this->resolveActiveSessionAndTerm();

        if (!$activeSession || !$activeTerm) {
            return redirect()->route('teacher.scores.select')
                ->with('error', 'No active session or term found. Please contact admin.');
        }

        if (!empty($usedFallback)) {
            session()->flash('warning', 'No active session/term configured — using latest available. Please set an active session/term in Admin → Sessions & Terms.');
        }

        $scoreMode = $request->input('score_mode', 'all');
        $scoreFields = $this->scoreFieldsForMode($scoreMode);
        $scoreSource = $request->input('score_source', 'manual');
        $this->authorizeScoreEntry($teacher, (int) $request->class_id, (int) $request->subject_id);
        $this->authorizePaperScoreEntry($teacher, SchoolClass::findOrFail($request->class_id), $scoreSource);
        $this->ensureScoreStudentsBelongToClass($request->input('scores', []), (int) $request->class_id);
        
        DB::beginTransaction();
        
        try {
            foreach ($request->scores as $scoreData) {
                $score = Score::firstOrNew([
                    'student_id' => $scoreData['student_id'],
                    'subject_id' => $request->subject_id,
                    'session_id' => $activeSession->id,
                    'term_id' => $activeTerm->id,
                ]);

                if (!$this->rowHasScoreForFields($scoreData, $scoreFields) && !$score->exists) {
                    continue;
                }

                $score->fill($this->scorePayloadForFields(
                    $score,
                    $scoreData,
                    $scoreFields,
                    [
                        'class_id' => $request->class_id,
                        'teacher_id' => $teacher->id,
                        'status' => 'draft',
                    ],
                    $scoreSource
                ));

                $score->save();
            }
            
            DB::commit();
            
            return redirect()->back()->with('success', 'Scores saved successfully!');
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error saving scores: ' . $e->getMessage());
        }
    }
    
    // ========== SUBMIT SCORES FOR APPROVAL ==========
    
    public function submitScores(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'score_mode' => 'nullable|in:all,first_test,notes,exam',
            'score_source' => 'nullable|in:paper,manual',
            'scores' => 'sometimes|array',
            'scores.*.student_id' => 'required_with:scores|exists:users,id',
            'scores.*.ca1' => 'nullable|numeric|min:0|max:30',
            'scores.*.ca2' => 'nullable|numeric|min:0|max:10',
            'scores.*.exam' => 'nullable|numeric|min:0|max:60',
        ], $this->scoreValidationMessages());
        
        $teacher = Auth::user();
        $teacher = Auth::user();
        [$activeSession, $activeTerm, $usedFallback] = $this->resolveActiveSessionAndTerm();

        if (!$activeSession || !$activeTerm) {
            return redirect()->route('teacher.scores.select')
                ->with('error', 'No active session or term found. Please contact admin.');
        }

        if (!empty($usedFallback)) {
            session()->flash('warning', 'No active session/term configured — using latest available. Please set an active session/term in Admin → Sessions & Terms.');
        }

        $this->authorizeScoreEntry($teacher, (int) $request->class_id, (int) $request->subject_id);
        $scoreMode = $request->input('score_mode', 'all');
        $scoreFields = $this->scoreFieldsForMode($scoreMode);
        $scoreSource = $request->input('score_source', 'manual');
        $this->authorizePaperScoreEntry($teacher, SchoolClass::findOrFail($request->class_id), $scoreSource);
        $this->ensureScoreStudentsBelongToClass($request->input('scores', []), (int) $request->class_id);
        
        DB::beginTransaction();

        try {
            $savedCount = 0;
            $affectedStudentIds = [];

            foreach ($request->input('scores', []) as $scoreData) {
                $score = Score::firstOrNew([
                    'student_id' => $scoreData['student_id'],
                    'subject_id' => $request->subject_id,
                    'session_id' => $activeSession->id,
                    'term_id' => $activeTerm->id,
                ]);

                if (!$this->rowHasScoreForFields($scoreData, $scoreFields) && !$score->exists) {
                    continue;
                }

                $scoreValueChanged = ! $score->exists && $this->rowHasScoreForFields($scoreData, $scoreFields);
                if ($score->exists) {
                    foreach ($scoreFields as $field) {
                        $newValue = (float) ($scoreData[$field] ?? 0);
                        if (round((float) $score->{$field}, 2) !== round($newValue, 2)) {
                            $scoreValueChanged = true;
                            break;
                        }
                    }
                }
                $needsReportRefresh = $scoreValueChanged || ($score->exists && $score->status !== 'submitted');

                $score->fill($this->scorePayloadForFields(
                    $score,
                    $scoreData,
                    $scoreFields,
                    [
                        'class_id' => $request->class_id,
                        'teacher_id' => $teacher->id,
                        'status' => 'submitted',
                    ],
                    $scoreSource
                ));

                $score->save();

                $savedCount++;

                if ($needsReportRefresh) {
                    $affectedStudentIds[] = (int) $scoreData['student_id'];
                }
            }

            $draftStudentIds = Score::where('teacher_id', $teacher->id)
                ->where('class_id', $request->class_id)
                ->where('subject_id', $request->subject_id)
                ->where('session_id', $activeSession->id)
                ->where('term_id', $activeTerm->id)
                ->where('status', 'draft')
                ->pluck('student_id')
                ->unique()
                ->values()
                ->all();

            $submittedDrafts = Score::where('teacher_id', $teacher->id)
                ->where('class_id', $request->class_id)
                ->where('subject_id', $request->subject_id)
                ->where('session_id', $activeSession->id)
                ->where('term_id', $activeTerm->id)
                ->where('status', 'draft')
                ->update(['status' => 'submitted']);

            $affectedStudentIds = collect(array_merge($affectedStudentIds, $draftStudentIds))
                ->map(fn ($studentId) => (int) $studentId)
                ->unique()
                ->values()
                ->all();

            Score::calculatePositions($request->subject_id, $request->class_id, $activeSession->id, $activeTerm->id);

            $classAverage = Score::calculateClassAverage($request->subject_id, $request->class_id, $activeSession->id, $activeTerm->id);

            Score::where('subject_id', $request->subject_id)
                ->where('class_id', $request->class_id)
                ->where('session_id', $activeSession->id)
                ->where('term_id', $activeTerm->id)
                ->update(['class_average' => $classAverage]);

            $classStudentIds = User::where('class_id', $request->class_id)
                ->where('role', 'student')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $generated = empty($affectedStudentIds)
                ? 0
                : $this->refreshReportCardsForStudents(
                    $classStudentIds,
                    (int) $request->class_id,
                    $activeSession,
                    $activeTerm,
                    $affectedStudentIds
                );

            DB::commit();
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Error submitting scores: ' . $e->getMessage());
        }
        
        return redirect()->route('teacher.scores.dashboard')
            ->with('success', ($savedCount + $submittedDrafts) . " scores submitted. {$generated} report cards refreshed.");
    }
    
    // ========== VIEW MY SUBMITTED SCORES ==========
    
    public function myScores(Request $request)
    {
        $teacher = Auth::user();
        [$activeSession, $activeTerm, $usedFallback] = $this->resolveActiveSessionAndTerm();
        $selectedSessionId = $request->input('session_id', $activeSession?->id);
        $selectedTermId = $request->input('term_id', $activeTerm?->id);
        
        $scores = Score::where('teacher_id', $teacher->id)
            ->when($selectedSessionId, fn ($query) => $query->where('session_id', $selectedSessionId))
            ->when($selectedTermId, fn ($query) => $query->where('term_id', $selectedTermId))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->whereHas('student', function ($studentQuery) use ($search) {
                        $studentQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('registration_number', 'like', '%' . $search . '%');
                    })->orWhereHas('subject', function ($subjectQuery) use ($search) {
                        $subjectQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('code', 'like', '%' . $search . '%');
                    })->orWhereHas('class', function ($classQuery) use ($search) {
                        $classQuery->where('name', 'like', '%' . $search . '%');
                    });
                });
            })
            ->with(['student', 'subject', 'class'])
            ->latest()
            ->paginate(50);

        $scores->appends($request->query());
        $sessions = Session::orderByDesc('start_date')->get();
        $terms = Term::with('session')->orderByDesc('start_date')->get();
        $selectedSession = $sessions->firstWhere('id', (int) $selectedSessionId);
        $selectedTerm = $terms->firstWhere('id', (int) $selectedTermId);
        
        return view('teacher.scores.my-scores', compact(
            'scores',
            'activeSession',
            'activeTerm',
            'sessions',
            'terms',
            'selectedSession',
            'selectedTerm'
        ));
    }

    public function classRankings(Request $request)
    {
        $teacher = Auth::user();
        [$activeSession, $activeTerm, $usedFallback] = $this->resolveActiveSessionAndTerm();
        $selectedSessionId = $request->input('session_id', $activeSession?->id);
        $selectedTermId = $request->input('term_id', $activeTerm?->id);

        $formClasses = FormTeacher::with('schoolClass')
            ->where('teacher_id', $teacher->id)
            ->where('is_active', true)
            ->get()
            ->pluck('schoolClass')
            ->filter()
            ->sortBy('name')
            ->values();

        abort_unless($formClasses->isNotEmpty(), 403, 'Only active form teachers can view class rankings.');

        $selectedClassId = (int) $request->input('class_id', $formClasses->first()?->id);
        $selectedClass = $formClasses->firstWhere('id', $selectedClassId) ?: $formClasses->first();

        $learners = User::where('role', 'student')
            ->where('class_id', $selectedClass?->id)
            ->orderBy('name')
            ->get();

        $reportCards = ReportCard::where('class_id', $selectedClass?->id)
            ->when($selectedSessionId, fn ($query) => $query->where('session_id', $selectedSessionId))
            ->when($selectedTermId, fn ($query) => $query->where('term_id', $selectedTermId))
            ->get()
            ->keyBy('student_id');

        $subjectScores = Score::where('class_id', $selectedClass?->id)
            ->when($selectedSessionId, fn ($query) => $query->where('session_id', $selectedSessionId))
            ->when($selectedTermId, fn ($query) => $query->where('term_id', $selectedTermId))
            ->where('total', '>', 0)  // Exclude zero scores (learner not taking this subject)
            ->with('subject')
            ->join('subjects', 'scores.subject_id', '=', 'subjects.id')
            ->select('scores.*')
            ->orderBy('subjects.name')
            ->get();

        $subjects = $subjectScores->pluck('subject')->unique('id')->sortBy('name')->values();
        $scoresByStudent = $subjectScores->groupBy('student_id');

        $rankings = $learners
            ->map(function (User $learner) use ($reportCards, $subjects, $scoresByStudent) {
                $reportCard = $reportCards->get($learner->id);
                $studentScores = $scoresByStudent->get($learner->id) ?? collect();
                $scoresBySubject = $studentScores->keyBy('subject_id');
                $totalScore = $reportCard?->total_score ?? $studentScores->sum('total');
                $averageScore = $reportCard?->average_score ?? ($studentScores->isNotEmpty() ? $studentScores->avg('total') : null);

                return (object) [
                    'learner' => $learner,
                    'scoresBySubject' => $subjects->mapWithKeys(function ($subject) use ($scoresBySubject) {
                        return [$subject->id => optional($scoresBySubject->get($subject->id))->total];
                    }),
                    'total_score' => $totalScore,
                    'average_score' => $averageScore,
                    'position' => $reportCard?->position,
                    'total_students' => $reportCard?->total_students,
                    'workflow_status' => $reportCard?->workflowLabel(),
                ];
            })
            ->sort(function ($a, $b) {
                // Sort by average score descending (highest first)
                $avgA = $a->average_score ?? 0;
                $avgB = $b->average_score ?? 0;

                if ($avgA !== $avgB) {
                    return $avgB <=> $avgA; // Descending order
                }

                // If average scores are equal, sort by name
                return strcasecmp($a->learner->name, $b->learner->name);
            })
            ->values();

        $sessions = Session::orderByDesc('start_date')->get();
        $terms = Term::with('session')->orderByDesc('start_date')->get();
        $selectedSession = $sessions->firstWhere('id', (int) $selectedSessionId);
        $selectedTerm = $terms->firstWhere('id', (int) $selectedTermId);

        return view('teacher.scores.class-rankings', compact(
            'formClasses',
            'selectedClass',
            'subjects',
            'rankings',
            'sessions',
            'terms',
            'selectedSession',
            'selectedTerm'
        ));
    }

    public function classRankingsExport(Request $request)
    {
        $teacher = Auth::user();
        [$activeSession, $activeTerm] = $this->resolveActiveSessionAndTerm();
        $selectedSessionId = $request->input('session_id', $activeSession?->id);
        $selectedTermId = $request->input('term_id', $activeTerm?->id);

        $formClasses = FormTeacher::with('schoolClass')
            ->where('teacher_id', $teacher->id)
            ->where('is_active', true)
            ->get()
            ->pluck('schoolClass')
            ->filter()
            ->sortBy('name')
            ->values();

        abort_unless($formClasses->isNotEmpty(), 403, 'Only active form teachers can view class rankings.');

        $selectedClassId = (int) $request->input('class_id', $formClasses->first()?->id);
        $selectedClass = $formClasses->firstWhere('id', $selectedClassId) ?: $formClasses->first();

        $learners = User::where('role', 'student')
            ->where('class_id', $selectedClass?->id)
            ->orderBy('name')
            ->get();

        $reportCards = ReportCard::where('class_id', $selectedClass?->id)
            ->when($selectedSessionId, fn ($query) => $query->where('session_id', $selectedSessionId))
            ->when($selectedTermId, fn ($query) => $query->where('term_id', $selectedTermId))
            ->get()
            ->keyBy('student_id');

        $subjectScores = Score::where('class_id', $selectedClass?->id)
            ->when($selectedSessionId, fn ($query) => $query->where('session_id', $selectedSessionId))
            ->when($selectedTermId, fn ($query) => $query->where('term_id', $selectedTermId))
            ->where('total', '>', 0)  // Exclude zero scores (learner not taking this subject)
            ->with('subject')
            ->join('subjects', 'scores.subject_id', '=', 'subjects.id')
            ->select('scores.*')
            ->orderBy('subjects.name')
            ->get();

        $subjects = $subjectScores->pluck('subject')->unique('id')->sortBy('name')->values();
        $scoresByStudent = $subjectScores->groupBy('student_id');

        $rankings = $learners
            ->map(function (User $learner) use ($reportCards, $subjects, $scoresByStudent) {
                $reportCard = $reportCards->get($learner->id);
                $studentScores = $scoresByStudent->get($learner->id) ?? collect();
                $scoresBySubject = $studentScores->keyBy('subject_id');
                $totalScore = $reportCard?->total_score ?? $studentScores->sum('total');
                $averageScore = $reportCard?->average_score ?? ($studentScores->isNotEmpty() ? $studentScores->avg('total') : null);

                return (object) [
                    'learner' => $learner,
                    'scoresBySubject' => $subjects->mapWithKeys(function ($subject) use ($scoresBySubject) {
                        return [$subject->id => optional($scoresBySubject->get($subject->id))->total];
                    }),
                    'total_score' => $totalScore,
                    'average_score' => $averageScore,
                    'position' => $reportCard?->position,
                    'total_students' => $reportCard?->total_students,
                ];
            })
            ->sort(function ($a, $b) {
                if ($a->position !== null && $b->position !== null) {
                    return $a->position <=> $b->position;
                }

                if ($a->position !== null) {
                    return -1;
                }

                if ($b->position !== null) {
                    return 1;
                }

                $totalA = $a->total_score ?? 0;
                $totalB = $b->total_score ?? 0;

                if ($totalA !== $totalB) {
                    return $totalB <=> $totalA;
                }

                return strcasecmp($a->learner->name, $b->learner->name);
            })
            ->values();

        $columns = array_merge(
            ['Position', 'Learner'],
            $subjects->pluck('name')->all(),
            ['Total', 'Average']
        );

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="class_rankings_' . now()->format('Y-m-d_H-i-s') . '.csv"',
        ];

        $callback = function () use ($rankings, $subjects, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($rankings as $row) {
                $record = [
                    $row->position ? $row->position . '/' . $row->total_students : 'Pending',
                    $row->learner->name,
                ];

                foreach ($subjects as $subject) {
                    $record[] = $row->scoresBySubject[$subject->id] !== null
                        ? number_format($row->scoresBySubject[$subject->id], 1)
                        : '';
                }

                $record[] = $row->total_score !== null ? number_format($row->total_score, 1) : '';
                $record[] = $row->average_score !== null ? number_format($row->average_score, 1) : '';

                fputcsv($file, $record);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Resolve active session and term. Falls back to latest available when none marked active.
     * Returns an array: [Session|null, Term|null, bool usedFallback]
     */
    private function resolveActiveSessionAndTerm(): array
    {
        $initialSession = Session::getActive();
        $initialTerm = Term::getActive();

        $activeSession = $initialSession ?? Session::orderByDesc('start_date')->first();

        $activeTerm = $initialTerm;
        if (! $activeTerm && $activeSession) {
            $activeTerm = Term::where('session_id', $activeSession->id)->orderByDesc('start_date')->first();
        }
        $activeTerm = $activeTerm ?? Term::orderByDesc('start_date')->first();

        $usedFallback = ! $initialSession || ! $initialTerm;

        return [$activeSession, $activeTerm, $usedFallback];
    }

    private function availableSubjectsFor(User $teacher)
    {
        if ($teacher->isAdmin()) {
            return Subject::active()->ordered()->get();
        }

        $assignedSubjects = $this->exactTeachingLoadIsAvailable()
            ? Subject::active()
                ->whereIn('id', $this->exactTeachingSubjectIds($teacher))
                ->ordered()
                ->get()
            : $teacher->subjects()->active()->ordered()->get();
        $ownedClasses = $this->earlyPrimaryFormTeacherClassesFor($teacher);

        if ($ownedClasses->isEmpty()) {
            return $assignedSubjects;
        }

        $ownedClassIds = $ownedClasses->pluck('id')->all();
        $ownedClassSubjects = Subject::active()
            ->where(function ($query) use ($ownedClassIds, $ownedClasses) {
                $query->whereHas('classes', fn ($classQuery) => $classQuery->whereIn('school_classes.id', $ownedClassIds));

                foreach ($ownedClasses as $class) {
                    $query->orWhereIn('class_level', $this->subjectClassLevelCandidates($class));
                }
            })
            ->ordered()
            ->get();

        return $assignedSubjects
            ->merge($ownedClassSubjects)
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    private function availableClassesFor(User $teacher)
    {
        if ($teacher->isAdmin()) {
            return SchoolClass::orderBy('name')->get();
        }

        return $teacher->teachingClasses()
            ->orderBy('name')
            ->get()
            ->merge($this->earlyPrimaryFormTeacherClassesFor($teacher))
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    private function availableSubjectsForClass(User $teacher, SchoolClass $class, $availableSubjects = null)
    {
        $availableSubjects = $availableSubjects ?: $this->availableSubjectsFor($teacher);

        if ($teacher->isAdmin()) {
            return $availableSubjects
                ->filter(fn (Subject $subject) => $this->subjectFitsClass($subject, $class))
                ->values();
        }

        $isOwnedEarlyPrimaryClass = $this->teacherOwnsEarlyPrimaryClass($teacher, (int) $class->id);

        return $availableSubjects
            ->filter(function (Subject $subject) use ($teacher, $class, $isOwnedEarlyPrimaryClass) {
                if (! $this->subjectFitsClass($subject, $class)) {
                    return false;
                }

                if ($this->exactTeachingLoadIsAvailable()
                    && $this->teacherTeachesExactSubjectClass($teacher, (int) $subject->id, (int) $class->id)) {
                    return true;
                }

                if (! $this->exactTeachingLoadIsAvailable()
                    && $teacher->subjects->contains('id', (int) $subject->id)) {
                    return true;
                }

                return $isOwnedEarlyPrimaryClass;
            })
            ->values();
    }

    private function authorizeScoreEntry(User $teacher, int $classId, int $subjectId): void
    {
        if ($teacher->isAdmin()) {
            return;
        }

        $class = SchoolClass::findOrFail($classId);
        $subject = Subject::findOrFail($subjectId);
        $isOwnedEarlyPrimaryClass = $this->teacherOwnsEarlyPrimaryClass($teacher, $classId);
        $hasExactTeachingLoad = $this->exactTeachingLoadIsAvailable()
            && $this->teacherTeachesExactSubjectClass($teacher, $subjectId, $classId);
        $hasClass = $teacher->teachingClasses()->whereKey($classId)->exists() || $isOwnedEarlyPrimaryClass;
        $hasSubject = $this->exactTeachingLoadIsAvailable()
            ? $hasExactTeachingLoad
            : $teacher->subjects()->whereKey($subjectId)->exists();
        $hasSubject = $hasSubject || ($isOwnedEarlyPrimaryClass && $this->subjectFitsClass($subject, $class));

        abort_unless($hasClass && $hasSubject && $this->subjectFitsClass($subject, $class), 403, 'You can only enter scores for classes and subjects assigned to you.');
    }

    private function exactTeachingLoadIsAvailable(): bool
    {
        return Schema::hasTable('teacher_class_subject');
    }

    private function exactTeachingSubjectIds(User $teacher): array
    {
        if (! $this->exactTeachingLoadIsAvailable()) {
            return [];
        }

        return DB::table('teacher_class_subject')
            ->where('teacher_id', $teacher->id)
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function teacherTeachesExactSubjectClass(User $teacher, int $subjectId, int $classId): bool
    {
        if (! $this->exactTeachingLoadIsAvailable()) {
            return false;
        }

        return DB::table('teacher_class_subject')
            ->where('teacher_id', $teacher->id)
            ->where('subject_id', $subjectId)
            ->where('school_class_id', $classId)
            ->exists();
    }

    private function earlyPrimaryFormTeacherClassesFor(User $teacher)
    {
        if (! $teacher->isTeacher()) {
            return collect();
        }

        return FormTeacher::with('schoolClass')
            ->where('teacher_id', $teacher->id)
            ->where('is_active', true)
            ->get()
            ->pluck('schoolClass')
            ->filter(fn ($class) => $class && in_array($class->section_key, ['creche', 'primary', 'other'], true))
            ->values();
    }

    private function teacherOwnsEarlyPrimaryClass(User $teacher, int $classId): bool
    {
        return $this->earlyPrimaryFormTeacherClassesFor($teacher)
            ->contains(fn (SchoolClass $class) => (int) $class->id === $classId);
    }

    private function subjectFitsClass(Subject $subject, SchoolClass $class): bool
    {
        $subjectClassIds = $subject->classes()->pluck('school_classes.id')->map(fn ($id) => (int) $id)->all();

        if (! empty($subjectClassIds)) {
            return in_array((int) $class->id, $subjectClassIds, true);
        }

        if (! filled($subject->class_level)) {
            return true;
        }

        $classLevel = strtolower(trim((string) $subject->class_level));
        $candidates = collect($this->subjectClassLevelCandidates($class))
            ->map(fn ($candidate) => strtolower(trim((string) $candidate)))
            ->all();

        return in_array($classLevel, $candidates, true);
    }

    private function subjectClassLevelCandidates(SchoolClass $class): array
    {
        $name = trim((string) $class->name);
        $displayName = trim((string) $class->display_name);
        $level = $class->level_number;

        $candidates = match ($class->section_key) {
            'creche' => ['creche', 'Creche', 'early years', 'Early Years', 'nursery', 'Nursery', 'kg', 'KG', 'pre kg', 'Pre KG', 'pre-kg', 'Pre-KG', 'all', 'All'],
            'primary' => ['primary', 'Primary', 'all', 'All'],
            'junior_secondary' => ['junior', 'Junior', 'jss', 'JSS', 'all', 'All'],
            'senior_secondary' => ['senior', 'Senior', 'sss', 'SSS', 'all', 'All'],
            default => ['all', 'All'],
        };

        foreach ([$name, $displayName] as $className) {
            if ($className !== '') {
                $candidates[] = $className;
                $candidates[] = strtolower($className);
            }
        }

        if ($level) {
            $candidates = array_merge($candidates, match ($class->section_key) {
                'primary' => ["Primary {$level}", "primary {$level}", "Year {$level}", "year {$level}", "Basic {$level}", "basic {$level}", "Pry {$level}", "pry {$level}"],
                'junior_secondary' => ["JSS {$level}", "jss {$level}", "Year {$level}", "year {$level}"],
                'senior_secondary' => ["SSS {$level}", "sss {$level}", "Year {$level}", "year {$level}"],
                'creche' => ["Creche {$level}", "creche {$level}", "Nursery {$level}", "nursery {$level}", "KG {$level}", "kg {$level}"],
                default => [],
            });
        }

        return array_values(array_unique($candidates));
    }

    private function canUsePaperScoresForClasses(User $teacher, $classes): bool
    {
        if ($teacher->isAdmin()) {
            return true;
        }

        return $classes->contains(fn (SchoolClass $class) => in_array($class->section_key, [
            'junior_secondary',
            'senior_secondary',
        ], true));
    }

    private function authorizePaperScoreEntry(User $teacher, SchoolClass $class, ?string $scoreSource): void
    {
        if ($scoreSource !== 'paper' || $teacher->isAdmin()) {
            return;
        }

        abort_unless(in_array($class->section_key, [
            'junior_secondary',
            'senior_secondary',
        ], true), 403, 'Paper score entry is only available for secondary classes.');
    }

    private function scoreFieldsForMode(string $mode): array
    {
        return match ($mode) {
            'first_test' => ['ca1'],
            'notes' => ['ca2'],
            'exam' => ['exam'],
            default => ['ca1', 'ca2', 'exam'],
        };
    }

    private function scoreValidationMessages(): array
    {
        return [
            'scores.*.ca1.max' => 'CA1 cannot be more than 30.',
            'scores.*.ca2.max' => 'CA2 cannot be more than 10.',
            'scores.*.exam.max' => 'Exam cannot be more than 60.',
            'scores.*.ca1.min' => 'CA1 cannot be less than 0.',
            'scores.*.ca2.min' => 'CA2 cannot be less than 0.',
            'scores.*.exam.min' => 'Exam cannot be less than 0.',
            'scores.*.ca1.numeric' => 'CA1 must be a number.',
            'scores.*.ca2.numeric' => 'CA2 must be a number.',
            'scores.*.exam.numeric' => 'Exam must be a number.',
        ];
    }

    private function rowHasScoreForFields(array $scoreData, array $fields): bool
    {
        foreach ($fields as $field) {
            if (array_key_exists($field, $scoreData) && $scoreData[$field] !== null && $scoreData[$field] !== '') {
                return true;
            }
        }

        return false;
    }

    private function ensureScoreStudentsBelongToClass(array $scores, int $classId): void
    {
        $studentIds = collect($scores)
            ->pluck('student_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($studentIds->isEmpty()) {
            return;
        }

        $validStudentCount = User::where('role', 'student')
            ->where('class_id', $classId)
            ->whereIn('id', $studentIds)
            ->count();

        if ($validStudentCount !== $studentIds->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'scores' => 'All submitted score rows must belong to students in the selected class.',
            ]);
        }
    }

    private function scorePayloadForFields(Score $score, array $scoreData, array $fields, array $basePayload, string $source = 'paper'): array
    {
        $payload = array_merge($basePayload, [
            'ca3' => 0,
            'ca3_source' => $score->exists ? $score->ca3_source : null,
        ]);

        foreach (['ca1', 'ca2', 'exam'] as $field) {
            if (in_array($field, $fields, true)) {
                $payload = array_merge(
                    $payload,
                    $this->componentPayload($score, $scoreData, $field, $source)
                );
                continue;
            }

            if (!$score->exists) {
                $payload[$field] = 0;
                $payload[$field . '_source'] = null;
                $payload[$field . '_original_cbt_score'] = null;
                $payload[$field . '_overridden_by'] = null;
                $payload[$field . '_overridden_at'] = null;
            }
        }

        return $payload;
    }

    private function componentPayload(Score $score, array $scoreData, string $field, string $source): array
    {
        $submittedValue = $scoreData[$field] ?? 0;
        $currentSource = $score->exists ? $score->{$field . '_source'} : null;
        $currentValue = $score->exists ? (float) $score->{$field} : 0.0;

        $payload = [
            $field => $submittedValue,
            $field . '_source' => $this->rowHasValueForField($scoreData, $field)
                ? $source
                : ($score->exists ? $currentSource : null),
            $field . '_original_cbt_score' => $score->exists ? $score->{$field . '_original_cbt_score'} : null,
            $field . '_overridden_by' => $score->exists ? $score->{$field . '_overridden_by'} : null,
            $field . '_overridden_at' => $score->exists ? $score->{$field . '_overridden_at'} : null,
        ];

        if (!$this->rowHasValueForField($scoreData, $field)) {
            return $payload;
        }

        $isCbtBacked = in_array($currentSource, ['cbt', 'cbt_overridden'], true);
        $changedCbtValue = $isCbtBacked && round((float) $submittedValue, 2) !== round($currentValue, 2);

        if ($changedCbtValue) {
            $payload[$field . '_source'] = 'cbt_overridden';
            $payload[$field . '_original_cbt_score'] = $score->{$field . '_original_cbt_score'} ?? $currentValue;
            $payload[$field . '_overridden_by'] = auth()->id();
            $payload[$field . '_overridden_at'] = now();
        } elseif ($isCbtBacked) {
            $payload[$field . '_source'] = $currentSource;
        }

        return $payload;
    }

    private function rowHasValueForField(array $scoreData, string $field): bool
    {
        return array_key_exists($field, $scoreData)
            && $scoreData[$field] !== null
            && $scoreData[$field] !== '';
    }

    private function refreshReportCardsForClass(int $classId, Session $session, Term $term): int
    {
        $generated = 0;

        $students = User::where('class_id', $classId)
            ->where('role', 'student')
            ->get();

        foreach ($students as $student) {
            $summary = ReportCard::generateForStudent($student->id, $session->id, $term->id);

            if (!$summary) {
                continue;
            }

            $reportCard = ReportCard::firstOrNew([
                'student_id' => $student->id,
                'session_id' => $session->id,
                'term_id' => $term->id,
            ]);

            $attributes = [
                'class_id' => $classId,
                'status' => 'generated',
                'workflow_status' => ReportCard::WORKFLOW_DRAFT,
                'review_required' => true,
                'published_at' => null,
                'scores_updated_at' => now(),
                'next_term_begins' => $term->next_term_begins,
            ];

            $reportCard->applyGeneratedSummary($summary, $attributes);
            $reportCard->save();
            $generated++;
        }

        return $generated;
    }

    private function refreshReportCardsForStudents(
        array $studentIds,
        int $classId,
        Session $session,
        Term $term,
        array $studentsRequiringReview = []
    ): int
    {
        $generated = 0;

        foreach ($studentIds as $studentId) {
            $summary = ReportCard::generateForStudent($studentId, $session->id, $term->id);

            if (!$summary) {
                continue;
            }

            $reportCard = ReportCard::firstOrNew([
                'student_id' => $studentId,
                'session_id' => $session->id,
                'term_id' => $term->id,
            ]);

            $attributes = [
                'class_id' => $classId,
                'scores_updated_at' => now(),
                'next_term_begins' => $term->next_term_begins,
            ];

            if (! $reportCard->exists || in_array((int) $studentId, $studentsRequiringReview, true)) {
                $attributes = array_merge($attributes, [
                    'status' => 'generated',
                    'workflow_status' => ReportCard::WORKFLOW_DRAFT,
                    'review_required' => true,
                    'published_at' => null,
                ]);
            }

            $reportCard->applyGeneratedSummary($summary, $attributes);
            $reportCard->save();
            $generated++;
        }

        return $generated;
    }
}
