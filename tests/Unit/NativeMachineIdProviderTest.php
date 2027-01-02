<?php

namespace Tests\Unit;

use App\Services\Licensing\NativeMachineIdProvider;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class NativeMachineIdProviderTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tmpDir = storage_path('framework/testing/machine-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->tmpDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpDir);
        parent::tearDown();
    }

    public function test_expired_legacy_cache_is_upgraded_without_changing_the_machine_id(): void
    {
        $path = $this->tmpDir.'/machine_id.cache';
        file_put_contents($path, json_encode([
            'id' => 'GS-1A98-F7E0-18B2-EA01',
            'expires_at' => time() - 3600,
        ]));

        $provider = new NativeMachineIdProvider($path);

        $this->assertSame('GS-1A98-F7E0-18B2-EA01', $provider->machineId());
        $this->assertSame('GS-1A98-F7E0-18B2-EA01', $provider->machineId(true));

        $stored = json_decode((string) file_get_contents($path), true);
        $this->assertSame('GS-1A98-F7E0-18B2-EA01', $stored['id']);
        $this->assertTrue($stored['persistent']);
        $this->assertGreaterThan(4000000000, (int) $stored['expires_at']);
    }

    public function test_generated_machine_id_is_stored_permanently(): void
    {
        $path = $this->tmpDir.'/machine_id.cache';
        $provider = new NativeMachineIdProvider($path);

        $id = $provider->machineId();

        $this->assertMatchesRegularExpression('/^GS-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}$/', $id);

        $stored = json_decode((string) file_get_contents($path), true);
        $this->assertSame($id, $stored['id']);
        $this->assertTrue($stored['persistent']);
        $this->assertGreaterThan(4000000000, (int) $stored['expires_at']);

        // A new provider instance (like the next HTTP request) must reuse the stored ID.
        $this->assertSame($id, (new NativeMachineIdProvider($path))->machineId());
    }
}
