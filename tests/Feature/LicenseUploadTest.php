<?php

namespace Tests\Feature;

use App\Services\Licensing\LicenseCodec;
use App\Services\Licensing\LicenseVerifier;
use App\Services\Licensing\MachineIdProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LicenseUploadTest extends TestCase
{
    private string $tmpDir;
    private string $licensePath;
    private string $privateKey;
    private string $publicKey;
    private string $machine = 'GS-1111-2222-3333-4444';

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpDir = storage_path('framework/testing/license-feature-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->tmpDir);
        $this->licensePath = $this->tmpDir.'/license.lic';
        $this->privateKey = file_get_contents(base_path('tests/Fixtures/license_test_private.pem'));
        $this->publicKey = file_get_contents(base_path('tests/Fixtures/license_test_public.pem'));

        config([
            'license.enabled' => true,
            'license.mode' => 'file',
            'license.file_path' => $this->licensePath,
            'license.timezone' => 'Asia/Karachi',
            'license.machine_cache_minutes' => 0,
        ]);

        $machine = $this->machine;
        $this->app->instance(MachineIdProvider::class, new class($machine) implements MachineIdProvider
        {
            public function __construct(private string $machine)
            {
            }

            public function machineId(bool $fresh = false): string
            {
                return $this->machine;
            }
        });
        $this->app->instance(LicenseVerifier::class, new LicenseVerifier($this->publicKey));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpDir);
        parent::tearDown();
    }

    private function licenseContent(array $overrides = []): string
    {
        return LicenseCodec::encode(array_merge([
            'v' => 1,
            'license_id' => 'feature-license',
            'client' => 'Feature Client',
            'machine_id' => $this->machine,
            'starts_at' => '2026-12-01T00:00:00+05:00',
            'expires_at' => '2027-12-31T23:59:00+05:00',
            'warning_days' => 10,
            'warning_minutes' => 14400,
            'grace_days' => 0,
            'grace_minutes' => 0,
            'warning_message' => '{days} days left',
            'lock_message' => 'Renew to continue.',
            'contact' => 'support@example.test',
        ], $overrides), $this->privateKey);
    }

    public function test_status_page_is_open_while_locked_and_shows_machine_id(): void
    {
        $response = $this->get('/license');

        $response->assertOk();
        $response->assertSee($this->machine);
        $response->assertSee('Update License File');
        $response->assertSee('License Required');
    }

    public function test_client_can_upload_a_valid_license_file(): void
    {
        $file = UploadedFile::fake()->createWithContent('license.lic', $this->licenseContent());

        $response = $this->post('/license/upload', ['license_file' => $file]);

        // Successful upload unlocks the software and opens the app again.
        $response->assertRedirect('/home');
        $response->assertSessionHas('license_success');
        $this->assertFileExists($this->licensePath);

        // Unlocked license page requires authentication + license.manage permission.
        $this->get('/license')->assertForbidden();

        $user = \App\Models\User::factory()->create();
        $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'license.manage', 'guard_name' => 'web']);
        $user->givePermissionTo($permission);

        $status = $this->actingAs($user)->get('/license');
        $status->assertOk();
        $status->assertSee('Feature Client');
        $status->assertSee('active');
    }

    public function test_unlocked_updater_health_probe_returns_ok_without_login(): void
    {
        $file = UploadedFile::fake()->createWithContent('license.lic', $this->licenseContent());

        $this->post('/license/upload', ['license_file' => $file])->assertRedirect('/home');

        $this->withHeader('User-Agent', 'GupshupRestaurantInstaller/1.0')
            ->get('/license')
            ->assertOk();
    }

    public function test_upload_rejects_another_machines_license(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'license.lic',
            $this->licenseContent(['machine_id' => 'GS-9999-8888-7777-6666'])
        );

        $response = $this->post('/license/upload', ['license_file' => $file]);

        $response->assertRedirect('/license');
        $response->assertSessionHas('license_error');
        $this->assertFalse(is_file($this->licensePath));
    }

    public function test_upload_rejects_tampered_license(): void
    {
        $file = UploadedFile::fake()->createWithContent('license.lic', 'GS1.bad.signature');

        $response = $this->post('/license/upload', ['license_file' => $file]);

        $response->assertRedirect('/license');
        $response->assertSessionHas('license_error');
        $this->assertFalse(is_file($this->licensePath));
    }
}
