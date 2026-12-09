<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * A new, empty system: only what it needs to start (user 2026-12-01: no built-in demo data).
 * Access roles, pages, page access and the default settings already come from the migrations; this adds the
 * first System Admin so someone can sign in. Everything else comes in through Global Settings › Data › Import
 * (or `php artisan pms:import <file>`), and the Christmas sample through `php artisan pms:sample`.
 *
 *   PMS_ADMIN_USERNAME=admin PMS_ADMIN_PASSWORD=… php artisan db:seed --force
 *   (no password given → a random one is printed once; it must be changed at the first sign-in)
 *
 * The old demo people / projects (PmsDemoSeeder) are only used by the automated tests now.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $role = Role::where('key', 'sysadmin')->firstOrFail();
        if (User::where('role_id', $role->id)->exists()) {
            $this->command?->info('A System Admin already exists: nothing to add.');

            return;
        }
        $username = (string) (env('PMS_ADMIN_USERNAME') ?: 'admin');
        $given = (string) env('PMS_ADMIN_PASSWORD', '');
        $password = $given !== '' ? $given : Str::password(16);
        $user = User::create([
            'name' => 'System Admin', 'username' => $username, 'email' => env('PMS_ADMIN_EMAIL') ?: null,
            'account_type' => 'employee', 'role_id' => $role->id, 'password' => $password,
            'must_change_password' => true, 'password_changed_at' => now(),
        ]);
        Employee::create(['user_id' => $user->id, 'position' => 'System Admin']);

        $this->command?->info("System Admin created: {$username}");
        if ($given === '') {
            $this->command?->warn("Temporary password (shown once): {$password}");
        }
        $this->command?->line('They must choose a new password at the first sign-in. Then import your data in Global Settings › Data.');
    }
}
