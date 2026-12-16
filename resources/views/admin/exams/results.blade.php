@extends('layouts.app')

@section('title', 'Exam Results')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">{{ $exam->title }} - Results</h2>
                <p class="text-gray-600">{{ $exam->subject }}</p>
            </div>
            <a href="{{ route('admin.exams') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 px-4 py-2 rounded">
                ← Back to Exams
            </a>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mt-6">
            <div class="bg-blue-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">Total Students</div>
                <div class="text-2xl font-bold text-blue-600">{{ $statistics['total_students'] }}</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">Graded</div>
                <div class="text-2xl font-bold text-green-600">{{ $statistics['graded'] }}</div>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">Pending</div>
                <div class="text-2xl font-bold text-yellow-600">{{ $statistics['pending'] }}</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">Pass Rate</div>
                <div class="text-2xl font-bold text-purple-600">{{ $statistics['pass_rate'] }}%</div>
            </div>
            <div class="bg-red-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">Rejected / Retake</div>
                <div class="text-2xl font-bold text-red-600">{{ $statistics['rejected'] }}</div>
            </div>
        </div>

        @if($statistics['graded'] > 0)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
            <div class="bg-gray-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">Average Score</div>
                <div class="text-xl font-bold text-gray-800">{{ $statistics['average'] }}/{{ $exam->total_marks }}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">Highest Score</div>
                <div class="text-xl font-bold text-green-600">{{ $statistics['highest'] }}/{{ $exam->total_marks }}</div>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg">
                <div class="text-sm text-gray-600">Lowest Score</div>
                <div class="text-xl font-bold text-red-600">{{ $statistics['lowest'] }}/{{ $exam->total_marks }}</div>
            </div>
        </div>
        @endif

        <div class="mt-6 border-t pt-5">
            <div class="flex flex-wrap items-center justify-between gap-4 bg-gray-50 rounded-lg p-4">
                <div>
                    <h3 class="font-bold text-gray-800">Student Result Release</h3>
                    <p class="text-sm text-gray-600">
                        @if($exam->show_results_to_students)
                            Students can view their scores, pass/fail status, and answer scripts.
                        @else
                            Students only see that the exam was submitted successfully.
                        @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.exam.result-release', $exam->id) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="show_results_to_students" value="{{ $exam->show_results_to_students ? 0 : 1 }}">
                    <button type="submit"
                            class="{{ $exam->show_results_to_students ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' }} text-white px-5 py-2 rounded font-semibold">
                        {{ $exam->show_results_to_students ? 'Hide From Students' : 'Release To Students' }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Export Buttons -->
        <div class="flex gap-3 mt-6">
            <a href="{{ route('admin.exam.export.pdf', $exam->id) }}" 
               class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded font-semibold">
                📄 Export PDF
            </a>
            <a href="{{ route('admin.exam.export.word', $exam->id) }}" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded font-semibold">
                📝 Export Word
            </a>
        </div>
    </div>

    <!-- Results Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="p-6 border-b">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">Student Results</h3>
                    <p class="mt-1 text-sm text-gray-500">Filter by class or search by learner name or registration number.</p>
                </div>
            </div>
            <form method="GET" action="{{ route('admin.exam.results', $exam->id) }}" class="mt-4 grid gap-3 md:grid-cols-[1fr_2fr_auto_auto]">
                <select name="class_id" class="rounded-lg border border-gray-300 px-4 py-3" aria-label="Filter results by class">
                    <option value="">All classes</option>
                    @foreach($exam->classes as $class)
                        <option value="{{ $class->id }}" @selected((string) $selectedClassId === (string) $class->id)>{{ $class->display_name }}</option>
                    @endforeach
                </select>
                <input type="search" name="search" value="{{ $search }}" class="rounded-lg border border-gray-300 px-4 py-3" placeholder="Learner name or registration number">
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white hover:bg-blue-700">Filter</button>
                <a href="{{ route('admin.exam.results', $exam->id) }}" class="rounded-lg bg-gray-100 px-5 py-3 text-center font-semibold text-gray-800 hover:bg-gray-200">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Score</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Registration</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Class</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Submitted</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                @php
                    $attemptsByClass = $attempts->groupBy(fn ($attempt) => $attempt->user?->class?->display_name ?? 'No class');
                    $rowNumber = 0;
                @endphp
                @forelse($attemptsByClass as $className => $classAttempts)
                    <tr class="bg-blue-50">
                        <td colspan="8" class="px-6 py-3 font-bold text-blue-900">{{ $className }} <span class="ml-2 text-sm font-medium text-blue-700">{{ $classAttempts->count() }} results</span></td>
                    </tr>
                    @foreach($classAttempts as $attempt)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm">{{ ++$rowNumber }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-gray-900">{{ $attempt->user->name }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($attempt->total_score !== null)
                                <span class="font-semibold {{ $attempt->total_score >= $exam->pass_mark ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $attempt->total_score }}/{{ $exam->total_marks }}
                                </span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            {{ $attempt->user->registration_number }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            {{ $attempt->user->class->display_name ?? 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            {{ $attempt->submitted_at ? $attempt->submitted_at->format('d M Y') : 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($attempt->status === 'graded')
                                <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Graded</span>
                            @elseif($attempt->status === 'submitted')
                                <span class="px-2 py-1 text-xs bg-yellow-100 text-yellow-800 rounded-full">Pending</span>
                            @elseif($attempt->status === 'rejected')
                                <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded-full">Rejected - Retake Allowed</span>
                            @else
                                <span class="px-2 py-1 text-xs bg-gray-100 text-gray-800 rounded-full">In Progress</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <div class="flex flex-wrap gap-3 items-center">
                                @if($attempt->status === 'in_progress')
                                    <form method="POST"
                                          action="{{ route('admin.submit-for-student', $attempt->id) }}"
                                          onsubmit="return confirm('Submit exam for {{ $attempt->user->name }}? This will mark the exam as completed and stop the timer.');"
                                          class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs font-semibold">
                                            Submit
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.attempt.grade', $attempt->id) }}"
                                       class="text-gray-500 hover:text-gray-700 text-xs font-semibold" title="View Progress">
                                        View
                                    </a>
                                @elseif($attempt->status === 'submitted')
                                    <a href="{{ route('admin.attempt.grade', $attempt->id) }}"
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-xs font-semibold">
                                        Grade Now
                                    </a>
                                    <form method="POST"
                                          action="{{ route('admin.attempt.reject', $attempt->id) }}"
                                          onsubmit="return confirm('Reject this submitted attempt for {{ $attempt->user->name }}? The student will be allowed to retake the exam.');"
                                          class="inline">
                                        @csrf
                                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-xs font-semibold">
                                            Reject / Retake
                                        </button>
                                    </form>
                                @elseif($attempt->status === 'graded')
                                    <a href="{{ route('admin.attempt.print', $attempt->id) }}"
                                       class="text-purple-600 hover:text-purple-800 text-xs font-bold" title="Print Script">
                                        Print
                                    </a>
                                    <a href="{{ route('admin.attempt.grade', $attempt->id) }}"
                                       class="text-green-600 hover:text-green-800 text-xs font-bold" title="View/Edit">
                                        View/Edit
                                    </a>
                                    <form method="POST"
                                          action="{{ route('admin.attempt.reject', $attempt->id) }}"
                                          onsubmit="return confirm('Reject this graded attempt for {{ $attempt->user->name }}? This will remove the exam score from report-card calculation and allow a retake.');"
                                          class="inline">
                                        @csrf
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-bold" title="Reject and allow retake">
                                            Retake
                                        </button>
                                    </form>
                                @elseif($attempt->status === 'rejected')
                                    <span class="text-xs font-semibold text-red-600">Waiting for retake</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                            No student attempts yet
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
