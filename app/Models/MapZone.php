<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapZone extends Model
{
    use HasFactory;

    protected $fillable = [
        'fair_id',
        'pavilion_id',
        'stand_id',
        'name',
        'code',
        'type',
        'icon',
        'anchor',
        'tone',
        'description',
        'x_percent',
        'y_percent',
        'is_active',
    ];

    protected $casts = [
        'x_percent' => 'decimal:2',
        'y_percent' => 'decimal:2',
        'is_active' => 'boolean',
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
}
