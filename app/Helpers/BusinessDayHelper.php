<?php

namespace App\Helpers;

use App\Models\SystemSetting;
use Carbon\Carbon;

class BusinessDayHelper
{
    /**
     * Get the current business day [start, end, label] for a branch.
     * Supports overnight restaurant schedules (e.g. 12:00 PM -> 04:00 AM next day).
     */
    public static function getCurrentWindow(?int $branchId = null, ?Carbon $now = null): array
    {
        $now = $now ? $now->copy() : now();
        $branchId = $branchId ?: BranchHelper::getActiveBranchId();

        $startTime = (string) SystemSetting::get('restaurant_day_start_time', '12:00', $branchId);
        $closeTime = (string) SystemSetting::get('restaurant_day_close_time', '04:00', $branchId);

        $startParts = self::parseTime($startTime, 12, 0);
        $closeParts = self::parseTime($closeTime, 4, 0);

        $todayStart = $now->copy()->setTime($startParts[0], $startParts[1], 0);
        $todayClose = $now->copy()->setTime($closeParts[0], $closeParts[1], 0);

        $overnight = ($closeParts[0] * 60 + $closeParts[1]) <= ($startParts[0] * 60 + $startParts[1]);

        if ($overnight) {
            if ($now->lt($todayClose)) {
                // After midnight, before day close (e.g. 00:30 AM -> belongs to yesterday's 12:00 PM shift)
                $start = $todayStart->copy()->subDay();
                $end = $todayClose->copy();
            } elseif ($now->gte($todayStart)) {
                // After day start (e.g. 14:00 -> today 12:00 PM to tomorrow 04:00 AM)
                $start = $todayStart->copy();
                $end = $todayClose->copy()->addDay();
            } else {
                // Between close (04:00 AM) and next start (12:00 PM): show previous closed/latest window
                $start = $todayStart->copy()->subDay();
                $end = $todayClose->copy();
            }
        } else {
            $start = $todayStart->copy();
            $end = $todayClose->copy();
        }

        return [
            'start' => $start,
            'end' => $end,
            'start_time' => sprintf('%02d:%02d', $startParts[0], $startParts[1]),
            'close_time' => sprintf('%02d:%02d', $closeParts[0], $closeParts[1]),
            'business_date' => $start->toDateString(),
        ];
    }

    private static function parseTime(string $time, int $defaultHour, int $defaultMin): array
    {
        if (preg_match('/^(\d{1,2}):(\d{2})/', trim($time), $m)) {
            $h = max(0, min(23, (int) $m[1]));
            $i = max(0, min(59, (int) $m[2]));
            return [$h, $i];
        }
        return [$defaultHour, $defaultMin];
    }
}
