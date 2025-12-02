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
    public const ROL_ADMIN = 'admin';
    public const ROL_SUPERVISOR = 'supervisor';

    // --- CAMPOS ASIGNABLES ---
    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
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
            // Laravel 10+ en adelante permite 'hashed' para hashear automáticamente
            'password' => 'hashed',
        ];
    }

    // ======================================================
    //                MÉTODOS JWT OBLIGATORIOS
    // ======================================================

    /**
     * Identificador que se guarda en el "sub" del token JWT.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Claims personalizados que se agregan al token.
     */
    public function getJWTCustomClaims()
    {
        return [
            'rol' => $this->rol,
        ];
    }
}
