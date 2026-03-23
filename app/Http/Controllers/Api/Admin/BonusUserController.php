<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Admin\Concerns\AuthorizesFeriaPermissions;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BonusUserController extends Controller
{
    use AuthorizesFeriaPermissions;

    private static ?array $usersColumnMap = null;

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.users.view')) {
            return $denied;
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query()->orderByDesc('id');

        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('qr_public_code', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $query->limit($validated['limit'] ?? 20)->get()->map(fn (User $user) => $this->serializeFeriaUser($user))->values()
        );
    }

    public function show(User $user): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.users.view')) {
            return $denied;
        }

        return response()->json($this->serializeFeriaUser($user));
    }

    public function store(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.users.create')) {
            return $denied;
        }

        $data = $request->validate([
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:255', 'unique:users,phone'],
            'avatar_url' => ['nullable', 'url', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
            'bonus_status' => ['nullable', Rule::in(['PENDING', 'IN_PROGRESS', 'APPROVED', 'REJECTED'])],
        ]);

        $payload = $this->buildUserPayload($data, true);
        $now = now();
        if ($this->hasUserColumn('created_at')) {
            $payload['created_at'] = $now;
        }
        if ($this->hasUserColumn('updated_at')) {
            $payload['updated_at'] = $now;
        }

        $id = DB::table('users')->insertGetId($payload);

        return response()->json($this->serializeFeriaUser(User::query()->findOrFail($id)), 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if ($denied = $this->authorizeFeria($request, 'feria.users.update')) {
            return $denied;
        }

        $data = $request->validate([
            'first_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('users', 'phone')->ignore($user->id)],
            'avatar_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'password' => ['nullable', 'string', 'min:6', 'max:100', 'confirmed'],
            'bonus_status' => ['sometimes', Rule::in(['PENDING', 'IN_PROGRESS', 'APPROVED', 'REJECTED'])],
            'bonus_scan_count' => ['sometimes', 'integer', 'min:0', 'max:255'],
            'role' => ['sometimes', 'string', Rule::in([User::ROLE_ADMIN, User::ROLE_SUPERVISOR, User::ROLE_EJECUTOR])],
        ]);

        if (array_key_exists('role', $data)) {
            if ($denied = $this->authorizeFeria($request, 'feria.users.roles.manage')) {
                return $denied;
            }
        }

        $payload = $this->buildUserPayload($data, false, $user);
        if ($this->hasUserColumn('updated_at')) {
            $payload['updated_at'] = now();
        }

        if (!empty($payload)) {
            DB::table('users')->where('id', $user->id)->update($payload);
        }

        return response()->json($this->serializeFeriaUser(User::query()->findOrFail($user->id)));
    }

    public function destroy(User $user): JsonResponse
    {
        if ($denied = $this->authorizeFeria(request(), 'feria.users.delete')) {
            return $denied;
        }

        DB::table('users')->where('id', $user->id)->delete();

        return response()->json(['message' => 'Participante eliminado.']);
    }

    protected function buildUserPayload(array $data, bool $creating, ?User $existing = null): array
    {
        $payload = [];
        $firstName = array_key_exists('first_name', $data) ? trim((string)($data['first_name'] ?? '')) : trim((string)($existing?->first_name ?? ''));
        $lastName = array_key_exists('last_name', $data) ? trim((string)($data['last_name'] ?? '')) : trim((string)($existing?->last_name ?? ''));
        $explicitNameProvided = array_key_exists('name', $data);
        $fullName = $explicitNameProvided ? trim((string)($data['name'] ?? '')) : trim((string)($existing?->name ?? ''));

        if ($fullName === '') {
            $fullName = trim("{$firstName} {$lastName}");
        }
        if ($fullName === '') {
            $emailForName = (string)($data['email'] ?? $existing?->email ?? 'usuario');
            $fullName = (string) Str::before($emailForName, '@');
        }

        foreach (['first_name', 'last_name', 'email', 'phone', 'avatar_url'] as $field) {
            if (array_key_exists($field, $data) && $this->hasUserColumn($field)) {
                $payload[$field] = $data[$field] === '' ? null : $data[$field];
            }
        }

        if ($this->hasUserColumn('name') && ($creating || $explicitNameProvided || array_key_exists('first_name', $data) || array_key_exists('last_name', $data))) {
            $payload['name'] = $fullName;
        }

        if ($creating) {
            if ($this->hasUserColumn('password')) {
                $payload['password'] = Hash::make((string)$data['password']);
            }
            if ($this->hasUserColumn('qr_public_code')) {
                $payload['qr_public_code'] = $this->generateUniqueQrCode();
            }
            if ($this->hasUserColumn('bonus_status')) {
                $payload['bonus_status'] = $data['bonus_status'] ?? 'PENDING';
            }
            if ($this->hasUserColumn('bonus_scan_count')) {
                $payload['bonus_scan_count'] = 0;
            }
            if ($this->hasUserColumn('role')) {
                $payload['role'] = 'ejecutor';
            }
        }

        if (!empty($data['password']) && $this->hasUserColumn('password')) {
            $payload['password'] = Hash::make((string)$data['password']);
        }

        foreach (['bonus_status', 'bonus_scan_count'] as $field) {
            if (array_key_exists($field, $data) && $this->hasUserColumn($field)) {
                $payload[$field] = $data[$field];
            }
        }

        if (array_key_exists('role', $data) && $this->hasUserColumn('role')) {
            $payload['role'] = $data['role'];
        }

        return $payload;
    }

    protected function serializeFeriaUser(User $user): array
    {
        return array_merge($user->toArray(), [
            'feria_role' => $user->feriaRole(),
            'feria_permissions' => $user->feriaPermissions(),
        ]);
    }

    protected function generateUniqueQrCode(): string
    {
        do {
            $code = 'SIFL-' . strtoupper(Str::random(24));
        } while ($this->hasUserColumn('qr_public_code') && User::query()->where('qr_public_code', $code)->exists());

        return $code;
    }

    protected function hasUserColumn(string $column): bool
    {
        if (self::$usersColumnMap === null) {
            $columns = Schema::getColumnListing('users');
            self::$usersColumnMap = array_fill_keys($columns, true);
        }

        return isset(self::$usersColumnMap[$column]);
    }
}
