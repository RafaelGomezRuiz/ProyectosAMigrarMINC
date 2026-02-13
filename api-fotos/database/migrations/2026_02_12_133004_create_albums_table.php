<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('albums', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // nombre
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // parent_id para sub-albumes (nullable)
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('albums')
                ->nullOnDelete();

            $table->timestamps();      // created_at = fecha creacion
            $table->softDeletes();     // recomendado
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('albums');
    }
};
