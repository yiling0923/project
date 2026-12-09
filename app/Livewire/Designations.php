<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Support\Org;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Organization › Designations (Meridian mockup pgDesignations, user 2026-11-24): Level · Designation · Rules · Employees · Actions.
 * Since 2026-12-01 the ladder is in the database (table designations), not in code: designations can be added, edited,
 * moved up / down and deleted (only when nobody has it). Each one carries the rules that used to be fixed in code:
 * can lead a team, can be reported to, company-wide, only top editors give it, can be PIC, escalate after N days, access role.
 * Only people with Access Roles › "Manage organisation" (System Admin by default) change it; others only look.
 */
class Designations extends Component
{
    /** Rule switches on the form: [column, label, help] */
    public const RULES = [
        ['can_lead', 'Can lead a team', 'Can get the team lead crown in Teams.'],
        ['reported_to', 'Can be reported to', 'People in the same department can choose them as "Reports to".'],
        ['company_wide', 'Company-wide', 'Works across departments (like CEO / GM): team leads report to them, PIC for any department, escalations from every department.'],
        ['top_only', 'Only top editors give it', 'A Head of Dept cannot give this designation or edit people who have it; only someone who sees every employee can.'],
        ['can_be_pic', 'Can be PIC', 'Can be chosen as a project PIC.'],
    ];

    public ?string $modal = null;

    /** code being edited / deleted; null = adding */
    #[Locked]
    public ?string $code = null;

    public string $name = '';

    public array $f = [];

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

    /** Access roles a designation can bring (staff roles; never System Admin or Client). */
    #[Computed]
    public function roles(): array
    {
        return Role::where('account_type', 'employee')->where('key', '!=', 'sysadmin')->orderBy('id')->pluck('name', 'key')->all();
    }

    public static function trackOf(string $code): string
    {
        return Designation::of($code)?->track ?? 'Individual Contributor';
    }

    /* ===================== add / edit ===================== */

    private function blank(): array
    {
        return ['track' => 'Individual Contributor', 'can_lead' => false, 'reported_to' => false, 'company_wide' => false, 'top_only' => false,
            'can_be_pic' => false, 'escalate_days' => '', 'access_role' => '', 'project_news' => ''];
    }

    public function openAdd(): void
    {
        if (! $this->canEdit) {
            return;
        }
        $this->reset('code', 'name', 'err');
        $this->f = $this->blank();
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
        $this->f = ['track' => $d->track, 'can_lead' => $d->can_lead, 'reported_to' => $d->reported_to, 'company_wide' => $d->company_wide,
            'top_only' => $d->top_only, 'can_be_pic' => $d->can_be_pic, 'escalate_days' => (string) ($d->escalate_days ?? ''), 'access_role' => (string) ($d->access_role ?? ''), 'project_news' => (string) ($d->project_news ?? '')];
        $this->err = null;
        $this->modal = 'edit';
    }

