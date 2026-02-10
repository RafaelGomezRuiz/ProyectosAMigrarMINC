<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $table = 'tasks';

    protected $fillable = [
        'activity_id',
        'name',
        'area_responsable',
        'involucrados',
        'type', // internal/external, both
        'start_date',
        'end_date',
        'requires_budget',
        'budget_amount',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'requires_budget' => 'boolean',
        'budget_amount' => 'decimal:2',
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }
}
