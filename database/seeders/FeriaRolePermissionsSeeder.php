<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FeriaRolePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('feria_role_permissions')) {
            return;
        }

        $permissions = $this->defaultMatrix();
        $now = now();

        foreach ($permissions as $role => $list) {
            foreach ($list as $permission) {
                DB::table('feria_role_permissions')->updateOrInsert(
                    ['role' => $role, 'permission' => $permission],
                    ['is_allowed' => true, 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }
    }

    protected function defaultMatrix(): array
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

        return [
            User::ROLE_ADMIN => $all,
            User::ROLE_SUPERVISOR => [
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
            User::ROLE_EJECUTOR => [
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
    }
}
