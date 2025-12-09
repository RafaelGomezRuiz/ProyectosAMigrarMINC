<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StrategicObjective extends Model
{
    use HasFactory;

    protected $fillable = ['strategic_axis_id', 'name'];

    /**
     * Relación: Un Objetivo pertenece a un Eje Estratégico.
     */
    public function strategicAxis()
    {
        return $this->belongsTo(StrategicAxis::class);
    }

    /**
     * Relación: Un Objetivo tiene muchos POAs (generalmente uno por año).
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'strategic_objective_id');
    }


}
