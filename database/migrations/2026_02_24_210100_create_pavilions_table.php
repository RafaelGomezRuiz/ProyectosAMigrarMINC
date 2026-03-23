<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pavilions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fair_id')->constrained('fairs')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->text('description')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();

            $table->unique(['fair_id', 'code']);
            $table->index(['fair_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pavilions');
    }
};
