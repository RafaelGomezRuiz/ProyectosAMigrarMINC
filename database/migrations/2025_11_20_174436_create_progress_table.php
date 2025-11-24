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
        Schema::create('progresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->onDelete('cascade');
            $table->foreignId('reported_by_user_id')->constrained('users')->onDelete('restrict')->comment('Usuario ejecutor que reporta.');
            $table->string('report_period')->comment('Periodo reportado (ej: Q1-2026, M3-2026).');
            $table->decimal('physical_advance', 5, 2)->comment('Avance físico reportado para el periodo (0.00 a 100.00).');
            $table->decimal('financial_spent', 15, 2)->comment('Gasto financiero incurrido en el periodo.');
            $table->text('comments')->nullable()->comment('Observaciones sobre la ejecución.');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('progress');
    }
};
