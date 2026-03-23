<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'fair_id',
        'pavilion_id',
        'stand_id',
        'title',
        'type',
        'slot_id',
        'place_label',
        'description',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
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
