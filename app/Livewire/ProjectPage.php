<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Livewire\Concerns\WorkPopups;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\User;
use App\Models\WorkLink;
use App\Support\Icon;
use App\Support\ProjectStages;
use App\Support\WorkAccess;
use App\Support\WorkLog;
use App\Support\WorkPeople;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Work › one project (mock js/project.js), 2026-11-22.
 *  - Head buttons: Edit, Put on hold / Restart / Reopen, Save as a template, Archive (Restore / Delete when archived)
 *  - Status banner (archived, on hold, completed), overdue bar, tabs: Overview · Milestones · Tasks · Activity
 *  - Overview: Project stages (move by themselves, close bar, carried-over bar), Project team (+ People & roles, members),
 *    Staging and live links, Schedule and progress, Requirements, Prerequisites
 */
class ProjectPage extends Component
{
    use WorkPopups;

    public const TABS = [['overview', 'layout-dashboard', 'Overview'], ['milestones', 'flag', 'Milestones'], ['tasks', 'list-checks', 'Tasks'], ['activity', 'clock', 'History']];

    public const BAR_WHO = ['Managers and PIC', 'Managers and PIC', 'Managers and PIC', 'Managers and PIC', 'QA & UAT', ''];

    public const BAR_DESC = ['Open, confirm PMs and PIC, design files and client approval, plan milestones and tasks', 'Setup, structure, database, base screens or base API that other teams need first',
        'Main build: Front End, Back End, Mobile and WordPress each build their part', 'Connect the parts, add content, internal code review',
        'Internal testing, bug fixing, client testing (UAT), client sign-off', 'Deploy, go live, handover documents, support period, final review, close'];

    #[Locked]
    public int $pid;

    /** The open tab: from the path (/projects/{uuid}/tasks), then kept in the page only — never in a ?query (2026-11-25). */
    /** The tab stays in the address (?tab=), so a refresh stays on it (owner 2026-12-16). */
    #[\Livewire\Attributes\Url(as: 'tab', history: false)]
    public string $tab = 'overview';

    /** People & roles popup: ['pms' => [ids], 'pics' => [ids], 'designers' => [ids]] */
    public array $roles = ['pms' => [], 'pics' => [], 'designers' => [], 'members' => []];

