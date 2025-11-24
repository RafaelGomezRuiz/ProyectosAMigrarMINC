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
        Schema::create('evidences', function (Blueprint $table) {
            $table->id();
            // CORRECCIÓN: Se especifica explícitamente 'progresses' para evitar el error de pluralización
            $table->foreignId('progress_id')->constrained('progresses')->onDelete('cascade');
            $table->string('file_name');
            $table->string('file_path')->comment('Ruta de almacenamiento (Storage/S3).');
            $table->string('file_type', 50);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evidence');
    }
};
