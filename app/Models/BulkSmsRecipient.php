<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkSmsRecipient extends Model
{
    protected $fillable = ['campaign_id', 'phone_number', 'status', 'error'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(BulkSmsCampaign::class, 'campaign_id');
    }
}
