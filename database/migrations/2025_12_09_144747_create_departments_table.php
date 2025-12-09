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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique()->comment('Código interno / SIGEF / RRHH');
            $table->string('name')->comment('Nombre del departamento o unidad ejecutora');
            $table->enum('type', ['misional', 'transversal'])
                ->comment('Tipo de unidad: misional o transversal');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }

};
