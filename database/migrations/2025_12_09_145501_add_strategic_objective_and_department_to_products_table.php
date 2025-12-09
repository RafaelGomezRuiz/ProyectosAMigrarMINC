<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // strategic_objective_id: el producto se asocia al objetivo (y al eje por herencia)
            if (!Schema::hasColumn('products', 'strategic_objective_id')) {
                $table->foreignId('strategic_objective_id')
                    ->nullable() // 👈 CLAVE: permitir NULL para los registros existentes
                    ->after('poa_id')
                    ->constrained('strategic_objectives')
                    ->nullOnDelete()
                    ->comment('Objetivo estratégico al que contribuye el producto');
            }

            // department_id: unidad ejecutora del producto
            if (!Schema::hasColumn('products', 'department_id')) {
                $table->foreignId('department_id')
                    ->nullable()
                    ->after('strategic_objective_id')
                    ->constrained('departments')
                    ->nullOnDelete()
                    ->comment('Unidad ejecutora principal (departamento misional o transversal)');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'department_id')) {
                $table->dropConstrainedForeignId('department_id');
            }

            if (Schema::hasColumn('products', 'strategic_objective_id')) {
                $table->dropConstrainedForeignId('strategic_objective_id');
            }
        });
    }
};
