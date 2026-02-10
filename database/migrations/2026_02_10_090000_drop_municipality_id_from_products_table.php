<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'municipality_id')) {
                $table->dropForeign(['municipality_id']);
                $table->dropColumn('municipality_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'municipality_id')) {
                $table->foreignId('municipality_id')
                    ->nullable()
                    ->after('department_id')
                    ->constrained('municipalities')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            }
        });
    }
};
