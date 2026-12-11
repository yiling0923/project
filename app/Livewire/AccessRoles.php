<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Support\Access;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * System › Access Roles (mock js/system.js PAGES.access, setPageAccess, setPermLv, resetAccess, resetPerms), 2026-11-22.
 *  - Role cards (name, description, how many accounts)
 *  - Page access: menu page × staff role switches (permission_role). System Admin always has every page; Overview is always on.
 *  - Actions: action × staff role level chips (system_settings "action_permissions"); System Admin is always "Always".
 *  - Reset to default for each table. Every change is written to the Audit log and applies straight away.
 * Whoever can open this page can change it (mock: can('access'); by default only System Admin).
 */
class AccessRoles extends Component
{
    /** Which table is shown: pages | actions (owner 2026-12-11: one table at a time, tabs). */
    #[\Livewire\Attributes\Url(as: 'tab')]
    public string $tab = 'pages';

    /** Search box and "only what differs from the default". */
    public string $q = '';

    public bool $changed = false;

    /** The role column that is highlighted (click its name). */
    public ?string $focus = null;

    /** Open confirm popup: reset-pages | reset-actions */
    public ?string $modal = null;

    #[Computed]
    public function canEdit(): bool
    {
        return Auth::user()->canOpen('access');
    }

    /** Staff roles (every role except Client), System Admin first. */
    #[Computed]
    public function roles(): Collection
    {
        return Role::where('account_type', 'employee')->withCount('users')->orderBy('id')->get();
    }

    #[Computed]
    public function clientRole(): ?Role
    {
        return Role::where('account_type', 'client')->withCount('users')->first();
    }

    /** Menu pages in order: [group, key, label] */
    #[Computed]
    public function pages(): array
    {
        return collect(config('pms.nav'))->flatMap(fn ($g) => collect($g[1])->map(fn ($i) => [$g[0], $i[0], $i[2]]))->all();
    }

    /** role key => page keys it can open */
    #[Computed]
    public function access(): array
    {
        return Role::with('permissions:id,key')->get()->mapWithKeys(fn (Role $r) => [$r->key => $r->permissions->pluck('key')->all()])->all();
    }

    public function focusRole(string $key): void
    {
        $this->focus = $this->focus === $key ? null : $key;
    }

    /** Is this page switch different from the built-in default? */
    public function pageChanged(string $role, string $page): bool
    {
        if ($role === 'sysadmin' || in_array($page, config('pms.always_pages'), true)) {
            return false;
        }

        return $this->hasPage($role, $page) !== in_array($page, config("pms.page_defaults.{$role}", ['overview']), true);
    }

    public function actionChanged(string $role, string $key): bool
    {
        return $role !== 'sysadmin' && Access::level($role, $key) !== Access::defaultLevel($role, $key);
    }

    public function hasPage(string $role, string $page): bool
    {
        return $role === 'sysadmin' || in_array($page, $this->access[$role] ?? [], true);
    }

    private function pageLabel(string $page): ?string
    {
        return collect($this->pages)->firstWhere(1, $page)[2] ?? null;
    }

    private function staffRole(string $key): ?Role
    {
        return $this->roles->firstWhere('key', $key);
    }

    /* ===================== Page access (mock setPageAccess) ===================== */

    public function togglePage(string $role, string $page, bool $on): void
    {
        $r = $this->staffRole($role);
        $label = $this->pageLabel($page);
        if (! $this->canEdit || ! $r || $role === 'sysadmin' || ! $label || in_array($page, config('pms.always_pages'), true)) {
            return;
        }
        if ($on === $this->hasPage($role, $page)) {
            return;
        }
        $perm = Permission::firstOrCreate(['key' => $page], ['name' => $label, 'group' => 'page']);
        $on ? $r->permissions()->syncWithoutDetaching([$perm->id]) : $r->permissions()->detach($perm->id);
        AuditLog::record('Page access changed', $r->name, "{$label}: ".($on ? 'off → on' : 'on → off'));
        unset($this->access);
        $this->dispatch('toast', message: "{$r->name}: {$label} ".($on ? 'on' : 'off'), icon: 'check');
    }

    /* ===================== Actions (mock setPermLv) ===================== */

    public function level(string $role, string $key): int|string
    {
        return Access::level($role, $key);
    }

    public function setLevel(string $role, string $key, string $value): void
    {
        $r = $this->staffRole($role);
        $def = Access::def($key);
        if (! $this->canEdit || ! $r || $role === 'sysadmin' || ! $def) {
            return;
        }
        $v = Access::normalize($value);
        $from = Access::level($role, $key);
        if ($v === $from || ! collect(Access::levels($def[3]))->contains(fn ($o) => $o[0] === $v)) {
            return;
        }
        $all = SystemSetting::get('action_permissions', []);
        $all[$key][$role] = $v;
        SystemSetting::put('action_permissions', $all, Auth::user());
        AuditLog::record('Action permission changed', $r->name, "{$def[2]}: ".Access::label($key, $from).' → '.Access::label($key, $v));
        $this->dispatch('toast', message: "{$r->name}: {$def[2]} · ".Access::label($key, $v), icon: 'check');
    }

    /* ===================== Reset to default (mock resetAccess / resetPerms) ===================== */

    public function askReset(string $what): void
    {
        if ($this->canEdit) {
            $this->modal = $what === 'actions' ? 'reset-actions' : 'reset-pages';
        }
    }

    public function closeModal(): void
    {
        $this->modal = null;
    }

    public function resetPages(): void
    {
        if (! $this->canEdit) {
            return;
        }
        $pageKeys = collect($this->pages)->pluck(1)->all();
        $pageIds = Permission::whereIn('key', $pageKeys)->pluck('id', 'key');
        foreach ($this->roles->where('key', '!=', 'sysadmin') as $r) {
            $r->permissions()->detach($pageIds->values()->all());   // only menu pages; other rights stay
            $r->permissions()->attach($pageIds->only(config("pms.page_defaults.{$r->key}", ['overview']))->values()->all());
        }
        AuditLog::record('Page access reset', 'All roles', 'Back to default');
        $this->modal = null;
        unset($this->access);
        $this->dispatch('toast', message: 'Page access reset to default', icon: 'check');
    }

    public function resetActions(): void
    {
        if (! $this->canEdit) {
            return;
        }
        SystemSetting::put('action_permissions', [], Auth::user());
        AuditLog::record('Action permissions reset', 'All roles', 'Back to default');
        $this->modal = null;
        $this->dispatch('toast', message: 'Actions reset to default', icon: 'check');
    }

    public function render()
    {
        return view('livewire.access-roles')
            ->layout('layouts.pms', ['crumb' => 'System', 'current' => 'access'])
            ->title('Access Roles');
    }
}
