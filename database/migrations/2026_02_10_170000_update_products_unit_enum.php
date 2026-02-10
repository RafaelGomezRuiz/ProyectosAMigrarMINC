<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Normalizar valores existentes
        DB::table('products')
            ->whereNotIn('unit', ['porcentual', 'cuantitativo'])
            ->update(['unit' => 'cuantitativo']);

        // Cambiar a enum
        DB::statement("ALTER TABLE products MODIFY unit ENUM('porcentual','cuantitativo') NOT NULL");
    }

    public function down(): void
    {
        // Volver a string
        DB::statement('ALTER TABLE products MODIFY unit VARCHAR(100) NOT NULL');
    }
};
