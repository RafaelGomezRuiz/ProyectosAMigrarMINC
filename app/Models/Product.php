<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'poa_department_id',        // ✅ ahora depende de poa_department
        'strategic_objective_id',
        'name',
        'description',
        'impact_description',
        'unit',
        'unit_description',
        'target_value',
        'budget_allocated',
    ];

    protected $casts = [
        'target_value'     => 'decimal:2',
        'budget_allocated' => 'decimal:2',
    ];

    public function poaDepartment()
    {
        return $this->belongsTo(POADepartment::class, 'poa_department_id');
    }

    // acceso cómodo: POA del producto
    public function poa()
    {
        return $this->hasOneThrough(
            POA::class,
            POADepartment::class,
            'id',      // PK en poa_department
            'id',      // PK en poas
            'poa_department_id', // FK en products
            'poa_id'   // FK en poa_department
        );
    }
    public function getAccumulatedPhysicalAdvanceAttribute(): float
    {
        $activities = $this->activities;
        if ($activities->isEmpty()) return 0;

        $totalAdvance = $activities->sum('accumulated_physical_advance');
        return round($totalAdvance / $activities->count(), 2);
    }

    // acceso cómodo: department del producto
    public function department()
    {
        return $this->hasOneThrough(
            Department::class,
            POADepartment::class,
            'id', // PK en poa_department
            'id', // PK en departments
            'poa_department_id', // FK en products
            'department_id' // FK en poa_department
        );
    }

    public function strategicObjective()
    {
        return $this->belongsTo(StrategicObjective::class, 'strategic_objective_id');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class, 'product_id');
    }
}
