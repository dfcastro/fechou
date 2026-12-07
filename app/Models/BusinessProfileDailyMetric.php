<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessProfileDailyMetric extends Model
{
    protected $fillable = [
        'business_id',
        'date',
        'profile_views',
        'whatsapp_clicks',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'profile_views' => 'integer',
            'whatsapp_clicks' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
