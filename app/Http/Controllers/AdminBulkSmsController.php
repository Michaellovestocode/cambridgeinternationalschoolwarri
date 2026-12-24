<?php

namespace App\Http\Controllers;

use App\Jobs\SendBulkSmsRecipient;
use App\Models\BulkSmsCampaign;
use App\Models\BulkSmsRecipient;
use App\Models\User;
use App\Services\RobaseSmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminBulkSmsController extends Controller
{
    public function index(RobaseSmsService $sms)
    {
        $recipients = $this->eligibleRecipients($sms);
        $campaigns = BulkSmsCampaign::withCount([
            'recipients as sent_count' => fn ($q) => $q->where('status', 'sent'),
            'recipients as failed_count' => fn ($q) => $q->where('status', 'failed'),
            'recipients as queued_count' => fn ($q) => $q->where('status', 'queued'),
        ])->latest()->limit(10)->get();

        return view('admin.bulk-sms.index', compact('recipients', 'campaigns'));
    }

    public function store(Request $request, RobaseSmsService $sms)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'recipients' => ['required', 'array', 'min:1'],
            'recipients.*' => ['required', 'string', 'max:20'],
        ]);

        if (! config('services.robase.api_key')) {
            throw ValidationException::withMessages(['message' => 'Robase SMS is not configured on this website.']);
        }

        $eligible = $this->eligibleRecipients($sms);
        $selected = collect($validated['recipients'])->unique()->values();
        $allowed = $eligible->pluck('phone')->flip();
        if ($selected->contains(fn ($phone) => ! $allowed->has($phone))) {
            throw ValidationException::withMessages(['recipients' => 'The recipient list changed. Reload the page and review it again.']);
        }

        $campaign = DB::transaction(function () use ($validated, $selected) {
            $campaign = BulkSmsCampaign::create([
                'created_by' => Auth::id(),
                'message' => trim($validated['message']),
                'total_recipients' => $selected->count(),
            ]);
            foreach ($selected as $phone) {
                $campaign->recipients()->create(['phone_number' => $phone]);
            }
            return $campaign;
        });

        foreach ($campaign->recipients as $recipient) {
            SendBulkSmsRecipient::dispatch($recipient->id);
        }

        return redirect()->route('admin.bulk-sms.index')->with('success',
            'Campaign queued for '.$campaign->total_recipients.' unique parent/guardian numbers. Check the campaign list for delivery results.');
    }

    public function retryFailed(BulkSmsCampaign $campaign)
    {
        $failed = $campaign->recipients()->where('status', 'failed')->get();
        foreach ($failed as $recipient) {
            $recipient->update(['status' => 'queued', 'error' => null]);
            SendBulkSmsRecipient::dispatch($recipient->id);
        }

        return redirect()->route('admin.bulk-sms.index')->with('success',
            $failed->count().' failed SMS '.\Illuminate\Support\Str::plural('message', $failed->count()).' queued for retry. Verify ambiguous deliveries with Robase before retrying.');
    }

    private function eligibleRecipients(RobaseSmsService $sms)
    {
        $numbers = [];
        User::where('role', 'parent')->get(['parent_phone_number', 'whatsapp_number'])->each(function (User $parent) use (&$numbers, $sms) {
            foreach ([$parent->parent_phone_number, $parent->whatsapp_number] as $raw) {
                $phone = filled($raw) ? $sms->normalizeNigerianPhone((string) $raw) : null;
                if ($phone) $numbers[$phone] = $phone;
            }
        });

        User::where('role', 'student')->with('parents:id,parent_phone_number,whatsapp_number')->get()->each(function (User $student) use (&$numbers, $sms) {
            $rawNumbers = [$student->parent_phone_number, $student->whatsapp_number];
            foreach ($student->parents as $parent) {
                $rawNumbers[] = $parent->parent_phone_number ?: $parent->whatsapp_number;
            }
            foreach ($rawNumbers as $raw) {
                $phone = filled($raw) ? $sms->normalizeNigerianPhone((string) $raw) : null;
                if ($phone) $numbers[$phone] = $phone;
            }
        });

        return collect($numbers)->map(fn ($phone) => ['phone' => $phone]);
    }
}
