<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Organization › Departments and Designations (Meridian mockup, user 2026-11-24).
 *  - departments: type (Delivery / Support), colour and head of department, filled from today's data
 *    (colours from config, Admin + Customer Service = Support, head = the person whose designation is Head of Dept).
 *  - two new pages: System Admin, System maintainer, CEO and GM can open them (editing is an action, see config).
 */
return new class extends Migration
{
    private const PAGES = [['departments', 'Departments', 'Pages'], ['designations', 'Designations', 'Pages']];

    private const PAGE_ROLES = ['sysadmin', 'maint', 'ceo', 'gm'];

    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->string('kind', 20)->default('Delivery')->after('name');        // Delivery | Support
            $table->string('color', 9)->nullable()->after('kind');                 // #RRGGBB
            $table->foreignId('head_id')->nullable()->after('color')->constrained('users')->nullOnDelete();
        });

        $colors = config('pms.dept_colors', []);
        foreach (DB::table('departments')->get() as $d) {
            $head = DB::table('employees')->where('department_id', $d->id)->where('level', 'HEAD')->orderBy('id')->value('user_id');
            DB::table('departments')->where('id', $d->id)->update([
                'kind' => in_array($d->name, ['Admin', 'Customer Service'], true) ? 'Support' : 'Delivery',
                'color' => $colors[$d->name] ?? null,
                'head_id' => $head,
            ]);
        }

        $now = now();
        foreach (self::PAGES as [$key, $name, $group]) {
            if (! DB::table('permissions')->where('key', $key)->exists()) {
                DB::table('permissions')->insert(['key' => $key, 'name' => $name, 'group' => $group, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $perm = DB::table('permissions')->whereIn('key', array_column(self::PAGES, 0))->pluck('id');
        foreach (DB::table('roles')->whereIn('key', self::PAGE_ROLES)->pluck('id') as $roleId) {
            foreach ($perm as $pid) {
                DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $pid]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('key', array_column(self::PAGES, 0))->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        Schema::table('departments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('head_id');
            $table->dropColumn(['kind', 'color']);
        });
    }
};
