<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'municipality_id', 'name', 'responsible_unit', 'start_date', 'end_date'];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    /**
     * Relación: Una Actividad pertenece a un Producto.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relación: Una Actividad pertenece a un Municipio.
     */
    public function municipality()
    {
        return $this->belongsTo(Municipality::class);
    }

    /**
     * Relación: Una Actividad tiene muchos reportes de Avance (Progress).
     */
    public function progresses()
    {
        return $this->hasMany(Progress::class);
    }

    /**
     * Relación: Una Actividad tiene muchas Tareas.
     */
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }
}
