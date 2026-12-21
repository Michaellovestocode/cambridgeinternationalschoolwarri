@extends('layouts.app')
@section('title', 'Applicant Entrance Exam')
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="rounded-2xl bg-white p-6 shadow">
        <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Admission application</p>
        <h1 class="mt-2 text-2xl font-bold text-gray-900">Welcome, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-gray-600">Application for {{ $application->class_level }} · Status: {{ ucfirst(str_replace('_', ' ', $application->status)) }}</p>
    </div>
    <div class="rounded-2xl bg-white p-6 shadow">
        <h2 class="text-xl font-bold">Entrance exam</h2>
        @if(session('success'))<p class="mt-3 rounded-lg bg-green-50 p-3 text-green-800">{{ session('success') }}</p>@endif
        @if($application->entranceExam)
            <p class="mt-3 text-gray-700">{{ $application->entranceExam->title }}</p>
            @if($application->entrance_exam_scheduled_at)<p class="mt-1 text-sm text-gray-500">Scheduled: {{ $application->entrance_exam_scheduled_at->format('d M Y, h:i A') }}</p>@endif
            @if(!$application->applicant_access_issued_at)
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-amber-800">Your exam access has not yet been issued. Please contact admissions.</p>
            @elseif($attempt && !$attempt->isInProgress())
                <p class="mt-4 rounded-lg bg-blue-50 p-3 text-blue-800">Your exam was submitted on {{ optional($attempt->submitted_at)->format('d M Y, h:i A') }}.</p>
            @elseif($application->entrance_exam_scheduled_at && now()->lt($application->entrance_exam_scheduled_at))
                <p class="mt-4 rounded-lg bg-blue-50 p-3 text-blue-800">The exam will be available at the scheduled time.</p>
            @else
                <a href="{{ route('applicant.start-exam') }}" class="mt-5 inline-flex rounded-lg bg-indigo-600 px-5 py-3 font-bold text-white hover:bg-indigo-700">{{ $attempt ? 'Resume entrance exam' : 'Start entrance exam' }}</a>
            @endif
        @else
            <p class="mt-3 text-gray-600">No entrance exam has been scheduled yet. Please contact admissions for updates.</p>
        @endif
    </div>
</div>
@endsection
