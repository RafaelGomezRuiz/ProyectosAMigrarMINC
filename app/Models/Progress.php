<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Progress extends Model
{
    use HasFactory;

    /**
     * Nombre de la tabla.
     */
    protected $table = 'progresses';

    /**
     * Campos asignables.
     */
    protected $fillable = [
        'activity_id',
        'reported_by_user_id',
        'report_period',
        'physical_advance',
        'financial_spent',
        'comments',
    ];

    /**
     * Casts para valores numéricos.
     */
    protected $casts = [
        'physical_advance' => 'decimal:2',
        'financial_spent'  => 'decimal:2',
    ];

    /**
     * Relación: Este progreso pertenece a una Actividad.
     */
    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * Relación: Usuario que reporta el progreso.
     */
    public function reportedBy()
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }
}
