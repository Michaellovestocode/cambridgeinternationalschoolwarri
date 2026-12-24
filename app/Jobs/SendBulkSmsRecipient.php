<?php

namespace App\Jobs;

use App\Models\BulkSmsRecipient;
use App\Services\RobaseSmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendBulkSmsRecipient implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120];

    public function __construct(public int $recipientId) {}

    public function handle(RobaseSmsService $sms): void
    {
        $recipient = BulkSmsRecipient::with('campaign')->find($this->recipientId);
        if (! $recipient || $recipient->status === 'sent') {
            return;
        }

        $response = $sms->send($recipient->phone_number, $recipient->campaign->message);
        if (! $response->successful()) {
            throw new \RuntimeException('Robase returned HTTP '.$response->status());
        }

        $recipient->update(['status' => 'sent', 'error' => null]);
    }

    public function failed(Throwable $exception): void
    {
        BulkSmsRecipient::whereKey($this->recipientId)->update([
            'status' => 'failed',
            'error' => 'Delivery failed after retries: '.mb_substr($exception->getMessage(), 0, 300),
        ]);
        Log::error('Bulk SMS recipient failed after retries.', [
            'recipient_id' => $this->recipientId,
            'error' => $exception->getMessage(),
        ]);
    }
}
