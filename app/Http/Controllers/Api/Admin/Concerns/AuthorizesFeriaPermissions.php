<?php

namespace App\Http\Controllers\Api\Admin\Concerns;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait AuthorizesFeriaPermissions
{
    protected function authorizeFeria(Request $request, string $permission): ?JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        if (! $user->hasFeriaPermission($permission)) {
            return response()->json([
                'message' => 'No tiene permiso para esta acción.',
                'required_permission' => $permission,
                'feria_role' => $user->feriaRole(),
            ], 403);
        }

        return null;
    }
}
