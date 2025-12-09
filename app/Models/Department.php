<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $table = 'departments';

    protected $fillable = [
        'name',
        'code',
        'type',          // 'misional' | 'transversal'
        'parent_id',     // para organigrama
    ];

    protected $casts = [
        'parent_id' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELACIONES BÁSICAS
    |--------------------------------------------------------------------------
    */

    /**
     * Un departamento puede tener un padre (estructura jerárquica).
     */
    public function parent()
    {
        return $this->belongsTo(Department::class, 'parent_id');
    }

    /**
     * Un departamento puede tener subdepartamentos.
     */
    public function children()
    {
        return $this->hasMany(Department::class, 'parent_id');
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIÓN CON PRODUCTOS
    |--------------------------------------------------------------------------
    |
    | Cada producto tiene un department_id, así que un departamento ejecuta varios
    | productos del POA.
    |
    */

    public function products()
    {
        return $this->hasMany(Product::class, 'department_id');
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIÓN CON ACTIVIDADES
    |--------------------------------------------------------------------------
    |
    | Las actividades también tienen un department_id (unidad responsable).
    |
    */

    public function activities()
    {
        return $this->hasMany(Activity::class, 'department_id');
    }

    /*
    |--------------------------------------------------------------------------
    | POAs donde el departamento participa (a través de productos)
    |--------------------------------------------------------------------------
    |
    | Un departamento puede ejecutar productos de varios POAs.
    |
    */

    public function poas()
    {
        return $this->hasManyThrough(
            POA::class,
            Product::class,
            'department_id', // FK en products
            'id',            // PK en poas
            'id',            // PK local
            'poa_id'         // FK en products
        )->distinct();
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeMisionales($query)
    {
        return $query->where('type', 'misional');
    }

    public function scopeTransversales($query)
    {
        return $query->where('type', 'transversal');
    }
}
