<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'logo_path',
        'event_date',
        'venue',
        'status',
    ];

    protected $casts = [
        'event_date' => 'date',
    ];

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function prizeCategories(): HasMany
    {
        return $this->hasMany(PrizeCategory::class)->orderBy('sort_order');
    }

    public function winners(): HasMany
    {
        return $this->hasMany(Winner:: class);
    }

    public function drawingHistories(): HasMany
    {
        return $this->hasMany(DrawingHistory:: class);
    }
}