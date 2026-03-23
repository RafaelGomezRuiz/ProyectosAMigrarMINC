<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scan_points', function (Blueprint $table) {
            // Nullable to avoid breaking existing rows; can be tightened later once data is backfilled.
            $table->foreignId('fair_id')->nullable()->after('id')->constrained('fairs')->nullOnDelete();
            $table->foreignId('pavilion_id')->nullable()->after('fair_id')->constrained('pavilions')->nullOnDelete();
            $table->foreignId('stand_id')->nullable()->after('pavilion_id')->constrained('stands')->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable()->after('is_active');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');

            $table->index(['fair_id', 'type'], 'scan_points_fair_type_idx');
            $table->index(['pavilion_id'], 'scan_points_pavilion_idx');
            $table->index(['stand_id'], 'scan_points_stand_idx');
        });
    }

    public function down(): void
    {
        Schema::table('scan_points', function (Blueprint $table) {
            $table->dropIndex('scan_points_fair_type_idx');
            $table->dropIndex('scan_points_pavilion_idx');
            $table->dropIndex('scan_points_stand_idx');

            $table->dropConstrainedForeignId('stand_id');
            $table->dropConstrainedForeignId('pavilion_id');
            $table->dropConstrainedForeignId('fair_id');

            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
