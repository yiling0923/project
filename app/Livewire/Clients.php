<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\BrandDomain;
use App\Models\Campaign;
use App\Models\CampaignBrand;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\RememberToken;
use App\Models\Role;
use App\Models\Rollout;
use App\Models\SecurityLog;
use App\Models\User;
use App\Support\Icon;
use App\Support\Org;
use App\Support\People;
use App\Support\WorkAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Work › Clients (mock js/clients.js PAGES.clients, clientCard, client / brand / domain / PIC popups, picBulk), 2026-11-22.
 * One card per client: name, status, note, account manager, campaigns, brands (+ domains), and the PICs who sign in.
 *
 * Sign-in for PICs uses the same username + password as staff, NOT the mock's 4-digit PIN (decided by the user 2026-11-22, see docs/ui-standards.md #15):
 *  - a new PIC gets a temporary password, shown once; they choose their own at the first sign-in (mock: PIN 0000)
 *  - "Reset password" gives a new temporary password (mock: Reset PIN to 0000)
 *  - 3 wrong passwords lock the account (mock: 5 wrong PINs); "Unlock" here
 *  - an Inactive client's PICs cannot sign in
 * Rights (System › Access Roles): "Manage clients, brands and client PICs" and "Delete clients and client PICs".
 */
class Clients extends Component
{
    public string $q = '';

    /** Selected PICs (user ids as strings), for the bulk bar. */
    public array $sel = [];

    /** Open popup: client | del-client | brand | domains | rm-brand | pic | rm-pic | reset | bulk-reset | bulk-off | temps */
    public ?string $modal = null;

    #[Locked]
    public ?int $cid = null;

    #[Locked]
    public ?int $bid = null;

    #[Locked]
    public ?int $pid = null;

    /** Fields of the open form. */
    public array $f = [];

    /** Manage domains: [['d', 'type', 'expires', 'ssl', 'registrar'], …] and the primary row. */
    public array $rows = [];

    public int $primary = -1;

    public ?string $err = null;

    /** New / reset temporary passwords: [[name, username, password, client], …] shown once, never saved. */
    #[Locked]
    public array $temps = [];

