<?php

namespace App\Services\Licensing;

class LicenseVerifier
{
    public function __construct(private string $publicKeyPem)
    {
    }

    public function verify(string $license): array
    {
        return LicenseCodec::decode($license, $this->publicKeyPem);
    }

    public function publicKeyPem(): string
    {
        return $this->publicKeyPem;
    }
}
