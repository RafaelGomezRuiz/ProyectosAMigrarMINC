<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('poa_department', function (Blueprint $table) {
            if (!Schema::hasColumn('poa_department', 'version')) {
                $table->unsignedInteger('version')->default(1)->after('department_id');
            }

            if (!Schema::hasColumn('poa_department', 'estimated_budget')) {
                $table->decimal('estimated_budget', 14, 2)->default(0)->after('version');
            }

            if (!Schema::hasColumn('poa_department', 'approved_budget')) {
                $table->decimal('approved_budget', 14, 2)->default(0)->after('estimated_budget');
            }

            if (!Schema::hasColumn('poa_department', 'status')) {
                $table->enum('status', ['pendiente','planificado','aprobado','inactivo'])
                    ->default('pendiente')
                    ->after('approved_budget');
            }

            // Para soportar múltiples versiones por depto dentro del mismo POA:
            // único por (poa_id, department_id, version)
            $table->unique(['poa_id', 'department_id', 'version'], 'poa_dept_unique_version');
        });
    }

    public function down(): void
    {
        Schema::table('poa_department', function (Blueprint $table) {
            // OJO: dropUnique necesita el nombre del índice
            $table->dropUnique('poa_dept_unique_version');

            if (Schema::hasColumn('poa_department', 'status')) $table->dropColumn('status');
            if (Schema::hasColumn('poa_department', 'approved_budget')) $table->dropColumn('approved_budget');
            if (Schema::hasColumn('poa_department', 'estimated_budget')) $table->dropColumn('estimated_budget');
            if (Schema::hasColumn('poa_department', 'version')) $table->dropColumn('version');
        });
    }
};
