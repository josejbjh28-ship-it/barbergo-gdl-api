<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Integración con API externa de almacenamiento de imágenes (Cloudinary REST API).
 * Guarda únicamente URL pública y public_id externo en la base de datos.
 */
class CloudinaryService
{
    private static function credentials(): array
    {
        $cloudUrl = (string) config('services.cloudinary.url', '');
        if ($cloudUrl && preg_match('#^cloudinary://([^:]+):([^@]+)@(.+)$#', trim($cloudUrl), $m)) {
            return [
                'api_key' => $m[1],
                'api_secret' => $m[2],
                'cloud_name' => $m[3],
                'folder' => config('services.cloudinary.folder', 'barbergo_gdl'),
            ];
        }

        return [
            'cloud_name' => trim((string) config('services.cloudinary.cloud_name', '')),
            'api_key' => trim((string) config('services.cloudinary.api_key', '')),
            'api_secret' => trim((string) config('services.cloudinary.api_secret', '')),
            'folder' => trim((string) config('services.cloudinary.folder', 'barbergo_gdl')),
        ];
    }

    public static function isConfigured(): bool
    {
        $c = self::credentials();
        return !empty($c['cloud_name']) && !empty($c['api_key']) && !empty($c['api_secret']);
    }

    /**
     * Sube una imagen a Cloudinary y retorna URL segura + public_id.
     */
    public static function upload(UploadedFile $file, string $subfolder = 'general'): array
    {
        $c = self::credentials();

        if (!self::isConfigured()) {
            return [
                'success' => false,
                'message' => 'Cloudinary no está configurado. Define CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY y CLOUDINARY_API_SECRET en .env.',
            ];
        }

        $folder = trim($c['folder'], '/') . '/' . trim($subfolder, '/');
        $timestamp = time();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $convertToJpg = in_array($ext, ['heic', 'heif', 'tif', 'tiff', 'bmp'], true);

        // Firma SHA-1 requerida por Cloudinary Upload API (parámetros ordenados alfabéticamente)
        $signParams = [
            'folder' => $folder,
            'timestamp' => $timestamp,
        ];
        if ($convertToJpg) {
            $signParams['format'] = 'jpg';
        }
        ksort($signParams);
        $pairs = [];
        foreach ($signParams as $k => $v) {
            $pairs[] = "{$k}={$v}";
        }
        $signature = sha1(implode('&', $pairs) . $c['api_secret']);

        try {
            $endpoint = "https://api.cloudinary.com/v1_1/{$c['cloud_name']}/image/upload";
            $realPath = $file->getRealPath();
            if (!$realPath || !is_readable($realPath)) {
                return [
                    'success' => false,
                    'message' => 'No se pudo leer el archivo temporal de la imagen.',
                ];
            }

            $contents = file_get_contents($realPath);
            if ($contents === false) {
                return [
                    'success' => false,
                    'message' => 'Error al leer el contenido de la imagen.',
                ];
            }

            $originalName = $file->getClientOriginalName() ?: ('imagen_' . time() . '.' . $ext);

            $postData = [
                'api_key' => $c['api_key'],
                'timestamp' => $timestamp,
                'folder' => $folder,
                'signature' => $signature,
            ];
            if ($convertToJpg) {
                $postData['format'] = 'jpg';
            }

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(30)
                ->attach('file', $contents, $originalName)
                ->post($endpoint, $postData);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'url' => $data['secure_url'] ?? $data['url'],
                    'public_id' => $data['public_id'],
                    'formato' => $data['format'] ?? $file->getClientOriginalExtension(),
                    'bytes' => $data['bytes'] ?? $file->getSize(),
                    'proveedor' => 'cloudinary',
                ];
            }

            Log::error('Cloudinary upload error: ' . $response->body());
            return [
                'success' => false,
                'message' => 'Error al subir imagen a Cloudinary: ' . ($response->json('error.message') ?? $response->status()),
            ];
        } catch (\Exception $e) {
            Log::error('Cloudinary upload exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Excepción al conectar con Cloudinary: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Elimina una imagen en Cloudinary por su public_id.
     */
    public static function destroy(?string $publicId): array
    {
        if (empty($publicId)) {
            return ['success' => true, 'message' => 'Sin public_id externo que eliminar.'];
        }

        $c = self::credentials();
        if (!self::isConfigured()) {
            return ['success' => false, 'message' => 'Cloudinary no está configurado en el servidor.'];
        }

        $timestamp = time();
        $paramsToSign = "public_id={$publicId}&timestamp={$timestamp}";
        $signature = sha1($paramsToSign . $c['api_secret']);

        try {
            $endpoint = "https://api.cloudinary.com/v1_1/{$c['cloud_name']}/image/destroy";

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->asForm()
                ->post($endpoint, [
                    'public_id' => $publicId,
                    'api_key' => $c['api_key'],
                    'timestamp' => $timestamp,
                    'signature' => $signature,
                ]);

            if ($response->successful()) {
                $result = $response->json('result');
                return [
                    'success' => in_array($result, ['ok', 'not found'], true),
                    'result' => $result,
                    'message' => "Cloudinary destroy: {$result}",
                ];
            }

            Log::error('Cloudinary destroy error: ' . $response->body());
            return [
                'success' => false,
                'message' => 'Error eliminando imagen en Cloudinary: ' . ($response->json('error.message') ?? $response->status()),
            ];
        } catch (\Exception $e) {
            Log::error('Cloudinary destroy exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Excepción eliminando en Cloudinary: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Sube una imagen a Cloudinary si está configurado; de lo contrario la guarda en public/uploads/{subfolder}.
     * Retorna ['path' => string, 'public_id' => ?string].
     */
    public static function uploadOrLocal(UploadedFile $file, string $subfolder, string $prefix = 'img'): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'jpg';
        $isVideo = in_array($ext, ['mp4', 'mov', 'webm'], true);

        if (!$isVideo && self::isConfigured()) {
            $up = self::upload($file, $subfolder);
            if (!empty($up['success'])) {
                return [
                    'path' => $up['url'],
                    'public_id' => $up['public_id'],
                ];
            }
        }

        $dir = public_path('uploads/' . trim($subfolder, '/'));
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filename = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
        $file->move($dir, $filename);

        return [
            'path' => 'uploads/' . trim($subfolder, '/') . '/' . $filename,
            'public_id' => null,
        ];
    }
}
