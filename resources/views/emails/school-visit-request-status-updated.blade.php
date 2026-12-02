<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>School visit update</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #243247;">
    <p>Dear {{ $visit->parent_name }},</p>
    @if($visit->status === \App\Models\SchoolVisitRequest::STATUS_CONFIRMED)
        <p>Your visit to Cambridge International School has been confirmed.</p>
        <p><strong>Date:</strong> {{ $visit->confirmed_date->format('l, j F Y') }}<br>
        <strong>Time:</strong> {{ \App\Models\SchoolVisitRequest::TIME_SLOTS[$visit->confirmed_time] ?? $visit->confirmed_time }}</p>
    @else
        <p>Thank you for requesting a visit to Cambridge International School. The preferred time is unavailable, so we would like to suggest:</p>
        <p><strong>Date:</strong> {{ $visit->confirmed_date->format('l, j F Y') }}<br>
        <strong>Time:</strong> {{ \App\Models\SchoolVisitRequest::TIME_SLOTS[$visit->confirmed_time] ?? $visit->confirmed_time }}</p>
        <p>Please call or reply to let us know if this time works for you.</p>
    @endif
    @if($visit->admin_notes)
        <p>{{ $visit->admin_notes }}</p>
    @endif
    <p>Cambridge International School<br>Warri, Delta State<br>+234 803 289 7744</p>
</body>
</html>