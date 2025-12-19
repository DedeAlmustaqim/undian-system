<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Winner extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'participant_id',
        'prize_category_id',
        'position',
        'won_at',
        'is_claimed',
        'claimed_at',
        'notes',
    ];

    protected $casts = [
        'won_at' => 'datetime',
        'claimed_at' => 'datetime',
        'is_claimed' => 'boolean',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event:: class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function prizeCategory(): BelongsTo
    {
        return $this->belongsTo(PrizeCategory::class);
    }
}