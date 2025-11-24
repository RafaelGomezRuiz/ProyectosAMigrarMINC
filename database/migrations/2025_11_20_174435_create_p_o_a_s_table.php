<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poas', function (Blueprint $table) {
            $table->id();
            $table->year('year')->unique()->comment('Año del Plan Operativo Anual.');
            $table->foreignId('strategic_objective_id')->constrained()->onDelete('restrict')->comment('Objetivo al que contribuye este POA.');
            $table->foreignId('responsible_user_id')->constrained('users')->onDelete('restrict')->comment('Responsable general del POA.');
            $table->enum('status', ['borrador', 'aprobado', 'en_ejecucion', 'cerrado'])->default('borrador');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poas');
    }
};
