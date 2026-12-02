<?php

namespace App\Http\Controllers;

use App\Mail\SchoolVisitRequestStatusUpdated;
use App\Models\SchoolVisitRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class AdminSchoolVisitRequestController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin');
    }

    public function index()
    {
        $visits = SchoolVisitRequest::query()
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('preferred_date')
            ->paginate(15);

        return view('admin.school-visits.index', [
            'visits' => $visits,
            'pendingCount' => SchoolVisitRequest::where('status', SchoolVisitRequest::STATUS_PENDING)->count(),
            'confirmedCount' => SchoolVisitRequest::where('status', SchoolVisitRequest::STATUS_CONFIRMED)->count(),
            'alternativeCount' => SchoolVisitRequest::where('status', SchoolVisitRequest::STATUS_ALTERNATIVE_SUGGESTED)->count(),
        ]);
    }

    public function update(Request $request, SchoolVisitRequest $schoolVisitRequest)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                SchoolVisitRequest::STATUS_PENDING,
                SchoolVisitRequest::STATUS_CONFIRMED,
                SchoolVisitRequest::STATUS_ALTERNATIVE_SUGGESTED,
            ])],
            'confirmed_date' => [
                'bail',
                'nullable',
                'required_if:status,confirmed,alternative_suggested',
                'date_format:Y-m-d',
                function ($attribute, $value, $fail) {
                    if (! $value) {
                        return;
                    }
                    $date = Carbon::createFromFormat('!Y-m-d', $value, 'Africa/Lagos');
                    if ($date->lt(Carbon::today('Africa/Lagos'))) {
                        $fail('Choose today or a future date.');
                    } elseif ($date->isWeekend()) {
                        $fail('School visits can be scheduled for weekdays only.');
                    }
                },
            ],
            'confirmed_time' => [
                'nullable',
                'required_if:status,confirmed,alternative_suggested',
                Rule::in(array_keys(SchoolVisitRequest::TIME_SLOTS)),
            ],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $schoolVisitRequest->status = $validated['status'];
        $schoolVisitRequest->confirmed_date = $validated['status'] === SchoolVisitRequest::STATUS_PENDING
            ? null
            : ($validated['confirmed_date'] ?? null);
        $schoolVisitRequest->confirmed_time = $validated['status'] === SchoolVisitRequest::STATUS_PENDING
            ? null
            : ($validated['confirmed_time'] ?? null);
        $schoolVisitRequest->admin_notes = $validated['admin_notes'] ?? null;
        $schoolVisitRequest->save();

        if ($schoolVisitRequest->email && $schoolVisitRequest->status !== SchoolVisitRequest::STATUS_PENDING) {
            try {
                Mail::to($schoolVisitRequest->email)->send(new SchoolVisitRequestStatusUpdated($schoolVisitRequest));
            } catch (\Throwable $exception) {
                Log::warning('School visit status email failed.', [
                    'visit_request_id' => $schoolVisitRequest->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return redirect()
            ->route('admin.school-visits.index')
            ->with('success', 'Visit request updated.');
    }
}