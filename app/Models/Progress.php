<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Progress extends Model
{
    use HasFactory;

    protected $table = 'progresses';

    protected $fillable = [
        'task_id',                      // ← Nuevo: ligado a Task
        'reported_by_user_id',
        'period_type',                  // 'monthly', 'quarterly', etc.
        'period_value',                 // '2025-Q2', '2025-06'
        'physical_advance',             // % o valor
        'physical_target_this_period',  // meta este período
        'financial_spent',              // gasto ejecutado
        'financial_target_this_period',
        'status',                       // 'draft', 'submitted', 'approved', 'rejected'
        'approved_by_user_id',
        'approved_at',
        'rejection_reason',
        'comments',
    ];

    protected $casts = [
        'physical_advance'              => 'decimal:2',
        'physical_target_this_period'   => 'decimal:2',
        'financial_spent'               => 'decimal:2',
        'financial_target_this_period'  => 'decimal:2',
        'approved_at'                   => 'datetime',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function evidences()
    {
        return $this->hasMany(Evidence::class);
    }

    // Accesor: % cumplimiento
    public function getComplianceAttribute(): float
    {
        if ($this->physical_target_this_period <= 0) return 0;
        return round(($this->physical_advance / $this->physical_target_this_period) * 100, 2);
    }

    // ¿Aprobado?
    public function getIsApprovedAttribute(): bool
    {
        return $this->status === 'approved';
    }
}
