<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'poa_id')) {
                $table->dropForeign(['poa_id']);
                $table->dropColumn('poa_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'poa_id')) {
                $table->foreignId('poa_id')
                    ->nullable()
                    ->constrained('poas')
                    ->nullOnDelete();
            }
        });
    }
};
