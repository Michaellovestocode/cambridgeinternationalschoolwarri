@extends('layouts.app')

@section('title', 'Book a School Visit | Cambridge International School')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm transition hover:border-blue-300 hover:text-blue-700">
            <span aria-hidden="true">←</span> Back to home
        </a>
        <a href="{{ route('apply.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-full bg-gradient-to-r from-amber-400 to-orange-500 px-5 py-2 text-sm font-extrabold text-slate-950 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">Apply Now</a>
    </div>

    <div class="overflow-hidden rounded-[1.75rem] border border-white/80 bg-white/95 shadow-xl shadow-slate-900/10">
        <div class="grid lg:grid-cols-[.85fr_1.15fr]">
            <section class="bg-gradient-to-br from-blue-950 via-blue-900 to-emerald-900 p-6 text-white sm:p-9 lg:p-11">
                <p class="text-xs font-black uppercase tracking-[.2em] text-amber-300">Come and see Cambridge</p>
                <h1 class="mt-4 text-3xl font-black leading-tight sm:text-4xl">Book a school visit</h1>
                <p class="mt-4 max-w-lg text-sm leading-7 text-blue-50 sm:text-base">See our classrooms, meet our team, and ask questions about your child’s learning. Choose a weekday and a preferred time, and our school office will contact you to confirm.</p>
                <div class="mt-7 rounded-2xl border border-white/15 bg-white/10 p-4 sm:p-5">
                    <p class="font-extrabold text-amber-200">Your visit is confirmed by the school</p>
                    <p class="mt-1 text-sm leading-6 text-blue-50">Submitting this form sends a request. Please wait for the school office to confirm the date and time.</p>
                </div>
                <p class="mt-6 text-sm text-blue-100">Prefer to speak with us? <a href="tel:+2348032897744" class="font-bold text-white underline decoration-amber-300 underline-offset-4">Call the school office</a>.</p>
            </section>

            <section class="p-5 sm:p-8 lg:p-10" aria-labelledby="visit-form-heading">
                <h2 id="visit-form-heading" class="text-xl font-black text-slate-900 sm:text-2xl">Request a visit</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Fields marked * are required.</p>

                @if(session('school_visit_success'))
                    <div role="status" class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('school_visit_success') }}</div>
                @endif
                @if($errors->any())
                    <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <p class="font-bold">Please check the following:</p>
                        <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('school-visits.store') }}" class="mt-6 space-y-4">
                    @csrf
                    <div class="hidden" aria-hidden="true"><label for="visit-website">Leave this field blank</label><input id="visit-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label for="visit-parent-name" class="mb-1 block text-sm font-bold text-slate-700">Parent or guardian name *</label><input id="visit-parent-name" name="parent_name" type="text" required maxlength="150" autocomplete="name" value="{{ old('parent_name') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-base focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></div>
                        <div><label for="visit-phone" class="mb-1 block text-sm font-bold text-slate-700">Phone number *</label><input id="visit-phone" name="phone" type="tel" required maxlength="50" autocomplete="tel" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-base focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></div>
                        <div><label for="visit-email" class="mb-1 block text-sm font-bold text-slate-700">Email address <span class="font-normal text-slate-500">(optional)</span></label><input id="visit-email" name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-base focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></div>
                        <div><label for="visit-student-name" class="mb-1 block text-sm font-bold text-slate-700">Child’s name <span class="font-normal text-slate-500">(optional)</span></label><input id="visit-student-name" name="student_name" type="text" maxlength="150" value="{{ old('student_name') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-base focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></div>
                        <div><label for="visit-class-level" class="mb-1 block text-sm font-bold text-slate-700">Class of interest <span class="font-normal text-slate-500">(optional)</span></label><select id="visit-class-level" name="class_level" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-base focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"><option value="">Select a level</option>@foreach(['Creche / Nursery', 'Primary', 'Junior Secondary', 'Senior Secondary'] as $level)<option value="{{ $level }}" {{ old('class_level') === $level ? 'selected' : '' }}>{{ $level }}</option>@endforeach</select></div>
                        <div><label for="visit-date" class="mb-1 block text-sm font-bold text-slate-700">Preferred weekday *</label><input id="visit-date" name="preferred_date" type="date" required min="{{ now('Africa/Lagos')->toDateString() }}" value="{{ old('preferred_date') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-3 text-base focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></div>
                    </div>
                    <div><label for="visit-time" class="mb-1 block text-sm font-bold text-slate-700">Preferred time *</label><select id="visit-time" name="preferred_time" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-base focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"><option value="">Choose a time</option>@foreach(\App\Models\SchoolVisitRequest::TIME_SLOTS as $value => $label)<option value="{{ $value }}" {{ old('preferred_time') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
                    <div><label for="visit-message" class="mb-1 block text-sm font-bold text-slate-700">Anything you’d like us to know? <span class="font-normal text-slate-500">(optional)</span></label><textarea id="visit-message" name="message" rows="3" maxlength="1500" class="w-full resize-y rounded-xl border border-slate-300 px-3.5 py-3 text-base focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('message') }}</textarea></div>
                    <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-gradient-to-r from-blue-700 to-blue-600 px-5 py-3 font-extrabold text-white shadow-lg shadow-blue-900/15 transition hover:-translate-y-0.5 hover:from-blue-800 hover:to-blue-700 sm:w-auto">Send visit request</button>
                    <p class="text-xs leading-5 text-slate-500">The school office will contact you before the visit is confirmed.</p>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection
