<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolVisitRequest extends Model
{
    protected $fillable = [
        'parent_name',
        'phone',
        'email',
        'student_name',
        'class_level',
        'preferred_date',
        'preferred_time',
        'message',
        'status',
        'confirmed_date',
        'confirmed_time',
        'admin_notes',
        'ip_address',
    ];

    protected $casts = [
        'preferred_date' => 'date',
        'confirmed_date' => 'date',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_ALTERNATIVE_SUGGESTED = 'alternative_suggested';

    public const TIME_SLOTS = [
        '09:00' => '9:00 am',
        '11:00' => '11:00 am',
        '13:00' => '1:00 pm',
        '15:00' => '3:00 pm',
    ];
}