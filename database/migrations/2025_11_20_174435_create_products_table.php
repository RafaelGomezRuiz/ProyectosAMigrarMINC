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
        // 1. Productos (Resultados esperados del POA)
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poa_id')->constrained()->onDelete('cascade');
            $table->string('name')->comment('Nombre del producto o resultado esperado.');
            $table->string('unit')->comment('Unidad de medida (ej: Eventos, Informes).');
            $table->decimal('target_value', 10, 2)->comment('Meta anual del producto (valor objetivo).');
            $table->decimal('budget_allocated', 15, 2)->comment('Presupuesto total asignado al producto.');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
