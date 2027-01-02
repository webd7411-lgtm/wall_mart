<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SoftwareUpdaterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SoftwareUpdateTest extends TestCase
{
    use RefreshDatabase;

    private string $tmpDir;
    private string $fakeScript;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpDir = storage_path('framework/testing/updater-feature-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->tmpDir);
        $this->fakeScript = $this->tmpDir.'/update.ps1';
        file_put_contents($this->fakeScript, "# mock updater\n");
        file_put_contents($this->tmpDir.'/install.json', json_encode(['version' => '1.0.0']));

        config([
            'license.enabled' => false,
            'updater.install_info_path' => $this->tmpDir.'/install.json',
            'updater.feed_url_file' => $this->tmpDir.'/feed_url.json',
            'updater.status_file' => $this->tmpDir.'/status.json',
            'updater.lock_file' => $this->tmpDir.'/update.lock',
            'updater.script_path' => $this->fakeScript,
            'updater.default_feed_url' => 'https://example.com/updates/latest.json',
            'updater.fallback_version' => '1.0.0',
            'updater.version_files' => [$this->tmpDir.'/version.txt'],
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpDir);
        parent::tearDown();
    }

    private function adminUser(): User
    {
        $user = User::factory()->create();
        foreach (['settings.view', 'settings.edit'] as $perm) {
            $p = Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $user->givePermissionTo($p);
        }

        return $user;
    }

    public function test_software_update_page_requires_auth_and_renders_for_admin(): void
    {
        $this->get('/software-update')->assertStatus(302);

        $user = $this->adminUser();
        $this->actingAs($user)
            ->get('/software-update')
            ->assertOk()
            ->assertSee('Software Update')
            ->assertSee('1.0.0');
    }

    public function test_check_endpoint_returns_manifest_and_update_available(): void
    {
        Http::fake([
            'https://example.com/updates/latest.json' => Http::response([
                'version' => '1.0.1',
                'download_url' => 'https://example.com/Gupshup-Restaurant-1.0.1.zip',
                'sha256' => str_repeat('c', 64),
                'release_notes' => 'New feature',
                'full_installer_required' => false,
            ], 200),
        ]);

        $user = $this->adminUser();
        $this->actingAs($user)
            ->postJson('/software-update/check')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'current_version' => '1.0.0',
                'latest_version' => '1.0.1',
                'update_available' => true,
                'full_installer_required' => false,
            ]);
    }

    public function test_install_endpoint_blocks_when_full_installer_required(): void
    {
        $user = $this->adminUser();

        Http::fake([
            'https://example.com/updates/latest.json' => Http::response([
                'version' => '2.0.0',
                'download_url' => 'https://example.com/Gupshup-Restaurant-2.0.0.zip',
                'sha256' => str_repeat('d', 64),
                'release_notes' => 'Major upgrade',
                'full_installer_required' => true,
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson('/software-update/install')
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_install_endpoint_launches_updater(): void
    {
        $user = $this->adminUser();
        $launched = [];
        $this->app->instance(SoftwareUpdaterService::class, new SoftwareUpdaterService(
            function (string $script, string $dir, string $url, string $sha, string $ver) use (&$launched): void {
                $launched = compact('script', 'dir', 'url', 'sha', 'ver');
            }
        ));

        Http::fake([
            'https://example.com/updates/latest.json' => Http::response([
                'version' => '1.0.1',
                'download_url' => 'https://example.com/Gupshup-Restaurant-1.0.1.zip',
                'sha256' => str_repeat('e', 64),
                'release_notes' => 'Patch release',
                'full_installer_required' => false,
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson('/software-update/install')
            ->assertStatus(202)
            ->assertJson([
                'ok' => true,
                'version' => '1.0.1',
            ]);

        $this->assertSame('1.0.1', $launched['ver'] ?? null);
        $this->assertFileExists($this->tmpDir.'/status.json');
        $this->assertFileExists($this->tmpDir.'/update.lock');
    }

    public function test_status_endpoint_returns_progress_json(): void
    {
        file_put_contents($this->tmpDir.'/status.json', json_encode([
            'phase' => 'migrate',
            'percent' => 80,
            'message' => 'Running migrations...',
            'done' => false,
            'success' => false,
            'error' => null,
            'version' => '1.0.1',
        ]));

        $user = $this->adminUser();
        $this->actingAs($user)
            ->getJson('/software-update/status')
            ->assertOk()
            ->assertJson([
                'phase' => 'migrate',
                'percent' => 80,
                'done' => false,
                'version' => '1.0.1',
            ]);
    }

    public function test_software_update_is_blocked_when_license_is_locked(): void
    {
        config(['license.enabled' => true, 'license.mode' => 'file', 'license.file_path' => $this->tmpDir.'/missing.lic']);
        $user = $this->adminUser();

        $this->actingAs($user)
            ->get('/software-update')
            ->assertStatus(423);
    }
}
