<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class PrizeCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'prize_image',
        'winner_count',
        'prize_value',
        'sort_order',
        'is_active',
        'is_completed',
        'color_theme',
    ];

    protected $casts = [
        'winner_count' => 'integer',
        'prize_value' => 'decimal: 2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'is_completed' => 'boolean',
    ];

    /**
     * Relationship ke Event
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Relationship ke Winners
     */
    public function winners(): HasMany
    {
        return $this->hasMany(Winner::class)->orderBy('position');
    }

    /**
     * Get eligible participants
     */
    public function getEligibleParticipants(): Collection
    {
        $winnerIds = $this->winners()->pluck('participant_id')->toArray();
        
        return $this->event->participants()
            ->where('is_eligible', true)
            ->whereNotIn('id', $winnerIds)
            ->get();
    }

    /**
     * Accessor:  remaining winner count
     */
    public function getRemainingWinnerCountAttribute(): int
    {
        return max(0, $this->winner_count - $this->winners()->count());
    }

    /**
     * Accessor: eligible count
     */
    public function getEligibleCountAttribute(): int
    {
        $winnerIds = $this->winners()->pluck('participant_id')->toArray();
        
        return $this->event->participants()
            ->where('is_eligible', true)
            ->whereNotIn('id', $winnerIds)
            ->count();
    }
}