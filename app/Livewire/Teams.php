<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\Org;
use App\Support\People;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The team editor behind Employees › By Team (People mockup, owner 2026-12-15): New / Edit team, team lead crown, remove from team, delete.
 * It has no page of its own any more (the Teams page was removed, ui-standards #41): Employees opens it with events
 * team-new {dept}, team-edit {id}, team-crown {tid, uid}, team-remove {tid, uid}, team-delete {tid}, and listens for employees-changed.
 *  - New / Edit team: name, department, then per person in that department: in team · team lead · reports to.
 *  - Who can change: "Manage groups and team leads" in Access Roles: All (C-Level, GM) or Own department (Head of Dept).
 *  - Product Team is fixed (Joe Ho and Ee Xin, owner's rule): it cannot be edited, deleted or made again.
 *  - Only designations with "Can lead a team" (Organization › Designations) can be team leads. A person is in at most one group. Reporting lines never make a loop.
 *  - Every change is written to the Audit log.
 */
class Teams extends Component
{
    /** Open popup: edit | rm | del */
    public ?string $modal = null;

    #[Locked]
    public ?int $tid = null;

    #[Locked]
    public ?int $rmUid = null;

    /* New / Edit group form */
    public string $name = '';

    public string $dept = '';

    /** User ids (strings) in the group / team leads. */
    public array $members = [];

    public array $leads = [];

    /** Reports to per person in the department: ['u12' => '34' or ''] */
    public array $reps = [];

    public ?string $err = null;

    /* ===================== who may do what ===================== */

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee');
    }

    /** "Manage groups and team leads": 1 = every group, 'dept' = own department, 0 = view only. */
    #[Computed]
    public function level(): int|string
    {
        return $this->me->actionLevel('teams');
    }

    public function canTeam(?int $deptId): bool
    {
        return $this->level === 1 || ($this->level === 'dept' && $deptId !== null && $deptId === $this->me->employee?->department_id);
    }

    /* ===================== data ===================== */

    #[Computed]
    public function departments(): Collection
    {
        return Org::departments();
    }

    #[Computed]
    public function staff(): Collection
    {
        return Org::staff()->keyBy('id');
    }

    /** Groups in department order (mock sorts by deptList). */
    #[Computed]
    public function teams(): Collection
    {
        $order = $this->departments->keys()->flip();

        return Team::with(['department', 'members' => fn ($q) => $q->orderBy('id')])->get()
            ->sortBy(fn ($t) => [$order[$t->department_id] ?? 99, $t->id])->values();
    }

    #[Computed]
    public function target(): ?Team
    {
        return $this->tid ? Team::with('department')->find($this->tid) : null;
    }

    /** Departments this person may pick in New / Edit group. */
    #[Computed]
    public function editDepts(): Collection
    {
        return $this->level === 1 ? $this->departments : $this->departments->only([$this->me->employee?->department_id]);
    }

    /** People of the picked department, by designation (mock geRows). */
    #[Computed]
    public function deptPeople(): Collection
    {
        return Org::byLevel($this->staff->filter(fn ($u) => $u->employee->department_id === (int) $this->dept));
    }

    /** "Reports to" choices: everyone else, same department first, then by designation (mock supOpts). */
    /**
     * "Reports to" choices in the group editor (user 2026-11-24, People::reportOptions). "Team lead" here is the tick in
     * this form, so ticking someone as lead switches their choices to GM / CEO right away.
     */
    public function supOptions(User $u): Collection
    {
        $isLead = in_array((string) $u->id, $this->leads, true);

        return People::reportOptions($this->staff->values(), $u->id, (int) $this->dept ?: null, $isLead, $u->employee?->reports_to_id);
    }

    /* ===================== New / Edit group ===================== */

    /** New team; $dept = the department whose New Team button was clicked. */
    #[On('team-new')]
    public function newGroup(?int $dept = null): void
    {
        $this->openEdit(null, $dept);
    }

    #[On('team-edit')]
    public function editFromPage(int $id): void
    {
        $this->openEdit($id);
    }

    public function openEdit(?int $id, ?int $deptId = null): void
    {
        $t = $id ? Team::with('members')->find($id) : null;
        if ($this->level === 0 || ($id && (! $t || $t->is_locked || ! $this->canTeam($t->department_id)))) {
            return;
        }
        $this->resetErrorBag();
        $this->err = null;
        $this->tid = $t?->id;
        $this->name = $t?->name ?? '';
        $general = $this->departments->search('General');
        $this->dept = (string) ($t?->department_id ?? ($deptId && $this->canTeam($deptId) ? $deptId : ($this->level === 1 ? ($general ?: $this->departments->keys()->first()) : $this->me->employee?->department_id)));
        $this->members = $t ? $t->members->pluck('user_id')->map(fn ($i) => (string) $i)->all() : [];
        $this->leads = $t ? $t->members->where('is_lead', true)->pluck('user_id')->map(fn ($i) => (string) $i)->all() : [];
        $this->initReps();
        $this->modal = 'edit';
    }

    private function initReps(): void
    {
        unset($this->deptPeople);
        $this->reps = $this->deptPeople->mapWithKeys(fn ($u) => ['u'.$u->id => (string) $u->employee->reports_to_id])->all();
    }

    /** Another department: start again with nobody ticked (mock). */
    public function updatedDept(): void
    {
        $this->members = [];
        $this->leads = [];
        $this->initReps();
    }

    /** Unticking "In group" also removes the team lead tick. */
    public function updatedMembers(): void
    {
        $this->leads = array_values(array_intersect($this->leads, $this->members));
    }

    /** Ticking "Team lead" also puts them in the group. */
    public function updatedLeads(): void
    {
        $this->members = array_values(array_unique([...$this->members, ...$this->leads]));
    }

    public function save(): void
    {
        $this->err = null;
        $old = $this->tid ? Team::with('members')->find($this->tid) : null;
        if ($this->level === 0 || ($this->tid && (! $old || $old->is_locked || ! $this->canTeam($old->department_id)))) {
            $this->closeModal();

            return;
        }
        $name = preg_replace('/\s+/', ' ', trim($this->name));
        $dept = (int) $this->dept;
        $people = $this->deptPeople->keyBy('id');

        if ($name === '') {
            $this->err = 'Fill in "Group name".';
        } elseif (mb_strlen($name) > 60) {
            $this->err = 'Use at most 60 characters for the group name.';
        } elseif (mb_strtolower($name) === mb_strtolower(Team::LOCKED)) {
            $this->err = Team::LOCKED.' is fixed and cannot be made again.';
        } elseif (Team::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->when($old, fn ($q) => $q->whereKeyNot($old->id))->exists()) {
            $this->err = "There is already a group called {$name}.";
        } elseif (! $this->editDepts->has($dept) || ! $this->canTeam($dept)) {
            $this->err = 'You can only change groups in your own department.';
        }
        if ($this->err) {
            return;
        }

        $members = $people->keys()->intersect(array_map('intval', $this->members))->values();
        $leads = $members->intersect(array_map('intval', $this->leads))->values();
        if ($young = $leads->map(fn ($id) => $people[$id])->first(fn ($u) => ! Org::canLead($u))) {
            $this->err = "{$young->name} cannot be a team lead: their designation (".\App\Models\User::levelName($young->employee?->level).") cannot lead a team.";

            return;
        }
        if ($fixed = $members->map(fn ($id) => $people[$id])->first(fn ($u) => $u->teamMember?->team?->is_locked && $u->teamMember->team_id !== $old?->id)) {
            $this->err = "{$fixed->name} is in {$fixed->teamMember->team->name}, which is fixed.";

            return;
        }

        // reporting: checked one by one, so each loop check sees the earlier changes (mock)
        $changes = [];
        foreach ($people as $id => $u) {
            $now = (string) $u->employee->reports_to_id;
            $new = (string) ($this->reps['u'.$id] ?? $now);
            if ($new === $now) {
                continue;
            }
            $sup = $new !== '' ? $this->supOptions($u)->firstWhere('id', (int) $new) : null;   // the same rule as the list
            if ($new !== '' && (! $sup || $sup->id === $id)) {
                $this->err = "Pick who {$u->name} reports to from the list.";

                return;
            }
            if ($sup && People::wouldLoop($id, $sup->id, $changes)) {
                $this->err = "{$u->name} cannot report to {$sup->name}: that would make a loop.";

                return;
            }
            $changes[$id] = $sup?->id;
        }

        $moved = $members->map(fn ($id) => $people[$id])->filter(fn ($u) => $u->teamMember && $u->teamMember->team_id !== $old?->id);
        $touched = $members->merge($old ? TeamMember::where('team_id', $old->id)->pluck('user_id') : [])->all();   // for the crown → role sync
        DB::transaction(function () use ($old, $name, $dept, $members, $leads, $changes, &$team) {
            $team = $old ?? new Team;
            $team->fill(['name' => $name, 'department_id' => $dept])->save();
            TeamMember::where('team_id', $team->id)->whereNotIn('user_id', $members)->delete();
            foreach ($members as $uid) {   // a person sits in one group: this takes them out of any other group
                TeamMember::updateOrCreate(['user_id' => $uid], ['team_id' => $team->id, 'is_lead' => $leads->contains($uid)]);
            }
            foreach ($changes as $uid => $sid) {
                Employee::where('user_id', $uid)->update(['reports_to_id' => $sid]);
            }
        });
        People::syncLeadRoles($touched);   // Team lead role follows the crown (user 2026-11-24)

        $names = fn ($ids) => collect($ids)->map(fn ($id) => $people[$id]->name);
        AuditLog::record($old ? 'Group updated' : 'Group added', $name, $members->count().' members · leads: '.($names($leads)->implode(', ') ?: 'none')
            .($changes ? ' · reporting changed for '.$names(array_keys($changes))->implode(', ') : '')
            .($moved->isNotEmpty() ? ' · moved in: '.$moved->pluck('name')->implode(', ') : ''));
        $this->done($old ? 'Group saved' : 'Group added', 'users-round');
    }

    /* ===================== on the cards ===================== */

    #[On('team-crown')]
    public function toggleLead(int $tid, int $uid): void
    {
        $t = Team::find($tid);
        $m = TeamMember::where('team_id', $tid)->where('user_id', $uid)->first();
        $u = $this->staff->get($uid);
        if (! $t || ! $m || ! $u || $t->is_locked || ! $this->canTeam($t->department_id)) {
            return;
        }
        if (! $m->is_lead && ! Org::canLead($u)) {
            $this->dispatch('toast', message: "{$u->name} is ".(User::levels()[$u->employee->level] ?? '—').': this designation cannot lead a team (Organization › Designations)', icon: 'circle-alert');

            return;
        }
        $m->forceFill(['is_lead' => ! $m->is_lead])->save();
        AuditLog::record($m->is_lead ? 'Team lead added' : 'Team lead removed', $t->name, $u->name);
        People::syncLeadRoles([$u->id]);
        $this->done("{$u->name}: ".($m->is_lead ? 'now a team lead' : 'no longer a team lead'), 'crown');
    }

    #[On('team-remove')]
    public function askRemove(int $tid, int $uid): void
    {
        $t = Team::find($tid);
        if (! $t || $t->is_locked || ! $this->canTeam($t->department_id) || ! TeamMember::where('team_id', $tid)->where('user_id', $uid)->exists()) {
            return;
        }
        $this->tid = $tid;
        $this->rmUid = $uid;
        $this->modal = 'rm';
    }

    public function removeMember(): void
    {
        $t = $this->target;
        $u = $this->rmUid ? User::find($this->rmUid) : null;
        if (! $t || ! $u || $t->is_locked || ! $this->canTeam($t->department_id)) {
            $this->closeModal();

            return;
        }
        TeamMember::where('team_id', $t->id)->where('user_id', $u->id)->delete();
        AuditLog::record('Removed from group', $t->name, $u->name);
        People::syncLeadRoles([$u->id]);
        $this->done('Removed from group', 'user-minus');
    }

    #[On('team-delete')]
    public function askDelete(int $tid): void
    {
        $t = Team::find($tid);
        if (! $t || $t->is_locked || ! $this->canTeam($t->department_id)) {
            return;
        }
        $this->tid = $tid;
        $this->modal = 'del';
    }

    public function deleteTeam(): void
    {
        $t = $this->target;
        if (! $t || $t->is_locked || ! $this->canTeam($t->department_id)) {
            $this->closeModal();

            return;
        }
        $ids = TeamMember::where('team_id', $t->id)->pluck('user_id')->all();
        $n = count($ids);
        $t->delete();   // members stay employed; only the grouping goes (team_members cascade)
        AuditLog::record('Group deleted', $t->name, "{$n} members");
        People::syncLeadRoles($ids);   // its team leads lose the crown → Staff
        $this->done('Group deleted', 'trash-2');
    }

    /* ===================== helpers ===================== */

    public function closeModal(): void
    {
        $this->reset('modal', 'tid', 'rmUid', 'name', 'dept', 'members', 'leads', 'reps', 'err');
    }

    private function done(string $message, string $icon): void
    {
        $this->closeModal();
        unset($this->teams, $this->staff, $this->target, $this->deptPeople);
        $this->dispatch('toast', message: $message, icon: $icon);
        $this->dispatch('employees-changed');   // the Employees page redraws its teams
    }

    public function render()
    {
        return view('livewire.teams');
    }
}
