<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

 class  MinioService
{
    protected $disk = 's3';

    /**
     * Sube un archivo al bucket y devuelve el path guardado.
     */
    public  function upload(UploadedFile $file, string $directory = 'fotos_cultura'): string
    {
        $path = Storage::disk($this->disk)->put($directory, $file);
        return $path; // <- Esto es lo que guardas en la BD
    }

    /**
     * Elimina un archivo del bucket.
     */
    public function delete(string $path): bool
    {
        return Storage::disk($this->disk)->delete($path);
    }

    /**
     * Devuelve una URL válida para mostrar el archivo en la vista.
     * (funciona con AWS o MinIO configurado con endpoint público)
     */
    public function url(string $path, int $minutes = 60): string
    {
        // Si el bucket no es público, se requiere una URL con firma (temporal).
        // Intentamos generar una temporaryUrl y si falla, hacemos fallback a url().
        try {
            return Storage::disk($this->disk)->temporaryUrl($path, now()->addMinutes($minutes));
        } catch (\Throwable $e) {
            // Puede fallar si el driver no soporta temporaryUrl o si las credenciales no
            // permiten la operación. En ese caso devolvemos la URL pública (si existe)
            // que puede devolver AccessDenied si el objeto/bucket no es público.
            return Storage::disk($this->disk)->url($path);
        }
    }
}
