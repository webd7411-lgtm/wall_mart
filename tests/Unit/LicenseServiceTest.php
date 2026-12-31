<?php

namespace Tests\Unit;

use App\Services\LicenseService;
use App\Services\Licensing\LicenseCodec;
use App\Services\Licensing\LicenseVerifier;
use App\Services\Licensing\MachineIdProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class LicenseServiceTest extends TestCase
{
    private string $tmpDir;
    private string $licensePath;
    private string $privateKey;
    private string $publicKey;
    private string $machine = 'GS-AAAA-BBBB-CCCC-DDDD';

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpDir = storage_path('framework/testing/license-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->tmpDir);
        $this->licensePath = $this->tmpDir.'/license.lic';
        $this->privateKey = file_get_contents(base_path('tests/Fixtures/license_test_private.pem'));
        $this->publicKey = file_get_contents(base_path('tests/Fixtures/license_test_public.pem'));

        config([
            'license.enabled' => true,
            'license.mode' => 'file',
            'license.file_path' => $this->licensePath,
            'license.timezone' => 'Asia/Karachi',
            'license.warning_days' => 10,
            'license.grace_days' => 0,
            'license.lock_message' => 'License expired. Please contact support to renew.',
            'license.not_started_message' => 'License is not active yet.',
            'license.contact' => 'support@example.test',
            'license.machine_cache_minutes' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        File::deleteDirectory($this->tmpDir);
        parent::tearDown();
    }

    private function provider(?string $id = null): MachineIdProvider
    {
        $id = $id ?? $this->machine;

        return new class($id) implements MachineIdProvider
        {
            public function __construct(private string $id)
            {
            }

            public function machineId(bool $fresh = false): string
            {
                return $this->id;
            }
        };
    }

    private function service(?string $id = null): LicenseService
    {
        return new LicenseService($this->provider($id), new LicenseVerifier($this->publicKey));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'v' => 1,
            'license_id' => 'test-license',
            'client' => 'Test Client',
            'machine_id' => $this->machine,
            'issued_at' => '2026-12-01T00:00:00Z',
            'starts_at' => '2027-01-01T00:00:00+05:00',
            'expires_at' => '2027-12-31T23:59:00+05:00',
            'warning_days' => 10,
            'warning_minutes' => 10 * 1440,
            'grace_days' => 0,
            'grace_minutes' => 0,
            'warning_message' => '{days} days left',
            'grace_message' => 'License expired — grace period ends {date}',
            'lock_message' => 'Renew to continue.',
            'contact' => 'support@example.test',
        ], $overrides);
    }

    private function writeLicense(array $overrides = []): void
    {
        file_put_contents($this->licensePath, LicenseCodec::encode($this->payload($overrides), $this->privateKey));
    }

    private function at(string $dateTime): void
    {
        Carbon::setTestNow(Carbon::parse($dateTime, 'Asia/Karachi'));
    }

    public function test_valid_signed_license_is_active(): void
    {
        $this->at('2027-06-01 12:00:00');
        $this->writeLicense();

        $status = $this->service()->evaluate();

        $this->assertSame('active', $status['state']);
        $this->assertFalse($status['locked']);
        $this->assertFalse($status['warning']);
        $this->assertSame('Test Client', $status['client']);
        $this->assertSame('file', $status['source']);
    }

    public function test_warning_starts_requested_days_before_expiry(): void
    {
        $this->writeLicense();

        $this->at('2027-12-20 23:59:00');
        $before = $this->service()->evaluate();
        $this->assertSame('active', $before['state']);
        $this->assertFalse($before['warning']);

        $this->at('2027-12-21 23:59:00');
        $status = $this->service()->evaluate();
        $this->assertSame('active', $status['state']);
        $this->assertTrue($status['warning']);
        $this->assertSame(10, $status['days_left']);
        $this->assertSame('10 days left', $status['warning_text']);
    }

    public function test_warning_window_can_be_set_in_minutes_for_short_tests(): void
    {
        $this->writeLicense([
            'starts_at' => '2026-12-29T00:00:00+05:00',
            'expires_at' => '2027-01-01T12:00:00+05:00',
            'warning_days' => 0,
            'warning_minutes' => 120,
        ]);

        $this->at('2027-01-01 09:00:00');
        $this->assertFalse($this->service()->evaluate()['warning']);

        $this->at('2027-01-01 10:30:00');
        $status = $this->service()->evaluate();
        $this->assertTrue($status['warning']);
        $this->assertSame(120, $status['warning_minutes']);
        $this->assertSame(1, $status['days_left']);
    }

    public function test_expired_license_is_locked_without_touching_the_file(): void
    {
        $this->writeLicense();
        $this->at('2028-01-01 00:00:01');

        $service = $this->service();
        $status = $service->evaluate();

        $this->assertSame('expired', $status['state']);
        $this->assertTrue($status['locked']);
        $this->assertSame('License Expired', $status['title']);
        $this->assertSame('Renew to continue.', $status['message']);
        $this->assertFileExists($this->licensePath);
    }

    public function test_grace_period_keeps_software_usable_until_it_ends(): void
    {
        $this->writeLicense([
            'starts_at' => '2026-12-29T00:00:00+05:00',
            'expires_at' => '2027-01-01T12:00:00+05:00',
            'grace_days' => 0,
            'grace_minutes' => 120,
        ]);

        $this->at('2027-01-01 12:30:00');
        $grace = $this->service()->evaluate();
        $this->assertSame('grace', $grace['state']);
        $this->assertFalse($grace['locked']);
        $this->assertTrue($grace['warning']);
        $this->assertNotNull($grace['grace_until']);

        $this->at('2027-01-01 14:01:00');
        $expired = $this->service()->evaluate();
        $this->assertSame('expired', $expired['state']);
        $this->assertTrue($expired['locked']);
    }

    public function test_license_before_start_date_is_locked(): void
    {
        $this->writeLicense();
        $this->at('2026-12-31 23:59:00');

        $status = $this->service()->evaluate();

        $this->assertSame('not_started', $status['state']);
        $this->assertTrue($status['locked']);
        $this->assertSame('License Not Active', $status['title']);
    }

    public function test_license_for_another_machine_is_rejected(): void
    {
        $this->writeLicense(['machine_id' => 'GS-9999-8888-7777-6666']);
        $this->at('2027-06-01 12:00:00');

        $status = $this->service()->evaluate();

        $this->assertSame('machine_mismatch', $status['state']);
        $this->assertTrue($status['locked']);
        $this->assertSame('License Not Valid For This PC', $status['title']);
    }

    public function test_license_without_machine_id_works_on_any_pc(): void
    {
        $this->writeLicense(['machine_id' => null]);
        $this->at('2027-06-01 12:00:00');

        $status = $this->service(null)->evaluate();

        $this->assertSame('active', $status['state']);
        $this->assertFalse($status['machine_bound']);
    }

    public function test_missing_license_file_is_locked(): void
    {
        $this->at('2027-06-01 12:00:00');

        $status = $this->service()->evaluate();

        $this->assertSame('unlicensed', $status['state']);
        $this->assertTrue($status['locked']);
    }

    public function test_tampered_license_file_is_invalid(): void
    {
        $license = LicenseCodec::encode($this->payload(), $this->privateKey);
        $parts = explode('.', $license);
        $parts[2] = LicenseCodec::b64UrlEncode('tampered-signature');
        file_put_contents($this->licensePath, implode('.', $parts));

        $this->at('2027-06-01 12:00:00');
        $status = $this->service()->evaluate();

        $this->assertSame('invalid', $status['state']);
        $this->assertTrue($status['locked']);
    }

    public function test_install_license_replaces_file_for_matching_machine(): void
    {
        $this->at('2027-06-01 12:00:00');
        $license = LicenseCodec::encode($this->payload(), $this->privateKey);

        $payload = $this->service()->installLicense($license);

        $this->assertSame('test-license', $payload['license_id']);
        $this->assertFileExists($this->licensePath);
        $this->assertSame('active', $this->service()->evaluate()['state']);
    }

    public function test_install_license_rejects_another_machines_license(): void
    {
        $license = LicenseCodec::encode($this->payload(['machine_id' => 'GS-9999-8888-7777-6666']), $this->privateKey);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('different computer');

        $this->service()->installLicense($license);
    }

    public function test_install_license_rejects_tampered_content(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid license file');

        $this->service()->installLicense('GS1.bad.signature');
    }

    public function test_env_mode_still_works_for_hosted_installations(): void
    {
        config([
            'license.mode' => 'env',
            'license.starts_at' => '2027-01-01 00:00',
            'license.expires_at' => '2027-12-31 23:59',
        ]);

        $this->at('2027-06-01 12:00:00');
        $active = $this->service()->evaluate();
        $this->assertSame('active', $active['state']);
        $this->assertFalse($active['locked']);
        $this->assertSame('env', $active['source']);

        $this->at('2028-01-01 00:00:01');
        $expired = $this->service()->evaluate();
        $this->assertSame('expired', $expired['state']);
        $this->assertTrue($expired['locked']);
    }

    public function test_disabled_license_never_locks(): void
    {
        config(['license.enabled' => false]);

        $status = $this->service()->evaluate();

        $this->assertSame('disabled', $status['state']);
        $this->assertFalse($status['locked']);
    }
}
