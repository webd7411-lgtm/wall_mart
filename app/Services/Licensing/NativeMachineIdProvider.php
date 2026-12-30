<?php

namespace App\Services\Licensing;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Builds a stable machine code from OS / hardware identifiers.
 *
 * Windows: Cryptography MachineGuid + motherboard/computer UUID.
 * Linux:   /etc/machine-id + DMI product UUID.
 * macOS:   IOPlatformUUID.
 */
class NativeMachineIdProvider implements MachineIdProvider
{
    private const PLACEHOLDERS = [
        '',
        'NONE',
        'NULL',
        'UNKNOWN',
        'NOT APPLICABLE',
        'TO BE FILLED BY O.E.M.',
        'TO BE FILLED BY OEM',
        'DEFAULT STRING',
        'SYSTEM SERIAL NUMBER',
        '00000000-0000-0000-0000-000000000000',
        'FFFFFFFF-FFFF-FFFF-FFFF-FFFFFFFFFFFF',
        'FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF',
        '03000200-0400-0500-0006-000700080009',
    ];

    private ?string $memo = null;

    public function machineId(bool $fresh = false): string
    {
        if (! $fresh && $this->memo !== null) {
            return $this->memo;
        }

        if (! $fresh && ($cached = $this->readCache()) !== null) {
            return $this->memo = $cached;
        }

        $components = $this->components();

        if ($components === []) {
            $components[] = 'fallback:'.(gethostname() ?: 'unknown').'|'.php_uname('s').'|'.php_uname('m');
        }

        $hash = strtoupper(substr(hash('sha256', 'gs-license-v1|'.implode('|', $components)), 0, 16));
        $id = 'GS-'.implode('-', str_split($hash, 4));

        $this->writeCache($id);

        return $this->memo = $id;
    }

    /**
     * @return array<int, string>
     */
    private function components(): array
    {
        $components = [];

        if (PHP_OS_FAMILY === 'Windows') {
            if ($guid = $this->windowsMachineGuid()) {
                $components[] = 'win-guid:'.$guid;
            }
            if ($uuid = $this->windowsBoardUuid()) {
                $components[] = 'win-board:'.$uuid;
            }
        } elseif (PHP_OS_FAMILY === 'Darwin') {
            if ($uuid = $this->darwinUuid()) {
                $components[] = 'mac:'.$uuid;
            }
        } else {
            foreach ([
                '/etc/machine-id' => 'linux-id',
                '/var/lib/dbus/machine-id' => 'linux-id',
                '/sys/class/dmi/id/product_uuid' => 'linux-board',
            ] as $path => $prefix) {
                $value = $this->normalise(@file_get_contents($path) ?: '');
                if ($value !== null) {
                    $components[] = $prefix.':'.$value;
                    break;
                }
            }
            $board = $this->normalise(@file_get_contents('/sys/class/dmi/id/product_uuid') ?: '');
            if ($board !== null) {
                $components[] = 'linux-board:'.$board;
            }
        }

        return array_values(array_unique($components));
    }

    private function windowsMachineGuid(): ?string
    {
        $output = $this->runProcess([
            'reg', 'query', 'HKLM\SOFTWARE\Microsoft\Cryptography', '/v', 'MachineGuid',
        ]);

        if (preg_match('/MachineGuid\s+REG_SZ\s+([^\r\n]+)/i', $output, $matches)) {
            return $this->normalise($matches[1]);
        }

        return null;
    }

    private function windowsBoardUuid(): ?string
    {
        $output = $this->runProcess([
            'powershell.exe', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass',
            '-Command', '(Get-CimInstance -ClassName Win32_ComputerSystemProduct -ErrorAction SilentlyContinue).UUID',
        ], 10.0);

        foreach (preg_split('/\r\n|\r|\n/', $output) ?: [] as $line) {
            $value = $this->normalise($line);
            if ($value !== null && preg_match('/^[0-9A-F-]{16,}$/', $value)) {
                return $value;
            }
        }

        $output = $this->runProcess(['wmic', 'csproduct', 'get', 'uuid', '/value']);
        if (preg_match('/UUID\s*=\s*([^\r\n]+)/i', $output, $matches)) {
            return $this->normalise($matches[1]);
        }

        return null;
    }

    private function darwinUuid(): ?string
    {
        $output = $this->runProcess(['ioreg', '-rd1', '-c', 'IOPlatformExpertDevice']);
        if (preg_match('/"IOPlatformUUID"\s*=\s*"([^"]+)"/', $output, $matches)) {
            return $this->normalise($matches[1]);
        }

        return null;
    }

    /**
     * @param  array<int, string>  $command
     */
    private function runProcess(array $command, float $timeout = 5.0): string
    {
        try {
            $process = new Process($command);
            $process->setTimeout($timeout);
            $process->run();

            if (! $process->isSuccessful()) {
                return '';
            }

            return trim($process->getOutput());
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function normalise(string $value): ?string
    {
        $value = strtoupper(trim($value, " \t\n\r\0\x0B\"'"));

        if (in_array($value, self::PLACEHOLDERS, true)) {
            return null;
        }

        if (strlen($value) < 8 || preg_match('/^0+$/', str_replace('-', '', $value))) {
            return null;
        }

        return $value;
    }

    private function cachePath(): string
    {
        return storage_path('app/license/machine_id.cache');
    }

    private function readCache(): ?string
    {
        $path = $this->cachePath();

        if (! is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || empty($data['id']) || empty($data['expires_at'])) {
            return null;
        }

        if ((int) $data['expires_at'] < time()) {
            return null;
        }

        if (! preg_match('/^GS-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}$/', (string) $data['id'])) {
            return null;
        }

        return (string) $data['id'];
    }

    private function writeCache(string $id): void
    {
        $minutes = (int) config('license.machine_cache_minutes', 360);
        if ($minutes <= 0) {
            return;
        }

        try {
            $path = $this->cachePath();
            File::ensureDirectoryExists(dirname($path), 0755);
            @file_put_contents($path, json_encode([
                'id' => $id,
                'expires_at' => time() + ($minutes * 60),
            ]), LOCK_EX);
        } catch (\Throwable $e) {
            // A cache failure should never lock the user out.
        }
    }
}
