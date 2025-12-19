<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'coupon_code',
        'phone',
        'email',
        'company',
        'is_eligible',
        'metadata',
    ];

    protected $casts = [
        'is_eligible' => 'boolean',
        'metadata' => 'array',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event:: class);
    }

    public function wins(): HasMany
    {
        return $this->hasMany(Winner::class);
    }

    public function hasWonInCategory(int $categoryId): bool
    {
        return $this->wins()->where('prize_category_id', $categoryId)->exists();
    }

    public function hasWonAnyPrize(): bool
    {
        return $this->wins()->exists();
    }
}