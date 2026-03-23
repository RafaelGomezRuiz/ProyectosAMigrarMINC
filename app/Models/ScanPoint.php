<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScanPoint extends Model
{
    public const TYPE_BONUS = 'BONUS';
    public const TYPE_ENTRY = 'ENTRY';
    public const TYPE_EVENT = 'EVENT';
    public const TYPE_INFO = 'INFO';

    protected $fillable = [
        'fair_id',
        'pavilion_id',
        'stand_id',
        'code',
        'name',
        'type',
        'is_active',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function fair(): BelongsTo
    {
        return $this->belongsTo(Fair::class);
    }

    public function pavilion(): BelongsTo
    {
        return $this->belongsTo(Pavilion::class);
    }

    public function stand(): BelongsTo
    {
        return $this->belongsTo(Stand::class);
    }

    public function bonusScans(): HasMany
    {
        return $this->hasMany(BonusScan::class);
    }
}
