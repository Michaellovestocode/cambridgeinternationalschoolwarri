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
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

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
        $campaigns->each(fn (BulkSmsCampaign $campaign) => $campaign->setAttribute(
            'latest_failure',
            $campaign->recipients()->where('status', 'failed')->latest('id')->value('error')
        ));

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

        $processed = $this->dispatchQueuedBatch($campaign);

        return redirect()->route('admin.bulk-sms.index')->with('success',
            'Campaign started for '.$campaign->total_recipients.' unique numbers. The first '.$processed.' were processed; use Continue on the campaign to send the next batch.');
    }

    public function retryFailed(BulkSmsCampaign $campaign)
    {
        $failed = $campaign->recipients()->where('status', 'failed')->limit(10)->get();
        foreach ($failed as $recipient) {
            $recipient->update(['status' => 'queued', 'error' => null]);
        }
        $this->dispatchRecipients($failed);

        return redirect()->route('admin.bulk-sms.index')->with('success',
            $failed->count().' failed SMS '.\Illuminate\Support\Str::plural('message', $failed->count()).' retried. Verify ambiguous deliveries with Robase before retrying.');
    }

    public function continueQueued(BulkSmsCampaign $campaign)
    {
        $processed = $this->dispatchQueuedBatch($campaign);
        return redirect()->route('admin.bulk-sms.index')->with('success',
            $processed.' more queued SMS '.\Illuminate\Support\Str::plural('message', $processed).' processed. Continue until the campaign shows no queued recipients.');
    }

    private function dispatchQueuedBatch(BulkSmsCampaign $campaign): int
    {
        $recipients = $campaign->recipients()->where('status', 'queued')->limit(10)->get();
        $this->dispatchRecipients($recipients);
        return $recipients->count();
    }

    private function dispatchRecipients($recipients): void
    {
        foreach ($recipients as $recipient) {
            try {
                SendBulkSmsRecipient::dispatch($recipient->id);
            } catch (Throwable $exception) {
                BulkSmsRecipient::whereKey($recipient->id)->where('status', 'queued')->update([
                    'status' => 'failed',
                    'error' => 'Robase send failed: '.mb_substr($exception->getMessage(), 0, 300),
                ]);
                Log::warning('Bulk SMS recipient dispatch failed; continuing campaign batch.', [
                    'campaign_id' => $recipient->campaign_id,
                    'recipient_id' => $recipient->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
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
