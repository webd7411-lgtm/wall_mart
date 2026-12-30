<?php

namespace App\Services;

use App\Services\Licensing\LicenseVerifier;
use App\Services\Licensing\MachineIdProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use RuntimeException;
use Throwable;

class LicenseService
{
    public function __construct(
        private MachineIdProvider $machineIds,
        private LicenseVerifier $verifier
    ) {
    }

    public function mode(): string
    {
        return strtolower((string) config('license.mode', 'env')) === 'file' ? 'file' : 'env';
    }

    public function timezone(): string
    {
        return (string) config('license.timezone', 'Asia/Karachi');
    }

    public function now(): Carbon
    {
        return Carbon::now($this->timezone());
    }

    public function licenseFile(): string
    {
        return (string) config('license.file_path', storage_path('app/license/license.lic'));
    }

    public function machineCode(bool $fresh = false): string
    {
        return $this->machineIds->machineId($fresh);
    }

    private function parseDate($value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value, $this->timezone())->setTimezone($this->timezone());
        } catch (Throwable $e) {
            return null;
        }
    }

    private function formatDate(?Carbon $date): ?string
    {
        return $date ? $date->format('d M Y, h:i A') : null;
    }

    /**
     * Full evaluated license status.
     *
     * States: disabled, active, not_started, grace, expired, unlicensed,
     * invalid, machine_mismatch.
     */
    public function evaluate(): array
    {
        $defaults = [
            'source' => $this->mode(),
            'client' => null,
            'license_id' => null,
            'starts_at' => null,
            'expires_at' => null,
            'grace_until' => null,
            'warning_minutes' => max(0, (int) config('license.warning_days', 10)) * 1440,
            'grace_minutes' => max(0, (int) config('license.grace_days', 0)) * 1440,
            'warning_message' => (string) config('license.warning_message', '{days} days left'),
            'grace_message' => (string) config('license.grace_message', 'License expired — grace period ends {date}'),
            'lock_message' => (string) config('license.lock_message', 'License expired. Please contact support to renew.'),
            'contact' => (string) config('license.contact', ''),
            'machine_bound' => false,
        ];

        if (! config('license.enabled', false)) {
            return $this->makeStatus('disabled', false, false, $defaults);
        }

        if ($defaults['source'] === 'file') {
            $path = $this->licenseFile();

            if (! is_file($path)) {
                return $this->makeStatus('unlicensed', true, false, array_merge($defaults, [
                    'title' => 'License Required',
                    'message' => 'No license file found. Please upload your license file.',
                ]));
            }

            try {
                $payload = $this->verifier->verify((string) @file_get_contents($path));
            } catch (Throwable $e) {
                Log::warning('License verification failed: '.$e->getMessage());

                return $this->makeStatus('invalid', true, false, array_merge($defaults, [
                    'title' => 'License Invalid',
                    'message' => 'The license file is invalid or damaged. Please upload a valid license file.',
                ]));
            }

            $config = array_merge($defaults, [
                'client' => isset($payload['client']) ? (string) $payload['client'] : null,
                'license_id' => (string) $payload['license_id'],
                'starts_at' => $this->parseDate($payload['starts_at'] ?? null),
                'expires_at' => $this->parseDate($payload['expires_at'] ?? null),
                'warning_minutes' => isset($payload['warning_minutes'])
                    ? max(0, (int) $payload['warning_minutes'])
                    : max(0, (int) ($payload['warning_days'] ?? config('license.warning_days', 10))) * 1440,
                'grace_minutes' => isset($payload['grace_minutes'])
                    ? max(0, (int) $payload['grace_minutes'])
                    : max(0, (int) ($payload['grace_days'] ?? config('license.grace_days', 0))) * 1440,
                'warning_message' => (string) ($payload['warning_message'] ?? $defaults['warning_message']),
                'grace_message' => (string) ($payload['grace_message'] ?? $defaults['grace_message']),
                'lock_message' => (string) ($payload['lock_message'] ?? $defaults['lock_message']),
                'contact' => (string) ($payload['contact'] ?? $defaults['contact']),
                'machine_bound' => ! empty($payload['machine_id']),
            ]);

            if (! $config['starts_at'] || ! $config['expires_at']) {
                return $this->makeStatus('invalid', true, false, array_merge($config, [
                    'title' => 'License Invalid',
                    'message' => 'The license file contains invalid dates. Please upload a valid license file.',
                ]));
            }

            if (! empty($payload['machine_id'])) {
                $licensedMachine = strtoupper(trim((string) $payload['machine_id']));
                $currentMachine = strtoupper($this->machineIds->machineId());

                if (! hash_equals($licensedMachine, $currentMachine)) {
                    return $this->makeStatus('machine_mismatch', true, false, array_merge($config, [
                        'title' => 'License Not Valid For This PC',
                        'message' => 'This license is registered to a different computer. Please contact support with this PC\'s Machine ID to get a new license.',
                    ]));
                }
            }
        } else {
            $config = $defaults;
            $config['starts_at'] = $this->parseDate(config('license.starts_at'));
            $config['expires_at'] = $this->parseDate(config('license.expires_at'));

            if (! $config['starts_at'] && ! $config['expires_at']) {
                return $this->makeStatus('disabled', false, false, $config);
            }
        }

        $now = $this->now();
        $start = $config['starts_at'];
        $expires = $config['expires_at'];

        if ($start && $now->lt($start)) {
            return $this->makeStatus('not_started', true, false, array_merge($config, [
                'title' => 'License Not Active',
                'message' => (string) config('license.not_started_message', 'License is not active yet.'),
            ]));
        }

        if ($expires) {
            $graceSeconds = max(0, (int) ($config['grace_minutes'] ?? 0)) * 60;

            if ($now->gt($expires)) {
                if ($graceSeconds > 0) {
                    $graceEnd = $expires->copy()->addSeconds($graceSeconds);
                    if ($now->lte($graceEnd)) {
                        $config['grace_until'] = $graceEnd;

                        return $this->makeStatus('grace', false, true, array_merge($config, [
                            'title' => 'License Expired — Grace Period',
                            'message' => 'Your license has expired. Grace period is active until '.$graceEnd->format('d M Y, h:i A').'. Please renew.',
                        ]));
                    }
                }

                return $this->makeStatus('expired', true, false, array_merge($config, [
                    'title' => 'License Expired',
                    'message' => (string) ($config['lock_message'] ?: 'License expired. Please contact support to renew.'),
                ]));
            }

            $warningSeconds = max(0, (int) ($config['warning_minutes'] ?? 0)) * 60;
            $warning = $warningSeconds > 0 && $now->gte($expires->copy()->subSeconds($warningSeconds));

            return $this->makeStatus('active', false, $warning, $config);
        }

        return $this->makeStatus('active', false, false, $config);
    }

    private function makeStatus(string $state, bool $locked, bool $warning, array $config): array
    {
        $titles = [
            'disabled' => 'License Active',
            'active' => 'License Active',
            'not_started' => 'License Not Active',
            'grace' => 'License Expired — Grace Period',
            'expired' => 'License Expired',
            'unlicensed' => 'License Required',
            'invalid' => 'License Invalid',
            'machine_mismatch' => 'License Not Valid For This PC',
        ];

        $expires = $config['expires_at'] ?? null;
        $daysLeft = null;

        if ($expires instanceof Carbon) {
            $seconds = $this->now()->diffInSeconds($expires, false);
            $daysLeft = $seconds <= 0 ? 0 : (int) ceil($seconds / 86400);
        }

        $data = [
            'state' => $state,
            'locked' => $locked,
            'warning' => $warning,
            'title' => $config['title'] ?? $titles[$state] ?? 'License',
            'message' => (string) ($config['message'] ?? ''),
            'source' => $config['source'],
            'client' => $config['client'],
            'license_id' => $config['license_id'],
            'starts_at' => $config['starts_at'],
            'expires_at' => $expires,
            'grace_until' => $config['grace_until'],
            'days_left' => $daysLeft,
            'warning_message' => $config['warning_message'],
            'warning_minutes' => (int) ($config['warning_minutes'] ?? 0),
            'grace_minutes' => (int) ($config['grace_minutes'] ?? 0),
            'grace_message' => $config['grace_message'],
            'contact' => $config['contact'],
            'machine_bound' => $config['machine_bound'],
        ];

        $data['warning_text'] = $this->renderWarning($data);

        return $data;
    }

    private function renderWarning(array $data): string
    {
        if ($data['state'] === 'grace') {
            return str_replace(
                ['{days}', '{date}'],
                ['0', $data['grace_until'] instanceof Carbon ? $data['grace_until']->format('d M Y, h:i A') : ''],
                (string) $data['grace_message']
            );
        }

        return str_replace(
            ['{days}', '{date}'],
            [
                (string) ($data['days_left'] ?? 0),
                $data['expires_at'] instanceof Carbon ? $data['expires_at']->format('d M Y') : '',
            ],
            (string) $data['warning_message']
        );
    }

    /**
     * Returns one of: disabled, active, not_started, grace, expired,
     * unlicensed, invalid, machine_mismatch.
     */
    public function state(): string
    {
        return $this->evaluate()['state'];
    }

    public function isLocked(): bool
    {
        return $this->evaluate()['locked'];
    }

    public function startsAt(): ?Carbon
    {
        return $this->evaluate()['starts_at'];
    }

    public function expiresAt(): ?Carbon
    {
        return $this->evaluate()['expires_at'];
    }

    public function daysLeft(): ?int
    {
        return $this->evaluate()['days_left'];
    }

    public function isWarning(): bool
    {
        return $this->evaluate()['warning'];
    }

    public function warningText(): string
    {
        return $this->evaluate()['warning_text'];
    }

    public function lockData(): array
    {
        $data = $this->evaluate();

        return [
            'state' => $data['state'],
            'title' => $data['title'],
            'message' => $data['message'],
            'starts_at' => $this->formatDate($data['starts_at']),
            'expires_at' => $this->formatDate($data['expires_at']),
            'contact' => $data['contact'],
            'machine_code' => $this->machineCode(),
            'license_mode' => $data['source'],
        ];
    }

    public function statusData(): array
    {
        $data = $this->evaluate();

        return array_merge($this->lockData(), [
            'warning' => $data['warning'],
            'warning_text' => $data['warning_text'],
            'days_left' => $data['days_left'],
            'client' => $data['client'],
            'license_id' => $data['license_id'],
            'machine_bound' => $data['machine_bound'],
            'grace_until' => $this->formatDate($data['grace_until']),
            'can_upload' => $data['source'] === 'file',
            'enabled' => (bool) config('license.enabled', false),
            'locked' => $data['locked'],
        ]);
    }

    /**
     * Validate, bind-check and save an uploaded signed license file.
     *
     * @throws RuntimeException with a user-safe message
     */
    public function installLicense(string $contents): array
    {
        if ($this->mode() !== 'file') {
            throw new RuntimeException('License file upload is only available in file license mode.');
        }

        $contents = trim($contents);
        if ($contents === '') {
            throw new RuntimeException('License file is empty.');
        }

        try {
            $payload = $this->verifier->verify($contents);
        } catch (Throwable $e) {
            throw new RuntimeException('Invalid license file: '.$e->getMessage());
        }

        $starts = $this->parseDate($payload['starts_at'] ?? null);
        $expires = $this->parseDate($payload['expires_at'] ?? null);

        if (! $starts || ! $expires) {
            throw new RuntimeException('License dates are invalid.');
        }

        if ($expires->lte($starts)) {
            throw new RuntimeException('License expiry must be after the start date.');
        }

        if (! empty($payload['machine_id'])) {
            $licensedMachine = strtoupper(trim((string) $payload['machine_id']));
            $currentMachine = strtoupper($this->machineIds->machineId(true));

            if (! hash_equals($licensedMachine, $currentMachine)) {
                throw new RuntimeException(
                    'This license is for a different computer ('.$licensedMachine.'). This PC Machine ID is '.$currentMachine.'.'
                );
            }
        }

        $path = $this->licenseFile();
        File::ensureDirectoryExists(dirname($path), 0755);

        $tmp = $path.'.tmp-'.bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $contents.PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Could not save license file. Check storage permissions.');
        }

        if (! @copy($tmp, $path)) {
            @unlink($tmp);

            throw new RuntimeException('Could not replace license file. Check storage permissions.');
        }

        @unlink($tmp);

        return $payload;
    }

    /**
     * Share the small warning banner text with all views.
     */
    public function shareBanner(): void
    {
        $data = $this->evaluate();

        if (! $data['warning']) {
            return;
        }

        View::share('licenseWarningText', $data['warning_text']);
        View::share('licenseExpiresAt', $this->formatDate($data['expires_at']));
    }
}
