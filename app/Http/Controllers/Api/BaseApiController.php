<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class BaseApiController extends Controller
{
    protected function respondOk(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        $payload = ['success' => true];
        if ($message !== null) {
            $payload['message'] = $message;
        }
        if ($data !== null) {
            $payload['data'] = $data;
        }
        return response()->json($payload, $status);
    }

    protected function respondCreated(mixed $data = null, ?string $message = 'Recurso creado exitosamente.'): JsonResponse
    {
        return $this->respondOk($data, $message, 201);
    }

    protected function respondNoContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    protected function respondError(string $message, int $status = 400, mixed $errors = null): JsonResponse
    {
        $payload = [
            'success' => false,
            'error' => $message,
        ];
        if ($errors !== null) {
            $payload['errors'] = $errors;
        }
        return response()->json($payload, $status);
    }

    protected function respondForbidden(string $message = 'Acceso no autorizado para este recurso o rol.'): JsonResponse
    {
        return $this->respondError($message, 403);
    }

    protected function respondNotFound(string $message = 'Recurso no encontrado.'): JsonResponse
    {
        return $this->respondError($message, 404);
    }

    /**
     * Obtener el usuario autenticado priorizando el guard Sanctum para API tokens.
     */
    protected function apiUser(\Illuminate\Http\Request $request): ?\App\Models\User
    {
        return $request->user('sanctum') ?? $request->user();
    }
}
