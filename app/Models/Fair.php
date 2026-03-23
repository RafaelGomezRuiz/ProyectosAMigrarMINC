<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fair extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'starts_on',
        'ends_on',
        'is_active',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'is_active' => 'boolean',
    ];

    public function pavilions(): HasMany
    {
        return $this->hasMany(Pavilion::class);
    }

    public function stands(): HasMany
    {
        return $this->hasMany(Stand::class);
    }

    public function scanPoints(): HasMany
    {
        return $this->hasMany(ScanPoint::class);
    }

    public function mapZones(): HasMany
    {
        return $this->hasMany(MapZone::class);
    }

    public function mapEvents(): HasMany
    {
        return $this->hasMany(MapEvent::class);
    }
}
