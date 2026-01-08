<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            // Cambiar de string a integer (puede ser unsignedBigInteger si prefieres)
            $table->integer('code')->change();
            // Si quieres que sea solo positivo:
            // $table->unsignedInteger('code')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            // Volver a string si haces rollback
            $table->string('code')->change();
        });
    }
};
