<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evidences', function (Blueprint $table) {
            $table->string('original_name')->after('progress_id');
            $table->unsignedBigInteger('file_size')->nullable()->after('file_type');
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('evidences', function (Blueprint $table) {
            $table->dropColumn(['original_name', 'file_size', 'uploaded_by_user_id']);
        });
    }
};
