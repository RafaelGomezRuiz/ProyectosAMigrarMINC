<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BonusScan extends Model
{
    public const RESULT_ACCEPTED = 'ACCEPTED';
    public const RESULT_REJECTED = 'REJECTED';
    public const RESULT_DUPLICATE = 'DUPLICATE';
    public const RESULT_COOLDOWN = 'COOLDOWN';
    public const RESULT_INACTIVE_POINT = 'INACTIVE_POINT';

    protected $fillable = [
        'user_id',
        'scan_point_id',
        'result',
        'reason',
        'device_hash',
        'ip',
        'scanned_at',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scanPoint(): BelongsTo
    {
        return $this->belongsTo(ScanPoint::class);
    }
}
