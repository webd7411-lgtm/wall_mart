<?php

namespace Tests\Unit;

use App\Services\Licensing\LicenseCodec;
use App\Services\Licensing\LicensePublicKey;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class LicenseCodecTest extends TestCase
{
    private string $privateKey;
    private string $publicKey;
    private string $otherPublicKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->privateKey = file_get_contents(dirname(__DIR__).'/Fixtures/license_test_private.pem');
        $this->publicKey = file_get_contents(dirname(__DIR__).'/Fixtures/license_test_public.pem');
        $this->otherPublicKey = LicensePublicKey::pem();
    }

    public function test_encode_and_decode_roundtrip(): void
    {
        $payload = [
            'v' => 1,
            'license_id' => 'abc-123',
            'starts_at' => '2027-01-01T00:00:00Z',
            'expires_at' => '2027-12-31T23:59:00Z',
            'warning_days' => 10,
            'client' => 'Acme Store',
        ];

        $license = LicenseCodec::encode($payload, $this->privateKey);
        $decoded = LicenseCodec::decode($license, $this->publicKey);

        $this->assertStringStartsWith('GS1.', $license);
        $this->assertSame('abc-123', $decoded['license_id']);
        $this->assertSame('Acme Store', $decoded['client']);
    }

    public function test_tampered_payload_is_rejected(): void
    {
        $license = LicenseCodec::encode($this->minimalPayload(), $this->privateKey);
        $parts = explode('.', $license);

        $tamperedPayload = LicenseCodec::b64UrlEncode(json_encode(array_merge(
            $this->minimalPayload(),
            ['expires_at' => '2099-12-31T23:59:00Z']
        )));
        $tampered = $parts[0].'.'.$tamperedPayload.'.'.$parts[2];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('signature');

        LicenseCodec::decode($tampered, $this->publicKey);
    }

    public function test_license_signed_with_another_key_is_rejected(): void
    {
        $license = LicenseCodec::encode($this->minimalPayload(), $this->privateKey);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('signature');

        LicenseCodec::decode($license, $this->otherPublicKey);
    }

    public function test_malformed_license_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);

        LicenseCodec::decode('not-a-license', $this->publicKey);
    }

    private function minimalPayload(): array
    {
        return [
            'v' => 1,
            'license_id' => 'abc-123',
            'starts_at' => '2027-01-01T00:00:00Z',
            'expires_at' => '2027-12-31T23:59:00Z',
        ];
    }
}
