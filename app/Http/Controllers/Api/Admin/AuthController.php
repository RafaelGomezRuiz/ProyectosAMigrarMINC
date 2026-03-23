<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Registrar un nuevo usuario (opcional en este módulo)
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = JWTAuth::fromUser($user);

        return $this->respondWithToken($token, $user, 201);
    }

    /**
     * Login con email y password
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        /** @var User|null $user */
        $user = auth('api')->user();

        return $this->respondWithToken($token, $user);
    }

    /**
     * Retorna el usuario autenticado
     */
    public function me(): JsonResponse
    {
        /** @var User|null $user */
        $user = auth('api')->user();

        return response()->json($this->serializeUser($user));
    }

    /**
     * Cerrar sesión (invalidar token actual)
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Sesión cerrada']);
    }

    /**
     * Refrescar token
     */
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
            'token' => $token, // compatibilidad con frontend actual
            'token_type' => 'Bearer',
            'expires_in' => $ttlMinutes ? $ttlMinutes * 60 : null,
            'user' => $this->serializeUser($user),
        ], $status);
    }

    protected function serializeUser(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return array_merge($user->toArray(), [
            'feria_role' => $user->feriaRole(),
            'feria_permissions' => $user->feriaPermissions(),
        ]);
    }
}
