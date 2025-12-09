<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->foreignId('responsible_department_id')
                ->nullable()
                ->after('product_id')
                ->constrained('departments')
                ->nullOnDelete()
                ->comment('Departamento responsable de la actividad');
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsible_department_id');
        });
    }

};
