<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrawingHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'prize_category_id',
        'action',
        'data',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event:: class);
    }

    public function prizeCategory(): BelongsTo
    {
        return $this->belongsTo(PrizeCategory::class);
    }
}