@extends('layouts.app')

@section('title', 'Bulk SMS')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div>
        <h1 class="text-3xl font-black text-gray-900">Bulk SMS to Parents</h1>
        <p class="mt-1 text-sm text-gray-600">All valid, unique parent and guardian numbers are selected by default. Review the list before sending.</p>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <form id="bulk-sms-form" method="POST" action="{{ route('admin.bulk-sms.store') }}" class="space-y-5 rounded-2xl bg-white p-6 shadow">
        @csrf
        <div>
            <label for="message" class="mb-2 block text-sm font-bold text-gray-800">Message</label>
            <textarea id="message" name="message" rows="4" maxlength="1000" required class="w-full rounded-xl border border-gray-300 p-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200" placeholder="Merry Christmas! Wishing your family joy and peace this festive season. — Cambridge International School">{{ old('message') }}</textarea>
            <p class="mt-1 text-xs text-gray-500">Maximum 1,000 characters. Longer messages may use multiple SMS segments.</p>
        </div>

        <div class="rounded-xl border border-gray-200">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3">
                <div><strong id="recipient-count">{{ $recipients->count() }}</strong> valid unique numbers selected</div>
                <div class="flex gap-3 text-sm">
                    <button type="button" id="select-all" class="font-semibold text-blue-700 hover:underline">Select all</button>
                    <button type="button" id="select-none" class="font-semibold text-gray-600 hover:underline">Clear all</button>
                </div>
            </div>
            @if($recipients->isEmpty())
                <p class="p-5 text-sm text-gray-600">No valid Nigerian parent or guardian phone numbers were found.</p>
            @else
                <div class="max-h-72 divide-y divide-gray-100 overflow-y-auto">
                    @foreach($recipients as $recipient)
                        <label class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-gray-50">
                            <input type="checkbox" name="recipients[]" value="{{ $recipient['phone'] }}" checked class="recipient-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="font-mono text-sm text-gray-800">{{ $recipient['phone'] }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="max-w-xl text-xs text-gray-500">Review the message and selected numbers. Keep this page open while the campaign is processed.</p>
            <button id="queue-sms-button" type="submit" @disabled($recipients->isEmpty()) class="rounded-xl bg-blue-700 px-5 py-3 font-bold text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">Queue SMS campaign</button>
        </div>
    </form>

    <section class="rounded-2xl bg-white p-6 shadow">
        <h2 class="text-lg font-bold text-gray-900">Recent campaigns</h2>
        @forelse($campaigns as $campaign)
            <div class="mt-4 border-t border-gray-100 pt-4">
                <p class="whitespace-pre-line text-sm text-gray-800">{{ $campaign->message }}</p>
                <p class="mt-2 text-xs text-gray-500">{{ $campaign->created_at->format('M j, Y g:i A') }} · {{ $campaign->total_recipients }} recipients · {{ $campaign->sent_count }} accepted · {{ $campaign->failed_count }} failed · {{ $campaign->queued_count }} queued</p>
                @if($campaign->latest_failure)
                    <p class="mt-1 text-xs text-rose-700">Latest failure: {{ $campaign->latest_failure }}</p>
                @endif
                @if($campaign->failed_count > 0)
                    <form method="POST" action="{{ route('admin.bulk-sms.retry-failed', $campaign) }}" class="mt-2" onsubmit="return confirm('Retry the {{ $campaign->failed_count }} failed SMS messages? Check Robase first for any delivery that may have succeeded.')">
                        @csrf
                        <button type="submit" class="rounded-lg border border-amber-300 px-3 py-2 text-xs font-bold text-amber-800 hover:bg-amber-50">Retry up to 10 failed messages</button>
                    </form>
                @endif
                @if($campaign->queued_count > 0)
                    <form method="POST" action="{{ route('admin.bulk-sms.continue', $campaign) }}" class="mt-2" onsubmit="return confirm('Process the next 10 queued messages?')">
                        @csrf
                        <button type="submit" class="rounded-lg border border-blue-300 px-3 py-2 text-xs font-bold text-blue-800 hover:bg-blue-50">Continue with next 10</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="mt-3 text-sm text-gray-500">No campaigns have been sent yet.</p>
        @endforelse
    </section>
</div>
<script>
    const boxes = [...document.querySelectorAll('.recipient-checkbox')];
    const count = document.getElementById('recipient-count');
    const updateCount = () => { if (count) count.textContent = boxes.filter(box => box.checked).length; };
    document.getElementById('select-all')?.addEventListener('click', () => { boxes.forEach(box => box.checked = true); updateCount(); });
    document.getElementById('select-none')?.addEventListener('click', () => { boxes.forEach(box => box.checked = false); updateCount(); });
    boxes.forEach(box => box.addEventListener('change', updateCount));
    document.getElementById('bulk-sms-form')?.addEventListener('submit', (event) => {
        const selectedCount = boxes.filter(box => box.checked).length;
        const message = document.getElementById('message').value.trim();
        if (selectedCount < 1) {
            event.preventDefault();
            window.alert('Select at least one parent or guardian number.');
            return;
        }
        if (!message) {
            event.preventDefault();
            const messageField = document.getElementById('message');
            messageField.setCustomValidity('Please enter the message you want to send.');
            messageField.reportValidity();
            messageField.setCustomValidity('');
            return;
        }

        if (!window.confirm(`Send this message to ${selectedCount} selected numbers?\n\n${message}`)) {
            event.preventDefault();
            return;
        }

        const button = document.getElementById('queue-sms-button');
        button.disabled = true;
        button.textContent = 'Sending campaign…';
    });
</script>
@endsection