    /** Older name for openEdit (the page only renamed before 2026-12-01). */
    public function openRename(string $code): void
    {
        $this->openEdit($code);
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

    public function save(): void
    {
        $d = $this->code ? Designation::where('code', $this->code)->first() : null;
        if (! $this->canEdit || ($this->code && ! $d)) {
            $this->closeModal();

            return;
        }
        $f = $this->f + $this->blank();
        $name = preg_replace('/\s+/', ' ', trim($this->name));
        $esc = trim((string) $f['escalate_days']);
        $wideLeft = Designation::where('company_wide', true)->when($d, fn ($q) => $q->where('id', '!=', $d->id))->exists() || ! empty($f['company_wide']);
        $this->err = match (true) {
            $name === '' => 'Fill in "Designation name".',
            mb_strlen($name) > 40 => 'Use at most 40 characters.',
            Designation::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->when($d, fn ($q) => $q->where('id', '!=', $d->id))->exists() => 'Another designation already has this name.',
            ! array_key_exists($f['track'], Designation::TRACKS) => 'Pick a track.',
            $esc !== '' && (! ctype_digit($esc) || (int) $esc < 1 || (int) $esc > 30) => '"Escalate after" must be 1 to 30 working days, or empty.',
            $f['access_role'] !== '' && ! array_key_exists($f['access_role'], $this->roles) => 'Pick an access role from the list.',
            ! array_key_exists((string) $f['project_news'], Designation::NEWS) => 'Pick an option for "Project news".',
            ! $wideLeft => 'At least one designation must stay company-wide: team leads report to it.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        $values = ['name' => $name, 'track' => $f['track'], 'escalate_days' => $esc === '' ? null : (int) $esc, 'access_role' => $f['access_role'] ?: null, 'project_news' => $f['project_news'] ?: null];
        foreach (self::RULES as [$col]) {
            $values[$col] = (bool) $f[$col];
        }

        if (! $d) {
            $d = Designation::create($values + ['code' => $this->newCode($name), 'rank' => (int) Designation::max('rank') + 1]);
            AuditLog::record('Designation added', $name, $this->describe($d));
            $this->done('Designation added at the bottom of the ladder: move it up with the arrows');

            return;
        }
        $old = $d->only(array_keys($values));
        $d->update($values);
        $ch = [];
        foreach ($values as $k => $v) {
            if ((string) ($old[$k] ?? '') !== (string) ($d->{$k} ?? '')) {
                $ch[] = $k === 'name' ? "{$old['name']} → {$name}" : self::label($k).': '.self::show($k, $old[$k]).' → '.self::show($k, $d->{$k});
            }
        }
        if (! $ch) {
            $this->closeModal();
            $this->dispatch('toast', message: 'Nothing was changed', icon: 'info');

            return;
        }
        $onlyName = count($ch) === 1 && $old['name'] !== $name;
        AuditLog::record($onlyName ? 'Designation renamed' : 'Designation updated', $name, implode('; ', $ch));
        $this->done($onlyName ? 'Designation renamed' : 'Designation saved');
    }

    private static function label(string $k): string
    {
        return ['track' => 'Track', 'escalate_days' => 'Escalate after', 'access_role' => 'Access role', 'project_news' => 'Project news'][$k]
            ?? collect(self::RULES)->firstWhere(0, $k)[1] ?? $k;
    }

    private static function show(string $k, mixed $v): string
    {
        return match ($k) {
            'escalate_days' => $v ? "{$v} days" : 'never',
            'access_role' => $v ? (Role::where('key', $v)->value('name') ?? $v) : 'none',
            'track' => (string) $v,
            'project_news' => $v ? (string) $v : 'none',
            default => $v ? 'on' : 'off',
        };
    }

    private function describe(Designation $d): string
    {
        $on = collect(self::RULES)->filter(fn ($r) => $d->{$r[0]})->map(fn ($r) => $r[1])->implode(', ');

        return "Track {$d->track}; rules: ".($on ?: 'none').'; escalate after '.self::show('escalate_days', $d->escalate_days).'; access role '.self::show('access_role', $d->access_role).'; project news '.self::show('project_news', $d->project_news);
    }

    private function done(string $toast): void
    {
        Designation::flush();
        unset($this->rows);
        $this->closeModal();
        $this->dispatch('toast', message: $toast, icon: 'check');
    }

    /* ===================== order / delete ===================== */

    /**
     * Drag and drop (user 2026-12-01): Livewire's wire:sort calls this with the dragged designation and its new place,
     * 0 = the top of the ladder. The career ladder card lists the rungs lowest first, so it passes $fromBottom = true.
     */
    public function sortTo(string $code, int $position, bool $fromBottom = false): void
    {
        $list = Designation::ladder()->values();
        $from = $list->search(fn ($d) => $d->code === $code);
        if (! $this->canEdit || $from === false) {
            return;
        }
        $to = max(0, min($list->count() - 1, $fromBottom ? $list->count() - 1 - $position : $position));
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

    public function sortFromLadder(string $code, int $position): void
    {
        $this->sortTo($code, $position, true);
    }

    public function move(string $code, int $dir): void
    {
        $list = Designation::ladder()->values();
        $i = $list->search(fn ($d) => $d->code === $code);
        $j = $i === false ? false : $i + ($dir < 0 ? -1 : 1);
        if (! $this->canEdit || $i === false || $j < 0 || $j >= $list->count()) {
            return;
        }
        [$a, $b] = [$list[$i], $list[$j]];
        DB::transaction(function () use ($list, $i, $j) {
            $order = $list->pluck('id')->all();
            [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
            foreach ($order as $rank => $id) {
                Designation::whereKey($id)->update(['rank' => $rank + 1]);
            }
        });
        AuditLog::record('Designation moved', $a->name, ($dir < 0 ? 'Up, above ' : 'Down, below ').$b->name);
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
            $n > 0 => "{$n} ".($n === 1 ? 'employee has' : 'employees have').' this designation. Give them another one first (Employees › Edit).',
            Designation::count() <= 1 => 'The last designation cannot be deleted.',
            $d->company_wide && ! Designation::where('company_wide', true)->where('id', '!=', $d->id)->exists() => 'This is the only company-wide designation: team leads report to it.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        $d->delete();
        Designation::orderBy('rank')->get()->each(fn ($x, $i) => $x->rank === $i + 1 || $x->update(['rank' => $i + 1]));
        AuditLog::record('Designation deleted', $d->name, $this->describe($d));
        $this->done('Designation deleted');
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'code', 'name', 'f', 'err');
    }

    public function render()
    {
        return view('livewire.designations')
            ->layout('layouts.pms', ['crumb' => 'Organization', 'current' => 'designations'])
            ->title('Designations');
    }
}
