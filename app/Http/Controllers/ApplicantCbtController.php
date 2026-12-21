<?php

namespace App\Http\Controllers;

use App\Models\AdmissionEnquiry;
use App\Models\Answer;
use App\Models\ExamAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicantCbtController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:applicant');
    }

    public function dashboard(Request $request)
    {
        $application = $request->user()->admissionApplication()->with('entranceExam')->firstOrFail();
        $attempt = $application->entranceExam
            ? ExamAttempt::where('user_id', $request->user()->id)->where('exam_id', $application->entrance_exam_id)->latest()->first()
            : null;

        return view('applicant.dashboard', compact('application', 'attempt'));
    }

    public function start(Request $request)
    {
        $application = $request->user()->admissionApplication()->with('entranceExam.questions')->firstOrFail();
        $exam = $application->entranceExam;
        abort_unless($application->applicant_access_issued_at && $exam && $exam->is_active && $exam->questions->isNotEmpty(), 403, 'Your entrance exam access is not ready. Contact admissions.');
        abort_unless(! $application->entrance_exam_scheduled_at || now()->greaterThanOrEqualTo($application->entrance_exam_scheduled_at), 403, 'Your entrance exam has not started yet.');
        abort_unless(! $exam->end_date || now()->lessThanOrEqualTo($exam->end_date), 403, 'The entrance exam window has closed.');

        $attempt = ExamAttempt::firstOrCreate(
            ['user_id' => $request->user()->id, 'exam_id' => $exam->id],
            ['started_at' => now(), 'time_remaining' => $exam->duration_minutes * 60, 'status' => ExamAttempt::STATUS_IN_PROGRESS]
        );
        abort_unless($attempt->isInProgress(), 403, 'This entrance exam has already been submitted.');

        return redirect()->route('applicant.take-exam', $attempt);
    }

    public function take(Request $request, ExamAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);
        abort_unless($attempt->isInProgress(), 403);
        $attempt->load(['exam.questions.passage', 'answers']);
        if ($attempt->hasTimeExpired()) {
            $this->finalize($attempt);
            return redirect()->route('applicant.dashboard')->with('success', 'Your entrance exam was submitted when time expired.');
        }

        return view('applicant.take-exam', compact('attempt'));
    }

    public function save(Request $request, ExamAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);
        abort_unless($attempt->isInProgress() && ! $attempt->hasTimeExpired(), 409);
        $data = $request->validate(['question_id' => ['required', 'integer'], 'answer_text' => ['nullable', 'string', 'max:20000']]);
        abort_unless($attempt->exam->questions()->whereKey($data['question_id'])->exists(), 422);
        Answer::updateOrCreate(['attempt_id' => $attempt->id, 'question_id' => $data['question_id']], ['answer_text' => $data['answer_text'] ?? null]);
        return response()->json(['saved' => true]);
    }

    public function submit(Request $request, ExamAttempt $attempt)
    {
        $this->authorizeAttempt($request, $attempt);
        if ($attempt->isInProgress()) {
            $this->finalize($attempt);
        }
        return redirect()->route('applicant.dashboard')->with('success', 'Your entrance exam has been submitted.');
    }

    private function authorizeAttempt(Request $request, ExamAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
        $application = $request->user()->admissionApplication()->firstOrFail();
        abort_unless((int) $application->entrance_exam_id === (int) $attempt->exam_id && $application->applicant_access_issued_at, 403);
    }

    private function finalize(ExamAttempt $attempt): void
    {
        DB::transaction(function () use ($attempt) {
            $attempt = ExamAttempt::with(['exam.questions', 'answers'])->lockForUpdate()->findOrFail($attempt->id);
            if (! $attempt->isInProgress()) return;
            $objective = 0;
            $subjective = 0;
            foreach ($attempt->exam->questions as $question) {
                $answer = $attempt->answers->firstWhere('question_id', $question->id);
                if (! $answer) $answer = $attempt->answers()->create(['question_id' => $question->id]);
                if ($question->isObjective()) {
                    $given = trim((string) $answer->answer_text);
                    $correct = trim((string) $question->correct_answer);
                    $isCorrect = $question->question_type === 'multiple_choice'
                        ? strtoupper($given) === strtoupper($correct)
                        : mb_strtolower($given) === mb_strtolower($correct);
                    $marks = $isCorrect ? $question->marks : 0;
                    $answer->update(['is_correct' => $isCorrect, 'marks_obtained' => $marks]);
                    $objective += $marks;
                } else {
                    $subjective += $answer->marks_obtained ?? 0;
                }
            }
            $hasSubjective = $attempt->exam->questions->contains(fn ($q) => ! $q->isObjective());
            $attempt->update(['submitted_at' => now(), 'status' => $hasSubjective ? ExamAttempt::STATUS_SUBMITTED : ExamAttempt::STATUS_GRADED,
                'objective_score' => $objective, 'subjective_score' => $subjective, 'total_score' => $objective + $subjective,
                'time_remaining' => $attempt->secondsRemaining()]);
        });
    }
}
