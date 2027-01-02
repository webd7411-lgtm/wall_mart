<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SoftwareUpdaterService
{
    /** @var callable|null */
    private $launcher;

    public function __construct(?callable $launcher = null)
    {
        $this->launcher = $launcher;
    }

    public function getCurrentVersion(): string
    {
        $candidates = [];

        $infoPath = config('updater.install_info_path');
        if ($infoPath && is_file($infoPath)) {
            $decoded = json_decode((string) file_get_contents($infoPath), true);
            if (is_array($decoded) && !empty($decoded['version']) && is_string($decoded['version'])) {
                $candidates[] = $decoded['version'];
            }
            $siblingVersion = dirname((string) $infoPath).DIRECTORY_SEPARATOR.'version.txt';
            if (is_file($siblingVersion)) {
                $candidates[] = (string) file_get_contents($siblingVersion);
            }
        }

        $versionFiles = config('updater.version_files', []);
        if (is_string($versionFiles)) {
            $versionFiles = [$versionFiles];
        }
        foreach ((array) $versionFiles as $versionFile) {
            if (is_string($versionFile) && $versionFile !== '' && is_file($versionFile)) {
                $candidates[] = (string) file_get_contents($versionFile);
            }
        }

        $candidates[] = (string) config('updater.fallback_version', '1.0.6');

        $best = null;
        foreach ($candidates as $candidate) {
            $version = ltrim(trim((string) $candidate), 'vV');
            if ($version === '' || !preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $version)) {
                continue;
            }
            if ($best === null || version_compare($version, $best, '>')) {
                $best = $version;
            }
        }

        return $best ?? ltrim((string) config('updater.fallback_version', '1.0.6'), 'vV');
    }

    public function getInstallDir(): string
    {
        $parent = dirname(base_path());
        $resolved = realpath($parent);

        return $resolved !== false ? $resolved : $parent;
    }

    public function getBackupDir(): string
    {
        return $this->getInstallDir().DIRECTORY_SEPARATOR.'backups';
    }

    public function getFeedUrl(): string
    {
        $file = config('updater.feed_url_file');
        if ($file && is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            if (is_array($decoded) && !empty($decoded['feed_url']) && is_string($decoded['feed_url'])) {
                return trim($decoded['feed_url']);
            }
        }

        return trim((string) config('updater.default_feed_url', ''));
    }

    public function saveFeedUrl(string $url): void
    {
        $url = trim($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
            throw new RuntimeException('Feed URL must be a valid http:// or https:// URL.');
        }

        $file = (string) config('updater.feed_url_file');
        File::ensureDirectoryExists(dirname($file));
        File::put($file, json_encode([
            'feed_url' => $url,
            'updated_at' => now()->toDateTimeString(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function isRunning(): bool
    {
        $lockFile = (string) config('updater.lock_file');
        if (!is_file($lockFile)) {
            return false;
        }

        $status = $this->getStatus();
        if (!empty($status['done'])) {
            return false;
        }

        $mtime = @filemtime($lockFile);
        if ($mtime === false) {
            return false;
        }

        // Consider a lock stale after 30 minutes
        return (time() - $mtime) < 1800;
    }

    public function getStatus(): array
    {
        $currentVersion = $this->getCurrentVersion();
        $default = [
            'phase' => 'idle',
            'percent' => 0,
            'message' => '',
            'done' => false,
            'success' => false,
            'error' => null,
            'rollback' => null,
            'version' => $currentVersion,
            'updated_at' => null,
        ];

        $statusFile = (string) config('updater.status_file');
        if (!is_file($statusFile)) {
            return $default;
        }

        $decoded = json_decode((string) file_get_contents($statusFile), true);
        if (!is_array($decoded)) {
            return $default;
        }

        return array_merge($default, $decoded);
    }

    public function checkForUpdates(?string $overrideFeedUrl = null): array
    {
        $feedUrl = trim((string) ($overrideFeedUrl ?? $this->getFeedUrl()));
        if ($feedUrl === '' || !filter_var($feedUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $feedUrl)) {
            return [
                'ok' => false,
                'error' => 'Update feed URL is not configured or invalid.',
                'current_version' => $this->getCurrentVersion(),
                'already_running' => $this->isRunning(),
            ];
        }

        try {
            $timeout = max(2, (int) config('updater.timeout', 10));
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($feedUrl);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => 'Could not reach update server: '.$e->getMessage(),
                'current_version' => $this->getCurrentVersion(),
                'already_running' => $this->isRunning(),
            ];
        }

        if (!$response->successful()) {
            return [
                'ok' => false,
                'error' => 'Update server returned HTTP '.$response->status().'.',
                'current_version' => $this->getCurrentVersion(),
                'already_running' => $this->isRunning(),
            ];
        }

        $data = $response->json();
        if (!is_array($data)) {
            return [
                'ok' => false,
                'error' => 'Invalid update manifest JSON.',
                'current_version' => $this->getCurrentVersion(),
                'already_running' => $this->isRunning(),
            ];
        }

        try {
            $manifest = $this->validateManifest($data);
        } catch (RuntimeException $e) {
            return [
                'ok' => false,
                'error' => $e->getMessage(),
                'current_version' => $this->getCurrentVersion(),
                'already_running' => $this->isRunning(),
            ];
        }

        $currentVersion = $this->getCurrentVersion();
        $updateAvailable = version_compare($manifest['version'], $currentVersion, '>');

        return [
            'ok' => true,
            'current_version' => $currentVersion,
            'latest_version' => $manifest['version'],
            'update_available' => $updateAvailable,
            'full_installer_required' => $manifest['full_installer_required'],
            'release_notes' => $manifest['release_notes'],
            'changelog' => $manifest['changelog'],
            'download_url' => $manifest['download_url'],
            'sha256' => $manifest['sha256'],
            'size' => $manifest['size'],
            'released_at' => $manifest['released_at'],
            'already_running' => $this->isRunning(),
        ];
    }

    public function validateManifest(array $data): array
    {
        $versionRaw = isset($data['version']) ? trim((string) $data['version']) : '';
        $version = ltrim($versionRaw, 'vV');
        if ($version === '' || !preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $version)) {
            throw new RuntimeException('Manifest missing valid semver "version".');
        }

        $downloadUrl = isset($data['download_url']) ? trim((string) $data['download_url']) : '';
        if ($downloadUrl === '' || !filter_var($downloadUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $downloadUrl)) {
            throw new RuntimeException('Manifest missing valid "download_url".');
        }

        $sha256 = isset($data['sha256']) ? strtolower(trim((string) $data['sha256'])) : '';
        if (!preg_match('/^[a-f0-9]{64}$/', $sha256)) {
            throw new RuntimeException('Manifest missing valid 64-character "sha256" checksum.');
        }

        $releaseNotes = isset($data['release_notes']) ? trim((string) $data['release_notes']) : '';
        $changelog = isset($data['changelog']) ? trim((string) $data['changelog']) : '';
        if ($releaseNotes === '' && $changelog === '') {
            throw new RuntimeException('Manifest missing "release_notes" or "changelog".');
        }
        if ($releaseNotes === '') {
            $releaseNotes = $changelog;
        }
        if ($changelog === '') {
            $changelog = $releaseNotes;
        }

        $size = null;
        if (isset($data['size']) && $data['size'] !== '' && $data['size'] !== null) {
            if (!is_numeric($data['size']) || (int) $data['size'] < 0) {
                throw new RuntimeException('Manifest "size" must be a non-negative integer.');
            }
            $size = (int) $data['size'];
        }

        $fullInstallerRequired = filter_var($data['full_installer_required'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return [
            'version' => $version,
            'download_url' => $downloadUrl,
            'sha256' => $sha256,
            'release_notes' => $releaseNotes,
            'changelog' => $changelog,
            'size' => $size,
            'full_installer_required' => $fullInstallerRequired,
            'released_at' => isset($data['released_at']) ? (string) $data['released_at'] : null,
        ];
    }

    public function startUpdate(array $checkResult): array
    {
        if ($this->isRunning()) {
            throw new RuntimeException('An update is already in progress.');
        }

        if (empty($checkResult['ok']) || empty($checkResult['update_available'])) {
            throw new RuntimeException('No newer update is available to install.');
        }

        if (!empty($checkResult['full_installer_required'])) {
            throw new RuntimeException('This update requires running the full installer.');
        }

        $scriptPath = (string) config('updater.script_path');
        if (!is_file($scriptPath)) {
            throw new RuntimeException('Updater script not found at: '.$scriptPath);
        }

        $installDir = $this->getInstallDir();
        $version = (string) $checkResult['latest_version'];
        $packageUrl = (string) $checkResult['download_url'];
        $sha256 = (string) $checkResult['sha256'];
        $feedUrl = $this->getFeedUrl();

        $this->writeInitialStatus($version);
        $this->writeLock($version);

        try {
            $this->launchDetachedUpdater($scriptPath, $installDir, $packageUrl, $sha256, $version, $feedUrl);
        } catch (\Throwable $e) {
            $this->removeLock();
            throw new RuntimeException('Failed to launch updater process: '.$e->getMessage(), 0, $e);
        }

        return [
            'ok' => true,
            'message' => 'Update started. Services will restart automatically.',
            'version' => $version,
        ];
    }

    private function writeInitialStatus(string $version): void
    {
        $statusFile = (string) config('updater.status_file');
        File::ensureDirectoryExists(dirname($statusFile));
        File::put($statusFile, json_encode([
            'phase' => 'starting',
            'percent' => 5,
            'message' => 'Launching updater...',
            'done' => false,
            'success' => false,
            'error' => null,
            'rollback' => null,
            'version' => $version,
            'updated_at' => now()->toDateTimeString(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function writeLock(string $version): void
    {
        $lockFile = (string) config('updater.lock_file');
        File::ensureDirectoryExists(dirname($lockFile));
        File::put($lockFile, json_encode([
            'version' => $version,
            'started_at' => now()->toDateTimeString(),
        ], JSON_PRETTY_PRINT));
    }

    private function removeLock(): void
    {
        $lockFile = (string) config('updater.lock_file');
        if (is_file($lockFile)) {
            @unlink($lockFile);
        }
    }

    private function launchDetachedUpdater(
        string $scriptPath,
        string $installDir,
        string $packageUrl,
        string $sha256,
        string $version,
        string $feedUrl
    ): void {
        if ($this->launcher !== null) {
            ($this->launcher)($scriptPath, $installDir, $packageUrl, $sha256, $version, $feedUrl);
            return;
        }

        $psEscape = static fn (string $v): string => "'".str_replace("'", "''", $v)."'";

        $innerCmd = sprintf(
            '& %s -InstallDir %s -PackageUrl %s -Sha256 %s -Version %s',
            $psEscape($scriptPath),
            $psEscape($installDir),
            $psEscape($packageUrl),
            $psEscape($sha256),
            $psEscape($version)
        );
        if ($feedUrl !== '') {
            $innerCmd .= ' -FeedUrl '.$psEscape($feedUrl);
        }

        $encodedInner = base64_encode(mb_convert_encoding($innerCmd, 'UTF-16LE', 'UTF-8'));
        $outerCmd = "Start-Process -FilePath 'powershell.exe' -WindowStyle Hidden -ArgumentList '-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -EncodedCommand {$encodedInner}'";
        $encodedOuter = base64_encode(mb_convert_encoding($outerCmd, 'UTF-16LE', 'UTF-8'));

        $command = "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -EncodedCommand {$encodedOuter}";

        $descriptors = [
            0 => ['file', 'NUL', 'r'],
            1 => ['file', 'NUL', 'w'],
            2 => ['file', 'NUL', 'w'],
        ];

        $process = @proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('proc_open could not start PowerShell.');
        }

        proc_close($process);
    }
}
