<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('department_id')
                ->nullable()
                ->after('role')
                ->constrained('departments')
                ->nullOnDelete();

            $table->boolean('is_head')->default(false)->after('department_id');
            $table->boolean('can_view_general_poa')->default(false)->after('is_head');

            /**
             * Clave nullable para garantizar 1 titular por departamento:
             * - si es titular => head_key = 1
             * - si no => head_key = NULL
             */
            $table->unsignedTinyInteger('head_key')->nullable()->after('can_view_general_poa');

            // Único por departamento cuando head_key = 1 (los NULL no chocan)
            $table->unique(['department_id', 'head_key'], 'users_one_head_per_department');
        });

        // backfill por si ya hay datos (se alinea con is_head)
        DB::statement("
            UPDATE users
            SET head_key = CASE WHEN is_head = 1 THEN 1 ELSE NULL END
        ");
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_one_head_per_department');
            $table->dropColumn('head_key');

            $table->dropColumn(['is_head', 'can_view_general_poa']);
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
