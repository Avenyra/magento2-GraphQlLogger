<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Model\Sanitizer;

class DataRedactor
{
    private const string REDACTED = '***REDACTED***';

    private const array SENSITIVE_HEADERS = [
        'authorization',
        'proxy-authorization',
        'cookie',
        'set-cookie',
        'x-api-key',
        'x-auth-token',
        'x-access-token',
        'x-secret-key',
    ];

    private const array SENSITIVE_KEYS = [
        'password',
        'passwd',
        'secret',
        'token',
        'access_token',
        'refresh_token',
        'api_key',
        'apikey',
        'authorization',
        'credit_card',
        'card_number',
        'cvv',
        'cvc',
        'ssn',
        'credentials',
        'private_key',
    ];

    /**
     * Redact sensitive HTTP headers
     *
     * @param array $headers
     * @return array
     */
    public function redactHeaders(array $headers): array
    {
        $sanitized = [];
        foreach ($headers as $name => $value) {
            $lowerName = strtolower((string)$name);
            if ($this->isSensitiveHeader($lowerName)) {
                $sanitized[$name] = self::REDACTED;
            } else {
                $sanitized[$name] = is_string($value) ? $this->redactPatterns($value) : $value;
            }
        }
        return $sanitized;
    }

    /**
     * Recursively redact sensitive keys in an array
     *
     * @param array $data
     * @return array
     */
    public function redactArray(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string)$key);
            if ($this->isSensitiveKey($lowerKey)) {
                $sanitized[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->redactArray($value);
            } elseif (is_string($value)) {
                $sanitized[$key] = $this->redactPatterns($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Redact Bearer tokens and JWTs in raw text
     *
     * @param string $text
     * @return string
     */
    public function redactPatterns(string $text): string
    {
        if ($text === '') {
            return '';
        }

        // Redact Bearer tokens
        $text = (string)preg_replace(
            '/Bearer\s+[A-Za-z0-9\-._~+\/]+=*/i',
            'Bearer ' . self::REDACTED,
            $text
        );

        // Redact JWTs (header.payload.signature)
        $text = (string)preg_replace(
            '/\beyJ[A-Za-z0-9_-]{4,}\.[A-Za-z0-9_-]{4,}\.[A-Za-z0-9_-]{4,}\b/',
            self::REDACTED,
            $text
        );

        return $text;
    }

    /**
     * @param string $lowerName
     * @return bool
     */
    private function isSensitiveHeader(string $lowerName): bool
    {
        foreach (self::SENSITIVE_HEADERS as $sensitive) {
            if ($lowerName === $sensitive || str_contains($lowerName, 'token') || str_contains($lowerName, 'secret') || str_contains($lowerName, 'key')) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param string $lowerKey
     * @return bool
     */
    private function isSensitiveKey(string $lowerKey): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($lowerKey === $sensitive || str_contains($lowerKey, $sensitive)) {
                return true;
            }
        }
        return false;
    }
}
