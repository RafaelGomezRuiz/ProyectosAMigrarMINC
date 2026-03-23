<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pavilion extends Model
{
    use HasFactory;

    protected $fillable = [
        'fair_id',
        'name',
        'code',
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

    public function stands(): HasMany
    {
        return $this->hasMany(Stand::class);
    }

    public function scanPoints(): HasMany
    {
        return $this->hasMany(ScanPoint::class);
    }
}
