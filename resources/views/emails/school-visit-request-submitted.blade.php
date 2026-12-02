<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>School visit request</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #243247;">
    <h2>New school visit request</h2>
    <p>A parent has requested a visit. This is a request, not a confirmed appointment.</p>
    <p><strong>Parent / Guardian:</strong> {{ $visit->parent_name }}</p>
    <p><strong>Phone:</strong> {{ $visit->phone }}</p>
    <p><strong>Email:</strong> {{ $visit->email ?: 'Not provided' }}</p>
    <p><strong>Student:</strong> {{ $visit->student_name ?: 'Not provided' }}</p>
    <p><strong>Class of interest:</strong> {{ $visit->class_level ?: 'Not provided' }}</p>
    <p><strong>Preferred date:</strong> {{ $visit->preferred_date->format('l, j F Y') }}</p>
    <p><strong>Preferred time:</strong> {{ \App\Models\SchoolVisitRequest::TIME_SLOTS[$visit->preferred_time] ?? $visit->preferred_time }}</p>
    @if($visit->message)
        <p><strong>Message:</strong><br>{{ $visit->message }}</p>
    @endif
    <p><a href="{{ route('admin.school-visits.index') }}">Review visit requests</a></p>
</body>
</html>