    /* ===================== who may do what ===================== */

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee');
    }

    #[Computed]
    public function canManage(): bool
    {
        return $this->me->actionLevel('clients') === 1;
    }

    #[Computed]
    public function canDelete(): bool
    {
        return $this->me->actionLevel('delclients') === 1;
    }

    /* ===================== data ===================== */

    #[Computed]
    public function clients(): Collection
    {
        return Client::with(['accountManager', 'brands.domains', 'contacts' => fn ($q) => $q->orderBy('id'), 'contacts.user'])->orderBy('id')->get();
    }

    /** Campaigns (not archived, visible to me) that have brand tasks for this client's brands (mock clientCard camps). */
    public function campaignsOf(Client $c): Collection
    {
        $access = new WorkAccess($this->me);

        return Campaign::with('members', 'rollouts.people.employee.department')->where('is_archived', false)->where('status', '!=', 'cancelled')
            ->whereHas('rollouts.brand', fn ($b) => $b->where('client_id', $c->id))->orderBy('start_date')->get()
            ->filter(fn ($x) => $access->campaignVisible($x))->values();
    }

    /** Search: client, account manager, note, brands, PIC names and usernames (mock). */
    #[Computed]
    public function list(): Collection
    {
        $q = mb_strtolower(trim($this->q));

        return $q === '' ? $this->clients : $this->clients->filter(fn (Client $c) => str_contains(mb_strtolower(implode(' ', [
            $c->name, $c->accountManager?->name, $c->note, ...$c->brands->map->label(),
            ...$c->contacts->flatMap(fn ($p) => [$p->user?->name, $p->user?->username]),
        ])), $q))->values();
    }

    /** Every PIC (by user id) of every client. */
    #[Computed]
    public function pics(): Collection
    {
        return $this->clients->flatMap(fn (Client $c) => $c->contacts->filter->user->map(fn ($p) => ['c' => $c, 'p' => $p, 'u' => $p->user]))->keyBy(fn ($x) => $x['u']->id);
    }

    /** Selected PICs that still exist. */
    #[Computed]
    public function selected(): Collection
    {
        return $this->pics->only(array_map('intval', $this->sel));
    }

    /** Account manager choices, grouped like the mock (Leadership, then departments). */
    #[Computed]
    public function amOptions(): Collection
    {
        $depts = Org::departments();
        $order = $depts->values()->flip();

        return Org::byLevel(Org::staff())
            ->groupBy(fn ($u) => $depts->has($u->employee->department_id) ? $depts[$u->employee->department_id] : 'Leadership')
            ->sortBy(fn ($g, $name) => $name === 'Leadership' ? -1 : ($order[$name] ?? 99));
    }

    /** PIC sign-in state (mock pinState). */
    public static function state(User $u): array
    {
        return match (true) {
            $u->locked_at !== null => ['c-amber', 'lock', 'Locked · 3 wrong passwords'],
            ! $u->is_active => ['c-gray', 'circle-slash', 'Switched off'],
            (bool) $u->must_change_password && $u->password_changed_at?->lt(now()->subDays(User::PIN_DAYS)) => ['c-red', 'clock', 'PIN expired · reset it'],
            (bool) $u->must_change_password => ['c-sky', 'key-round', 'Waiting for first sign-in'],
            default => ['c-green', 'check', 'Active'],
        };
    }

    /* ===================== client ===================== */

    /** "Add client" in the page head. */
    #[On('client-new')]
    public function newClient(): void
    {
        $this->openClient(null);
    }

    public function openClient(?int $id = null): void
    {
        $c = $id ? Client::find($id) : null;
        if (! $this->canManage || ($id && ! $c)) {
            return;
        }
        $this->open('client', ['name' => $c?->name ?? '', 'am' => (string) ($c?->account_manager_id ?? ''), 'status' => $c?->status ?? 'Active', 'note' => (string) ($c?->note ?? '')], cid: $c?->id);
    }

    public function saveClient(): void
    {
        $c = $this->cid ? Client::with('accountManager')->find($this->cid) : null;
        if (! $this->canManage || ($this->cid && ! $c)) {
            $this->closeModal();

            return;
        }
        $v = ['name' => $this->clean($this->f['name'] ?? ''), 'am' => (string) ($this->f['am'] ?? ''), 'status' => $c ? (string) ($this->f['status'] ?? '') : 'Active', 'note' => trim((string) ($this->f['note'] ?? ''))];
        $am = $v['am'] !== '' ? Org::staff()->firstWhere('id', (int) $v['am']) : null;
        $this->err = match (true) {
            $v['name'] === '' => 'Fill in "Company name".',
            mb_strlen($v['name']) > 150 => 'Use at most 150 characters for the company name.',
            Client::whereRaw('LOWER(name) = ?', [mb_strtolower($v['name'])])->when($c, fn ($q) => $q->whereKeyNot($c->id))->exists() => 'A client with this name already exists.',
            $v['am'] !== '' && ! $am => 'Pick the account manager from the list.',
            ! in_array($v['status'], ['Active', 'Inactive'], true) => 'Pick a status.',
            mb_strlen($v['note']) > 2000 => 'Use at most 2000 characters for the note.',
            default => null,
        };
        if ($this->err) {
            return;
        }

        if (! $c) {
            $c = Client::create(['code' => Client::nextCode(), 'name' => $v['name'], 'account_manager_id' => $am?->id, 'note' => $v['note'] ?: null, 'status' => 'Active']);
            AuditLog::record('Client added', $c->name, 'Account manager: '.($am?->name ?? 'Not set'));
            $this->done('Client added · next, add their brands and PICs', 'building-2');

            return;
        }

        $old = ['name' => $c->name, 'account manager' => $c->accountManager?->name ?? '', 'status' => $c->status, 'note' => (string) $c->note];
        $new = ['name' => $v['name'], 'account manager' => $am?->name ?? '', 'status' => $v['status'], 'note' => $v['note']];
        $changed = array_keys(array_filter($old, fn ($x, $k) => $x !== $new[$k], ARRAY_FILTER_USE_BOTH));
        if (! $changed) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $was = $c->name;
        $c->update(['name' => $v['name'], 'account_manager_id' => $am?->id, 'status' => $v['status'], 'note' => $v['note'] ?: null]);
        if ($old['status'] === 'Active' && $v['status'] === 'Inactive') {
            $c->contacts->each(fn ($p) => $p->user && $this->signOutEverywhere($p->user));   // their PICs cannot sign in any more
        }
        AuditLog::record('Client edited', $was, collect($changed)->map(fn ($k) => "{$k}: ".($old[$k] ?: '–').' → '.($new[$k] ?: '–'))->implode(' · '));
        $this->done('Client saved');
    }

    public function openDeleteClient(int $id): void
    {
        if ($this->canDelete && Client::find($id)?->status === 'Inactive') {
            $this->open('del-client', ['confirm' => '', 'reason' => ''], cid: $id);
        }
    }

    public function deleteClient(): void
    {
        $c = $this->cid ? Client::with('brands', 'contacts.user')->find($this->cid) : null;
        if (! $c) {
            $this->closeModal();

            return;
        }
        $reason = trim((string) ($this->f['reason'] ?? ''));
        $this->err = match (true) {
            ! $this->canDelete => 'Only the CEO, the GM or a Team lead can delete a client.',
            $c->status !== 'Inactive' => 'Switch the client to Inactive first.',
            ($used = $c->brands->filter(fn ($b) => self::brandUsed($b)))->isNotEmpty() => $used->map->label()->implode(', ').' '.($used->count() === 1 ? 'is' : 'are').' still used in a campaign. Remove '.($used->count() === 1 ? 'it' : 'them').' from the campaign first.',
            trim((string) ($this->f['confirm'] ?? '')) !== $c->name => 'The name does not match. Type it exactly as shown.',
            $reason === '' => 'Fill in "Reason".',
            mb_strlen($reason) > 500 => 'Use at most 500 characters for the reason.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        // brands and their domains go with the client; the PICs' sign-in accounts are deleted (they can no longer sign in)
        $nB = $c->brands->count();
        $nP = $c->contacts->count();
        DB::transaction(function () use ($c) {
            User::whereIn('id', $c->contacts->pluck('user_id'))->delete();
            $c->delete();
        });
        AuditLog::record('Client deleted', $c->name, "{$nB} brands, {$nP} PICs · {$reason}");
        $this->sel = [];
        $this->done('Client deleted', 'trash-2');
    }

    /* ===================== brands + domains ===================== */

    public function openBrand(int $clientId, ?int $brandId = null): void
    {
        $b = $brandId ? Brand::find($brandId) : null;
        if (! $this->canManage || ! Client::find($clientId) || ($brandId && ! $b)) {
            return;
        }
        $this->open('brand', ['brand' => $b?->name ?? '', 'region' => $b?->region ?? 'VN', 'site' => '', 'client' => (string) ($b?->client_id ?? $clientId)], cid: $clientId, bid: $b?->id);
    }

    public function saveBrand(): void
    {
        $b = $this->bid ? Brand::with('client')->find($this->bid) : null;
        $client = Client::find((int) ($this->f['client'] ?? 0));
        if (! $this->canManage || ($this->bid && ! $b)) {
            $this->closeModal();

            return;
        }
        $name = $this->clean($this->f['brand'] ?? '');
        $region = (string) ($this->f['region'] ?? '');
        $site = $b ? '' : $this->domain($this->f['site'] ?? '');
        $taken = Brand::with('client')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->where('region', $region)->when($b, fn ($q) => $q->whereKeyNot($b->id))->first();
        $siteOwner = $site !== '' ? BrandDomain::with('brand')->where('domain', $site)->first() : null;
        $this->err = match (true) {
            $name === '' => 'Fill in "Brand".',
            mb_strlen($name) > 60 => 'Use at most 60 characters for the brand.',
            ! in_array($region, Brand::REGIONS, true) => 'Pick a region.',
            ! $client => 'Pick the client.',
            (bool) $taken => "{$name} ({$region}) already belongs to {$taken->client->name}.",
            $site !== '' && ! $this->validDomain($site) => "\"{$site}\" isn't a valid domain.",
            (bool) $siteOwner => "{$site} already belongs to {$siteOwner?->brand?->label()}.",
            default => null,
        };
        if ($this->err) {
            return;
        }

        if (! $b) {
            DB::transaction(function () use ($client, $name, $region, $site) {
                $b = Brand::create(['client_id' => $client->id, 'name' => $name, 'region' => $region, 'site' => $site ?: null]);
                if ($site !== '') {
                    $b->domains()->create(['domain' => $site, 'type' => 'Live', 'is_primary' => true]);
                }
            });
            AuditLog::record('Brand added', "{$name} ({$region})", $client->name);
            $this->done('Brand added', 'store');

            return;
        }

        $ch = array_filter([
            $name !== $b->name ? "name: {$b->name} → {$name}" : null,
            $region !== $b->region ? "region: {$b->region} → {$region}" : null,
            $client->id !== $b->client_id ? "client: {$b->client->name} → {$client->name}" : null,
        ]);
        if (! $ch) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $was = $b->label();
        $b->update(['name' => $name, 'region' => $region, 'client_id' => $client->id]);
        AuditLog::record('Brand edited', $was, implode(' · ', $ch));
        $this->done('Brand saved', 'store');
    }

    public function openDomains(int $brandId): void
    {
        $b = Brand::with('domains')->find($brandId);
        if (! $this->canManage || ! $b) {
            return;
        }
        $this->open('domains', [], cid: $b->client_id, bid: $b->id);
        $this->rows = $b->domains->map(fn (BrandDomain $d) => ['d' => $d->domain, 'type' => $d->type, 'expires' => $d->expires_on?->toDateString() ?? '',
            'ssl' => $d->ssl_expires_on?->toDateString() ?? '', 'registrar' => (string) $d->registrar])->all();
        $i = $b->domains->search(fn ($d) => $d->is_primary);
        $this->primary = $i === false ? -1 : (int) $i;
    }

    public function addDomain(): void
    {
        $this->rows[] = ['d' => '', 'type' => collect($this->rows)->contains('type', 'Live') ? 'Other' : 'Live', 'expires' => '', 'ssl' => '', 'registrar' => ''];
        if (count($this->rows) === 1) {
            $this->primary = 0;
        }
    }

    public function removeDomain(int $i): void
    {
        unset($this->rows[$i]);
        $this->rows = array_values($this->rows);
        $this->primary = $this->primary === $i ? -1 : ($this->primary > $i ? $this->primary - 1 : $this->primary);
    }

    public function saveDomains(): void
    {
        $b = $this->bid ? Brand::with('domains')->find($this->bid) : null;
        if (! $this->canManage || ! $b) {
            $this->closeModal();

            return;
        }
        $this->err = null;
        $rows = [];
        foreach (array_values($this->rows) as $i => $r) {
            $d = $this->domain($r['d'] ?? '');
            if ($d === '') {
                continue;
            }
            $row = ['domain' => $d, 'type' => in_array($r['type'] ?? '', BrandDomain::TYPES, true) ? $r['type'] : 'Other', 'is_primary' => $i === $this->primary,
                'expires_on' => $this->date($r['expires'] ?? ''), 'ssl_expires_on' => $this->date($r['ssl'] ?? ''), 'registrar' => trim((string) ($r['registrar'] ?? '')) ?: null];
            $other = BrandDomain::with('brand')->where('domain', $d)->where('brand_id', '!=', $b->id)->first();
            $this->err = match (true) {
                ! $this->validDomain($d) => "\"{$d}\" isn't a valid domain.",
                (bool) $other => "{$d} already belongs to {$other?->brand?->label()}.",
                $row['expires_on'] === false || $row['ssl_expires_on'] === false => "Check the dates for {$d}.",
                mb_strlen((string) $row['registrar']) > 100 => 'Use at most 100 characters for the registrar.',
                default => null,
            };
            if ($this->err) {
                return;
            }
            $rows[] = $row;
        }
        if (count(array_unique(array_column($rows, 'domain'))) !== count($rows)) {
            $this->err = 'The same domain is listed twice.';

            return;
        }
        // one primary, and only a Live domain can be it; with Live domains and none picked, the first Live one is
        foreach ($rows as &$r) {
            $r['is_primary'] = $r['is_primary'] && $r['type'] === 'Live';
        }
        unset($r);
        $live = array_keys(array_filter($rows, fn ($r) => $r['type'] === 'Live'));
        if ($live && ! array_filter($rows, fn ($r) => $r['is_primary'])) {
            $rows[$live[0]]['is_primary'] = true;
        }

        $before = $b->domains->pluck('domain')->implode(', ');
        DB::transaction(function () use ($b, $rows) {
            $b->domains()->delete();
            foreach ($rows as $r) {
                $b->domains()->create($r);
            }
            $b->update(['site' => collect($rows)->firstWhere('is_primary', true)['domain'] ?? null]);
        });
        AuditLog::record('Domains updated', $b->label(), ($before ?: '–').' → '.(implode(', ', array_column($rows, 'domain')) ?: '–'));
        $this->done('Domains saved', 'globe');
    }

    /** "Edit brand" from the domains popup (mock editBrandPopup). */
    public function editBrandFromDomains(): void
    {
        if ($this->bid && ($b = Brand::find($this->bid))) {
            $this->openBrand($b->client_id, $b->id);
        }
    }

    /** The brand is in a campaign (its brand list or a brand task), so it cannot be removed (mock brandUsed). */
    public static function brandUsed(Brand $b): bool
    {
        return CampaignBrand::where('brand_id', $b->id)->exists() || Rollout::where('brand_id', $b->id)->exists();
    }

    public function openRemoveBrand(): void
    {
        $b = $this->bid ? Brand::find($this->bid) : null;
        if (! $this->canDelete || ! $b) {
            return;
        }
        $this->modal = self::brandUsed($b) ? 'brand-used' : 'rm-brand';
        $this->err = null;
    }

    public function removeBrand(): void
    {
        $b = $this->bid ? Brand::with('client', 'domains')->find($this->bid) : null;
        if (! $this->canDelete || ! $b || self::brandUsed($b)) {
            $this->closeModal();

            return;
        }
        $b->delete();
        AuditLog::record('Brand removed', $b->label(), $b->client->name);
        $this->done('Brand removed', 'trash-2');
    }

    /* ===================== PICs ===================== */

    public function openPic(int $clientId, ?int $userId = null): void
    {
        $x = $userId ? $this->pics->get($userId) : null;
        if (! $this->canManage || ! Client::find($clientId) || ($userId && ! $x)) {
            return;
        }
        $this->open('pic', ['name' => $x['u']->name ?? '', 'title' => (string) ($x['p']->title ?? ''), 'username' => '', 'email' => (string) ($x['u']->email ?? '')], cid: $clientId, pid: $x['u']->id ?? null);
    }

    public function savePic(): void
    {
        $c = $this->cid ? Client::find($this->cid) : null;
        $x = $this->pid ? $this->pics->get($this->pid) : null;
        if (! $this->canManage || ! $c || ($this->pid && ! $x)) {
            $this->closeModal();

            return;
        }
        $name = $this->clean($this->f['name'] ?? '');
        $title = $this->clean($this->f['title'] ?? '');
        $this->err = match (true) {
            $name === '' => 'Fill in "Name".',
            mb_strlen($name) > 80 || mb_strlen($title) > 80 => 'Use at most 80 characters for the name and the job title.',
            default => null,
        };
        if ($this->err) {
            return;
        }

        if (! $x) {
            $username = mb_strtolower(trim((string) ($this->f['username'] ?? '')));
            $this->err = match (true) {
                ! preg_match('/^[a-z0-9][a-z0-9.\-]{2,30}$/', $username) => 'Use 3 to 31 lowercase letters, numbers, dots or dashes for the username.',
                User::whereRaw('LOWER(username) = ?', [$username])->exists() => 'That username is already taken.',
                default => null,
            };
            if ($this->err) {
                return;
            }
            $pw = People::tempPin();   // 6 digits, valid 7 days (user 2026-11-25)
            $role = Role::where('key', 'client')->where('account_type', 'client')->firstOrFail();
            DB::transaction(function () use ($c, $name, $title, $username, $pw, $role) {
                $u = (new User(['name' => $name, 'username' => $username, 'email' => null, 'password' => $pw]))
                    ->forceFill(['account_type' => 'client', 'role_id' => $role->id, 'is_active' => true, 'must_change_password' => true, 'password_changed_at' => now()]);
                $u->save();
                ClientContact::create(['client_id' => $c->id, 'user_id' => $u->id, 'title' => $title ?: null]);
            });
            AuditLog::record('PIC added', "{$name} · {$c->name}", "username {$username}");
            $this->done("PIC added · username {$username}", 'user-plus');
            $this->temps = [[$name, $username, $pw, $c->name]];   // shown once
            $this->modal = 'temps';

            return;
        }

        $u = $x['u'];
        $email = mb_strtolower(trim((string) ($this->f['email'] ?? '')));
        $this->err = match (true) {
            $email !== '' && ! \App\Support\People::isEmail($email) => 'Enter a valid email, or leave it empty.',
            $email !== '' && User::where('email', $email)->whereKeyNot($u->id)->exists() => 'This email is already used by someone else.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        $old = ['name' => $u->name, 'title' => (string) $x['p']->title, 'email' => (string) $u->email];
        $new = ['name' => $name, 'title' => $title, 'email' => $email];
        $changed = array_keys(array_filter($old, fn ($v, $k) => $v !== $new[$k], ARRAY_FILTER_USE_BOTH));
        if (! $changed) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $u->forceFill(['name' => $name, 'email' => $email ?: null])->save();
        $x['p']->update(['title' => $title ?: null]);
        if (in_array('email', $changed, true)) {
            SecurityLog::record($u, 'email_changed', 'Email changed in Clients by '.$this->me->name, $this->me);
        }
        AuditLog::record('PIC edited', "{$old['name']} · {$c->name}", collect($changed)->map(fn ($k) => "{$k}: ".($old[$k] ?: '–').' → '.($new[$k] ?: '–'))->implode(' · '));
        $this->done('PIC saved');
    }

    public function openRemovePic(int $userId): void
    {
        $x = $this->pics->get($userId);
        if (! $x) {
            return;
        }
        if (! $this->canDelete || $x['u']->is_active) {
            $this->dispatch('toast', message: 'Switch the PIC off first. Only the CEO, the GM or a Team lead can remove one.', icon: 'circle-alert');

            return;
        }
        $this->open('rm-pic', [], cid: $x['c']->id, pid: $userId);
    }

    public function removePic(): void
    {
        $x = $this->pid ? $this->pics->get($this->pid) : null;
        if (! $x || ! $this->canDelete || $x['u']->is_active) {
            $this->closeModal();

            return;
        }
        $x['u']->delete();   // the sign-in account goes; the Audit log keeps the record
        AuditLog::record('PIC removed', "{$x['u']->name} · {$x['c']->name}", "username {$x['u']->username}");
        $this->sel = array_values(array_diff($this->sel, [(string) $x['u']->id]));
        $this->done('PIC removed', 'user-x');
    }

    /** Reset password: confirm first (mock resetPin). */
    public function openReset(int $userId): void
    {
        if ($this->canManage && ($x = $this->pics->get($userId))) {
            $this->open('reset', [], cid: $x['c']->id, pid: $userId);
        }
    }

    public function resetPassword(): void
    {
        $x = $this->pid ? $this->pics->get($this->pid) : null;
        if (! $this->canManage || ! $x) {
            $this->closeModal();

            return;
        }
        $temp = $this->newPassword($x, false);
        $this->done('Password reset · they choose a new one at the next sign-in', 'key-round');
        $this->temps = [$temp];   // shown once
        $this->modal = 'temps';
    }

    public function unlock(int $userId): void
    {
        $x = $this->pics->get($userId);
        if (! $this->canManage || ! $x || ! $x['u']->locked_at) {
            return;
        }
        $this->switchOn($x, 'Unlocked', false);
        $this->done("{$x['u']->name} can sign in again", 'lock-open');
    }

    /* ===================== select + bulk (mock picBulk) ===================== */

    /** "Select all PICs" (every PIC in the list) or one client's PICs. */
    public function selectMany(bool $on, ?int $clientId = null): void
    {
        $ids = ($clientId ? $this->list->where('id', $clientId) : $this->list)->flatMap(fn ($c) => $c->contacts->pluck('user_id'))->map(fn ($i) => (string) $i)->all();
        $this->sel = $on ? array_values(array_unique([...$this->sel, ...$ids])) : array_values(array_diff($this->sel, $ids));
    }

    public function clearSelection(): void
    {
        $this->sel = [];
    }

    public function bulk(string $kind): void
    {
        if (! $this->canManage || ! in_array($kind, ['reset', 'unlock', 'off', 'on'], true) || $this->selected->isEmpty()) {
            return;
        }
        if (in_array($kind, ['reset', 'off'], true)) {
            $this->open('bulk-'.$kind, []);

            return;
        }
        $this->runBulk($kind);
    }

    public function runBulk(string $kind): void
    {
        $list = $this->selected;
        if (! $this->canManage || ! in_array($kind, ['reset', 'unlock', 'off', 'on'], true) || $list->isEmpty()) {
            $this->closeModal();

            return;
        }
        $temps = [];
        foreach ($list as $x) {
            match ($kind) {
                'reset' => $temps[] = $this->newPassword($x, true),
                'unlock' => $this->switchOn($x, 'Unlocked', true),
                'on' => $this->switchOn($x, 'Sign-in switched on', true),
                'off' => $this->switchOff($x),
            };
        }
        $n = $list->count();
        $this->sel = [];
        $this->done(match ($kind) {
            'reset' => "{$n} ".($n > 1 ? 'passwords' : 'password').' reset',
            'unlock' => "{$n} unlocked",
            'off' => "{$n} switched off",
            'on' => "{$n} switched on",
        }, $kind === 'off' ? 'circle-slash' : 'check');
        if ($temps) {
            $this->temps = $temps;
            $this->modal = 'temps';
        }
    }

    /* ===================== account helpers ===================== */

    /** A new temporary password: the old one stops working, every device is signed out, a lock is cleared. */
    private function newPassword(array $x, bool $bulk): array
    {
        $u = $x['u'];
        $pw = People::tempPin();
        $u->forceFill(['password' => $pw, 'must_change_password' => true, 'password_changed_at' => now(), 'failed_login_count' => 0]
            + ($u->locked_at ? ['locked_at' => null, 'is_active' => true] : []))->save();
        $this->signOutEverywhere($u);
        AuditLog::record('Password reset', "{$u->name} · {$x['c']->name}", 'Temporary password; must choose a new one at the next sign-in'.($bulk ? ' (bulk)' : ''));
        SecurityLog::record($u, 'password_reset_by_admin', 'Reset in Clients by '.$this->me->name, $this->me);

        return [$u->name, $u->username, $pw, $x['c']->name];
    }

    /**
     * Unlocked = the lock after 3 wrong passwords is cleared (a switched-off account stays off);
     * Sign-in switched on = can sign in again (also clears a lock).
     */
    private function switchOn(array $x, string $word, bool $bulk): void
    {
        $u = $x['u'];
        $on = $word !== 'Unlocked' || $u->locked_at !== null;
        DB::table('users')->where('id', $u->id)->update(['failed_login_count' => 0] + ($on ? ['is_active' => true, 'locked_at' => null] : []));
        AuditLog::record($word, "{$u->name} · {$x['c']->name}", $bulk ? '(bulk)' : null);
        if ($on) {
            SecurityLog::record($u, 'account_switched_on', $word.' in Clients by '.$this->me->name, $this->me);
        }
    }

    private function switchOff(array $x): void
    {
        $u = $x['u'];
        DB::table('users')->where('id', $u->id)->update(['is_active' => false]);
        $this->signOutEverywhere($u);
        AuditLog::record('Sign-in switched off', "{$u->name} · {$x['c']->name}", '(bulk)');
        SecurityLog::record($u, 'account_switched_off', 'Switched off in Clients by '.$this->me->name, $this->me);
    }

    private function signOutEverywhere(User $u): void
    {
        RememberToken::where('user_id', $u->id)->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->delete();
        }
    }

    /* ===================== small helpers ===================== */

    private function open(string $modal, array $f, ?int $cid = null, ?int $bid = null, ?int $pid = null): void
    {
        $this->reset('rows', 'primary', 'err', 'temps');
        $this->modal = $modal;
        $this->f = $f;
        $this->cid = $cid;
        $this->bid = $bid;
        $this->pid = $pid;
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'cid', 'bid', 'pid', 'f', 'rows', 'primary', 'err', 'temps');
    }

    private function done(string $message, string $icon = 'check'): void
    {
        $this->closeModal();
        unset($this->clients, $this->list, $this->pics, $this->selected);
        $this->dispatch('toast', message: $message, icon: $icon);
    }

    private function clean(mixed $s): string
    {
        return preg_replace('/\s+/', ' ', trim((string) $s));
    }

    /** "https://Brand.com/path" → "brand.com" (mock). */
    private function domain(mixed $s): string
    {
        return preg_replace(['#^https?://#', '#/.*$#'], '', mb_strtolower(trim((string) $s)));
    }

    private function validDomain(string $d): bool
    {
        return mb_strlen($d) <= 253 && (bool) preg_match('/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/', $d);
    }

    /** '' → null, a real Y-m-d → it, anything else → false. */
    private function date(mixed $s): string|null|false
    {
        $s = trim((string) $s);
        if ($s === '') {
            return null;
        }

        return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $s : false;
    }

    public function render()
    {
        $actions = $this->canManage ? '<button type="button" class="btn" onclick="Livewire.dispatch(\'client-new\')">'.Icon::svg('plus').'Add client</button>' : '';

        return view('livewire.clients')
            ->layout('layouts.pms', ['crumb' => 'Work', 'current' => 'clients', 'actions' => new HtmlString($actions)])
            ->title('Clients');
    }
}
