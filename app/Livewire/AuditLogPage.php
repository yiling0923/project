<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\LoginHistory;
use App\Models\User;
use App\Support\AuditStory;
use App\Support\Csv;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * System › Audit log (mock js/system.js PAGES.audit / drawAudit / viewAudit / auditCsv), 2026-11-22.
 * Shows audit_logs (changes) together with login_histories (Sign-in / Sign-out, like the mock's sign-in entries).
 * Read only: entries can never be edited or deleted. Filters: search, Success / Failed, item type, person.
 * The item type comes from the action text with the mock's rules (AU_TYPES); first match wins.
 */
class AuditLogPage extends Component
{
    public const SIZES = [10, 25, 50, 100];

    /** Mock AU_TYPES, in order. */
    public const TYPES = [
        'Sign-in' => '/^(Sign-in|Sign-out|Client PIN)$/',
        'Client' => '/Client|Brand|Domains|PIC|PIN|Unlocked|Sign-in switched/',
        'Employee' => '/Employee|Account switched/',
        'Group' => '/Group|Team lead|Removed from group/',
        'Work' => '/Project|Campaign|Stage|Deleted|Archiv|Restor|Milestone|Task|Brand task|Feature|hold/i',
        'System' => '/Page access|Action permission|Settings|numbering|Demo data|Data imported|Sample imported/',
        'Export' => '/Export/',
    ];

    public string $q = '';

    public string $fRes = '';

    public string $fType = '';

    public string $fWho = '';

    public string $sort = 'def';

    public int $dir = 1;

    public int $page = 1;

    public int $size = 25;

    /** Open detail drawer: entry key like "a12" (audit log) or "l7" (sign-in) */
    #[Locked]
    public ?string $open = null;

    public static function type(string $action): string
    {
        foreach (self::TYPES as $type => $re) {
            if (preg_match($re, $action)) {
                return $type;
            }
        }

        return 'Other';
    }

    /** Every entry, newest first: [key, action, detail, result, item, type, who, pos, at (Carbon), user_id] */
    #[Computed]
    public function entries(): Collection
    {
        $people = User::with('employee.department', 'clientContact.client')->get()->keyBy('id');
        $person = fn ($id) => $id ? $people->get($id) : null;

        $changes = AuditLog::query()->latest('id')->get()->map(function (AuditLog $a) use ($person) {
            $u = $person($a->user_id);

            return ['key' => 'a'.$a->id, 'action' => $a->action, 'detail' => (string) $a->detail, 'result' => $a->result ?: 'Success', 'item' => (string) $a->item,
                'who' => $u?->name ?? 'Visitor', 'pos' => $u ? $u->posLine() : 'Not signed in', 'at' => $a->created_at, 'uid' => $a->user_id];
        });

        $signIns = LoginHistory::query()->latest('id')->get()->map(function (LoginHistory $h) use ($person) {
            $u = $person($h->user_id);
            [$action, $result, $detail] = match ($h->event) {
                'login' => ['Sign-in', 'Success', $h->via_remember ? 'Signed in again with Remember me' : ''],
                'logout' => ['Sign-out', 'Success', ''],
                'two_factor_failed' => ['Sign-in', 'Failed', $h->note ?: 'Wrong authentication or recovery code'],
                default => ['Sign-in', 'Failed', $h->note ?: 'Sign-in failed'],   // login_failed, locked
            };

            return ['key' => 'l'.$h->id, 'action' => $action, 'detail' => (string) $detail, 'result' => $result, 'item' => (string) $h->username,
                'who' => $u?->name ?? 'Visitor', 'pos' => $u ? $u->posLine() : 'Not signed in', 'at' => $h->created_at, 'uid' => $h->user_id];
        });

        return $changes->concat($signIns)->map(fn ($e) => $e + ['type' => self::type($e['action'])])->map(fn ($e) => $e + ['story' => AuditStory::tell($e)])
            ->sortByDesc(fn ($e) => $e['at']?->format('Y-m-d H:i:s').str_pad(substr($e['key'], 1), 10, '0', STR_PAD_LEFT))->values();
    }

    #[Computed]
    public function list(): Collection
    {
        $q = mb_strtolower(trim($this->q));
        $list = $this->entries->filter(fn ($e) => ($q === '' || str_contains(mb_strtolower(implode(' ', [$e['action'], $e['item'], $e['who'], $e['detail'], $e['story']])), $q))
            && ($this->fRes === '' || $e['result'] === $this->fRes)
            && ($this->fType === '' || $e['type'] === $this->fType)
            && ($this->fWho === '' || $e['who'] === $this->fWho));

        $cmp = match ($this->sort) {
            'when' => fn ($a, $b) => $a['at'] <=> $b['at'],
            'action' => fn ($a, $b) => strnatcasecmp($a['action'], $b['action']),
            'who' => fn ($a, $b) => strnatcasecmp($a['who'], $b['who']),
            default => fn ($a, $b) => $b['at'] <=> $a['at'],   // newest first
        };

        return $list->sort(fn ($a, $b) => $cmp($a, $b) * $this->dir)->values();
    }

    #[Computed]
    public function pages(): int
    {
        return max(1, (int) ceil($this->list->count() / $this->size));
    }

    #[Computed]
    public function rows(): Collection
    {
        return $this->list->forPage(min($this->page, $this->pages), $this->size)->values();
    }

    #[Computed]
    public function entry(): ?array
    {
        return $this->open ? $this->entries->firstWhere('key', $this->open) : null;
    }

    /** Mock auOpen: a button to the page the entry is about (pages that exist so far). */
    public function openLink(array $e): ?array
    {
        if ($e['type'] === 'Employee' && auth()->user()->canOpen('employees')) {
            [$name, $no] = array_pad(explode(' · ', $e['item']), 2, '');
            // names can be edited since 2026-11-23: name + employee no., then the name, then only the no. (after a rename)
            $byNo = fn ($q) => $q->where('account_type', 'employee')->whereHas('employee', fn ($e) => $e->where('staff_no', $no));
            $u = ($no !== '' ? $byNo(User::where('name', $name))->first() : null)
                ?? User::where('name', $name)->where('account_type', 'employee')->first()
                ?? ($no !== '' ? $byNo(User::query())->first() : null);
            if ($u) {
                return ['Open employee', route('employees.view', $u)];
            }
        }

        return null;
    }

    /* ===================== list state ===================== */

    public function updated($name): void
    {
        if (in_array($name, ['q', 'fRes', 'fType', 'fWho', 'size'], true)) {
            $this->page = 1;
        }
        if ($name === 'size' && ! in_array($this->size, self::SIZES, true)) {
            $this->size = 25;
        }
    }

    public function sortBy(string $key): void
    {
        if (! in_array($key, ['action', 'who', 'when'], true)) {
            return;
        }
        $this->dir = $this->sort === $key ? -$this->dir : 1;
        $this->sort = $key;
        $this->page = 1;
    }

    /** Phones: the Sort select ("key:direction"), because the headers are hidden there. */
    public function sortPick(string $value): void
    {
        [$key, $dir] = array_pad(explode(':', $value, 2), 2, '1');
        if (! in_array($key, ['def', 'action', 'who', 'when'], true)) {
            return;
        }
        $this->sort = $key;
        $this->dir = $dir === '-1' ? -1 : 1;
        $this->page = 1;
    }

    public function goPage(int $p): void
    {
        $this->page = max(1, min($p, $this->pages));
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'fRes', 'fType', 'fWho', 'page');
    }

    public function view(string $key): void
    {
        $this->open = $key;
        unset($this->entry);
        if (! $this->entry) {
            $this->open = null;
        }
    }

    public function closeModal(): void
    {
        $this->open = null;
    }

    /** Mock auditCsv: the filtered list. The export itself is written to the audit log (the banner says exports are logged). */
    public function exportCsv()
    {
        $list = $this->list;
        AuditLog::record('Export audit log', 'Audit log', $list->count().' entries');
        unset($this->entries, $this->list, $this->rows);
        $this->dispatch('toast', message: 'CSV downloaded', icon: 'check');

        return Csv::download('audit-log', ['When', 'Action', 'Result', 'Item type', 'Item', 'What happened', 'Details', 'Who', 'Position'],
            $list->map(fn ($e) => [$e['at']?->format('d/m/y H:i'), $e['action'], $e['result'], $e['type'], $e['item'], $e['story'], $e['detail'], $e['who'], $e['pos']]));
    }

    public function render()
    {
        return view('livewire.audit-log')
            ->layout('layouts.pms', ['crumb' => 'System', 'current' => 'audit'])
            ->title('Audit log');
    }
}