    public function mount(Project $project, ?string $tab = null): void
    {
        $this->pid = $project->id;
        abort_unless($this->access->canOpenOverview($this->project), 404);
        $task = request()->route('task');
        abort_if($task instanceof \App\Models\Task && $task->project_id !== $project->id, 404);   // a task of another project: not here
        // owns a prerequisite but is not on the team: the Overview and nothing else (user 2026-11-25)
        abort_if($this->access->overviewOnly($this->project) && ($task || ($tab !== null && $tab !== 'overview')), 404);
        $q = request()->query('tab');   // a refresh keeps the tab the person was on
        if (! $task && ! $this->access->overviewOnly($this->project) && is_string($q) && in_array($q, array_column(self::TABS, 0), true)) {
            $tab = $q;
        }
        $this->tab = $task ? 'tasks' : (in_array($tab, array_column(self::TABS, 0), true) ? $tab : 'overview');
        if (ProjectStages::sync($this->project)) {
            unset($this->project);
        }
    }

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee.department');
    }

    #[Computed]
    public function access(): WorkAccess
    {
        return new WorkAccess($this->me);
    }

    #[Computed]
    public function project(): Project
    {
        return Project::with(['members.user.employee.department', 'tasks.assignee.employee.department', 'milestones', 'links.adder', 'client', 'opener', 'template', 'featuresDoneBy'])
            ->findOrFail($this->pid);
    }

    /** Tasks this person sees: all, or only their own (mock visTasks). */
    #[Computed]
    public function visibleTasks(): Collection
    {
        $p = $this->project;

        if ($p->isShelved()) {   // archived: the tasks are hidden until it is restored (user 2026-11-25)
            return collect();
        }

        return $this->access->seesAll($p) ? $p->tasks : $p->tasks->where('assignee_id', $this->me->id)->values();
    }

    protected function find(string $key): ?Model
    {
        return $key === 'p'.$this->pid ? $this->project : null;
    }

    protected function afterChange(): void
    {
        unset($this->project, $this->visibleTasks);
        if (Project::find($this->pid) && ProjectStages::sync($this->project)) {
            unset($this->project);
        }
        // the page-head buttons sit outside this component: send the new set (e.g. Start project goes away once started)
        if (Project::find($this->pid)) {
            $this->dispatch('head-actions', html: $this->headActions());
        }
    }

    protected function afterDelete(string $message)
    {
        session()->flash('toast', $message);

        return $this->redirectRoute('work');
    }

    /** Live sync (user 2026-11-25): someone changed something — redraw, but never under an open popup (it redraws when it closes). */
    #[On('live-sync')]
    public function liveSync(): void
    {
        if ($this->modal !== null) {
            $this->skipRender();

            return;
        }
        $this->afterChange();
    }

    #[On('work-changed')]
    public function refreshProject(): void
    {
        $this->afterChange();
    }

    #[Computed]
    public function overviewOnly(): bool
    {
        return $this->access->overviewOnly($this->project);
    }

    public function setTab(string $tab): void
    {
        if ($this->overviewOnly && $tab !== 'overview') {
            return;
        }
        if (in_array($tab, array_column(self::TABS, 0), true)) {
            $this->tab = $tab;
        }
    }

    /** Page-head buttons (they sit outside this component, so they send an event). */
    #[On('project-act')]
    public function act(string $act): void
    {
        $k = 'p'.$this->pid;
        match ($act) {
            'edit' => $this->openEdit($k),
            'start' => $this->openConfirm($k),
            'hold', 'restart', 'feat', 'undo', 'archive', 'restore' => $this->openStatus($act, $k),
            'delete' => $this->openDelete($k),
            'reopen' => $this->openReopen(),
            'close' => $this->openClose(),
            'template' => $this->openTemplate(),
            'members' => $this->openMembers(),   // "Add members" from the Add task popup
            default => null,
        };
    }

    /* ===================== People & roles (mock rolesModal / saveRoles) ===================== */

    public function openRoles(): void
    {
        $p = $this->project;
        if ($this->access->canEdit($p) && ! $p->isClosed()) {
            $ids = fn ($role) => array_map('strval', $p->roleIds($role));
            $this->roles = ['pms' => $ids('pm'), 'pics' => $ids('pic'), 'designers' => $ids('designer'), 'members' => $ids('member')];
            $this->openPopup('roles', ['p'.$this->pid]);
        }
    }

    public function saveRoles(): void
    {
        $p = $this->project;
        if (! $this->access->canEdit($p) || $p->isClosed()) {
            $this->closeModal();

            return;
        }
        $valid = WorkPeople::everyone()->pluck('id')->all();
        $R = array_map(fn ($ids) => array_values(array_intersect(array_map('intval', array_unique($ids)), $valid)), $this->roles);
        $R['members'] = array_values(array_diff($R['members'] ?? [], $R['pms'], $R['pics'], $R['designers']));   // a PM / PIC / Designer needs no separate Member tick
        $this->err = ! $R['pms'] ? 'Keep at least one Project Manager.' : (! $R['pics'] ? 'Keep at least one PIC.' : null);
        if ($this->err) {
            return;
        }
        $old = ['pm' => $p->roleIds('pm'), 'pic' => $p->roleIds('pic'), 'designer' => $p->roleIds('designer'), 'member' => $p->roleIds('member')];
        $names = fn ($ids) => User::whereIn('id', $ids)->orderBy('name')->pluck('name')->all();
        $diff = [];
        foreach ([['pm', 'pms', 'Project manager'], ['pic', 'pics', 'PIC'], ['designer', 'designers', 'Designer'], ['member', 'members', 'Member']] as [$role, $k, $label]) {
            $add = $names(array_diff($R[$k], $old[$role]));
            $rm = $names(array_diff($old[$role], $R[$k]));
            if ($add || $rm) {
                $diff[] = $label.': '.implode(', ', [...array_map(fn ($n) => '+'.$n, $add), ...array_map(fn ($n) => '−'.$n, $rm)]);
            }
        }
        if (! $diff) {
            $this->closeModal();
            $this->dispatch('toast', message: 'Nothing was changed', icon: 'info');

            return;
        }
        DB::transaction(fn () => $this->applyRoles($p, ['pm' => $R['pms'], 'pic' => $R['pics'], 'designer' => $R['designers'], 'member' => $R['members']], $old));
        WorkLog::record($p->fresh('members'), $this->me, 'People & roles updated', implode('; ', $diff));
        // Next step (user 2026-12-09): the PIC's team comes in as suggested members, to untick or keep
        $p = $this->project->fresh('members');
        $skip = [...$R['pms'], ...$R['pics'], ...$R['designers']];
        $team = array_values(array_diff(WorkPeople::picTeam($R['pics'], $skip), $p->roleIds('member')));
        if ($team && array_diff($R['pics'], $old['pic'])) {
            $this->popupDone('People & roles saved');
            $keep = collect($p->roleIds('member'))->merge($p->tasks->pluck('assignee_id'))->unique()->map(fn ($i) => (string) $i)->values()->all();
            $this->openPopup('members', ['p'.$this->pid], ['members' => $keep, 'fromRoles' => 1]);

            return;
        }
        $this->popupDone('People & roles saved');
    }

    /* ===================== Project members (mock membersModal) ===================== */

    public function openMembers(): void
    {
        $p = $this->project;
        if ($this->access->canEdit($p) && ! $p->isClosed()) {
            $ids = collect($p->roleIds('member'))->merge($p->tasks->pluck('assignee_id'))->unique()->map(fn ($i) => (string) $i)->values()->all();
            $this->openPopup('members', ['p'.$this->pid], ['members' => $ids]);
        }
    }

    public function saveMembers(): void
    {
        $p = $this->project;
        if (! $this->access->canEdit($p) || $p->isClosed()) {
            $this->closeModal();

            return;
        }
        $want = array_map('intval', $this->f['members'] ?? []);
        $withTasks = $p->tasks->pluck('assignee_id')->unique()->all();
        $keep = array_diff($withTasks, $want);
        if ($keep) {
            $n = User::whereIn('id', $keep)->pluck('name');
            $this->err = $n->implode(', ').' '.($n->count() === 1 ? 'has' : 'have').' tasks in this project, so '.($n->count() === 1 ? 'stays' : 'stay').' in the list.';

            return;
        }
        $valid = WorkPeople::everyone()->pluck('id')->all();
        $before = $p->roleIds('member');
        $after = array_values(array_intersect(array_diff($want, $withTasks), $valid));
        $add = array_diff($after, $before);
        $rm = array_diff($before, $after);
        if (! $add && ! $rm) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $p->members()->where('role', 'member')->whereIn('user_id', $rm)->delete();
        foreach ($add as $id) {
            $p->members()->create(['user_id' => $id, 'role' => 'member']);
        }
        $names = fn ($ids) => User::whereIn('id', $ids)->pluck('name')->all();
        WorkLog::record($p, $this->me, 'Members updated', implode(', ', [...array_map(fn ($n) => '+'.$n, $names($add)), ...array_map(fn ($n) => '−'.$n, $names($rm))]));
        $this->popupDone('Members saved');
    }

    public function memberOptions(): Collection
    {
        // Leadership (CEO, GM) only follow the work, they are not project members (user 2026-11-24)
        return WorkPeople::designerOptions()->reject(fn ($o) => $o['group'] === 'Leadership')->values();
    }

    /* ===================== Bring forward (user 2026-11-25) ===================== */

    /** Only this project's PM / PIC / Designer decide whether the later dates move earlier. */
    /** "Finish <stage> now" (user 2026-11-25): the project's PM / PIC / Designer, while the stage's tasks are all done early. */
    public function canFinishEarly(): bool
    {
        $p = $this->project;

        return $p->hasRole($this->me, 'pm', 'pic', 'designer') && ProjectStages::ready($p) !== null;
    }

    public function openFinish(): void
    {
        if ($this->canFinishEarly()) {
            $this->openPopup('finish', ['p'.$this->pid]);
        }
    }

    public function finishEarly(): void
    {
        if (! $this->canFinishEarly()) {
            $this->closeModal();

            return;
        }
        $from = Project::BAR[$this->project->barIndex()];
        $to = ProjectStages::finishEarly($this->project, $this->me);
        $this->popupDone("{$from} finished · the project is now in {$to}");
    }

    public function canBringForward(): bool
    {
        $p = $this->project;

        return $p->hasRole($this->me, 'pm', 'pic', 'designer') && ProjectStages::early($p) !== null;
    }

    public function openForward(): void
    {
        if ($this->canBringForward()) {
            $this->openPopup('forward', ['p'.$this->pid]);
        }
    }

    public function bringForward(): void
    {
        $p = $this->project;
        if (! $this->canBringForward()) {
            $this->closeModal();

            return;
        }
        [$m, $t] = ProjectStages::bringForward($p, $this->me);
        $this->afterChange();
        $this->dispatch('work-changed');
        $this->popupDone("Brought forward: {$m} ".($m === 1 ? 'milestone' : 'milestones')." and {$t} ".($t === 1 ? 'task' : 'tasks').' · everyone was told');
    }

    public function keepDates(): void
    {
        if ($this->canBringForward()) {
            ProjectStages::keepDates($this->project, $this->me);
            $this->afterChange();
            $this->dispatch('toast', message: 'The dates stay as they are');
        }
    }

    /* ===================== Close / reopen (mock closeProject / reopenProject) ===================== */

    public function openClose(): void
    {
        $p = $this->project;
        if ($this->access->canStatus($p) && $p->isLive() && ProjectStages::allMilestonesDone($p)) {
            $this->openPopup('close', ['p'.$this->pid], ['stg' => $p->link('staging')?->url ?? '', 'lv' => $p->link('live')?->url ?? '', 'note' => '']);
        }
    }

    public function closeProject(): void
    {
        $p = $this->project;
        if (! $this->access->canStatus($p) || ! $p->isLive()) {
            $this->closeModal();

            return;
        }
        $links = ['staging' => trim((string) ($this->f['stg'] ?? '')), 'live' => trim((string) ($this->f['lv'] ?? ''))];
        $bad = collect($links)->first(fn ($u) => $u !== '' && (! preg_match('#^https?://\S+\.\S+$#i', $u) || mb_strlen($u) > 1000));
        $open = $p->tasks->filter(fn ($t) => $t->status !== TaskStatus::Done);
        $this->err = $bad ? "This link must start with https:// : {$bad}"
            : ($open->isNotEmpty() ? $open->count().' '.($open->count() === 1 ? 'task is' : 'tasks are').' not finished yet. Finish or reassign '.($open->count() === 1 ? 'it' : 'them').' first.' : null);
        if ($this->err) {
            return;
        }
        $note = trim((string) ($this->f['note'] ?? ''));
        foreach ($links as $k => $u) {
            if ($u !== '' && $p->link($k)?->url !== $u) {
                WorkLink::updateOrCreate(['project_id' => $p->id, 'kind' => $k], ['url' => $u, 'added_by' => $this->me->id, 'added_on' => today()]);
                WorkLog::record($p, $this->me, 'Link added', ($k === 'staging' ? 'Staging site' : 'Live site').': '.$u);
            }
        }
        $p->update(['status' => 'completed', 'stage' => 5, 'closed_on' => today(), 'close_note' => $note ?: null]);
        $n = $p->tasks->count();
        WorkLog::record($p, $this->me, 'Completed', "{$n} of {$n} tasks done", $note);
        $this->popupDone('Project closed');
    }

    public function openReopen(): void
    {
        if ($this->access->canStatus($this->project) && $this->project->status === 'completed') {
            $this->openPopup('reopen', ['p'.$this->pid], ['reason' => '']);
        }
    }

    public function reopen(): void
    {
        $p = $this->project;
        $reason = trim((string) ($this->f['reason'] ?? ''));
        if (! $this->access->canStatus($p) || $p->status !== 'completed') {
            $this->closeModal();

            return;
        }
        if ($reason === '') {
            $this->err = 'Fill in "Reason".';

            return;
        }
        $p->update(['status' => 'active', 'stage' => 4, 'dev_stage' => 4, 'closed_on' => null]);
        WorkLog::record($p, $this->me, 'Reopened', 'completed → active', $reason);
        $this->popupDone('Project reopened');
    }

    /* ===================== Save as a template (mock saveTplPopup) ===================== */

    public function templateData(): array
    {
        return ProjectTemplate::dataFrom($this->project);   // shared with Templates › New › Project template
    }

    public function openTemplate(): void
    {
        if ($this->me->actionLevel('tpl') === 1 && $this->project->milestones->isNotEmpty()) {
            $this->openPopup('template', ['p'.$this->pid], ['name' => '', 'desc' => '']);
        }
    }

    public function saveTemplate(): void
    {
        if ($this->me->actionLevel('tpl') !== 1) {
            $this->closeModal();

            return;
        }
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $desc = trim((string) ($this->f['desc'] ?? ''));
        $this->err = ProjectTemplate::checkNew($name, $desc);
        if ($this->err) {
            return;
        }
        ProjectTemplate::saveFrom($this->project, $name, $desc, $this->me);
        $this->popupDone('Template saved. Find it under Company › Templates.');
    }

    /* ===================== render ===================== */

    /** Mock projHeadActions. */
    private function headActions(): string
    {
        $p = $this->project;
        $a = $this->access;
        $btn = fn ($act, $icon, $label, $cls = 'sec') => '<button type="button" class="btn '.$cls.'" onclick="Livewire.dispatch(\'project-act\', { act: \''.$act.'\' })">'.Icon::svg($icon).$label.'</button>';
        if ($p->isShelved()) {
            return ($a->canStatus($p) ? $btn('restore', 'archive-restore', 'Restore from the Archive') : '').($a->canDelete($p) ? $btn('delete', 'trash-2', 'Delete permanently', 'danger-o') : '');
        }
        $b = [];
        // Start project next to Edit project (user 2026-11-25): for the PM / PIC / Designer while it waits to start
        if ($p->pendingFor($this->me)) {
            $left = $p->prerequisites()->where('status', '!=', 'Done')->count();
            $b[] = $left
                ? '<button type="button" class="btn dim" aria-disabled="true" data-tip="'.e($left.' prerequisite'.($left === 1 ? ' is' : 's are').' not Done yet. Press to remind the owners.').'" onclick="Livewire.dispatch(\'project-act\', { act: \'start\' })">'.Icon::svg('play').'Start project</button>'
                : $btn('start', 'play', 'Start project', '');
        }
        if ($a->canEdit($p) && ! $p->isClosed()) {
            $b[] = $btn('edit', 'pencil', 'Edit project');
        }
        // the small icon buttons are one "Actions" menu (user 2026-12-09)
        $more = [];
        if ($a->canStatus($p)) {
            if ($p->isLive() && $p->stage >= 3) {
                $more[] = ['close', 'circle-check', 'Close project', 'Mark it finished, even before every milestone is done'];
            }
            if ($p->status === 'active') {
                $more[] = ['hold', 'pause', 'Put on hold', 'Pause it for a while'];
            }
            if ($p->status === 'paused') {
                $more[] = ['restart', 'play', 'Restart project', 'Back to active'];
            }
            if ($p->status === 'completed') {
                $more[] = ['reopen', 'rotate-ccw', 'Reopen project', 'Open it again for more work'];
            }
        }
        if ($this->me->actionLevel('tpl') === 1 && $p->milestones->isNotEmpty()) {
            $more[] = ['template', 'copy-plus', 'Save as a template', 'Reuse this plan for new projects'];
        }
        if ($a->canStatus($p)) {
            $more[] = ['archive', 'archive', 'Archive', 'Stop it and move it to the Archive', true];
        }
        if ($more) {
            $b[] = '<details class="mm wl-dd" ontoggle="wlMenuPos(this)"><summary class="btn sec">'.Icon::svg('ellipsis').'Actions</summary><div class="mmenu wl-menu">'
                .collect($more)->map(fn ($it) => '<button type="button" class="'.(! empty($it[4]) ? 'dng' : '').'" onclick="this.closest(\'details\').open=false;Livewire.dispatch(\'project-act\', { act: \''.$it[0].'\' })"><span class="mi">'.Icon::svg($it[1]).'</span><span class="mt"><b>'.e($it[2]).'</b><small>'.e($it[3]).'</small></span></button>')->implode('').'</div></details>';
        }

        return implode('', $b);
    }

    public function render()
    {
        return view('livewire.project-page')
            ->layout('layouts.pms', ['crumb' => new HtmlString('<a class="link" href="'.e(route('work')).'">Projects</a>'), 'current' => 'work', 'back' => route('work'),
                'actions' => new HtmlString($this->headActions())])
            ->title($this->project->name);
    }
}
