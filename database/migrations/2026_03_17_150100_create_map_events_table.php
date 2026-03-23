<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('map_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fair_id')->constrained('fairs')->cascadeOnDelete();
            $table->foreignId('pavilion_id')->nullable()->constrained('pavilions')->nullOnDelete();
            $table->foreignId('stand_id')->nullable()->constrained('stands')->nullOnDelete();
            $table->string('title');
            $table->string('type', 50)->default('charla');
            $table->string('slot_id', 80)->nullable();
            $table->string('place_label', 255)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_events');
    }
};
