<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('id');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('phone')->nullable()->unique()->after('email');
            $table->string('avatar_url')->nullable()->after('phone');
            $table->string('qr_public_code', 64)->nullable()->unique()->after('avatar_url');
            $table->enum('bonus_status', ['PENDING', 'IN_PROGRESS', 'APPROVED', 'REJECTED'])
                ->default('PENDING')
                ->after('qr_public_code');
            $table->unsignedTinyInteger('bonus_scan_count')->default(0)->after('bonus_status');
            $table->timestamp('bonus_approved_at')->nullable()->after('bonus_scan_count');
            $table->timestamp('last_seen_at')->nullable()->after('bonus_approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'last_name',
                'phone',
                'avatar_url',
                'qr_public_code',
                'bonus_status',
                'bonus_scan_count',
                'bonus_approved_at',
                'last_seen_at',
            ]);
        });
    }
};
