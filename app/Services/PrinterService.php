<?php

namespace App\Services;

use App\Helpers\BranchHelper;
use App\Models\SystemSetting;
use RuntimeException;
use Symfony\Component\Process\Process;

class PrinterService
{
    public function isAvailable(): bool
    {
        if (! config('printer.enabled', true)) {
            return false;
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            return false;
        }

        return is_file($this->scriptPath('list-printers.ps1'))
            && is_file($this->scriptPath('print-raw.ps1'));
    }

    /**
     * List installed Windows printer queues.
     *
     * @return array<int, array{name: string, is_default: bool, status: string, shared: bool}>
     */
    public function listPrinters(): array
    {
        if (! $this->isAvailable()) {
            return [];
        }

        $result = $this->runScript('list-printers.ps1', []);
        $raw = trim((string) $result['stdout']);

        if ($raw === '') {
            if ($result['exit_code'] !== 0) {
                throw new RuntimeException($this->errorText($result, 'Could not read the Windows printer list.'));
            }

            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            $start = strpos($raw, '[');
            if ($start !== false) {
                $decoded = json_decode(substr($raw, $start), true);
            }
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('Invalid printer list response from Windows.');
        }

        if (isset($decoded['error'])) {
            throw new RuntimeException((string) $decoded['error']);
        }

        // A single printer can be returned as an object instead of an array.
        if (isset($decoded['name'])) {
            $decoded = [$decoded];
        }

        $printers = [];
        foreach ($decoded as $printer) {
            if (! is_array($printer) || empty($printer['name'])) {
                continue;
            }
            $printers[] = [
                'name' => trim((string) $printer['name']),
                'is_default' => ! empty($printer['is_default']),
                'status' => (string) ($printer['status'] ?? ''),
                'shared' => ! empty($printer['shared']),
            ];
        }

        usort($printers, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $printers;
    }

    /**
     * Send raw ESC/POS bytes to a named Windows printer queue.
     *
     * @return array{success: bool, error: string}
     */
    public function printBytes(string $printer, string $bytes): array
    {
        $printer = trim($printer);

        if ($printer === '') {
            return ['success' => false, 'error' => 'Printer name is empty.'];
        }

        if ($bytes === '') {
            return ['success' => false, 'error' => 'Nothing to print.'];
        }

        if (! $this->isAvailable()) {
            return ['success' => false, 'error' => 'Raw printer support is not available on this server.'];
        }

        $tempDir = storage_path('app/printers');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $tempFile = @tempnam($tempDir, 'kot_');
        if ($tempFile === false) {
            return ['success' => false, 'error' => 'Could not create a temporary print file.'];
        }

        try {
            if (@file_put_contents($tempFile, $bytes) === false) {
                return ['success' => false, 'error' => 'Could not write the temporary print file.'];
            }

            $result = $this->runScript('print-raw.ps1', [
                '-Printer', $printer,
                '-File', $tempFile,
            ]);

            $raw = trim((string) $result['stdout']);
            $decoded = null;
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                if (! is_array($decoded)) {
                    $start = strpos($raw, '{');
                    if ($start !== false) {
                        $decoded = json_decode(substr($raw, $start), true);
                    }
                }
            }

            if (is_array($decoded) && ! empty($decoded['success'])) {
                return ['success' => true, 'error' => ''];
            }

            $error = is_array($decoded) && ! empty($decoded['error'])
                ? (string) $decoded['error']
                : $this->errorText($result, 'The printer could not be reached.');

            return ['success' => false, 'error' => $error];
        } finally {
            @unlink($tempFile);
        }
    }

    public function defaultPrinter(?int $branchId = null): ?string
    {
        $branchId = $branchId ?: BranchHelper::getActiveBranchId();

        try {
            $value = SystemSetting::get((string) config('printer.default_printer_key', 'kot_default_printer'), null, $branchId);
        } catch (\Throwable) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public function setDefaultPrinter(?string $printer, ?int $branchId = null): void
    {
        $branchId = $branchId ?: BranchHelper::getActiveBranchId();
        $printer = trim((string) $printer);

        SystemSetting::set(
            (string) config('printer.default_printer_key', 'kot_default_printer'),
            $printer === '' ? null : $printer,
            $branchId
        );
    }

    private function scriptPath(string $name): string
    {
        return rtrim((string) config('printer.scripts_path', base_path('scripts')), '\\/') . DIRECTORY_SEPARATOR . $name;
    }

    private function powershellPath(): string
    {
        $systemRoot = getenv('SystemRoot') ?: 'C:\\Windows';
        $candidate = $systemRoot . '\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';

        return is_file($candidate) ? $candidate : 'powershell.exe';
    }

    /**
     * @return array{exit_code: int, stdout: string, stderr: string}
     */
    private function runScript(string $script, array $args): array
    {
        $script = $this->scriptPath($script);
        if (! is_file($script)) {
            throw new RuntimeException('Printer script not found: ' . $script);
        }

        $command = array_merge([
            $this->powershellPath(),
            '-NoProfile',
            '-NonInteractive',
            '-ExecutionPolicy', 'Bypass',
            '-File', $script,
        ], $args);

        $process = new Process($command);
        $process->setTimeout((float) config('printer.timeout', 15));
        $process->run();

        return [
            'exit_code' => (int) $process->getExitCode(),
            'stdout' => (string) $process->getOutput(),
            'stderr' => (string) $process->getErrorOutput(),
        ];
    }

    private function errorText(array $result, string $fallback): string
    {
        $stderr = trim((string) ($result['stderr'] ?? ''));
        $stdout = trim((string) ($result['stdout'] ?? ''));

        if ($stderr !== '') {
            return $stderr;
        }
        if ($stdout !== '') {
            return $stdout;
        }

        return $fallback;
    }
}
