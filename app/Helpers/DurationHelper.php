<?php

if (! function_exists('format_minutes_hm')) {
    /**
     * Format a duration in minutes into human-readable "Xh YYm" format.
     */
    function format_minutes_hm(int|float|null $minutes, bool $signed = false): string
    {
        $totalMinutes = (int) round((float) ($minutes ?? 0));
        $sign = '';

        if ($totalMinutes < 0) {
            $sign = '-';
            $totalMinutes = abs($totalMinutes);
        } elseif ($signed && $totalMinutes > 0) {
            $sign = '+';
        }

        $hours = intdiv($totalMinutes, 60);
        $mins = $totalMinutes % 60;

        return $sign.sprintf('%dh %02dm', $hours, $mins);
    }
}

if (! function_exists('format_seconds_hm')) {
    /**
     * Format a duration in seconds into human-readable "Xh YYm" format.
     */
    function format_seconds_hm(int|float|null $seconds, bool $signed = false): string
    {
        return format_minutes_hm((int) round(((float) ($seconds ?? 0)) / 60), $signed);
    }
}

if (! function_exists('format_hours_hm')) {
    /**
     * Convert decimal hours into human-readable "Xh YYm" format using minute-based rounding.
     */
    function format_hours_hm(int|float|string|null $hours, bool $signed = false): string
    {
        $totalMinutes = (int) round(((float) ($hours ?? 0)) * 60);

        return format_minutes_hm($totalMinutes, $signed);
    }
}
