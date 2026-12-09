<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Designations in the database (user 2026-12-01: "not hard-coded, could be added into db").
 * Before: 8 fixed levels in code (User::LEVELS) with the rules spread over Org / People / Waiting / WorkPeople / Employees.
 * Now: one row per designation with its rank and its rules. The 8 rows below are exactly the old behaviour, so nothing
 * changes until someone edits them. employees.level keeps the code (CEO, GM, HEAD, S2, …); new designations get a new code.
 * Names someone had already renamed (Global Settings "designation_names") are kept, then that setting is removed.
 */
return new class extends Migration
{
    /** [code, name, rank, track, can_lead, reported_to, company_wide, top_only, can_be_pic, escalate_days, access_role, project_news] */
    private const LADDER = [
        ['CEO', 'CEO', 1, 'Executive', true, false, true, true, true, 5, 'ceo', 'completed'],
        ['GM', 'General Manager', 2, 'Management', true, false, true, true, true, 3, 'gm', 'all'],
        ['HEAD', 'Head of Dept', 3, 'Management', true, true, false, true, true, 2, null, null],
        ['S2', 'Senior 2', 4, 'Individual Contributor', true, true, false, false, true, null, null, null],
        ['S1', 'Senior 1', 5, 'Individual Contributor', true, true, false, false, true, null, null, null],
        ['J2', 'Junior 2', 6, 'Individual Contributor', false, false, false, false, false, null, null, null],
        ['J1', 'Junior 1', 7, 'Individual Contributor', false, false, false, false, false, null, null, null],
        ['IN', 'Intern', 8, 'Entry', false, false, false, false, false, null, null, null],
    ];

    public function up(): void
    {
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();              // stored in employees.level
            $table->string('name', 40)->unique();
            $table->unsignedSmallInteger('rank');                // 1 = highest
            $table->string('track', 30)->default('Individual Contributor');   // colour band on the career ladder
            $table->boolean('can_lead')->default(false);         // can be a team lead (crown)
            $table->boolean('reported_to')->default(false);      // people in their department can report to them
            $table->boolean('company_wide')->default(false);     // works across departments (CEO / GM): team leads report to them, PIC for any department, escalations from every department
            $table->boolean('top_only')->default(false);         // only someone who sees every employee can give it (not a Head of Dept)
            $table->boolean('can_be_pic')->default(false);       // can be a project PIC
            $table->unsignedTinyInteger('escalate_days')->nullable();   // unhandled reviews / flags reach them after this many working days
            $table->string('access_role', 30)->nullable();       // access role a new employee with this designation gets (role key)
            $table->string('project_news', 12)->nullable();      // bell news about every project / campaign: all (opened, declined, on hold, archived, restored, completed) · completed · null = none
            $table->timestamps();
        });

        $saved = json_decode((string) DB::table('system_settings')->where('key', 'designation_names')->value('value'), true) ?: [];
        $now = now();
        foreach (self::LADDER as [$code, $name, $rank, $track, $lead, $rep, $wide, $top, $pic, $esc, $role, $news]) {
            DB::table('designations')->insert([
                'code' => $code, 'name' => trim((string) ($saved[$code] ?? '')) ?: $name, 'rank' => $rank, 'track' => $track,
                'can_lead' => $lead, 'reported_to' => $rep, 'company_wide' => $wide, 'top_only' => $top, 'can_be_pic' => $pic,
                'escalate_days' => $esc, 'access_role' => $role, 'project_news' => $news, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        DB::table('system_settings')->where('key', 'designation_names')->delete();
        Cache::forget('pms.system_settings');
    }

    public function down(): void
    {
        $names = DB::table('designations')->whereIn('code', array_column(self::LADDER, 0))->pluck('name', 'code')->all();
        DB::table('system_settings')->updateOrInsert(['key' => 'designation_names'], ['value' => json_encode($names), 'created_at' => now(), 'updated_at' => now()]);
        Schema::dropIfExists('designations');
        Cache::forget('pms.system_settings');
    }
};
