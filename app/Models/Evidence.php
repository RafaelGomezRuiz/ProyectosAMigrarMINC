<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Evidence extends Model
{
    use HasFactory;
    protected $table = 'evidences';
    protected $fillable = ['progress_id', 'file_name', 'file_path', 'file_type'];

    /**
     * Relación: Una Evidencia pertenece a un reporte de Avance.
     */
    public function progress()
    {
        return $this->belongsTo(Progress::class);
    }

    /**
     * Mutador para obtener la URL pública del archivo.
     */
    public function getUrlAttribute()
    {
        // Asegúrate de que el enlace simbólico 'storage:link' esté creado
        return Storage::url($this->file_path);
    }

    protected $appends = ['url'];
}
