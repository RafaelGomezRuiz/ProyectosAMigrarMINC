<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Siembra los dos roles iniciales y migra los datos del campo `rol`
 * (admin → administrador, supervisor|basico → basico).
 * Finalmente elimina la columna `rol` de users.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Insertar roles base
        $now = now();
        DB::table('roles')->insertOrIgnore([
            ['name' => 'Administrador', 'slug' => 'administrador', 'description' => 'Acceso total al sistema.',   'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Básico',        'slug' => 'basico',        'description' => 'Acceso básico de consulta.', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $adminId = DB::table('roles')->where('slug', 'administrador')->value('id');
        $basicId = DB::table('roles')->where('slug', 'basico')->value('id');

        // 2. Migrar columna `rol` existente → pivot (si la columna existe)
        if (Schema::hasColumn('users', 'rol')) {
            $users = DB::table('users')->select('id', 'rol')->get();
            foreach ($users as $user) {
                $roleId = ($user->rol === 'admin' || $user->rol === 'administrador') ? $adminId : $basicId;
                DB::table('role_user')->insertOrIgnore([
                    'user_id'    => $user->id,
                    'role_id'    => $roleId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 3. Eliminar columna `rol` ya obsoleta
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('rol');
            });
        } else {
            // La columna no existía: asignar role basico a todos los users existentes
            // que aún no tengan rol asignado.
            $users = DB::table('users')->select('id')->get();
            foreach ($users as $user) {
                DB::table('role_user')->insertOrIgnore([
                    'user_id'    => $user->id,
                    'role_id'    => $basicId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 4. Añadir `localidad_id` si no existe (para evitar error en User model)
        if (!Schema::hasColumn('users', 'localidad_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('localidad_id')->nullable()->after('remember_token');
            });
        }
    }

    public function down(): void
    {
        // Revertir: añadir columna `rol` y borrar datos del pivot
        if (!Schema::hasColumn('users', 'rol')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('rol')->default('basico')->after('password');
            });
        }
        DB::table('role_user')->truncate();
        DB::table('roles')->whereIn('slug', ['administrador', 'basico'])->delete();
    }
};
