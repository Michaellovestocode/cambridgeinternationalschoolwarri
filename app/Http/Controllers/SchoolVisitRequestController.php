<?php

namespace App\Http\Controllers;

use App\Mail\SchoolVisitRequestSubmitted;
use App\Models\SchoolVisitRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class SchoolVisitRequestController extends Controller
{
    public function create()
    {
        return view('school-visits.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'student_name' => ['nullable', 'string', 'max:150'],
            'class_level' => ['nullable', 'string', 'max:100'],
            'preferred_date' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                function ($attribute, $value, $fail) {
                    $date = Carbon::createFromFormat('!Y-m-d', $value, 'Africa/Lagos');
                    if ($date->lt(Carbon::today('Africa/Lagos'))) {
                        $fail('Choose today or a future date.');
                    } elseif ($date->isWeekend()) {
                        $fail('School visits can be requested for weekdays only.');
                    }
                },
            ],
            'preferred_time' => ['required', Rule::in(array_keys(SchoolVisitRequest::TIME_SLOTS))],
            'message' => ['nullable', 'string', 'max:1500'],
            'website' => ['nullable', 'string', 'max:0'],
        ]);

        $visit = SchoolVisitRequest::create([
            'parent_name' => $validated['parent_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'student_name' => $validated['student_name'] ?? null,
            'class_level' => $validated['class_level'] ?? null,
            'preferred_date' => $validated['preferred_date'],
            'preferred_time' => $validated['preferred_time'],
            'message' => $validated['message'] ?? null,
            'status' => SchoolVisitRequest::STATUS_PENDING,
            'ip_address' => $request->ip(),
        ]);

        try {
            Mail::to(config('admissions.email_to'))->send(new SchoolVisitRequestSubmitted($visit));
        } catch (\Throwable $exception) {
            Log::warning('School visit request email notification failed.', [
                'visit_request_id' => $visit->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('school-visits.create')
            ->with('school_visit_success', 'Thank you. Your visit request has been sent; the school will contact you to confirm the time.');
    }
}
