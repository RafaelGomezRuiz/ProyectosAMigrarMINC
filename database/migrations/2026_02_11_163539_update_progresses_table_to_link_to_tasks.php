<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('progresses', function (Blueprint $table) {
            // 1. Primero remover la columna vieja (si ya existe FK)
            if (Schema::hasColumn('progresses', 'activity_id')) {
                $table->dropForeign(['activity_id']);
                $table->dropColumn('activity_id');
            }

            // 2. Agregar la nueva columna PERMITIENDO NULL al inicio
            $table->foreignId('task_id')->nullable()->constrained()->onDelete('cascade');

            // 3. Agregar los demás campos nuevos
            $table->string('period_type')->default('monthly');
            $table->string('period_value')->nullable();  // o default si sabes qué poner
            $table->decimal('physical_target_this_period', 8, 2)->nullable();
            $table->decimal('financial_target_this_period', 8, 2)->nullable();
            $table->string('status')->default('draft');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
        });

        // 4. (Opcional) Actualizar task_id con algún valor por defecto válido
        //    Ejemplo: asignar el task_id = 1 (si existe) o dejar NULL
        //    \DB::table('progresses')->update(['task_id' => null]);  // ya es null por default
    }

    public function down(): void
    {
        Schema::table('progresses', function (Blueprint $table) {
            // Revertir cambios (para rollback)
            $table->dropForeign(['task_id']);
            $table->dropColumn('task_id');
            $table->dropColumn(['period_type', 'period_value', 'physical_target_this_period', 'financial_target_this_period', 'status', 'approved_by_user_id', 'approved_at', 'rejection_reason']);

            // Restaurar old
            $table->foreignId('activity_id')->constrained()->onDelete('cascade');
        });
    }
};
