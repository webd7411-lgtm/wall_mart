<?php

namespace Tests\Unit;

use App\Services\SoftwareUpdaterService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class SoftwareUpdaterServiceTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpDir = storage_path('framework/testing/updater-unit-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->tmpDir);

        config([
            'updater.install_info_path' => $this->tmpDir.'/install.json',
            'updater.feed_url_file' => $this->tmpDir.'/feed_url.json',
            'updater.status_file' => $this->tmpDir.'/status.json',
            'updater.lock_file' => $this->tmpDir.'/update.lock',
            'updater.default_feed_url' => 'https://example.com/updates/latest.json',
            'updater.version_files' => [$this->tmpDir.'/version.txt'],
            'updater.fallback_version' => '1.0.0',
            'updater.timeout' => 5,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpDir);
        parent::tearDown();
    }

    public function test_reads_current_version_from_install_json_with_fallback(): void
    {
        $service = new SoftwareUpdaterService();
        $this->assertSame('1.0.0', $service->getCurrentVersion());

        file_put_contents($this->tmpDir.'/install.json', json_encode(['version' => '1.2.3']));
        $this->assertSame('1.2.3', $service->getCurrentVersion());
    }

    public function test_current_version_prefers_newest_version_file_over_stale_install_and_env(): void
    {
        file_put_contents($this->tmpDir.'/install.json', json_encode(['version' => '1.0.5']));
        file_put_contents($this->tmpDir.'/version.txt', "1.0.6\n");

        config(['updater.fallback_version' => '1.0.2']);

        $service = new SoftwareUpdaterService();
        $this->assertSame('1.0.6', $service->getCurrentVersion());
    }

    public function test_saves_and_reads_feed_url(): void
    {
        $service = new SoftwareUpdaterService();
        $this->assertSame('https://example.com/updates/latest.json', $service->getFeedUrl());

        $service->saveFeedUrl('https://updates.gupshup.pk/desktop/latest.json');
        $this->assertSame('https://updates.gupshup.pk/desktop/latest.json', $service->getFeedUrl());
    }

    public function test_rejects_invalid_feed_url(): void
    {
        $service = new SoftwareUpdaterService();
        $this->expectException(RuntimeException::class);
        $service->saveFeedUrl('ftp://invalid-scheme.local/latest.json');
    }

    public function test_validates_manifest_required_fields(): void
    {
        $service = new SoftwareUpdaterService();

        $valid = $service->validateManifest([
            'version' => 'v1.0.1',
            'download_url' => 'https://example.com/Gupshup-Restaurant-1.0.1.zip',
            'sha256' => str_repeat('A', 64),
            'changelog' => 'Bug fixes',
            'size' => 12345,
            'full_installer_required' => false,
        ]);

        $this->assertSame('1.0.1', $valid['version']);
        $this->assertSame(str_repeat('a', 64), $valid['sha256']);
        $this->assertSame('Bug fixes', $valid['release_notes']);
        $this->assertSame(12345, $valid['size']);
        $this->assertFalse($valid['full_installer_required']);
    }

    public function test_rejects_manifest_with_bad_sha256(): void
    {
        $service = new SoftwareUpdaterService();
        $this->expectException(RuntimeException::class);
        $service->validateManifest([
            'version' => '1.0.1',
            'download_url' => 'https://example.com/pkg.zip',
            'sha256' => 'not-a-sha256',
            'release_notes' => 'Notes',
        ]);
    }

    public function test_check_for_updates_compares_semver_and_handles_errors(): void
    {
        file_put_contents($this->tmpDir.'/install.json', json_encode(['version' => '1.0.0']));

        Http::fake([
            'https://example.com/updates/latest.json' => Http::response([
                'version' => '1.0.1',
                'download_url' => 'https://example.com/Gupshup-Restaurant-1.0.1.zip',
                'sha256' => str_repeat('b', 64),
                'release_notes' => '- Added new report',
                'full_installer_required' => false,
            ], 200),
        ]);

        $service = new SoftwareUpdaterService();
        $result = $service->checkForUpdates();

        $this->assertTrue($result['ok']);
        $this->assertTrue($result['update_available']);
        $this->assertSame('1.0.0', $result['current_version']);
        $this->assertSame('1.0.1', $result['latest_version']);

        // Same version => no update available
        file_put_contents($this->tmpDir.'/install.json', json_encode(['version' => '1.0.1']));
        $same = $service->checkForUpdates();
        $this->assertTrue($same['ok']);
        $this->assertFalse($same['update_available']);
    }

    public function test_check_for_updates_handles_http_errors(): void
    {
        file_put_contents($this->tmpDir.'/install.json', json_encode(['version' => '1.0.0']));

        Http::fake([
            'https://example.com/updates/latest.json' => Http::response('Server Error', 500),
        ]);

        $service = new SoftwareUpdaterService();
        $err = $service->checkForUpdates();
        $this->assertFalse($err['ok']);
        $this->assertStringContainsString('500', $err['error']);
    }
}
