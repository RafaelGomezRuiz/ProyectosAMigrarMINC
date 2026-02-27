<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    // Constantes mantenidas para compatibilidad con código existente
    public const ROL_ADMIN      = 'administrador';
    public const ROL_SUPERVISOR = 'basico';

    protected $fillable = [
        'name',
        'email',
        'password',
        'localidad_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // ─── Relaciones ────────────────────────────────────────────────────────────

    /** Roles M2M */
    public function roles()
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function localidad()
    {
        return $this->belongsTo(Localidad::class);
    }

    // ─── Helpers de autorización ───────────────────────────────────────────────

    public function hasRole(string $slug): bool
    {
        return $this->roles->contains('slug', $slug);
    }

    public function hasAnyRole(array $slugs): bool
    {
        return $this->roles->pluck('slug')->intersect($slugs)->isNotEmpty();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::SLUG_ADMIN);
    }

    // ─── JWT ───────────────────────────────────────────────────────────────────

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'roles' => $this->roles->pluck('slug')->toArray(),
        ];
    }
}

