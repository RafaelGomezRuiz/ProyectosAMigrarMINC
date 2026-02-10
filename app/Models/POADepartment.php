<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class POADepartment extends Model
{
    protected $table = 'poa_department';

    public const STATUS_PENDING    = 'pendiente';
    public const STATUS_PLANNED    = 'planificado';
    public const STATUS_APPROVED   = 'aprobado';
    public const STATUS_INACTIVE   = 'inactivo';

    protected $fillable = [
        'poa_id',
        'department_id',
        'version',
        'estimated_budget',
        'approved_budget',
        'status',
    ];

    protected $casts = [
        'version'          => 'integer',
        'estimated_budget' => 'decimal:2',
        'approved_budget'  => 'decimal:2',
    ];

    public function poa()
    {
        return $this->belongsTo(POA::class, 'poa_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'poa_department_id');
    }

    // útil: saber si está aprobado
    public function getIsApprovedAttribute(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}
