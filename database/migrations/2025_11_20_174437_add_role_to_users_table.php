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
        // Se asume que la tabla 'users' ya existe.
        Schema::table('users', function (Blueprint $table) {
            // Añadir el campo de rol para control de acceso (Policies/Middleware)
            $table->enum('role', ['admin', 'planificacion', 'ejecutor'])->default('ejecutor')->after('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
