<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bonus_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scan_point_id')->constrained('scan_points')->cascadeOnDelete();
            $table->enum('result', ['ACCEPTED', 'REJECTED', 'DUPLICATE', 'COOLDOWN', 'INACTIVE_POINT'])
                ->default('ACCEPTED');
            $table->string('reason')->nullable();
            $table->string('device_hash', 100)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('scanned_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bonus_scans');
    }
};
