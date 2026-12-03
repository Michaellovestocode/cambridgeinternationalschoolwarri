@extends('layouts.app')

@section('title', 'Book a School Visit | Cambridge International School')

@section('content')
<div class="relative left-1/2 -mt-8 w-screen -translate-x-1/2">
    <header class="sticky top-0 z-50 border-t-4 border-yellow-400 bg-white/95 shadow-md backdrop-blur">
        <nav aria-label="Main navigation" class="mx-auto flex min-h-[5.5rem] max-w-[1800px] items-center justify-between gap-2 px-3 py-3 sm:gap-3 sm:px-6 2xl:px-8">
            <a href="{{ url('/#home') }}" class="flex shrink-0 items-center gap-3" aria-label="Cambridge International School home">
                <img src="{{ asset('images/schoollogo.jpg') }}" alt="Cambridge International School crest" class="h-10 w-10 rounded-2xl object-cover shadow-md sm:h-14 sm:w-14">
                <span class="leading-tight"><span class="block whitespace-nowrap text-lg font-black text-slate-950 sm:text-2xl">Cambridge</span><span class="block whitespace-nowrap text-[10px] font-semibold text-slate-600 sm:text-sm">International School</span></span>
            </a>

            <div class="hidden items-center gap-4 2xl:flex">
                <a href="{{ url('/#home') }}" class="whitespace-nowrap text-sm font-semibold text-slate-700 transition hover:text-blue-700">Home</a>
                <a href="{{ url('/#programs') }}" class="whitespace-nowrap text-sm font-semibold text-slate-700 transition hover:text-blue-700">Programs</a>
                <a href="{{ url('/#about') }}" class="whitespace-nowrap text-sm font-semibold text-slate-700 transition hover:text-blue-700">About</a>
                <a href="{{ url('/#news') }}" class="whitespace-nowrap text-sm font-semibold text-slate-700 transition hover:text-blue-700">News</a>
                <a href="{{ route('blog.index') }}" class="whitespace-nowrap border-b-2 border-amber-400 text-sm font-extrabold text-amber-800 transition hover:border-orange-500 hover:text-orange-700">Blog</a>
                <a href="{{ url('/#gallery') }}" class="whitespace-nowrap text-sm font-semibold text-slate-700 transition hover:text-blue-700">Gallery</a>
                <a href="{{ url('/#faq') }}" class="whitespace-nowrap text-sm font-semibold text-slate-700 transition hover:text-blue-700">FAQ</a>
                <a href="{{ url('/#contact') }}" class="whitespace-nowrap text-sm font-semibold text-slate-700 transition hover:text-blue-700">Contact</a>
                <a href="{{ route('feedback.create') }}" class="whitespace-nowrap text-sm font-semibold text-slate-700 transition hover:text-blue-700">Feedback</a>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <a href="#visit-form-heading" class="whitespace-nowrap rounded-full border-2 border-blue-100 px-2.5 py-2 text-xs font-bold text-blue-700 transition hover:border-blue-500 hover:bg-blue-50 sm:px-5 sm:py-2.5 sm:text-base"><span class="sm:hidden">Visit</span><span class="hidden sm:inline">Book a Visit</span></a>
                <a href="{{ route('apply.create') }}" class="hidden whitespace-nowrap rounded-full bg-gradient-to-r from-amber-400 to-orange-500 px-5 py-2.5 font-bold text-slate-950 transition hover:shadow-lg xl:inline-flex">Apply Now</a>
                <a href="{{ route('login') }}" class="hidden whitespace-nowrap rounded-full bg-gradient-to-r from-blue-600 to-emerald-600 px-5 py-2.5 font-bold text-white transition hover:shadow-lg xl:inline-flex">Login</a>
                <button id="visitMenuButton" type="button" aria-label="Open navigation menu" aria-controls="visitMobileMenu" aria-expanded="false" onclick="toggleVisitMenu()" class="grid h-10 w-10 place-items-center rounded-full border border-blue-100 bg-white text-slate-800 shadow-sm sm:h-11 sm:w-11 2xl:hidden">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </nav>
    </header>

    <div id="visitMobileMenu" class="fixed inset-0 z-[60] hidden bg-slate-950/50 p-3 pt-20 backdrop-blur-sm 2xl:hidden" onclick="if(event.target.id==='visitMobileMenu')toggleVisitMenu(false)">
        <div class="mx-auto flex max-h-[calc(100vh-6rem)] max-w-lg flex-col overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl">
            <div class="mb-3 flex items-center justify-between"><p class="text-xs font-black uppercase tracking-[.18em] text-slate-500">Explore Cambridge</p><button type="button" onclick="toggleVisitMenu(false)" aria-label="Close navigation menu" class="grid h-10 w-10 place-items-center rounded-full bg-slate-100 text-2xl text-slate-700">&times;</button></div>
            <div class="grid gap-2">
                <a href="{{ url('/#home') }}" onclick="toggleVisitMenu(false)" class="rounded-xl px-4 py-3 font-bold text-slate-800 hover:bg-blue-50">Home</a>
                <a href="{{ url('/#programs') }}" onclick="toggleVisitMenu(false)" class="rounded-xl px-4 py-3 font-bold text-slate-800 hover:bg-blue-50">Programs</a>
                <a href="{{ url('/#about') }}" onclick="toggleVisitMenu(false)" class="rounded-xl px-4 py-3 font-bold text-slate-800 hover:bg-blue-50">About</a>
                <a href="{{ url('/#news') }}" onclick="toggleVisitMenu(false)" class="rounded-xl px-4 py-3 font-bold text-slate-800 hover:bg-blue-50">News</a>
                <a href="{{ route('blog.index') }}" onclick="toggleVisitMenu(false)" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 font-extrabold text-amber-900 hover:bg-amber-100">Blog <span aria-hidden="true">↗</span></a>
                <a href="{{ url('/#gallery') }}" onclick="toggleVisitMenu(false)" class="rounded-xl px-4 py-3 font-bold text-slate-800 hover:bg-blue-50">Gallery</a>
                <a href="{{ url('/#faq') }}" onclick="toggleVisitMenu(false)" class="rounded-xl px-4 py-3 font-bold text-slate-800 hover:bg-blue-50">FAQ</a>
                <a href="{{ url('/#contact') }}" onclick="toggleVisitMenu(false)" class="rounded-xl px-4 py-3 font-bold text-slate-800 hover:bg-blue-50">Contact</a>
                <a href="{{ route('feedback.create') }}" onclick="toggleVisitMenu(false)" class="rounded-xl px-4 py-3 font-bold text-slate-800 hover:bg-blue-50">Feedback</a>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 xl:hidden">
                <a href="{{ route('apply.create') }}" class="rounded-xl bg-amber-400 px-4 py-3 text-center font-extrabold text-slate-950">Apply Now</a>
                <a href="{{ route('login') }}" class="rounded-xl bg-blue-700 px-4 py-3 text-center font-extrabold text-white">Login</a>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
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
</div>
<script>
    function toggleVisitMenu(forceOpen = null) {
        const menu = document.getElementById('visitMobileMenu');
        const button = document.getElementById('visitMenuButton');
        if (!menu) return;
        const shouldOpen = forceOpen === null ? menu.classList.contains('hidden') : forceOpen;
        menu.classList.toggle('hidden', !shouldOpen);
        button?.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        button?.setAttribute('aria-label', shouldOpen ? 'Close navigation menu' : 'Open navigation menu');
        document.body.classList.toggle('overflow-hidden', shouldOpen);
    }
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') toggleVisitMenu(false);
    });
</script>
@endsection
