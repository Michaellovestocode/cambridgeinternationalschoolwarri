@extends('layouts.app')

@section('title', 'School Visit Requests')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">School visit requests</h1>
        <p class="mt-1 text-sm text-slate-600">Review preferred dates and confirm a time or suggest another one.</p>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Please check the form details.</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Awaiting review</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $pendingCount }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Confirmed</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $confirmedCount }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Alternative suggested</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $alternativeCount }}</p>
        </div>
    </div>

    <div class="space-y-4">
        @forelse($visits as $visit)
            @php
                $statusLabel = [
                    'pending' => 'Awaiting review',
                    'confirmed' => 'Confirmed',
                    'alternative_suggested' => 'Alternative suggested',
                ][$visit->status] ?? ucfirst(str_replace('_', ' ', $visit->status));
                $statusClass = [
                    'pending' => 'bg-amber-50 text-amber-800',
                    'confirmed' => 'bg-green-50 text-green-800',
                    'alternative_suggested' => 'bg-blue-50 text-blue-800',
                ][$visit->status] ?? 'bg-slate-100 text-slate-700';
            @endphp
            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">{{ $visit->parent_name }}</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            <a class="underline decoration-slate-300 underline-offset-2" href="tel:{{ $visit->phone }}">{{ $visit->phone }}</a>
                            @if($visit->email)
                                <span class="mx-1 text-slate-300">·</span>{{ $visit->email }}
                            @endif
                        </p>
                        @unless($visit->email)<p class="mt-1 text-xs text-amber-700">No email provided; please confirm by phone.</p>@endunless
                    </div>
                    <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 border-y border-slate-100 py-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Preferred visit</p>
                        <p class="mt-1 font-medium text-slate-800">{{ $visit->preferred_date->format('D, j M Y') }} at {{ \App\Models\SchoolVisitRequest::TIME_SLOTS[$visit->preferred_time] ?? $visit->preferred_time }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Student</p>
                        <p class="mt-1 text-slate-800">{{ $visit->student_name ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Class of interest</p>
                        <p class="mt-1 text-slate-800">{{ $visit->class_level ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Received</p>
                        <p class="mt-1 text-slate-800">{{ $visit->created_at->format('j M Y, g:i a') }}</p>
                    </div>
                </div>

                @if($visit->message)
                    <p class="my-4 whitespace-pre-line text-sm text-slate-700">{{ $visit->message }}</p>
                @endif

                <form method="POST" action="{{ route('admin.school-visits.update', $visit) }}" class="pt-2">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="status-{{ $visit->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Decision</label>
                            <select id="status-{{ $visit->id }}" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                <option value="pending" {{ $visit->status === 'pending' ? 'selected' : '' }}>Awaiting review</option>
                                <option value="confirmed" {{ $visit->status === 'confirmed' ? 'selected' : '' }}>Confirm visit</option>
                                <option value="alternative_suggested" {{ $visit->status === 'alternative_suggested' ? 'selected' : '' }}>Suggest another time</option>
                            </select>
                        </div>
                        <div>
                            <label for="date-{{ $visit->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Confirmed / suggested date</label>
                            <input id="date-{{ $visit->id }}" type="date" name="confirmed_date" min="{{ now('Africa/Lagos')->toDateString() }}" value="{{ old('confirmed_date', $visit->confirmed_date?->format('Y-m-d') ?: $visit->preferred_date->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                        </div>
                        <div>
                            <label for="time-{{ $visit->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Confirmed / suggested time</label>
                            <select id="time-{{ $visit->id }}" name="confirmed_time" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600">
                                @foreach(\App\Models\SchoolVisitRequest::TIME_SLOTS as $value => $label)
                                    <option value="{{ $value }}" {{ ($visit->confirmed_time ?: $visit->preferred_time) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">{{ $visit->email ? "Save and email parent" : "Save request" }}</button>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label for="notes-{{ $visit->id }}" class="mb-1 block text-xs font-semibold text-slate-600">Note for parent (optional)</label>
                        <textarea id="notes-{{ $visit->id }}" name="admin_notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600" placeholder="Add a short message to include in the email.">{{ old('admin_notes', $visit->admin_notes) }}</textarea>
                    </div>
                </form>
            </article>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white px-5 py-12 text-center">
                <h2 class="font-semibold text-slate-900">No visit requests yet</h2>
                <p class="mt-1 text-sm text-slate-500">New requests from the website will appear here.</p>
            </div>
        @endforelse
    </div>

    <div>{{ $visits->links() }}</div>
</div>
@endsection