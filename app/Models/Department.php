<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $table = 'departments';

    protected $fillable = ['name','code','type','parent_id'];

    protected $casts = ['parent_id' => 'integer'];

    public function parent()
    {
        return $this->belongsTo(Department::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Department::class, 'parent_id');
    }
    public function poaDepartments()
    {
        return $this->hasMany(\App\Models\POADepartment::class, 'department_id');
    }


    public function users()
    {
        return $this->hasMany(User::class, 'department_id');
    }

    public function head()
    {
        return $this->hasOne(User::class, 'department_id')->where('is_head', true);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'department_id');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class, 'department_id');
    }

    public function poas()
    {
        return $this->hasManyThrough(
            POA::class,
            Product::class,
            'department_id',
            'id',
            'id',
            'poa_id'
        )->distinct();
    }

    public function scopeMisionales($query)
    {
        return $query->where('type', 'misional');
    }

    public function scopeTransversales($query)
    {
        return $query->where('type', 'transversal');
    }
}
