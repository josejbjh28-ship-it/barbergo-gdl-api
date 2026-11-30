<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Servicio estándar JWT (RFC 7519 - HS256) con expiración y revocación en logout.
 */
class JwtService
{
    public static function ttlMinutes(): int
    {
        return max(5, (int) env('JWT_TTL_MINUTES', 1440)); // 24 horas por defecto
    }

    public static function ttlSeconds(): int
    {
        return self::ttlMinutes() * 60;
    }

    private static function secret(): string
    {
        $secret = (string) (env('JWT_SECRET') ?: config('app.key', 'barbergo-jwt-secret-key'));
        if (str_starts_with($secret, 'base64:')) {
            $decoded = base64_decode(substr($secret, 7), true);
            if ($decoded !== false) {
                return $decoded;
            }
        }
        return $secret;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    /**
     * Genera un token JWT firmado con HS256 y fecha de expiración.
     */
    public static function generate(User $user, ?int $ttlSeconds = null): array
    {
        $now = time();
        $ttl = $ttlSeconds ?? self::ttlSeconds();
        $exp = $now + $ttl;
        $jti = (string) Str::uuid();

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => config('app.url', 'barbergo-api'),
            'sub' => $user->id,
            'email' => $user->email,
            'rol' => $user->rol,
            'barberia_id' => $user->barberia_id,
            'iat' => $now,
            'exp' => $exp,
            'jti' => $jti,
        ];

        $headerEncoded = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));
        $signature = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", self::secret(), true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return [
            'token' => "{$headerEncoded}.{$payloadEncoded}.{$signatureEncoded}",
            'expires_in' => $ttl,
            'expires_at' => date('c', $exp),
            'jti' => $jti,
        ];
    }

    /**
     * Valida firma, expiración y revocación de un JWT.
     * Retorna ['valid' => true, 'payload' => array] o ['valid' => false, 'error' => string].
     */
    public static function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return ['valid' => false, 'error' => 'Formato de token JWT inválido.'];
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;

        $expectedSig = self::base64UrlEncode(
            hash_hmac('sha256', "{$headerB64}.{$payloadB64}", self::secret(), true)
        );

        if (!hash_equals($expectedSig, $signatureB64)) {
            return ['valid' => false, 'error' => 'Firma de token JWT inválida.'];
        }

        $payloadJson = self::base64UrlDecode($payloadB64);
        $payload = is_string($payloadJson) ? json_decode($payloadJson, true) : null;
        if (!is_array($payload) || empty($payload['sub']) || empty($payload['exp'])) {
            return ['valid' => false, 'error' => 'Payload de token JWT corrupto.'];
        }

        if ((int) $payload['exp'] < time()) {
            return ['valid' => false, 'error' => 'El token JWT ha expirado. Inicia sesión nuevamente.'];
        }

        if (!empty($payload['jti']) && Cache::has("jwt_revoked_{$payload['jti']}")) {
            return ['valid' => false, 'error' => 'El token JWT fue revocado (sesión cerrada).'];
        }

        return ['valid' => true, 'payload' => $payload];
    }

    /**
     * Revoca un JWT hasta su fecha de expiración (usado en logout).
     */
    public static function revoke(?string $token): void
    {
        if (!$token) {
            return;
        }
        $decoded = self::decode($token);
        if ($decoded['valid'] && !empty($decoded['payload']['jti'])) {
            $remaining = max(60, (int) $decoded['payload']['exp'] - time());
            Cache::put("jwt_revoked_{$decoded['payload']['jti']}", true, $remaining);
        }
    }

    public static function looksLikeJwt(?string $token): bool
    {
        return is_string($token) && substr_count($token, '.') === 2;
    }
}
