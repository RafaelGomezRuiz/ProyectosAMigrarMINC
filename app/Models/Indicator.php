<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Indicator extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'name', 'verification_method'];

    /**
     * Relación: Un Indicador pertenece a un Producto.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
