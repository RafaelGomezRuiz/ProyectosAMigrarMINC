<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private static ?array $userColumns = null;

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:255', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ]);

        $payload = [];
        $fullName = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        if ($this->hasUserColumn('first_name')) $payload['first_name'] = $data['first_name'];
        if ($this->hasUserColumn('last_name')) $payload['last_name'] = $data['last_name'] ?? null;
        if ($this->hasUserColumn('name')) $payload['name'] = $fullName ?: Str::before($data['email'], '@');
        if ($this->hasUserColumn('email')) $payload['email'] = $data['email'];
        if ($this->hasUserColumn('phone')) $payload['phone'] = $data['phone'] ?? null;
        if ($this->hasUserColumn('password')) $payload['password'] = Hash::make($data['password']);
        if ($this->hasUserColumn('role')) $payload['role'] = 'visitante';
        if ($this->hasUserColumn('bonus_status')) $payload['bonus_status'] = 'PENDING';
        if ($this->hasUserColumn('bonus_scan_count')) $payload['bonus_scan_count'] = 0;
        if ($this->hasUserColumn('qr_public_code')) $payload['qr_public_code'] = $this->uniqueQrCode();
        if ($this->hasUserColumn('created_at')) $payload['created_at'] = now();
        if ($this->hasUserColumn('updated_at')) $payload['updated_at'] = now();

        $userId = DB::table('users')->insertGetId($payload);
        $user = User::query()->findOrFail($userId);
        $token = auth('api')->login($user);

        return $this->respondWithToken($token, $user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        /** @var User|null $user */
        $user = auth('api')->user();

        return $this->respondWithToken($token, $user);
    }

    public function me(): JsonResponse
    {
        /** @var User|null $user */
        $user = auth('api')->user();
        return response()->json($this->serializeUser($user));
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();
        return response()->json(['message' => 'Sesión cerrada']);
    }

    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        /** @var User|null $user */
        $user = auth('api')->user();

        return $this->respondWithToken($token, $user);
    }

    protected function respondWithToken(string $token, ?User $user = null, int $status = 200): JsonResponse
    {
        $guard = auth('api');
        $ttlMinutes = method_exists($guard, 'factory') ? (int) $guard->factory()->getTTL() : null;

        return response()->json([
            'access_token' => $token,
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $ttlMinutes ? $ttlMinutes * 60 : null,
            'user' => $this->serializeUser($user),
        ], $status);
    }

    protected function serializeUser(?User $user): ?array
    {
        if (! $user) return null;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'qr_public_code' => $user->qr_public_code,
            'bonus_status' => $user->bonus_status,
            'bonus_scan_count' => $user->bonus_scan_count,
            'role' => $user->role,
        ];
    }

    protected function uniqueQrCode(): string
    {
        do {
            $code = 'SIFL-' . strtoupper(Str::random(24));
        } while ($this->hasUserColumn('qr_public_code') && User::query()->where('qr_public_code', $code)->exists());

        return $code;
    }

    protected function hasUserColumn(string $column): bool
    {
        if (self::$userColumns === null) {
            self::$userColumns = array_fill_keys(Schema::getColumnListing('users'), true);
        }

        return isset(self::$userColumns[$column]);
    }
}
