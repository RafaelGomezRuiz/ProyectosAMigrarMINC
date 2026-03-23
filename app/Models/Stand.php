<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stand extends Model
{
    use HasFactory;

    protected $fillable = [
        'fair_id',
        'pavilion_id',
        'name',
        'code',
        'type',
        'description',
        'latitude',
        'longitude',
    ];

    protected $casts = [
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

    public function scanPoints(): HasMany
    {
        return $this->hasMany(ScanPoint::class);
    }
}
