<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Public ids in links (user 2026-11-25, anti-enumeration): the numeric primary keys stay for the database, and each
 * record that shows up in a URL gets a random uuid, so a link reads /projects/a3f9c2e1-… instead of /projects/7.
 * Existing rows get one now; new rows get one when they are created (App\Models\Concerns\HasPublicUuid).
 */
return new class extends Migration
{
    private const TABLES = ['users', 'projects', 'campaigns', 'campaign_rollouts', 'tasks', 'departments', 'work_requirements', 'prerequisite_files'];

    public function up(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->uuid('uuid')->nullable()->after('id');
            });
            foreach (DB::table($t)->whereNull('uuid')->pluck('id') as $id) {
                DB::table($t)->where('id', $id)->update(['uuid' => (string) Str::uuid()]);
            }
            Schema::table($t, function (Blueprint $table) {
                $table->unique('uuid');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $t) {
            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->dropUnique($t.'_uuid_unique');
                $table->dropColumn('uuid');
            });
        }
    }
};
