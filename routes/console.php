<?php

use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Switch an account back on (the mock's Employees › Account switch), e.g. after 3 wrong passwords.
| Needed until the Employees page is built. Run it on the server:  php artisan pms:account-on gary
*/
Artisan::command('pms:account-on {username}', function (string $username) {
    $user = User::where('username', mb_strtolower(trim($username)))->first();
    if (! $user) {
        $this->error("No account with the username \"{$username}\".");

        return 1;
    }

    DB::table('users')->where('id', $user->id)->update(['is_active' => true, 'locked_at' => null, 'failed_login_count' => 0]);
    SecurityLog::record($user, 'account_switched_on', 'Switched on from the server (php artisan pms:account-on)', $user);
    $this->info("{$user->username} can sign in again.");

    return 0;
})->purpose('Switch an account back on (unlock it after wrong passwords) until the Employees page is built');

/*
| Data export / import (Global Settings › Data, 2026-12-01). The file has password hashes: keep it private.
|   php artisan pms:export                         → storage/app/private/exports/pms-export-<date>.json
|   php artisan pms:import <file> --check          → what would change, nothing saved
|   php artisan pms:import <file> [--only=employees --only=teams]
|   php artisan pms:sample [--check]               → database/samples/christmas-2026.json (or another sample file)
*/
$report = function ($cmd, array $r, array $labels) {
    $rows = [];
    foreach ($r['counts'] as $k => $c) {
        $rows[] = is_array($c) ? [$labels[$k] ?? $k, $c['add'], $c['update'], $c['same']] : [ucfirst(str_replace('_', ' ', $k)), $c, '', ''];
    }
    $rows && $cmd->table(['Part', 'New', 'Changed', 'Same'], $rows);
    foreach ($r['errors'] as $e) {
        $cmd->error($e);
    }
};

Artisan::command('pms:export {path? : file to write (default storage/app/private/exports/…)}', function (?string $path = null) {
    $pkg = app(\App\Support\DataPackage::class)->export();
    $path ??= storage_path('app/private/exports/pms-export-'.now()->format('Y-m-d-His').'.json');
    \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($path));
    file_put_contents($path, json_encode($pkg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $c = $pkg['counts'];
    \App\Models\AuditLog::record('Export all data', 'Data', "{$c['employees']} employees, {$c['departments']} departments, {$c['teams']} teams, {$c['access_roles']} access roles, {$c['clients']} clients, {$c['brands']} brands (from the server)");
    $this->table(['Part', 'Rows'], collect($c)->map(fn ($n, $k) => [$k, $n])->values()->all());
    $this->info("Saved {$path}");
    $this->warn('It contains password hashes: keep it private.');

    return 0;
})->purpose('Export departments, designations, access roles, employees, clients, teams, brands and templates to one JSON file');

Artisan::command('pms:import {file} {--check : only show what would change} {--only=* : import only these parts}', function (string $file) use ($report) {
    if (! is_file($file)) {
        $this->error("No file {$file}");

        return 1;
    }
    [$pkg, $err] = \App\Support\DataPackage::read((string) file_get_contents($file));
    if ($err) {
        $this->error($err);

        return 1;
    }
    $only = $this->option('only') ?: null;
    $dp = app(\App\Support\DataPackage::class);
    $r = $this->option('check') ? $dp->check($pkg, $only) : $dp->import($pkg, $only);
    $report($this, $r, \App\Support\DataPackage::SECTIONS);
    if ($this->option('check')) {
        $r['errors'] ? $this->error('Check found problems: fix them before importing.') : $this->info('Check passed. Run again without --check to import.');

        return $r['errors'] ? 1 : 0;
    }
    if ($r['saved']) {
        \App\Models\AuditLog::record('Data imported', 'Data', collect($r['counts'])->map(fn ($c, $k) => \App\Support\DataPackage::SECTIONS[$k].": {$c['add']} added, {$c['update']} updated")->implode('; ').' (from the server)');
        $this->info('Imported.');

        return 0;
    }
    $this->error('Nothing was imported.');

    return 1;
})->purpose('Import a data export (check first with --check)');

Artisan::command('pms:sample {file? : sample file (default database/samples/christmas-2026.json)} {--check : only show what would be added}', function (?string $file = null) use ($report) {
    $file ??= \App\Support\SampleWork::bundled();
    [$s, $err] = \App\Support\SampleWork::read((string) @file_get_contents($file));
    if ($err) {
        $this->error($err);

        return 1;
    }
    $sw = app(\App\Support\SampleWork::class);
    $r = $this->option('check') ? $sw->check($s) : $sw->import($s);
    $report($this, $r, []);
    if (! $this->option('check') && ($r['saved'] ?? false)) {
        \App\Models\AuditLog::record('Sample imported', 'Sample data', 'Projects: '.implode(', ', array_column($s['projects'] ?? [], 'name')).'; Campaigns: '.implode(', ', array_column($s['campaigns'] ?? [], 'name')).' (from the server)');
        $this->info('Sample imported.');
    }

    return $r['errors'] ? 1 : 0;
})->purpose('Import the Christmas 2026 sample project and campaign (needs the people, clients and brands first)');
