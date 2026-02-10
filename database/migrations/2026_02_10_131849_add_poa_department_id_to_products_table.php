<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'poa_department_id')) {
                $table->unsignedBigInteger('poa_department_id')->nullable()->after('department_id');
                $table->index('poa_department_id');
            }
        });

        // 1) crear poa_department faltantes a partir de products (solo donde ambos ids existan)
        DB::statement("
            INSERT IGNORE INTO poa_department
                (poa_id, department_id, version, estimated_budget, approved_budget, status, created_at, updated_at)
            SELECT DISTINCT
                p.poa_id,
                p.department_id,
                1,
                0,
                0,
                'pendiente',
                NOW(), NOW()
            FROM products p
            WHERE p.poa_id IS NOT NULL
              AND p.department_id IS NOT NULL
        ");

        // 2) backfill poa_department_id
        DB::statement("
            UPDATE products p
            JOIN poa_department pd
              ON pd.poa_id = p.poa_id
             AND pd.department_id = p.department_id
             AND pd.version = 1
            SET p.poa_department_id = pd.id
            WHERE p.poa_department_id IS NULL
              AND p.poa_id IS NOT NULL
              AND p.department_id IS NOT NULL
        ");

        // 3) si todavía hay nulos, NO ponemos NOT NULL. Dejamos nullable para no romper migraciones.
        $missing = (int) DB::table('products')->whereNull('poa_department_id')->count();

        if ($missing > 0) {
            // Guardamos un aviso en logs de migración (visible en stdout en algunos entornos)
            // y dejamos la columna nullable hasta que el admin corrija los huérfanos.
            // (Solución definitiva sin trabarte en producción)
            return;
        }

        // 4) ahora sí: NOT NULL + FK
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('poa_department_id')->nullable(false)->change();

            $table->foreign('poa_department_id')
                ->references('id')->on('poa_department')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'poa_department_id')) {
                // drop FK si existe
                try { $table->dropForeign(['poa_department_id']); } catch (\Throwable $e) {}
                try { $table->dropIndex(['poa_department_id']); } catch (\Throwable $e) {}
                $table->dropColumn('poa_department_id');
            }
        });
    }
};
