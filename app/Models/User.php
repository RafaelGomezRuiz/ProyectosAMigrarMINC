<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    // --- ROLES ---
    public const ROLE_ADMIN      = 'admin';
    public const ROLE_SUPERVISOR = 'supervisor';

    // --- CAMPOS ASIGNABLES ---
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',   // 👈 aquí en inglés, igual que en la BD
    ];

    // --- CAMPOS OCULTOS ---
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // --- CASTEOS ---
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // =============== MÉTODOS JWT ===============

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'role' => $this->role,   // 👈 también 'role'
        ];
    }
}
