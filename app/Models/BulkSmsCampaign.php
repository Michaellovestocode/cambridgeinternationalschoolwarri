<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BulkSmsCampaign extends Model
{
    protected $fillable = ['created_by', 'message', 'total_recipients'];

    public function recipients(): HasMany
    {
        return $this->hasMany(BulkSmsRecipient::class, 'campaign_id');
    }
}
