<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The Career Ladder card on Organization › Departments (People mockup, owner 2026-12-15, ui-standards #41).
 * One bar per designation, highest on top, each with its own colour. Click a bar to rename it or change its colour;
 * drag a bar to reorder; Add puts a new one at the bottom. The rules a designation carries (lead, PIC, escalation …)
 * are not edited here any more: they keep their values. Only people with Access Roles › "Manage organisation" change it.
 */
class Designations extends Component
{
    public const DEFAULT_COLOR = '#0B5D5E';

    public ?string $modal = null;   // edit | delete

    /** code being edited / deleted; null = adding */
    #[Locked]
    public ?string $code = null;

    public string $name = '';

    public string $color = self::DEFAULT_COLOR;

    public ?string $err = null;

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role');
    }

    #[Computed]
    public function canEdit(): bool
    {
        return $this->me->actionLevel('org') === 1;
    }

    /** [code, level number, name, employees, Designation], highest first: the top one has the biggest L number. */
    #[Computed]
    public function rows(): Collection
    {
        $count = Employee::query()->whereNotNull('level')->selectRaw('level, count(*) n')->groupBy('level')->pluck('n', 'level');
        $ladder = Designation::ladder()->values();
        $top = $ladder->count() - 1;

        return $ladder->map(fn (Designation $d, $i) => [$d->code, $top - $i, $d->name, (int) ($count[$d->code] ?? 0), $d]);
    }

    private function newCode(string $name): string
    {
        $base = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii(collect(preg_split('/\s+/', $name))->map(fn ($w) => Str::substr($w, 0, 3))->implode(''))), 0, 8)) ?: 'D';
        $code = $base;
        for ($i = 2; Designation::where('code', $code)->exists(); $i++) {
            $code = Str::substr($base, 0, 8).$i;
        }

        return $code;
    }

    /** "senior manager" → "Senior Manager": small words stay small, words that already have capitals stay as typed. */
    public static function titleCase(string $name): string
    {
        $small = ['a', 'an', 'and', 'as', 'at', 'by', 'for', 'in', 'of', 'on', 'or', 'the', 'to'];

        return collect(explode(' ', $name))->map(fn ($w, $i) => $w !== mb_strtolower($w) ? $w : ($i > 0 && in_array($w, $small, true) ? $w : Str::ucfirst($w)))->implode(' ');
    }

    /* ===================== add / edit ===================== */

    public function openAdd(): void
    {
        if (! $this->canEdit) {
            return;
        }
        $this->reset('code', 'name', 'err');
        $this->color = self::DEFAULT_COLOR;
        $this->modal = 'edit';
    }

    public function openEdit(string $code): void
    {
        $d = Designation::of($code);
        if (! $this->canEdit || ! $d) {
            return;
        }
        $this->code = $code;
        $this->name = $d->name;
        $this->color = strtoupper($d->barColor());
        $this->err = null;
        $this->modal = 'edit';
    }

    public function save(): void
    {
        $d = $this->code ? Designation::where('code', $this->code)->first() : null;
        if (! $this->canEdit || ($this->code && ! $d)) {
            $this->closeModal();

            return;
        }
        $name = self::titleCase(preg_replace('/\s+/', ' ', trim($this->name)));
        $color = strtoupper(trim($this->color));
        $this->err = match (true) {
            $name === '' => 'Enter a designation name.',
            mb_strlen($name) > 40 => 'The designation name must not exceed 40 characters.',
            Designation::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->when($d, fn ($q) => $q->where('id', '!=', $d->id))->exists() => 'Another designation already has this name.',
            ! preg_match('/^#[0-9A-F]{6}$/', $color) => 'Select a valid colour.',
            default => null,
        };
        $this->name = $name === '' ? $this->name : $name;
        if ($this->err) {
            return;
        }

        if (! $d) {
            $d = Designation::create(['name' => $name, 'color' => $color, 'code' => $this->newCode($name), 'rank' => (int) Designation::max('rank') + 1, 'track' => 'Individual Contributor']);
            AuditLog::record('Designation added', $name, "Colour: {$color}");
            $this->done('Designation added at the bottom of the ladder. Drag it to reorder.');

            return;
        }
        $oldName = $d->name;
        $oldColor = strtoupper($d->barColor());
        if ($oldName === $name && $oldColor === $color) {
            $this->closeModal();
            $this->dispatch('toast', message: 'No changes were made', icon: 'info');

            return;
        }
        $d->update(['name' => $name, 'color' => $color]);
        $ch = collect([$oldName !== $name ? "Name: {$oldName} → {$name}" : null, $oldColor !== $color ? "Colour: {$oldColor} → {$color}" : null])->filter();
        AuditLog::record($oldName !== $name && $oldColor === $color ? 'Designation renamed' : 'Designation updated', $name, $ch->implode('; '));
        $this->done($oldColor === $color ? 'Designation renamed' : 'Designation saved');
    }

    private function done(string $toast): void
    {
        Designation::flush();
        unset($this->rows);
        $this->closeModal();
        $this->dispatch('toast', message: $toast, icon: 'check');
    }

    /* ===================== order / delete ===================== */

    /** Drag and drop (wire:sort): the dragged designation and its new place, 0 = the top of the ladder. */
    public function sortTo(string $code, int $position): void
    {
        $list = Designation::ladder()->values();
        $from = $list->search(fn ($d) => $d->code === $code);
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
            foreach ($order as $rank => $d) {
                $d->rank === $rank + 1 || Designation::whereKey($d->id)->update(['rank' => $rank + 1]);
            }
        });
        $above = $order[$to - 1] ?? null;
        $below = $order[$to + 1] ?? null;
        AuditLog::record('Designation moved', $moved->name, match (true) {
            ! $above => 'To the top, above '.$below?->name,
            ! $below => 'To the bottom, below '.$above->name,
            default => "Between {$above->name} and {$below->name}",
        });
        $this->done('Order saved');
    }

    public function openDelete(string $code): void
    {
        if ($this->canEdit && Designation::of($code)) {
            $this->code = $code;
            $this->err = null;
            $this->modal = 'delete';
        }
    }

    public function delete(): void
    {
        $d = $this->code ? Designation::where('code', $this->code)->first() : null;
        if (! $this->canEdit || ! $d) {
            $this->closeModal();

            return;
        }
        $n = Employee::where('level', $d->code)->count();
        $this->err = match (true) {
            $n > 0 => "{$n} ".($n === 1 ? 'employee holds' : 'employees hold').' this designation. Assign them another designation first (Employees › Edit).',
            Designation::count() <= 1 => 'The last designation cannot be deleted.',
            $d->company_wide && ! Designation::where('company_wide', true)->where('id', '!=', $d->id)->exists() => 'This is the only company-wide designation and cannot be deleted, because team leads report to it.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        $d->delete();
        Designation::orderBy('rank')->get()->each(fn ($x, $i) => $x->rank === $i + 1 || $x->update(['rank' => $i + 1]));
        AuditLog::record('Designation deleted', $d->name, 'Colour: '.strtoupper($d->barColor()));
        $this->done('Designation deleted');
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'code', 'name', 'err');
        $this->color = self::DEFAULT_COLOR;
    }

    public function render()
    {
        return view('livewire.designations');
    }
}
