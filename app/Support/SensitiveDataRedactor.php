<?php

namespace App\Support;

class SensitiveDataRedactor
{
    /**
     * Substrings that mark a key as sensitive (case-insensitive).
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEY_PATTERNS = [
        'password',
        'passwd',
        'secret',
        'token',
        'signature',
        'authorization',
        'api_key',
        'api_secret',
        'private_key',
        'card_number',
        'cardnumber',
        'cvv',
        'cvc',
        'otp',
        'pin',
        'verification_code',
        'login_code',
    ];

    /**
     * Recursively replace sensitive values with a redaction marker.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function redact(array $data): array
    {
        $redacted = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && self::isSensitive($key)) {
                $redacted[$key] = '[REDACTED]';

                continue;
            }

            $redacted[$key] = is_array($value) ? self::redact($value) : $value;
        }

        return $redacted;
    }

    private static function isSensitive(string $key): bool
    {
        $normalized = mb_strtolower($key);

        foreach (self::SENSITIVE_KEY_PATTERNS as $pattern) {
            if (str_contains($normalized, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
