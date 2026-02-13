<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'album_id',
        'title',
        'description',
        'user_id',
        'path',
        'uploaded_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    // --- Relaciones ---
    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Opcional: helper para exponer una URL pública (si tú construyes la URL con MinIO)
    // public function getUrlAttribute(): string
    // {
    //     return app(MinioService::class)->url($this->path);
    // }
}
