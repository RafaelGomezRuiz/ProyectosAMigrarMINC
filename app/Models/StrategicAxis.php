<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StrategicAxis extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    /**
     * Relación: Un Eje Estratégico tiene muchos Objetivos Estratégicos.
     */
    public function objectives()
    {
        return $this->hasMany(StrategicObjective::class);
    }
}
