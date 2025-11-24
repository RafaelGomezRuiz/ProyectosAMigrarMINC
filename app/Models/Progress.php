<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Progress extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_id',
        'reported_by_user_id',
        'report_period',
        'physical_advance',
        'financial_spent',
        'comments',
    ];

    /**
     * Relación: Un Avance pertenece a una Actividad.
     */
    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * Relación: Un Avance fue reportado por un Usuario.
     */
    public function reportedByUser()
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    /**
     * Relación: Un Avance tiene muchas Evidencias.
     */
    public function evidences()
    {
        return $this->hasMany(Evidence::class);
    }
}
