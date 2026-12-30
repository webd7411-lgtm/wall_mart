<?php

namespace App\Console\Commands;

use App\Services\Licensing\LicenseCodec;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class GenerateLicense extends Command
{
    protected $signature = 'license:generate
        {--client= : Client or company name}
        {--machine= : Bind the license to this Machine ID (optional; leave empty for any PC)}
        {--starts-at= : Start date/time in the configured license timezone (default: now)}
        {--expires-at= : Expiry date/time in the configured license timezone (required)}
        {--warning-days=10 : Days before expiry to start showing the warning banner}
        {--warning-minutes= : Exact warning window in minutes (for short tests; overrides warning-days)}
        {--grace-days=0 : Grace period after expiry (0 = lock immediately)}
        {--grace-minutes= : Exact grace period in minutes (overrides grace-days)}
        {--message= : Short warning text; DAYS and DATE placeholders are allowed in curly brackets}
        {--lock-message= : Message shown on the lock screen}
        {--contact= : Support contact shown on the lock screen}
        {--out= : Output path for the license.lic file}
        {--private-key= : Path to the RSA private key PEM (operator PC only)}';

    protected $description = 'Generate a signed license.lic file for a client installation';

    public function handle(): int
    {
        $timezone = (string) config('license.timezone', 'Asia/Karachi');

        $expiresInput = trim((string) $this->option('expires-at'));
        if ($expiresInput === '') {
            $this->error('--expires-at is required, e.g. --expires-at="2027-12-31 23:59"');

            return self::FAILURE;
        }

        try {
            $startsAt = $this->parseDate((string) ($this->option('starts-at') ?: 'now'), $timezone);
            $expiresAt = $this->parseDate($expiresInput, $timezone);
        } catch (Throwable $e) {
            $this->error('Invalid date: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($expiresAt->lte($startsAt)) {
            $this->error('--expires-at must be after --starts-at.');

            return self::FAILURE;
        }

        $warningDays = max(0, (float) $this->option('warning-days'));
        $warningMinutes = $this->option('warning-minutes') !== null && $this->option('warning-minutes') !== ''
            ? max(0, (int) $this->option('warning-minutes'))
            : (int) round($warningDays * 1440);

        $graceDays = max(0, (float) $this->option('grace-days'));
        $graceMinutes = $this->option('grace-minutes') !== null && $this->option('grace-minutes') !== ''
            ? max(0, (int) $this->option('grace-minutes'))
            : (int) round($graceDays * 1440);

        $machine = strtoupper(trim((string) ($this->option('machine') ?? '')));

        $client = trim((string) ($this->option('client') ?: 'Client'));

        $payload = [
            'v' => 1,
            'license_id' => (string) Str::uuid(),
            'client' => $client,
            'machine_id' => $machine !== '' ? $machine : null,
            'issued_at' => Carbon::now($timezone)->utc()->format('Y-m-d\TH:i:s\Z'),
            'starts_at' => $startsAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'expires_at' => $expiresAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'warning_days' => $warningDays,
            'warning_minutes' => $warningMinutes,
            'grace_days' => $graceDays,
            'grace_minutes' => $graceMinutes,
            'warning_message' => (string) ($this->option('message') ?? config('license.warning_message', '{days} days left')),
            'grace_message' => (string) config('license.grace_message', 'License expired — grace period ends {date}'),
            'lock_message' => (string) ($this->option('lock-message') ?? config('license.lock_message', 'License expired. Please contact support to renew.')),
            'contact' => (string) ($this->option('contact') ?? config('license.contact', '')),
        ];

        $privateKeyPath = (string) ($this->option('private-key') ?: config('license.private_key_path'));

        if (! is_file($privateKeyPath) || ! is_readable($privateKeyPath)) {
            $this->error('Private key not found at: '.$privateKeyPath);
            $this->line('Place the operator private key there (never ship it to clients) or pass --private-key="C:\path\private.pem".');

            return self::FAILURE;
        }

        $privateKey = (string) file_get_contents($privateKeyPath);

        try {
            $license = LicenseCodec::encode($payload, $privateKey);
        } catch (Throwable $e) {
            $this->error('Could not generate license: '.$e->getMessage());

            return self::FAILURE;
        }

        $out = (string) ($this->option('out') ?: storage_path(
            'app/license/generated/license-'.Str::slug($client).'-'.Carbon::now($timezone)->format('Ymd-His').'.lic'
        ));

        $dir = dirname($out);
        if ($dir !== '.' && ! is_dir($dir)) {
            File::ensureDirectoryExists($dir, 0755);
        }

        if (@file_put_contents($out, $license.PHP_EOL, LOCK_EX) === false) {
            $this->error('Could not write license file to: '.$out);

            return self::FAILURE;
        }

        $this->info('License generated: '.$out);
        $this->line('Client:   '.$client);
        $this->line('Machine:  '.($machine !== '' ? $machine : 'Any PC'));
        $this->line('Start:    '.$startsAt->format('d M Y, h:i A').' ('.$timezone.')');
        $this->line('Expires:  '.$expiresAt->format('d M Y, h:i A').' ('.$timezone.')');
        $this->line('Warning:  '.$warningMinutes.' minute(s) before expiry');
        $this->line('Grace:    '.$graceMinutes.' minute(s) after expiry');

        return self::SUCCESS;
    }

    private function parseDate(string $value, string $timezone): Carbon
    {
        return Carbon::parse($value, $timezone)->setTimezone($timezone);
    }
}
