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
        'responsible_user_id',
        'status',
    ];

    public function responsibleUser()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    // antes: products por poa_id
    // ahora: productos salen a través de poaDepartments
    public function poaDepartments()
    {
        return $this->hasMany(POADepartment::class, 'poa_id');
    }

    public function products()
    {
        return $this->hasManyThrough(
            Product::class,
            POADepartment::class,
            'poa_id',            // FK en poa_department
            'poa_department_id', // FK en products
            'id',                // PK en poas
            'id'                 // PK en poa_department
        );
    }
}
