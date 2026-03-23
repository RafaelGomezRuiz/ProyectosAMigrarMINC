<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('map_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fair_id')->constrained('fairs')->cascadeOnDelete();
            $table->foreignId('pavilion_id')->nullable()->constrained('pavilions')->nullOnDelete();
            $table->foreignId('stand_id')->nullable()->constrained('stands')->nullOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->string('type', 50);
            $table->string('icon', 80)->nullable();
            $table->string('anchor', 80)->nullable();
            $table->string('tone', 50)->nullable();
            $table->text('description')->nullable();
            $table->decimal('x_percent', 6, 2);
            $table->decimal('y_percent', 6, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['fair_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_zones');
    }
};
