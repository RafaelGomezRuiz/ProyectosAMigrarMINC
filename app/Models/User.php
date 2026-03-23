<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN      = 'admin';
    public const ROLE_SUPERVISOR = 'supervisor';
    public const ROLE_EJECUTOR   = 'ejecutor';

    protected $fillable = [
    'name',
    'first_name',
    'last_name',
    'email',
    'password',
    'phone',
    'avatar_url',
    'qr_public_code',
    'bonus_status',
    'bonus_scan_count',
    'bonus_approved_at',
    'last_seen_at'
];

    protected $hidden = ['password','remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'department_id' => 'integer',
        'is_head' => 'boolean',
        'can_view_general_poa' => 'boolean',
        'head_key' => 'integer',
        'bonus_approved_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'bonus_scan_count' => 'integer',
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

    public function bonusScans(): HasMany
    {
        return $this->hasMany(BonusScan::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDepartmentHead(): bool
    {
        return (bool) $this->is_head;
    }

    public function feriaRole(): string
    {
        return (string) ($this->role ?: self::ROLE_EJECUTOR);
    }

    public function feriaPermissions(): array
    {
        $role = $this->feriaRole();
        $dbPermissions = $this->feriaPermissionsFromDb($role);
        if ($dbPermissions !== null) {
            return $dbPermissions;
        }

        return $this->feriaPermissionsFallback($role);
    }

    protected function feriaPermissionsFallback(string $role): array
    {
        $all = [
            'feria.home.view',
            'feria.map.view',
            'feria.users.view',
            'feria.users.create',
            'feria.users.update',
            'feria.users.delete',
            'feria.roles.view',
            'feria.users.roles.manage',
            'feria.bonos.view',
            'feria.bonos.status',
            'feria.bonos.scan',
            'feria.bonos.scans.view',
            'feria.bonos.points.view',
            'feria.bonos.points.manage',
            'feria.locations.view',
            'feria.locations.manage',
        ];

        $matrix = [
            self::ROLE_ADMIN => $all,
            self::ROLE_SUPERVISOR => [
                'feria.home.view',
                'feria.map.view',
                'feria.users.view',
                'feria.users.create',
                'feria.users.update',
                'feria.roles.view',
                'feria.bonos.view',
                'feria.bonos.status',
                'feria.bonos.scan',
                'feria.bonos.scans.view',
                'feria.bonos.points.view',
                'feria.locations.view',
            ],
            self::ROLE_EJECUTOR => [
                'feria.home.view',
                'feria.map.view',
                'feria.users.view',
                'feria.users.create',
                'feria.bonos.view',
                'feria.bonos.status',
                'feria.bonos.scan',
                'feria.bonos.points.view',
                'feria.locations.view',
            ],
        ];

        return $matrix[$role] ?? [];
    }

    protected function feriaPermissionsFromDb(string $role): ?array
    {
        static $cache = [];

        if (array_key_exists($role, $cache)) {
            return $cache[$role];
        }

        try {
            if (! Schema::hasTable('feria_role_permissions')) {
                return $cache[$role] = null;
            }

            $rows = DB::table('feria_role_permissions')
                ->where('role', $role)
                ->where('is_allowed', true)
                ->orderBy('permission')
                ->pluck('permission')
                ->map(fn ($p) => (string) $p)
                ->values()
                ->all();

            if (empty($rows)) {
                return $cache[$role] = null;
            }

            return $cache[$role] = $rows;
        } catch (\Throwable) {
            return $cache[$role] = null;
        }
    }

    public function hasFeriaPermission(string $permission): bool
    {
        return in_array($permission, $this->feriaPermissions(), true);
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
            'feria_role' => $this->feriaRole(),
            'feria_permissions' => $this->feriaPermissions(),
        ];
    }
}
