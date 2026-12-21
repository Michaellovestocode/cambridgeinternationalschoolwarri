@extends('layouts.app')

@section('title', 'Admission Record')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-gray-900">Admission Record</h1>
            <p class="text-sm text-gray-500">Review the application details and update the workflow status.</p>
        </div>
        <a href="{{ route('admin.enquiries.index') }}" class="text-sm text-blue-600 hover:underline">Back to admissions inbox</a>
    </div>

    @php
        $statusClasses = [
            \App\Models\AdmissionEnquiry::STATUS_NEW => 'bg-sky-100 text-sky-700',
            \App\Models\AdmissionEnquiry::STATUS_UNDER_REVIEW => 'bg-amber-100 text-amber-700',
            \App\Models\AdmissionEnquiry::STATUS_APPROVED => 'bg-emerald-100 text-emerald-700',
            \App\Models\AdmissionEnquiry::STATUS_REJECTED => 'bg-rose-100 text-rose-700',
            \App\Models\AdmissionEnquiry::STATUS_CONTACTED => 'bg-violet-100 text-violet-700',
        ];
    @endphp

    @if(session('success'))<div class="rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="rounded-xl bg-rose-50 p-4 text-sm font-semibold text-rose-800">{{ session('error') }}</div>@endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="space-y-6">
            <div class="bg-white shadow rounded-2xl p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Record Type</p>
                        <p class="text-lg font-bold text-gray-900">{{ $enquiry->entry_source === 'offline' ? 'Offline / walk-in application' : 'Online ' . ucfirst($enquiry->inquiry_type) }}</p>
                    </div>
                    <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold {{ $statusClasses[$enquiry->status] ?? 'bg-gray-100 text-gray-700' }}">
                        {{ ucfirst(str_replace('_', ' ', $enquiry->status)) }}
                    </span>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-gray-500">Parent / Guardian</h3>
                    <p class="text-lg font-bold">{{ $enquiry->parent_name }}</p>
                    <p class="text-sm text-gray-500">{{ $enquiry->phone }}</p>
                    @if($enquiry->alternate_phone)
                        <p class="text-sm text-gray-500">Alt: {{ $enquiry->alternate_phone }}</p>
                    @endif
                    <p class="text-sm text-gray-500">{{ $enquiry->email ?? 'No email provided' }}</p>
                    @if($enquiry->parent_occupation)
                        <p class="text-sm text-gray-500">{{ $enquiry->parent_occupation }}</p>
                    @endif
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-gray-500">Student</h3>
                    <p class="text-lg font-bold">{{ $enquiry->student_name }}</p>
                    <p class="text-sm text-gray-500">Applying for {{ $enquiry->class_level }}</p>
                    @if($enquiry->academic_year)
                        <p class="text-sm text-gray-500">Academic year: {{ $enquiry->academic_year }}</p>
                    @endif
                    @if($enquiry->preferred_name)
                        <p class="text-sm text-gray-500">Preferred name: {{ $enquiry->preferred_name }}</p>
                    @endif
                    @if($enquiry->student_gender)
                        <p class="text-sm text-gray-500">Gender: {{ ucfirst($enquiry->student_gender) }}</p>
                    @endif
                    @if($enquiry->student_date_of_birth)
                        <p class="text-sm text-gray-500">DOB: {{ $enquiry->student_date_of_birth->format('F j, Y') }}</p>
                    @endif
                    @if($enquiry->student)
                        <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                            <p class="text-sm font-bold text-emerald-800">Enrolled as {{ $enquiry->student->registration_number }}</p>
                            <p class="text-xs text-emerald-800">{{ $enquiry->enrolled_at?->format('F j, Y g:i A') }}{{ $enquiry->enrolledBy ? ' · by ' . $enquiry->enrolledBy->name : '' }}</p>
                            <a href="{{ route('admin.student.edit', $enquiry->student) }}" class="text-sm font-semibold text-emerald-700 underline">Open student record</a>
                        </div>
                    @endif
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-gray-500">Submitted</h3>
                    <p class="text-sm text-gray-500">{{ $enquiry->created_at->format('F j, Y g:i A') }}</p>
                    @if($enquiry->entry_source === 'offline' && $enquiry->createdBy)
                        <p class="text-xs text-gray-400">Entered by: {{ $enquiry->createdBy->name }}</p>
                    @else
                        <p class="text-xs text-gray-400">IP: {{ $enquiry->ip_address ?? 'Unknown' }}</p>
                    @endif
                </div>
            </div>

            <div class="bg-white shadow rounded-2xl p-6 space-y-3">
                <h3 class="text-lg font-bold text-gray-900">Background Details</h3>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Nationality / Origin</p>
                    <p class="text-sm text-gray-700">
                        {{ $enquiry->nationality ?: 'Not provided' }}
                        @if($enquiry->state_of_origin)
                            / {{ $enquiry->state_of_origin }}
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Religion / Languages</p>
                    <p class="text-sm text-gray-700">
                        {{ $enquiry->religious_affiliation ?: 'Not provided' }}
                        @if($enquiry->native_language)
                            | Native: {{ $enquiry->native_language }}
                        @endif
                    </p>
                    @if($enquiry->other_languages)
                        <p class="text-sm text-gray-700">Other: {{ $enquiry->other_languages }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Passport Country / Number</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->passport_country_number ?: 'Not provided' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Previous School</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->previous_school ?: 'Not provided' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Home Address</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->home_address ?: 'Not provided' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">How They Heard About Us</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->how_heard_about_us ?: 'Not provided' }}</p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white shadow rounded-2xl p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-3">Parent Note</h3>
                <p class="text-sm text-gray-700 leading-relaxed">{{ $enquiry->message ?: 'No message provided.' }}</p>
            </div>

            <div class="grid gap-6 xl:grid-cols-2">
                <div class="bg-white shadow rounded-2xl p-6 space-y-3">
                    <h3 class="text-lg font-bold text-gray-900">Father Details</h3>
                    <p class="text-sm text-gray-700">{{ $enquiry->father_name ?: 'Not provided' }}</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->father_phone ?: 'No phone provided' }}</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->father_email ?: 'No email provided' }}</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->father_company_name ?: 'No company provided' }}</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->father_position_title ?: 'No position provided' }}</p>
                    @if($enquiry->father_office_phone || $enquiry->father_office_email)
                        <p class="text-sm text-gray-700">Office: {{ $enquiry->father_office_phone ?: 'No office phone' }} / {{ $enquiry->father_office_email ?: 'No office email' }}</p>
                    @endif
                    <p class="text-sm text-gray-700">{{ $enquiry->father_home_address ?: 'No home address provided' }}</p>
                </div>

                <div class="bg-white shadow rounded-2xl p-6 space-y-3">
                    <h3 class="text-lg font-bold text-gray-900">Mother Details</h3>
                    <p class="text-sm text-gray-700">{{ $enquiry->mother_name ?: 'Not provided' }}</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->mother_phone ?: 'No phone provided' }}</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->mother_email ?: 'No email provided' }}</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->mother_company_name ?: 'No company provided' }}</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->mother_position_title ?: 'No position provided' }}</p>
                    @if($enquiry->mother_office_phone || $enquiry->mother_office_email)
                        <p class="text-sm text-gray-700">Office: {{ $enquiry->mother_office_phone ?: 'No office phone' }} / {{ $enquiry->mother_office_email ?: 'No office email' }}</p>
                    @endif
                    <p class="text-sm text-gray-700">{{ $enquiry->mother_home_address ?: 'No home address provided' }}</p>
                </div>
            </div>

            <div class="bg-white shadow rounded-2xl p-6 space-y-4">
                <h3 class="text-lg font-bold text-gray-900">Family and School History</h3>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Lives With / Guardian</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->applicant_lives_with ?: 'Not provided' }}</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->legal_guardian_name ?: 'No legal guardian listed' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Hospital / Clinic</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->family_hospital_clinic ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Siblings</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->siblings_details ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Siblings Applying</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->has_siblings_applying ? 'Yes' : 'No' }}</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->siblings_applying_details ?: 'No additional details' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Current School</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->current_school_name ?: 'Not provided' }}</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->current_school_class ?: '' }}</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->current_school_phone ?: '' }}</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->current_school_address ?: '' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Previous Schools / Activities</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->previous_schools ?: 'Not provided' }}</p>
                        <p class="mt-2 text-sm text-gray-700">{{ $enquiry->extracurricular_activities ?: 'No extracurricular activities listed' }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white shadow rounded-2xl p-6 space-y-4">
                <h3 class="text-lg font-bold text-gray-900">Health, Conduct, and Admissions Notes</h3>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Learning / Physical Limitation</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->learning_physical_limitation ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Peculiar Illness</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->peculiar_illness ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Diagnostic Information</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->diagnostic_information ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Suspension / Dismissal History</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->has_been_suspended_or_dismissed ? 'Yes' : 'No' }}</p>
                        <p class="text-sm text-gray-700">{{ $enquiry->suspension_details ?: 'No details supplied' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Previous CIS Link</p>
                        <p class="text-sm text-gray-700">Applied before: {{ $enquiry->previously_applied_to_cis ? 'Yes' : 'No' }} {{ $enquiry->previously_applied_year ? '(' . $enquiry->previously_applied_year . ')' : '' }}</p>
                        <p class="text-sm text-gray-700">Attended before: {{ $enquiry->previously_attended_cis ? 'Yes' : 'No' }} {{ $enquiry->previously_attended_year ? '(' . $enquiry->previously_attended_year . ')' : '' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Other Admissions Info</p>
                        <p class="text-sm text-gray-700">Heard about CIS through: {{ $enquiry->heard_about_cis_through ?: ($enquiry->how_heard_about_us ?: 'Not provided') }}</p>
                        <p class="text-sm text-gray-700">Applying elsewhere: {{ $enquiry->applying_to_other_schools ? 'Yes' : 'No' }} {{ $enquiry->other_school_name ? '(' . $enquiry->other_school_name . ')' : '' }}</p>
                        <p class="text-sm text-gray-700">Transfer state / town: {{ $enquiry->transfer_state_town ?: 'Not provided' }}</p>
                    </div>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">About the Child</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->child_personality_notes ?: 'Not provided' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Undertaking Accepted</p>
                    <p class="text-sm text-gray-700">{{ $enquiry->undertaking_accepted ? 'Yes' : 'No' }}</p>
                </div>
            </div>

            <div class="bg-white shadow rounded-2xl p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Admin Actions</h3>
                @if($enquiry->inquiry_type === \App\Models\AdmissionEnquiry::TYPE_APPLICATION && !$enquiry->student_id)
                    <form action="{{ route('admin.enquiries.applicant-access', $enquiry) }}" method="POST" class="mb-5 space-y-3 rounded-xl border border-indigo-200 bg-indigo-50 p-4">
                        @csrf
                        <h4 class="font-bold text-indigo-950">Entrance exam access</h4>
                        @if($enquiry->applicantUser)
                            <p class="text-sm text-indigo-900">Login ID: <strong>{{ $enquiry->applicantUser->registration_number }}</strong>. Access issued {{ $enquiry->applicant_access_issued_at?->format('d M Y, h:i A') }}.</p>
                        @endif
                        <label class="block text-sm font-semibold text-indigo-950">Active exam</label>
                        <select required name="entrance_exam_id" class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2">
                            <option value="">Choose exam</option>
                            @foreach($entranceExams as $exam)
                                <option value="{{ $exam->id }}" @selected(old('entrance_exam_id', $enquiry->entrance_exam_id) == $exam->id)>{{ $exam->title }} ({{ $exam->questions_count }} questions)</option>
                            @endforeach
                        </select>
                        @error('entrance_exam_id')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        <label class="block text-sm font-semibold text-indigo-950">Scheduled start (leave empty for immediate access)</label>
                        <input type="datetime-local" name="entrance_exam_scheduled_at" value="{{ old('entrance_exam_scheduled_at', $enquiry->entrance_exam_scheduled_at?->format('Y-m-d\\TH:i')) }}" class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2">
                        @error('entrance_exam_scheduled_at')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        <label class="block text-sm font-semibold text-indigo-950">{{ $enquiry->applicantUser ? 'Set / reset password' : 'Initial password' }}</label>
                        <input type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2" placeholder="At least 8 characters">
                        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2" placeholder="Confirm password">
                        @error('password')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white">{{ $enquiry->applicantUser ? 'Update exam access' : 'Issue applicant access' }}</button>
                    </form>
                @endif
                @if($enquiry->inquiry_type === \App\Models\AdmissionEnquiry::TYPE_APPLICATION && !$enquiry->student_id)
                    @if($enquiry->status === \App\Models\AdmissionEnquiry::STATUS_APPROVED)
                        <form action="{{ route('admin.enquiries.enroll', $enquiry) }}" method="POST" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                            @csrf
                            <p class="text-sm text-emerald-900">Create a student record using this application’s name, date of birth, gender, parent phone, and selected class.</p>
                            <label for="enrollment_class_id" class="mt-3 block text-sm font-semibold text-emerald-900">Confirm class</label>
                            <select id="enrollment_class_id" name="class_id" required class="mt-1 w-full rounded-lg border border-emerald-200 bg-white px-3 py-2 text-sm text-gray-800">
                                <option value="">Choose the student’s class</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}" @selected($class->name === $enquiry->class_level || $class->display_name === $enquiry->class_level)>{{ $class->display_name }}</option>
                                @endforeach
                            </select>
                            @error('class_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            <label for="enrollment_password" class="mt-3 block text-sm font-semibold text-emerald-900">Initial student password</label>
                            <input id="enrollment_password" type="password" name="password" required minlength="6" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-emerald-200 bg-white px-3 py-2 text-sm text-gray-800" placeholder="At least 6 characters">
                            <label for="enrollment_password_confirmation" class="mt-3 block text-sm font-semibold text-emerald-900">Confirm password</label>
                            <input id="enrollment_password_confirmation" type="password" name="password_confirmation" required minlength="6" autocomplete="new-password" class="mt-1 w-full rounded-lg border border-emerald-200 bg-white px-3 py-2 text-sm text-gray-800">
                            @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            <p class="mt-1 text-xs text-emerald-800">A registration number will be generated. You can open the student record afterward to complete any remaining details.</p>
                            <button type="submit" class="mt-3 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700" onclick="return confirm('Enroll this approved applicant as a student?')">Enroll as student</button>
                        </form>
                    @else
                        <p class="mb-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">Approve this application to enable student enrollment.</p>
                    @endif
                @endif
                <form action="{{ route('admin.enquiries.update', $enquiry) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="status" class="block text-sm font-semibold text-gray-700 mb-1">Status</label>
                        <select name="status" id="status" required class="w-full border border-gray-200 rounded-xl px-3 py-2">
                            @foreach($statuses as $status)
                                <option value="{{ $status }}" {{ $enquiry->status === $status ? 'selected' : '' }}>
                                    {{ ucfirst(str_replace('_', ' ', $status)) }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="admin_notes" class="block text-sm font-semibold text-gray-700 mb-1">Admin Notes</label>
                        <textarea name="admin_notes" id="admin_notes" rows="6"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">{{ old('admin_notes', $enquiry->admin_notes) }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">If you mark this record as contacted and an email address exists, the system will send an acknowledgement email.</p>
                        @error('admin_notes')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-xl font-semibold">
                        Save update
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
