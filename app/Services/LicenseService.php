<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\View;

class LicenseService
{
    private function parseDate($value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }

        $tz = config('license.timezone', 'Asia/Karachi');

        try {
            return Carbon::parse($value, $tz);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function now(): Carbon
    {
        return Carbon::now(config('license.timezone', 'Asia/Karachi'));
    }

    public function startsAt(): ?Carbon
    {
        return $this->parseDate(config('license.starts_at'));
    }

    public function expiresAt(): ?Carbon
    {
        return $this->parseDate(config('license.expires_at'));
    }

    /**
     * Returns one of: disabled, not_started, expired, active.
     */
    public function state(): string
    {
        if (! config('license.enabled')) {
            return 'disabled';
        }

        $start = $this->startsAt();
        $expires = $this->expiresAt();

        // Both empty means no date limits set.
        if (! $start && ! $expires) {
            return 'disabled';
        }

        $now = $this->now();

        if ($start && $now->lt($start)) {
            return 'not_started';
        }

        if ($expires && $now->gt($expires)) {
            return 'expired';
        }

        return 'active';
    }

    public function isLocked(): bool
    {
        return in_array($this->state(), ['not_started', 'expired'], true);
    }

    public function daysLeft(): ?int
    {
        $expires = $this->expiresAt();

        if (! $expires) {
            return null;
        }

        $seconds = $this->now()->diffInSeconds($expires, false);

        if ($seconds <= 0) {
            return 0;
        }

        return (int) ceil($seconds / 86400);
    }

    public function isWarning(): bool
    {
        if ($this->state() !== 'active') {
            return false;
        }

        $expires = $this->expiresAt();

        if (! $expires) {
            return false;
        }

        $warningDays = max(0, (int) config('license.warning_days', 10));

        return $this->now()->gte($expires->copy()->subDays($warningDays));
    }

    public function warningText(): string
    {
        $template = (string) config('license.warning_message', '{days} days left');
        $days = $this->daysLeft() ?? 0;
        $expires = $this->expiresAt();

        return str_replace(
            ['{days}', '{date}'],
            [$days, $expires ? $expires->format('d M Y') : ''],
            $template
        );
    }

    public function lockData(): array
    {
        $state = $this->state();
        $start = $this->startsAt();
        $expires = $this->expiresAt();

        return [
            'state' => $state,
            'title' => $state === 'not_started' ? 'License Not Active' : 'License Expired',
            'message' => $state === 'not_started'
                ? config('license.not_started_message', 'License is not active yet.')
                : config('license.lock_message', 'License expired. Please contact support to renew.'),
            'starts_at' => $start ? $start->format('d M Y, h:i A') : null,
            'expires_at' => $expires ? $expires->format('d M Y, h:i A') : null,
            'contact' => config('license.contact', ''),
        ];
    }

    /**
     * Share the small warning banner text with all views.
     */
    public function shareBanner(): void
    {
        if (! $this->isWarning()) {
            return;
        }

        View::share('licenseWarningText', $this->warningText());
        View::share('licenseExpiresAt', $this->expiresAt()?->format('d M Y, h:i A'));
    }
}
