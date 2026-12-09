<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Global Settings › Timezone (2026-12-01). The database keeps plain date-times in the system's timezone, so when the
 * timezone changes, every time the system stamped by itself ("created at", "signed in at", "started at" …) is moved by
 * the difference, and still shows the same moment afterwards.
 *
 * Times that a person typed in as a wall-clock time (a go-live at 10:00, a deadline) are NOT moved: 10:00 stays 10:00.
 */
class TimeShift
{
    /** Typed in by people: keep as they are. */
    public const KEEP = ['campaign_brands.go_live_at', 'campaign_brands.deadline_at', 'campaign_rollouts.publish_at'];

    /** Tables that hold no app times (or only numbers). */
    private const SKIP_TABLES = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches'];

    /** Minutes between the two timezones right now (positive = $to is ahead of $from). */
    public static function minutes(string $from, string $to): int
    {
        $now = CarbonImmutable::now('UTC');

        return intdiv($now->setTimezone($to)->getOffset() - $now->setTimezone($from)->getOffset(), 60);
    }

    /** Move every stamped date-time column by $minutes. Returns the number of columns touched. */
    public static function shift(int $minutes): int
    {
        if ($minutes === 0) {
            return 0;
        }
        $db = DB::connection();
        $driver = $db->getDriverName();
        $n = 0;
        foreach (Schema::getTables() as $t) {
            // only this database (MySQL lists other schemas too)
            if (isset($t['schema']) && $driver !== 'sqlite' && $t['schema'] !== $db->getDatabaseName()) {
                continue;
            }
            $table = $t['name'];
            if (in_array($table, self::SKIP_TABLES, true)) {
                continue;
            }
            $cols = collect(Schema::getColumns($table))
                ->filter(fn ($c) => in_array(strtolower($c['type_name']), ['datetime', 'timestamp'], true))
                ->pluck('name')->reject(fn ($c) => in_array("$table.$c", self::KEEP, true))->values();
            if ($cols->isEmpty()) {
                continue;
            }
            $set = $cols->mapWithKeys(fn ($c) => [$c => DB::raw($driver === 'sqlite'
                ? "datetime(\"$c\", '".($minutes >= 0 ? '+' : '')."$minutes minutes')"
                : "DATE_ADD(`$c`, INTERVAL $minutes MINUTE)")])->all();
            DB::table($table)->update($set);
            $n += $cols->count();
        }

        return $n;
    }
}
