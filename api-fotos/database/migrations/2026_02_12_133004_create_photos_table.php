<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();

            // La foto vive en un álbum (padre o hijo). Si está en un hijo, album_id apunta al hijo.
            $table->foreignId('album_id')
                ->constrained('albums')
                ->cascadeOnDelete();

            $table->string('title');           // titulo
            $table->text('description')->nullable(); // descripcion

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Path dentro de MinIO (ej: albums/12/uuid.jpg) o URL/Key si prefieres
            $table->string('path');

            $table->timestamp('uploaded_at')->useCurrent(); // fecha subida
            $table->timestamps();
            $table->softDeletes();

            // Opcional: mejorar búsquedas y listados
            $table->index(['album_id', 'uploaded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
