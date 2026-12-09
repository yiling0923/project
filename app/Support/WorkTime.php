<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Working time (same as the mock): Monday–Friday, 10:00–12:00 and 13:00–18:00 = 7 hours a day.
 */
class WorkTime
{
    public static function minutes(CarbonInterface $from, CarbonInterface $to): int
    {
        $from = CarbonImmutable::instance($from);
        $to = CarbonImmutable::instance($to);
        if ($to->lte($from)) {
            return 0;
        }
        $total = 0;
        $day = $from->startOfDay();
        for ($i = 0; $i < 400 && $day->lte($to); $i++, $day = $day->addDay()) {
            if ($day->isWeekend()) {
                continue;
            }
            foreach ([[10, 12], [13, 18]] as [$h1, $h2]) {
                $s = $day->setTime($h1, 0);
                $e = $day->setTime($h2, 0);
                $x = $from->gt($s) ? $from : $s;
                $y = $to->lt($e) ? $to : $e;
                if ($y->gt($x)) {
                    $total += $x->diffInSeconds($y) / 60;
                }
            }
        }

        return (int) round($total);
    }

    /** The moment that is $minutes of working time after $from (the opposite of minutes()). */
    public static function after(CarbonInterface $from, int $minutes): CarbonImmutable
    {
        $at = CarbonImmutable::instance($from);
        $left = max(0, $minutes);
        $day = $at->startOfDay();
        for ($i = 0; $i < 4000; $i++, $day = $day->addDay()) {
            if ($day->isWeekend()) {
                continue;
            }
            foreach ([[10, 12], [13, 18]] as [$h1, $h2]) {
                $s = $day->setTime($h1, 0);
                $e = $day->setTime($h2, 0);
                $x = $at->gt($s) ? $at : $s;
                if ($e->lte($x)) {
                    continue;
                }
                $room = (int) ($x->diffInSeconds($e) / 60);
                if ($left <= $room) {
                    return $x->addMinutes($left);
                }
                $left -= $room;
            }
        }

        return $at;
    }

    /**
     * Time used in working days, like the mock fmtDays (user 2026-11-24): 420 working minutes = 1 day, rounded to 0.1.
     * "< 0.1 day", "0.5 days", "1 day", "2.3 days". The exact time is in the tooltip (hours()).
     */
    public static function format(int $m): string
    {
        if ($m <= 0) {
            return '0 days';
        }
        $d = round($m / 420, 1);
        if ($d < 0.1) {
            return '< 0.1 day';
        }
        $txt = rtrim(rtrim(number_format($d, 1, '.', ''), '0'), '.');

        return $txt.($txt === '1' ? ' day' : ' days');
    }

    /** Exact working time in hours and minutes for the tooltip, like the mock fmtH: "14h 1m", "3h 30m", "45m", "< 1m". */
    public static function hours(int $m): string
    {
        if ($m <= 0) {
            return '< 1m';
        }
        $h = intdiv($m, 60);
        $mm = $m % 60;

        return $h ? $h.'h'.($mm ? " {$mm}m" : '') : "{$mm}m";
    }

    /** Tooltip text for a Time used value (mock usedTip). */
    public static function tip(int $m): string
    {
        return self::hours($m).' of working time';   // user 2026-11-24: no "Counted: ..." sentence
    }
}
