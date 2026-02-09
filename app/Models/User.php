<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN      = 'admin';
    public const ROLE_SUPERVISOR = 'supervisor';

    protected $fillable = [
        'name','email','password','role',
        'department_id','is_head','can_view_general_poa',
        // NO expongas head_key al front; lo maneja el modelo
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'department_id' => 'integer',
        'is_head' => 'boolean',
        'can_view_general_poa' => 'boolean',
        'head_key' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            // Mantener head_key consistente (sin triggers)
            $user->head_key = $user->is_head ? 1 : null;

            // Si no tiene department_id, no puede ser titular
            if (empty($user->department_id)) {
                $user->is_head = false;
                $user->head_key = null;
            }
        });
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDepartmentHead(): bool
    {
        return (bool) $this->is_head;
    }

    // JWT
    public function getJWTIdentifier() { return $this->getKey(); }

    public function getJWTCustomClaims()
    {
        return [
            'role' => $this->role,
            'department_id' => $this->department_id,
            'is_head' => (bool)$this->is_head,
            'can_view_general_poa' => (bool)$this->can_view_general_poa,
        ];
    }
}
