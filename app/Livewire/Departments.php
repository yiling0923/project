<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Project;
use App\Models\User;
use App\Support\Icon;
use App\Support\Org;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Organization › Departments (Meridian mockup pgDepartments / editDept / delDept, user 2026-11-24).
 * Table: Department · Type · Head of department · Groups (team leads) · Headcount · Actions.
 * Only the real departments (as on the Org chart); System Admin changes them, CEO / GM look.
 */
class Departments extends Component
{
    public ?string $modal = null;   // edit | del

    #[Locked]
    public ?int $did = null;

    public array $f = [];

    /** Column sort (People mockup): '' = the saved order; click once = A–Z, again = Z–A, a third time = back to the saved order. */
    public string $sort = '';

    public int $dir = 1;

    public ?string $err = null;

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role');
    }

    /** Access Roles › "Edit departments and designations". */
    #[Computed]
    public function canEdit(): bool
    {
        return $this->me->actionLevel('org') === 1;
    }

    /** Real departments in the Org chart order, with head and groups. */
    #[Computed]
    public function departments(): Collection
    {
        $order = Org::departments()->keys()->flip();

        return Department::with(['head', 'teams.members.user'])->whereNotIn('name', config('pms.not_org_departments'))->get()
            ->sortBy(fn ($d) => [$order[$d->id] ?? 999, $d->name])->values();   // the saved order (drag and drop, 2026-12-01)
    }

    /** The rows as shown: the saved order, or the column picked in the header. */
    #[Computed]
    public function shown(): Collection
    {
        if ($this->sort === '') {
            return $this->departments;
        }
        $key = match ($this->sort) {
            'name' => fn ($d) => mb_strtolower($d->name),
            'head' => fn ($d) => mb_strtolower($d->head?->name ?? '~'),   // no head last
            'team' => fn ($d) => mb_strtolower($d->teams->sortBy('name')->first()?->name ?? '~'),
            default => fn ($d) => (int) ($this->headcount[$d->id] ?? 0),
        };

        return $this->departments->sortBy($key, SORT_REGULAR, $this->dir === -1)->values();
    }

    public function sortBy(string $key): void
    {
        if (! in_array($key, ['name', 'head', 'team', 'headcount'], true)) {
            return;
        }
        if ($this->sort !== $key) {
            [$this->sort, $this->dir] = [$key, 1];
        } elseif ($this->dir === 1) {
            $this->dir = -1;
        } else {
            [$this->sort, $this->dir] = ['', 1];
        }
    }

    /** Headcount per department id (the people on the Employees list). */
    #[Computed]
    public function headcount(): Collection
    {
        return Org::staff()->countBy(fn ($u) => $u->employee->department_id);
    }

    #[Computed]
    public function target(): ?Department
    {
        return $this->did ? $this->departments->firstWhere('id', $this->did) : null;
    }

    /** Head of department: someone who works in that department. */
    public function headOptions(?int $deptId): Collection
    {
        return $deptId ? Org::byLevel(Org::staff()->where('employee.department_id', $deptId)) : collect();
    }

    /* ===================== add / edit ===================== */

    #[On('dept-new')]
    public function openNew(): void
    {
        $this->openEdit(null);
    }

    public function openEdit(?int $id): void
    {
        if (! $this->canEdit) {
            return;
        }
        $d = $id ? $this->departments->firstWhere('id', $id) : null;
        if ($id && ! $d) {
            return;
        }
        $this->did = $d?->id;
        $this->f = ['name' => $d?->name ?? '', 'color' => $d?->color ?: Org::color($d?->name), 'head' => (string) ($d?->head_id ?? '')];
        $this->err = null;
        $this->modal = 'edit';
    }

    public function save(): void
    {
        if (! $this->canEdit) {
            $this->closeModal();

            return;
        }
        $d = $this->target;
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $kind = $d?->kind ?? 'Delivery';   // the Type is not edited on this page any more (People mockup, 2026-12-15)
        $color = mb_strtolower(trim((string) ($this->f['color'] ?? '')));
        $head = (string) ($this->f['head'] ?? '');
        $this->err = match (true) {
            $name === '' => 'Fill in "Name".',
            mb_strlen($name) > 80 => 'Use at most 80 characters for the name.',
            in_array(mb_strtolower($name), array_map('mb_strtolower', config('pms.not_org_departments')), true) => 'That name is kept for the system. Choose another.',
            Department::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->when($d, fn ($q) => $q->whereKeyNot($d->id))->exists() => 'There is already a department with this name.',
            ! preg_match('/^#[0-9a-f]{6}$/', $color) => 'Pick a colour.',
            $head !== '' && ! $this->headOptions($d?->id)->contains('id', (int) $head) => 'Pick the head from the people in this department.',
            default => null,
        };
        if ($this->err) {
            return;
        }

        $data = ['name' => $name, 'kind' => $kind, 'color' => $color, 'head_id' => $head !== '' ? (int) $head : null];
        if (! $d) {
            Department::create($data + ['position' => (int) Department::max('position') + 1]);   // added at the end; drag to move it
            AuditLog::record('Department added', $name, "{$kind} · {$color}");
            $this->done('Department added');

            return;
        }
        $old = $d->only(['name', 'kind', 'color', 'head_id']);
        DB::transaction(function () use ($d, $data, $old, $name) {
            $d->update($data);
            if ($old['name'] !== $name) {   // projects keep department names in a list: move them to the new name
                Project::whereJsonContains('departments', $old['name'])->get()->each(function (Project $p) use ($old, $name) {
                    $p->update(['departments' => array_values(array_map(fn ($x) => $x === $old['name'] ? $name : $x, $p->departments ?? []))]);
                });
            }
        });
        $who = fn ($id) => $id ? (User::find($id)?->name ?? '—') : '—';
        $ch = collect([
            $old['name'] !== $name ? "name {$old['name']} → {$name}" : null,
            $old['kind'] !== $data['kind'] ? "type {$old['kind']} → {$data['kind']}" : null,
            mb_strtolower((string) $old['color']) !== $data['color'] ? "colour {$old['color']} → {$data['color']}" : null,   // old ones are in capitals
            $old['head_id'] !== $data['head_id'] ? 'head '.$who($old['head_id']).' → '.$who($data['head_id']) : null,
        ])->filter();
        if ($ch->isEmpty()) {
            $this->closeModal();
            $this->dispatch('toast', message: 'Nothing was changed', icon: 'info');

            return;
        }
        AuditLog::record('Department updated', $name, $ch->implode(' · '));
        $this->done('Department saved');
    }

    /* ===================== delete ===================== */

    public function askDelete(int $id): void
    {
        if ($this->canEdit && $this->departments->contains('id', $id)) {
            $this->did = $id;
            $this->err = null;
            $this->modal = 'del';
        }
    }

    /** Only an empty department goes: no people and no groups (mock delDept; groups cannot lose their department). */
    public function blocker(Department $d): ?string
    {
        $n = DB::table('employees')->where('department_id', $d->id)->count();   // anyone, also partners or switched-off people
        $g = $d->teams->count();

        return match (true) {
            $n > 0 => "{$d->name} still has {$n} ".($n === 1 ? 'person' : 'people').'. Move them to another department first (Employees › Edit).',
            $g > 0 => "{$d->name} still has {$g} ".($g === 1 ? 'group' : 'groups').'. Delete or move them on Teams first.',
            default => null,
        };
    }

    public function delete(): void
    {
        $d = $this->target;
        if (! $this->canEdit || ! $d || $this->blocker($d)) {
            $this->closeModal();

            return;
        }
        $name = $d->name;
        $d->delete();
        AuditLog::record('Department deleted', $name);
        $this->done('Department deleted', 'trash-2');
    }

    /* ===================== helpers ===================== */

    public function closeModal(): void
    {
        $this->reset('modal', 'did', 'f', 'err');
    }

    /**
     * Drag and drop (user 2026-12-01): Livewire wire:sort calls this with the dragged department id and its new place
     * (0 = first). The order is used everywhere departments are listed (Employees, Teams, Organization Chart, pickers).
     */
    public function sortTo(int $id, int $position): void
    {
        $list = $this->departments->values();
        $from = $list->search(fn ($d) => $d->id === $id);
        if (! $this->canEdit || $from === false) {
            return;
        }
        $to = max(0, min($list->count() - 1, $position));
        if ($to === $from) {
            return;
        }
        $moved = $list->pull($from);
        $order = $list->values()->all();
        array_splice($order, $to, 0, [$moved]);
        DB::transaction(function () use ($order) {
            foreach ($order as $i => $d) {
                (int) $d->position === $i + 1 || Department::whereKey($d->id)->update(['position' => $i + 1]);
            }
        });
        $above = $order[$to - 1] ?? null;
        $below = $order[$to + 1] ?? null;
        AuditLog::record('Department moved', $moved->name, match (true) {
            ! $above => 'To the top, above '.$below?->name,
            ! $below => 'To the bottom, below '.$above->name,
            default => "Between {$above->name} and {$below->name}",
        });
        $this->done('Order saved');
    }

    /** Keyboard: one place up (-1) or down (+1). */
    public function move(int $id, int $dir): void
    {
        $i = $this->departments->values()->search(fn ($d) => $d->id === $id);
        if ($i !== false) {
            $this->sortTo($id, $i + ($dir < 0 ? -1 : 1));
        }
    }

    private function done(string $message, string $icon = 'check'): void
    {
        $this->closeModal();
        unset($this->departments, $this->shown, $this->headcount);
        \Illuminate\Support\Once::flush();   // colours and department lists are cached per request: show the change now
        $this->dispatch('toast', message: $message, icon: $icon);
    }

    public function render()
    {
        $actions = $this->canEdit ? '<button type="button" class="btn" onclick="Livewire.dispatch(\'dept-new\')">'.Icon::svg('plus').'Add department</button>' : '';

        return view('livewire.departments')
            ->layout('layouts.pms', ['crumb' => 'Organization', 'current' => 'departments', 'actions' => new HtmlString($actions)])
            ->title('Departments');
    }
}
