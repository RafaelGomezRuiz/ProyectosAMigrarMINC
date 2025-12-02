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
        'strategic_objective_id',
        'responsible_user_id',
        'status'
    ];

    /**
     * Relación: Un POA pertenece a un Objetivo Estratégico.
     */
    public function strategicObjective()
    {
        return $this->belongsTo(StrategicObjective::class, 'strategic_objective_id');
    }

    /**
     * Relación: Un POA es responsabilidad de un Usuario.
     */
    public function responsibleUser()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    /**
     * Relación: Un POA tiene muchos Productos.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'poa_id');
    }
}
