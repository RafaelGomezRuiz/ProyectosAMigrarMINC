<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class POA extends Model
{
    use HasFactory;

    protected $table = 'poas';

    protected $fillable = [
        'year',
        'responsible_user_id',
        'status',
    ];

    /**
     * Relación: Un POA es responsabilidad de un Usuario (nivel global del POA).
     */
    public function responsibleUser()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    /**
     * Relación: Un POA tiene muchos productos.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'poa_id');
    }

    /**
     * Relación: Un POA tiene muchos Objetivos Estratégicos a través de los productos.
     */
    public function strategicObjectives()
    {
        return $this->hasManyThrough(
            StrategicObjective::class, // Modelo destino
            Product::class,            // Modelo intermedio
            'poa_id',                  // FK en products -> poas.id
            'id',                      // PK en strategic_objectives
            'id',                      // PK en poas
            'strategic_objective_id'   // FK en products -> strategic_objectives.id
        )->distinct();
    }

    /**
     * Relación: Un POA tiene muchos Ejes Estratégicos a través de los objetivos (vía productos).
     */
    public function strategicAxes()
    {
        return StrategicAxis::whereHas('objectives.products', function ($q) {
            $q->where('poa_id', $this->id);
        })->get();
    }

    /**
     * Relación: Un POA tiene muchas unidades ejecutoras (departments) vía productos.
     * (Si además usas la tabla pivote poa_department, esto es complementario).
     */
    public function departments()
    {
        return Department::whereHas('products', function ($q) {
            $q->where('poa_id', $this->id);
        })->get();
    }
}
