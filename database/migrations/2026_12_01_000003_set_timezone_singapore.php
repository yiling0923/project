<?php

use App\Models\SystemSetting;
use App\Support\TimeShift;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Global Settings › Timezone (user 2026-12-01: default Singapore). Until now the system ran on UTC, so the times it
 * stamped are UTC. Move them once to the new timezone so every saved time still shows the same moment.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('system_settings')->where('key', 'timezone')->exists()) {
            return;   // already chosen in Global Settings
        }
        $tz = (string) config('pms.default_timezone', 'Asia/Singapore');
        TimeShift::shift(TimeShift::minutes('UTC', $tz));
        DB::table('system_settings')->insert(['key' => 'timezone', 'value' => json_encode($tz), 'created_at' => now($tz)->toDateTimeString(), 'updated_at' => now($tz)->toDateTimeString()]);
        Cache::forget(SystemSetting::CACHE_KEY);
    }

    public function down(): void
    {
        $tz = (string) (json_decode((string) DB::table('system_settings')->where('key', 'timezone')->value('value')) ?: 'UTC');
        TimeShift::shift(TimeShift::minutes($tz, 'UTC'));
        DB::table('system_settings')->where('key', 'timezone')->delete();
        Cache::forget(SystemSetting::CACHE_KEY);
    }
};
