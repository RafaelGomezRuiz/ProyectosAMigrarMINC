<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['poa_id', 'name', 'unit', 'target_value', 'budget_allocated'];

    /**
     * Relación: Un Producto pertenece a un POA.
     */
    public function poa()
    {
        return $this->belongsTo(POA::class);
    }

    /**
     * Relación: Un Producto tiene muchas Actividades.
     */
    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * Relación: Un Producto tiene muchos Indicadores.
     */
    public function indicators()
    {
        return $this->hasMany(Indicator::class);
    }
}
