<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $table = 'tasks';

    protected $fillable = [
        'activity_id',
        'name',
        'area_responsable',
        'involucrados',
        'type', // internal/external, both
        'start_date',
        'end_date',
        'requires_budget',
        'budget_amount',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'requires_budget' => 'boolean',
        'budget_amount' => 'decimal:2',
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    public function progresses()
    {
        return $this->hasMany(Progress::class);
    }

// Accesor ejemplo: avance físico acumulado (suma de progresses aprobados)
    public function getAccumulatedPhysicalAdvanceAttribute(): float
    {
        return $this->progresses()->where('status', 'approved')->sum('physical_advance');
    }

// Accesor: % cumplimiento total (contra meta de la tarea, si agregas un campo 'target_value' en Task)
    public function getOverallComplianceAttribute(): float
    {
        $totalTarget = $this->budget_amount ?? 0; // O usa un campo nuevo si lo agregas
        $accumulated = $this->accumulated_physical_advance;
        return $totalTarget > 0 ? round(($accumulated / $totalTarget) * 100, 2) : 0;
    }
}
