<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Login system, step 2: users keeps only sign-in data.
 * - adds account type (employee | client), role_id (FK roles), lockout and last sign-in columns
 * - copies the job data (position, level, department, partner) into employees
 * - then removes those columns from users (the data now lives in employees / departments / roles)
 * - username becomes required (sign-in is username + password); email becomes optional
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('account_type', ['employee', 'client'])->default('employee')->after('email');
            $table->foreignId('role_id')->nullable()->after('account_type')->constrained('roles');
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->dateTime('password_changed_at')->nullable()->after('must_change_password');
            $table->unsignedTinyInteger('failed_login_count')->default(0)->after('password_changed_at');
            $table->dateTime('locked_at')->nullable()->after('failed_login_count');   // 5 wrong passwords → locked
            $table->dateTime('last_login_at')->nullable()->after('locked_at');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->index('account_type');
        });

        // ---- copy existing data ----
        $now = now();
        $roles = DB::table('roles')->pluck('id', 'key');
        foreach (DB::table('users')->whereNotNull('department')->distinct()->pluck('department') as $dept) {
            DB::table('departments')->insertOrIgnore(['name' => $dept, 'created_at' => $now, 'updated_at' => $now]);
        }
        $depts = DB::table('departments')->pluck('id', 'name');
        foreach (DB::table('users')->get() as $u) {
            DB::table('users')->where('id', $u->id)->update(['role_id' => $roles[$u->role] ?? $roles['staff'], 'account_type' => 'employee']);
            DB::table('employees')->insert([
                'user_id' => $u->id, 'position' => $u->position, 'level' => $u->level,
                'department_id' => $u->department ? $depts[$u->department] : null,
                'is_partner' => $u->is_partner, 'company' => $u->company, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        foreach (DB::table('users')->whereNull('username')->get() as $u) {
            DB::table('users')->where('id', $u->id)->update(['username' => 'user'.$u->id]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['position', 'level', 'department', 'role', 'company', 'is_partner']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 60)->nullable(false)->change();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('position', 60)->nullable();
            $table->string('level', 10)->nullable();
            $table->string('department', 60)->nullable();
            $table->string('role', 20)->default('staff');
            $table->string('company', 100)->nullable();
            $table->boolean('is_partner')->default(false);
        });
        foreach (DB::table('employees')->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->select('employees.*', 'departments.name as dept')->get() as $e) {
            DB::table('users')->where('id', $e->user_id)->update([
                'position' => $e->position, 'level' => $e->level, 'department' => $e->dept,
                'company' => $e->company, 'is_partner' => $e->is_partner,
                'role' => DB::table('roles')->where('id', DB::table('users')->where('id', $e->user_id)->value('role_id'))->value('key') ?? 'staff',
            ]);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropIndex(['account_type']);
            $table->dropColumn(['account_type', 'must_change_password', 'password_changed_at', 'failed_login_count', 'locked_at', 'last_login_at', 'last_login_ip']);
        });
    }
};
