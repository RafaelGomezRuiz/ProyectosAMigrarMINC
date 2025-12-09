<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('poas', function (Blueprint $table) {
            // Si la columna existe, la quitamos con su FK
            if (Schema::hasColumn('poas', 'strategic_objective_id')) {
                $table->dropConstrainedForeignId('strategic_objective_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('poas', function (Blueprint $table) {
            // Restaurar la columna por si haces rollback
            $table->foreignId('strategic_objective_id')
                ->nullable()
                ->constrained('strategic_objectives')
                ->nullOnDelete()
                ->comment('Objetivo estratégico asociado (modelo previo)');
        });
    }
};
