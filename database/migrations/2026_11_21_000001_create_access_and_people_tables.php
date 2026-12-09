<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Login system, step 1: roles + permissions (RBAC), departments, employees, clients, client contacts.
 * Roles and permissions are reference data, so they are inserted here (the app cannot run without them).
 */
return new class extends Migration
{
    /** Permission keys = the mock's menu pages (ACCESS in js/data.js) + action rights. */
    public const PERMISSIONS = [
        // [key, name, group]
        ['overview', 'Overview', 'Pages'],
        ['work', 'Projects & Campaigns', 'Pages'],
        ['mytasks', 'My tasks', 'Pages'],
        ['time', 'Time report', 'Pages'],
        ['clients', 'Clients', 'Pages'],
        ['templates', 'Templates', 'Pages'],
        ['employees', 'Employees', 'Pages'],
        ['teams', 'Teams', 'Pages'],
        ['orgchart', 'Organization Chart', 'Pages'],
        ['access', 'Access Roles', 'Pages'],
        ['audit', 'Audit log', 'Pages'],
        ['settings', 'Global Settings', 'Pages'],
        ['portal', 'Requirements forms (client portal)', 'Client'],
        ['manage_all_projects', 'Plan and review every project', 'Actions'],
    ];

    /** [key, name, account type, permissions] — '*' = every employee permission */
    public const ROLES = [
        ['sysadmin', 'System Admin', 'employee', '*'],
        ['ceo', 'CEO', 'employee', ['overview', 'work', 'mytasks', 'time', 'clients', 'templates', 'employees', 'teams', 'orgchart', 'audit', 'manage_all_projects']],
        ['gm', 'General Manager', 'employee', ['overview', 'work', 'mytasks', 'time', 'clients', 'templates', 'employees', 'teams', 'orgchart', 'audit', 'manage_all_projects']],
        ['prod', 'Product Team', 'employee', ['overview', 'work', 'mytasks', 'time', 'clients', 'templates', 'teams', 'orgchart']],
        ['head', 'Head of Department', 'employee', ['overview', 'work', 'mytasks', 'time', 'clients', 'templates', 'employees', 'teams', 'orgchart']],
        ['partner', 'Partner', 'employee', ['overview', 'work', 'mytasks']],
        ['staff', 'Staff', 'employee', ['overview', 'work', 'mytasks', 'time', 'teams', 'orgchart']],
        ['client', 'Client', 'client', ['portal']],
    ];

    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('name', 80);
            $table->enum('account_type', ['employee', 'client']);   // which kind of account can hold this role
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name', 120);
            $table->string('group', 40);
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('staff_no', 20)->nullable()->unique();      // LN-0001
            $table->string('position', 60)->nullable();                // shown on screen, e.g. "Senior 2"
            $table->string('level', 10)->nullable();                   // CEO | GM | HEAD | S2 | S1 | J2 | J1 | IN
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_partner')->default(false);             // external partner (designer)
            $table->string('company', 100)->nullable();                // partner company
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();                      // C1, C2 …
            $table->string('name', 150)->unique();
            $table->foreignId('account_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->timestamps();
        });

        Schema::create('client_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();   // the login account
            $table->string('title', 80)->nullable();                   // "Marketing Lead"
            $table->timestamps();
        });

        $now = now();
        foreach (self::PERMISSIONS as [$key, $name, $group]) {
            DB::table('permissions')->insert(['key' => $key, 'name' => $name, 'group' => $group, 'created_at' => $now, 'updated_at' => $now]);
        }
        $perm = DB::table('permissions')->pluck('id', 'key');
        foreach (self::ROLES as [$key, $name, $type, $perms]) {
            $roleId = DB::table('roles')->insertGetId(['key' => $key, 'name' => $name, 'account_type' => $type, 'created_at' => $now, 'updated_at' => $now]);
            $keys = $perms === '*' ? array_values(array_diff(array_keys($perm->all()), ['portal'])) : $perms;
            DB::table('permission_role')->insert(array_map(fn ($k) => ['role_id' => $roleId, 'permission_id' => $perm[$k]], $keys));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_contacts');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
