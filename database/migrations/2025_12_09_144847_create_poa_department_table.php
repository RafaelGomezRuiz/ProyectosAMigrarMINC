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
        Schema::create('poa_department', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poa_id')->constrained('poas')->onDelete('cascade');
            $table->foreignId('department_id')->constrained('departments')->onDelete('restrict');
            $table->enum('role', ['lead', 'support'])
                ->default('lead')
                ->comment('Rol de la unidad ejecutora dentro del POA');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poa_department');
    }

};
