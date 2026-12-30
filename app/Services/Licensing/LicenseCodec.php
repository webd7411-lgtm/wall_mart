<?php

namespace App\Services\Licensing;

use JsonException;
use RuntimeException;

/**
 * License file format: GS1.<base64url(json payload)>.<base64url(rsa-sha256 signature)>
 */
class LicenseCodec
{
    public const PREFIX = 'GS1';

    public static function encode(array $payload, string $privateKeyPem): string
    {
        $json = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $payloadPart = self::b64UrlEncode($json);
        $signingInput = self::PREFIX.'.'.$payloadPart;

        $privateKey = openssl_pkey_get_private($privateKeyPem);
        if ($privateKey === false) {
            throw new RuntimeException('Invalid license private key: '.self::opensslError());
        }

        $signature = '';
        if (! openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign license: '.self::opensslError());
        }

        return $signingInput.'.'.self::b64UrlEncode($signature);
    }

    /**
     * @throws RuntimeException when the license is malformed, tampered with or has an invalid signature.
     */
    public static function decode(string $license, string $publicKeyPem): array
    {
        $license = trim($license);
        $parts = explode('.', $license);

        if (count($parts) !== 3 || $parts[0] !== self::PREFIX || $parts[1] === '' || $parts[2] === '') {
            throw new RuntimeException('Invalid license format.');
        }

        $json = self::b64UrlDecode($parts[1]);
        $signature = self::b64UrlDecode($parts[2]);

        if ($json === false || $signature === false) {
            throw new RuntimeException('Invalid license encoding.');
        }

        $publicKey = openssl_pkey_get_public($publicKeyPem);
        if ($publicKey === false) {
            throw new RuntimeException('Invalid license public key.');
        }

        $verified = openssl_verify($parts[0].'.'.$parts[1], $signature, $publicKey, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException('License signature verification failed.');
        }

        try {
            $payload = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Invalid license payload.');
        }

        if (! is_array($payload)) {
            throw new RuntimeException('Invalid license payload.');
        }

        if (($payload['v'] ?? null) !== 1) {
            throw new RuntimeException('Unsupported license version.');
        }

        foreach (['license_id', 'starts_at', 'expires_at'] as $key) {
            if (empty($payload[$key]) || ! is_string($payload[$key])) {
                throw new RuntimeException('License is missing required field: '.$key);
            }
        }

        return $payload;
    }

    public static function b64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function b64UrlDecode(string $data)
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    private static function opensslError(): string
    {
        $error = openssl_error_string();

        return $error ?: 'unknown OpenSSL error';
    }
}
