<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feria_role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 50);
            $table->string('permission', 100);
            $table->boolean('is_allowed')->default(true);
            $table->timestamps();

            $table->unique(['role', 'permission'], 'feria_role_permissions_role_permission_unique');
            $table->index(['role', 'is_allowed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feria_role_permissions');
    }
};
