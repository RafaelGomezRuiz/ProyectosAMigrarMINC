<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    /**
     * Tabla asociada.
     */
    protected $table = 'products';

    /**
     * Campos asignables en masa.
     */
    protected $fillable = [
        'poa_id',
        'strategic_objective_id',
        'department_id',
        'name',
        'description',            // 👈 Nuevo
        'impact_description',     // 👈 Nuevo
        'unit',
        'target_value',
        'budget_allocated',
    ];

    /**
     * Casts de tipos para valores numéricos.
     */
    protected $casts = [
        'target_value'      => 'decimal:2',
        'budget_allocated'  => 'decimal:2',
    ];

    /**
     * Un Producto pertenece a un POA.
     */
    public function poa()
    {
        return $this->belongsTo(POA::class, 'poa_id');
    }

    /**
     * Un Producto pertenece a un Objetivo Estratégico.
     */
    public function strategicObjective()
    {
        return $this->belongsTo(StrategicObjective::class, 'strategic_objective_id');
    }

    /**
     * Acceso al Eje Estratégico (vía objetivo).
     */
    public function strategicAxis()
    {
        return $this->strategicObjective?->strategicAxis;
    }

    /**
     * Unidad ejecutora principal del Producto.
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Un Producto tiene muchas Actividades.
     */
    public function activities()
    {
        return $this->hasMany(Activity::class, 'product_id');
    }
}
