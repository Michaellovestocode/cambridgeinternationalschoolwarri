<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Term extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'name',
        'term_number',
        'start_date',
        'end_date',
        'next_term_begins',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'next_term_begins' => 'date',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function session()
    {
        return $this->belongsTo(Session::class);
    }

    public function scores()
    {
        return $this->hasMany(Score::class);
    }

    public function reportCards()
    {
        return $this->hasMany(ReportCard::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Methods
    public static function getActive()
    {
        $query = self::where('is_active', true);
        $activeSession = Session::getActive();

        if ($activeSession) {
            $query->where('session_id', $activeSession->id);
        }

        return $query->first();
    }

    public function activate()
    {
        DB::transaction(function () {
            Session::where('id', '!=', $this->session_id)->update(['is_active' => false]);
            Session::whereKey($this->session_id)->update(['is_active' => true]);
            self::where('id', '!=', $this->id)->update(['is_active' => false]);
            $this->update(['is_active' => true]);
        });
    }

    public function getFullNameAttribute()
    {
        return $this->session->name . ' - ' . $this->name;
    }
}
