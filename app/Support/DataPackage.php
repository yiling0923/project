<?php

namespace App\Support;

use App\Models\SystemSetting;
use App\Models\Team;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Export / import of the organisation data as one JSON file (user 2026-12-01: "all the data, not built-in defaults").
 * Global Settings › Data, or `php artisan pms:export` / `pms:import`.
 *
 * Sections (imported in this order): settings, departments, designations, access_roles, employees, clients, teams, brands, templates.
 * The Organization Chart is not stored on its own: it is drawn from departments (head), employees (reports to) and teams.
 *
 * Links between rows use natural keys, never database ids: people by username, departments / teams / templates by name,
 * roles by key, brands by name + region. So a file imports cleanly into an empty database, and importing it again only
 * updates (nothing is duplicated). Rows that are in the database but not in the file are left alone.
 *
 * Passwords are exported as hashes (bcrypt), so people keep signing in with the same password: treat the file as secret.
 * Two-factor secrets, passkeys and Remember me devices are never exported (they are tied to this server's APP_KEY).
 *
 * check() runs the whole import inside a transaction and rolls it back, so the numbers and errors it shows are exactly
 * what import() would do.
 */
class DataPackage
{
    public const FORMAT = 'pms-data';

    /** 2 (2026-12-01): designations are full rows (code, name, rank, rules). Version 1 files (names only) still import. */
    public const VERSION = 2;

    /** [key, label] in import order */
    public const SECTIONS = [
        'settings' => 'Global Settings',
        'departments' => 'Departments',
        'designations' => 'Designations',
        'access_roles' => 'Access Roles',
        'employees' => 'Employees',
        'clients' => 'Clients and their people',
        'teams' => 'Teams',
        'brands' => 'Brands and domains',
        'templates' => 'Templates and campaign features',
    ];

    /** Settings that belong to other sections or to this server only. */
    private const SETTINGS_SKIP = ['action_permissions', 'designation_names'];

    /** @var array<string, array{add:int, update:int, same:int}> */
    private array $counts = [];

    /** @var list<string> */
    private array $errors = [];

    /** @var array<string,int> username → user id (database + file) */
    private array $uid = [];

    /* =================================================================== export */

    public function export(): array
    {
        $users = DB::table('users')->pluck('username', 'id');
        $un = fn ($id) => $id ? ($users[$id] ?? null) : null;
        $depts = DB::table('departments')->pluck('name', 'id');
        $roles = DB::table('roles')->pluck('key', 'id');
        $date = fn ($v) => $v ? substr((string) $v, 0, 10) : null;

        $settings = DB::table('system_settings')->whereNotIn('key', self::SETTINGS_SKIP)->orderBy('key')->get()
            ->mapWithKeys(fn ($s) => [$s->key => json_decode($s->value, true)])->all();

        $departments = DB::table('departments')->orderBy('position')->orderBy('name')->get()->map(fn ($d) => [
            'name' => $d->name, 'kind' => $d->kind, 'color' => $d->color, 'position' => (int) $d->position, 'head' => $un($d->head_id), 'uuid' => $d->uuid,
        ])->all();

        $pages = DB::table('permission_role')->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->get(['role_id', 'key'])->groupBy('role_id')->map(fn ($g) => $g->pluck('key')->sort()->values()->all());
        $accessRoles = [
            'roles' => DB::table('roles')->orderBy('id')->get()->map(fn ($r) => [
                'key' => $r->key, 'name' => $r->name, 'account_type' => $r->account_type, 'requires_two_factor' => (bool) $r->requires_two_factor,
                'pages' => $pages[$r->id] ?? [],
            ])->all(),
            'action_permissions' => SystemSetting::get('action_permissions', []),
        ];

        $userRow = fn ($u) => [
            'username' => $u->username, 'name' => $u->name, 'email' => $u->email, 'role' => $roles[$u->role_id] ?? null,
            'is_active' => (bool) $u->is_active, 'avatar_index' => $u->avatar_index, 'uuid' => $u->uuid,
            'password_hash' => $u->password, 'must_change_password' => (bool) $u->must_change_password,
            'password_changed_at' => $u->password_changed_at, 'email_verified_at' => $u->email_verified_at,
            'failed_login_count' => (int) $u->failed_login_count, 'locked_at' => $u->locked_at,
        ];

        $employees = DB::table('users')->where('users.account_type', 'employee')->leftJoin('employees', 'employees.user_id', '=', 'users.id')
            ->orderBy('employees.staff_no')->orderBy('users.name')
            ->get(['users.*', 'employees.staff_no', 'employees.display_name', 'employees.position', 'employees.level', 'employees.department_id', 'employees.reports_to_id',
                'employees.employment_type', 'employees.status as job_status', 'employees.joined_on', 'employees.job_description', 'employees.is_partner', 'employees.company'])
            ->map(fn ($u) => $userRow($u) + [
                'staff_no' => $u->staff_no, 'display_name' => $u->display_name, 'position' => $u->position, 'level' => $u->level, 'department' => $depts[$u->department_id] ?? null,
                'reports_to' => $un($u->reports_to_id), 'employment_type' => $u->employment_type, 'status' => $u->job_status,
                'joined_on' => $date($u->joined_on), 'job_description' => $u->job_description, 'is_partner' => (bool) $u->is_partner, 'company' => $u->company,
            ])->all();

        $contacts = DB::table('client_contacts')->join('users', 'users.id', '=', 'client_contacts.user_id')
            ->get(['users.*', 'client_contacts.client_id', 'client_contacts.title'])->groupBy('client_id');
        $clients = DB::table('clients')->orderBy('code')->get()->map(fn ($c) => [
            'code' => $c->code, 'name' => $c->name, 'account_manager' => $un($c->account_manager_id), 'note' => $c->note, 'status' => $c->status,
            'people' => ($contacts[$c->id] ?? collect())->map(fn ($u) => $userRow($u) + ['title' => $u->title])->values()->all(),
        ])->all();

        $members = DB::table('team_members')->orderByDesc('is_lead')->orderBy('id')->get()->groupBy('team_id');
        $teams = DB::table('teams')->orderBy('name')->get()->map(fn ($t) => [
            'name' => $t->name, 'department' => $depts[$t->department_id] ?? null, 'is_locked' => (bool) $t->is_locked,
            'members' => ($members[$t->id] ?? collect())->map(fn ($m) => ['username' => $un($m->user_id), 'is_lead' => (bool) $m->is_lead])->filter(fn ($m) => $m['username'])->values()->all(),
        ])->all();

        $clientNames = DB::table('clients')->pluck('name', 'id');
        $domains = DB::table('brand_domains')->orderByDesc('is_primary')->orderBy('domain')->get()->groupBy('brand_id');
        $brands = DB::table('brands')->orderBy('name')->orderBy('region')->get()->map(fn ($b) => [
            'name' => $b->name, 'region' => $b->region, 'client' => $clientNames[$b->client_id] ?? null, 'site' => $b->site,
            'domains' => ($domains[$b->id] ?? collect())->map(fn ($d) => [
                'domain' => $d->domain, 'type' => $d->type, 'is_primary' => (bool) $d->is_primary,
                'expires_on' => $date($d->expires_on), 'ssl_expires_on' => $date($d->ssl_expires_on), 'registrar' => $d->registrar,
            ])->values()->all(),
        ])->all();

        $tpl = fn (string $table, string $json) => DB::table($table)->orderBy('name')->get()->map(fn ($t) => [
            'name' => $t->name, 'description' => $t->description, $json => json_decode((string) $t->{$json}, true) ?? [],
            'created_by' => $un($t->created_by), 'created_on' => $date($t->created_on),
            'archived_on' => $date($t->archived_on), 'archived_by' => $un($t->archived_by), 'archive_reason' => $t->archive_reason,
        ])->all();
        $templates = [
            'projects' => $tpl('project_templates', 'milestones'),
            'prerequisites' => $tpl('prerequisite_templates', 'items'),
            'features' => DB::table('feature_library')->orderBy('name')->get()->map(fn ($f) => [
                'name' => $f->name, 'description' => $f->description, 'created_by' => $un($f->created_by), 'created_on' => $date($f->created_on),
                'archived_on' => $date($f->archived_on), 'archived_by' => $un($f->archived_by),
            ])->all(),
        ];

        return [
            'format' => self::FORMAT, 'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(), 'timezone' => config('app.timezone'),
            'app' => ['version' => app(DeployLog::class)->current()['short'] ?? null, 'url' => config('app.url')],
            'note' => 'PMS data export. Contains password hashes: keep it private, never commit it or send it by chat.',
            'counts' => [
                'departments' => count($departments), 'designations' => \App\Models\Designation::count(), 'access_roles' => count($accessRoles['roles']), 'employees' => count($employees),
                'clients' => count($clients), 'client_people' => collect($clients)->sum(fn ($c) => count($c['people'])),
                'teams' => count($teams), 'brands' => count($brands),
                'templates' => count($templates['projects']) + count($templates['prerequisites']), 'features' => count($templates['features']),
            ],
            'sections' => [
                'settings' => $settings,
                'departments' => $departments,
                'designations' => \App\Models\Designation::orderBy('rank')->get()->map(fn ($d) => $d->only(['code', 'name', 'rank', 'track', 'color', 'can_lead', 'reported_to', 'company_wide', 'top_only', 'can_be_pic', 'escalate_days', 'access_role', 'project_news']))->all(),
                'access_roles' => $accessRoles,
                'employees' => $employees,
                'clients' => $clients,
                'teams' => $teams,
                'brands' => $brands,
                'templates' => $templates,
            ],
        ];
    }

    /* =================================================================== read */

    /** Parse and check the outer shape. Returns [package, error]. */
    public static function read(string $json): array
    {
        $pkg = json_decode($json, true);
        if (! is_array($pkg)) {
            return [null, 'This is not a valid JSON file.'];
        }
        if (($pkg['format'] ?? null) !== self::FORMAT || ! is_array($pkg['sections'] ?? null)) {
            return [null, 'This is not a PMS data export (made by Global Settings › Data › Export).'];
        }
        if ((int) ($pkg['version'] ?? 0) > self::VERSION) {
            return [null, 'This file was made by a newer version of the system. Update the system first.'];
        }

        return [$pkg, null];
    }

    /* =================================================================== check / import */

    /** Dry run: same work as import(), then rolled back. */
    public function check(array $pkg, ?array $only = null): array
    {
        DB::beginTransaction();
        try {
            $report = $this->run($pkg, $only);
        } finally {
            DB::rollBack();
            Cache::forget(SystemSetting::CACHE_KEY);
        }

        return $report;
    }

    /** Import for real (all or nothing). Throws nothing on data errors: they come back in the report and nothing is saved. */
    public function import(array $pkg, ?array $only = null): array
    {
        DB::beginTransaction();
        try {
            $report = $this->run($pkg, $only);
            if ($report['errors']) {
                DB::rollBack();
                $report['saved'] = false;
            } else {
                DB::commit();
                $report['saved'] = true;
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            Cache::forget(SystemSetting::CACHE_KEY);
        }

        return $report;
    }

    private function run(array $pkg, ?array $only): array
    {
        $this->counts = [];
        $this->errors = [];
        $s = $pkg['sections'] ?? [];
        $want = fn (string $k) => array_key_exists($k, $s) && ($only === null || in_array($k, $only, true));
        $this->uid = DB::table('users')->pluck('id', 'username')->all();

        if ($want('settings')) {
            $this->settings((array) $s['settings']);
        }
        if ($want('departments')) {
            $this->departments((array) $s['departments'], false);
        }
        if ($want('designations')) {
            $this->designations($s['designations']);
        }
        if ($want('access_roles')) {
            $this->accessRoles((array) $s['access_roles']);
        }
        if ($want('employees')) {
            $this->employees((array) $s['employees'], false);
        }
        if ($want('clients')) {
            $this->clients((array) $s['clients']);
        }
        // second pass: links to people that may come later in the file
        if ($want('departments')) {
            $this->departments((array) $s['departments'], true);
        }
        if ($want('employees')) {
            $this->employees((array) $s['employees'], true);
        }
        if ($want('teams')) {
            $this->teams((array) $s['teams']);
        }
        if ($want('brands')) {
            $this->brands((array) $s['brands']);
        }
        if ($want('templates')) {
            $this->templates((array) $s['templates']);
        }

        return ['counts' => $this->counts, 'errors' => $this->errors];
    }

    /* =================================================================== helpers */

    private function count(string $section, string $what): void
    {
        $this->counts[$section] ??= ['add' => 0, 'update' => 0, 'same' => 0];
        $this->counts[$section][$what]++;
    }

    private function err(string $section, string $msg): void
    {
        $this->errors[] = self::SECTIONS[$section].': '.$msg;
    }

    /** Insert or update one row by its natural key; counts add / update / same. Returns the id. */
    private function upsert(string $section, string $table, array $key, array $values): int
    {
        $values = array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $values);   // true / false as 1 / 0, like the database
        $row = DB::table($table)->where($key)->first();
        $now = now()->toDateTimeString();
        if (! $row) {
            $this->count($section, 'add');

            return (int) DB::table($table)->insertGetId($key + $values + ['created_at' => $now, 'updated_at' => $now]);
        }
        $changed = collect($values)->contains(fn ($v, $k) => (string) ($row->{$k} ?? '') !== (string) ($v ?? ''));
        if ($changed) {
            DB::table($table)->where('id', $row->id)->update($values + ['updated_at' => $now]);
        }
        $this->count($section, $changed ? 'update' : 'same');

        return (int) $row->id;
    }

    private function user(?string $username): ?int
    {
        return $username ? ($this->uid[$username] ?? null) : null;
    }

    private static function dt(mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        try {
            return Carbon::parse($v)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    private static function d(mixed $v): ?string
    {
        return ($x = self::dt($v)) ? substr($x, 0, 10) : null;
    }

    private static function hashOk(?string $h): bool
    {
        return is_string($h) && preg_match('/^\$(2[aby]|argon2i|argon2id)\$/', $h) === 1;
    }

    /* =================================================================== sections */

    private function settings(array $rows): void
    {
        foreach ($rows as $key => $value) {
            if (! is_string($key) || in_array($key, self::SETTINGS_SKIP, true) || ! preg_match('/^[a-z0-9_]{1,60}$/', $key)) {
                continue;
            }
            if ($key === 'timezone' && ! in_array($value, timezone_identifiers_list(), true)) {
                $this->err('settings', "timezone \"{$value}\" is not a real timezone.");

                continue;
            }
            if ($key === 'timezone' && $value !== SystemSetting::timezone()) {
                // the saved times in this database are in the current timezone: move them, like Global Settings › General does
                TimeShift::shift(TimeShift::minutes(SystemSetting::timezone(), $value));
            }
            $this->upsert('settings', 'system_settings', ['key' => $key], ['value' => json_encode($value)]);
        }
    }

    private function departments(array $rows, bool $links): void
    {
        foreach ($rows as $i => $d) {
            $name = trim((string) ($d['name'] ?? ''));
            if ($name === '') {
                $links || $this->err('departments', 'row '.($i + 1).' has no name.');

                continue;
            }
            if ($links) {
                $head = $d['head'] ?? null;
                if ($head && ! $this->user($head)) {
                    $this->err('departments', "{$name}: head \"{$head}\" is not an employee in the file or the system.");

                    continue;
                }
                DB::table('departments')->where('name', $name)->update(['head_id' => $this->user($head)]);

                continue;
            }
            $id = $this->upsert('departments', 'departments', ['name' => $name], ['kind' => $d['kind'] ?? null, 'color' => $d['color'] ?? null]
                + (isset($d['position']) ? ['position' => (int) $d['position']] : self::oldDeptPosition($name)));
            if (! DB::table('departments')->where('id', $id)->value('uuid')) {
                DB::table('departments')->where('id', $id)->update(['uuid' => $d['uuid'] ?? (string) Str::uuid()]);
            }
        }
    }

    /**
     * Version 2: a list of designation rows (matched by code). Version 1 files only had {code: name} for renamed ones:
     * those names are put on the existing designations.
     */
    /**
     * Files made before 2026-12-01 have no department position (and list departments A–Z): an existing department keeps its
     * place; a new one gets the old fixed order (config pms.dept_colors), others go last.
     */
    private static function oldDeptPosition(string $name): array
    {
        if (DB::table('departments')->where('name', $name)->exists()) {
            return [];
        }
        $i = array_search($name, array_keys((array) config('pms.dept_colors')), true);

        return ['position' => $i === false ? 50 + (int) DB::table('departments')->count() : $i + 1];
    }

    private function designations(mixed $rows): void
    {
        if (! is_array($rows)) {
            return;
        }
        if (! array_is_list($rows)) {   // version 1
            $rows = collect($rows)->filter(fn ($v, $k) => is_string($v) && trim($v) !== '' && \App\Models\Designation::of($k))
                ->map(fn ($v, $k) => ['code' => $k, 'name' => trim($v)] + \App\Models\Designation::of($k)->only(['rank', 'track', 'color', 'can_lead', 'reported_to', 'company_wide', 'top_only', 'can_be_pic', 'escalate_days', 'access_role', 'project_news']))
                ->values()->all();
        }
        $roles = DB::table('roles')->pluck('key')->all();
        $ok = [];
        foreach ($rows as $i => $d) {
            $code = (string) ($d['code'] ?? '');
            $name = trim((string) ($d['name'] ?? ''));
            $bad = match (true) {
                ! preg_match('/^[A-Za-z0-9_-]{1,12}$/', $code) => 'code must be 1–12 letters or numbers',
                $name === '' || mb_strlen($name) > 40 => 'name must be 1–40 characters',
                isset($d['track']) && ! array_key_exists($d['track'], \App\Models\Designation::TRACKS) => "track \"{$d['track']}\" is not one of ".implode(', ', array_keys(\App\Models\Designation::TRACKS)),
                ! empty($d['access_role']) && ! in_array($d['access_role'], $roles, true) => "access role \"{$d['access_role']}\" does not exist",
                default => null,
            };
            if ($bad) {
                $this->err('designations', ($code ?: 'row '.($i + 1)).": {$bad}.");

                continue;
            }
            $ok[] = $d + ['code' => $code];
        }
        if (collect($ok)->pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->duplicates()->isNotEmpty()) {
            $this->err('designations', 'two designations have the same name.');

            return;
        }
        // names are unique: park the ones that change first, so two designations can swap names
        $now = DB::table('designations')->pluck('name', 'code');
        $renamed = collect($ok)->filter(fn ($d) => isset($now[$d['code']]) && $now[$d['code']] !== trim($d['name']))->pluck('code')->all();
        foreach ($renamed as $c) {
            DB::table('designations')->where('code', $c)->update(['name' => '~'.$c]);
        }
        foreach ($ok as $d) {
            $this->upsert('designations', 'designations', ['code' => $d['code']], [
                'name' => trim($d['name']), 'rank' => (int) ($d['rank'] ?? 99), 'track' => $d['track'] ?? 'Individual Contributor', 'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($d['color'] ?? '')) ? strtoupper($d['color']) : null,
                'can_lead' => (bool) ($d['can_lead'] ?? false), 'reported_to' => (bool) ($d['reported_to'] ?? false), 'company_wide' => (bool) ($d['company_wide'] ?? false),
                'top_only' => (bool) ($d['top_only'] ?? false), 'can_be_pic' => (bool) ($d['can_be_pic'] ?? false),
                'escalate_days' => isset($d['escalate_days']) && $d['escalate_days'] !== '' ? (int) $d['escalate_days'] : null, 'access_role' => ($d['access_role'] ?? null) ?: null, 'project_news' => in_array($d['project_news'] ?? null, ['all', 'completed'], true) ? $d['project_news'] : null,
            ]);
        }
        \App\Models\Designation::flush();
    }

    private function accessRoles(array $a): void
    {
        $perm = DB::table('permissions')->pluck('id', 'key');
        foreach ((array) ($a['roles'] ?? []) as $r) {
            $key = (string) ($r['key'] ?? '');
            if (! preg_match('/^[a-z0-9_]{1,30}$/', $key) || trim((string) ($r['name'] ?? '')) === '') {
                $this->err('access_roles', 'a role has no valid key or name.');

                continue;
            }
            $id = $this->upsert('access_roles', 'roles', ['key' => $key], [
                'name' => $r['name'], 'account_type' => in_array($r['account_type'] ?? '', ['employee', 'client'], true) ? $r['account_type'] : 'employee',
                'requires_two_factor' => (bool) ($r['requires_two_factor'] ?? false),
            ]);
            $unknown = array_diff((array) ($r['pages'] ?? []), $perm->keys()->all());
            if ($unknown) {
                $this->err('access_roles', "{$r['name']}: unknown pages ".implode(', ', $unknown).'.');
            }
            DB::table('permission_role')->where('role_id', $id)->delete();
            DB::table('permission_role')->insert(collect((array) ($r['pages'] ?? []))->map(fn ($k) => $perm[$k] ?? null)->filter()->unique()
                ->map(fn ($pid) => ['role_id' => $id, 'permission_id' => $pid])->values()->all());
        }
        if (array_key_exists('action_permissions', $a)) {
            $this->upsert('access_roles', 'system_settings', ['key' => 'action_permissions'], ['value' => json_encode($a['action_permissions'] ?: [])]);
        }
    }

    /** users row for an employee or a client person; returns the id or null (error noted). */
    private function account(string $section, array $p, string $type, bool $count = true): ?int
    {
        $username = (string) ($p['username'] ?? '');
        $label = ($p['name'] ?? '?')." ({$username})";
        if (! preg_match('/^[A-Za-z0-9._-]{1,60}$/', $username)) {
            $this->err($section, "{$label}: username must be 1–60 letters, numbers, dots, dashes or underscores.");

            return null;
        }
        if (trim((string) ($p['name'] ?? '')) === '') {
            $this->err($section, "{$username}: name is empty.");

            return null;
        }
        $roleId = DB::table('roles')->where('key', $p['role'] ?? ($type === 'client' ? 'client' : 'staff'))->value('id');
        if (! $roleId) {
            $this->err($section, "{$label}: access role \"".($p['role'] ?? '')."\" does not exist.");

            return null;
        }
        $existing = DB::table('users')->where('username', $username)->first();
        if ($existing && $existing->account_type !== $type) {
            $this->err($section, "{$label}: this username is already used by a ".($existing->account_type === 'client' ? 'client' : 'staff').' account.');

            return null;
        }
        $email = trim((string) ($p['email'] ?? '')) ?: null;
        if ($email && DB::table('users')->where('email', $email)->where('username', '!=', $username)->exists()) {
            $this->err($section, "{$label}: email {$email} is already used by another account.");

            return null;
        }
        $values = [
            'name' => trim($p['name']), 'email' => $email, 'account_type' => $type, 'role_id' => $roleId,
            'is_active' => (bool) ($p['is_active'] ?? true), 'avatar_index' => $p['avatar_index'] ?? null,
            'must_change_password' => (bool) ($p['must_change_password'] ?? false),
            'password_changed_at' => self::dt($p['password_changed_at'] ?? null), 'email_verified_at' => self::dt($p['email_verified_at'] ?? null),
            'failed_login_count' => (int) ($p['failed_login_count'] ?? 0), 'locked_at' => self::dt($p['locked_at'] ?? null),
        ];
        $hash = $p['password_hash'] ?? null;
        if ($hash !== null && $hash !== '') {
            if (! self::hashOk($hash)) {
                $this->err($section, "{$label}: password_hash is not a bcrypt / argon2 hash.");

                return null;
            }
            $values['password'] = $hash;
        } elseif (! $existing) {
            // no password in the file: a random one; the person must get a new one with Reset password
            $values['password'] = \Illuminate\Support\Facades\Hash::make(Str::random(40));
            $values['must_change_password'] = true;
        }
        if (! $existing) {
            $values['uuid'] = (isset($p['uuid']) && Str::isUuid($p['uuid']) && ! DB::table('users')->where('uuid', $p['uuid'])->exists()) ? $p['uuid'] : (string) Str::uuid();
        }
        $id = $count ? $this->upsert($section, 'users', ['username' => $username], $values) : (int) $existing?->id;
        $this->uid[$username] = $id;

        return $id;
    }

    private function employees(array $rows, bool $links): void
    {
        $depts = DB::table('departments')->pluck('id', 'name');
        $seen = [];
        foreach ($rows as $p) {
            $username = (string) ($p['username'] ?? '');
            if ($links) {
                if (! ($id = $this->user($username))) {
                    continue;
                }
                $boss = $p['reports_to'] ?? null;
                if ($boss && ! $this->user($boss)) {
                    $this->err('employees', "{$username}: reports to \"{$boss}\", who is not in the file or the system.");

                    continue;
                }
                DB::table('employees')->where('user_id', $id)->update(['reports_to_id' => $this->user($boss)]);

                continue;
            }
            if (isset($seen[$username])) {
                $this->err('employees', "{$username} is in the file twice.");

                continue;
            }
            $seen[$username] = true;
            $dept = $p['department'] ?? null;
            if ($dept && ! isset($depts[$dept])) {
                $this->err('employees', "{$username}: department \"{$dept}\" does not exist (add it to Departments).");

                continue;
            }
            if (($p['level'] ?? null) && ! \App\Models\Designation::of($p['level'])) {
                $this->err('employees', "{$username}: designation \"{$p['level']}\" does not exist (add it to Designations).");

                continue;
            }
            if (! ($id = $this->account('employees', $p, 'employee'))) {
                continue;
            }
            $staffNo = trim((string) ($p['staff_no'] ?? '')) ?: null;
            if ($staffNo && DB::table('employees')->where('staff_no', $staffNo)->where('user_id', '!=', $id)->exists()) {
                $this->err('employees', "{$username}: staff number {$staffNo} is already used by someone else.");

                continue;
            }
            $job = [
                'staff_no' => $staffNo, 'display_name' => ($p['display_name'] ?? null) ?: null, 'position' => $p['position'] ?? null, 'level' => $p['level'] ?? null,
                'department_id' => $dept ? $depts[$dept] : null, 'employment_type' => $p['employment_type'] ?? null, 'status' => $p['status'] ?? null,
                'joined_on' => self::d($p['joined_on'] ?? null), 'job_description' => $p['job_description'] ?? null,
                'is_partner' => (bool) ($p['is_partner'] ?? false), 'company' => $p['company'] ?? null,
            ];
            $now = now()->toDateTimeString();
            DB::table('employees')->where('user_id', $id)->exists()
                ? DB::table('employees')->where('user_id', $id)->update($job + ['updated_at' => $now])
                : DB::table('employees')->insert($job + ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    private function clients(array $rows): void
    {
        foreach ($rows as $c) {
            $name = trim((string) ($c['name'] ?? ''));
            if ($name === '') {
                $this->err('clients', 'a client has no name.');

                continue;
            }
            $am = $c['account_manager'] ?? null;
            if ($am && ! $this->user($am)) {
                $this->err('clients', "{$name}: account manager \"{$am}\" is not an employee in the file or the system.");

                continue;
            }
            $cid = $this->upsert('clients', 'clients', ['name' => $name], [
                'code' => $c['code'] ?? null, 'account_manager_id' => $this->user($am), 'note' => $c['note'] ?? null, 'status' => $c['status'] ?? 'active',
            ]);
            foreach ((array) ($c['people'] ?? []) as $p) {
                if (! ($uid = $this->account('clients', $p + ['role' => 'client'], 'client'))) {
                    continue;
                }
                $now = now()->toDateTimeString();
                $link = DB::table('client_contacts')->where('user_id', $uid)->first();
                $link
                    ? DB::table('client_contacts')->where('id', $link->id)->update(['client_id' => $cid, 'title' => $p['title'] ?? null, 'updated_at' => $now])
                    : DB::table('client_contacts')->insert(['client_id' => $cid, 'user_id' => $uid, 'title' => $p['title'] ?? null, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    private function teams(array $rows): void
    {
        $depts = DB::table('departments')->pluck('id', 'name');
        foreach ($rows as $t) {
            $name = trim((string) ($t['name'] ?? ''));
            $dept = $t['department'] ?? null;
            if ($name === '' || ($dept && ! isset($depts[$dept]))) {
                $this->err('teams', ($name ?: 'a team').($name ? ": department \"{$dept}\" does not exist." : ' has no name.'));

                continue;
            }
            $missing = collect((array) ($t['members'] ?? []))->pluck('username')->reject(fn ($u) => $this->user($u))->all();
            if ($missing) {
                $this->err('teams', "{$name}: members not found: ".implode(', ', $missing).'.');

                continue;
            }
            $tid = $this->upsert('teams', 'teams', ['name' => $name], ['department_id' => $dept ? $depts[$dept] : null, 'is_locked' => $name === Team::LOCKED || ($t['is_locked'] ?? false)]);
            $now = now()->toDateTimeString();
            foreach ((array) ($t['members'] ?? []) as $m) {
                $uid = $this->user($m['username']);
                DB::table('team_members')->where('user_id', $uid)->where('team_id', '!=', $tid)->delete();   // one group per person
                DB::table('team_members')->updateOrInsert(['team_id' => $tid, 'user_id' => $uid], ['is_lead' => (bool) ($m['is_lead'] ?? false), 'updated_at' => $now, 'created_at' => $now]);
            }
        }
    }

    private function brands(array $rows): void
    {
        $clients = DB::table('clients')->pluck('id', 'name');
        foreach ($rows as $b) {
            $label = ($b['name'] ?? '?').' ('.($b['region'] ?? '?').')';
            if (trim((string) ($b['name'] ?? '')) === '' || trim((string) ($b['region'] ?? '')) === '' || ! isset($clients[$b['client'] ?? ''])) {
                $this->err('brands', "{$label}: needs a name, a region and an existing client (\"".($b['client'] ?? '').'").');

                continue;
            }
            $bid = $this->upsert('brands', 'brands', ['name' => $b['name'], 'region' => $b['region']], ['client_id' => $clients[$b['client']], 'site' => $b['site'] ?? null]);
            $now = now()->toDateTimeString();
            foreach ((array) ($b['domains'] ?? []) as $d) {
                if (trim((string) ($d['domain'] ?? '')) === '') {
                    continue;
                }
                DB::table('brand_domains')->updateOrInsert(['brand_id' => $bid, 'domain' => $d['domain']], [
                    'type' => $d['type'] ?? 'live', 'is_primary' => (bool) ($d['is_primary'] ?? false), 'expires_on' => self::d($d['expires_on'] ?? null),
                    'ssl_expires_on' => self::d($d['ssl_expires_on'] ?? null), 'registrar' => $d['registrar'] ?? null, 'updated_at' => $now, 'created_at' => $now,
                ]);
            }
        }
    }

    private function templates(array $t): void
    {
        foreach (['projects' => ['project_templates', 'milestones'], 'prerequisites' => ['prerequisite_templates', 'items']] as $k => [$table, $json]) {
            foreach ((array) ($t[$k] ?? []) as $row) {
                if (trim((string) ($row['name'] ?? '')) === '') {
                    continue;
                }
                $this->upsert('templates', $table, ['name' => $row['name']], [
                    'description' => $row['description'] ?? null, $json => json_encode($row[$json] ?? []),
                    'created_by' => $this->user($row['created_by'] ?? null), 'created_on' => self::d($row['created_on'] ?? null),
                    'archived_on' => self::d($row['archived_on'] ?? null), 'archived_by' => $this->user($row['archived_by'] ?? null), 'archive_reason' => $row['archive_reason'] ?? null,
                ]);
            }
        }
        foreach ((array) ($t['features'] ?? []) as $f) {
            if (trim((string) ($f['name'] ?? '')) === '') {
                continue;
            }
            $this->upsert('templates', 'feature_library', ['name' => $f['name']], [
                'description' => $f['description'] ?? null, 'created_by' => $this->user($f['created_by'] ?? null), 'created_on' => self::d($f['created_on'] ?? null),
                'archived_on' => self::d($f['archived_on'] ?? null), 'archived_by' => $this->user($f['archived_by'] ?? null),
            ]);
        }
    }
}
