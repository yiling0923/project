<?php

namespace App\Livewire;

use App\Enums\TaskStatus;
use App\Livewire\Concerns\WorkPopups;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\User;
use App\Support\Csv;
use App\Support\Icon;
use App\Support\WorkAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Work › Projects & Campaigns (mock js/work-list.js), 2026-11-22.
 *  - "Waiting for your confirmation" bar, 6 count cards (click = filter), 10 tabs with counts, search + client + manager filters,
 *    sortable table, pager, Export CSV
 *  - Row actions: Edit (or Restore in the Archive) and a ⋯ menu: Put on hold / Restart, Finish features / Undo, Archive, Delete permanently
 *  - Bulk bar (not for Staff): Export, Put on hold, Finish features, Archive; in the Archive: Export, Restore, Delete
 *  - Popups: New (Project / Campaign), Managed by, Confirm or decline, Edit, hold, restart, features, archive, restore, delete
 * Rights from System › Access Roles (App\Support\WorkAccess). Every change goes to the history, the Audit log and the bell (WorkLog).
 */
class WorkList extends Component
{
    use WorkPopups;

    public const SIZES = [10, 25, 50, 100];

    public const HOLD_REASONS = ['Waiting for the client', 'Waiting for payment or approval', 'Team capacity', 'Scope under review', 'Other'];

    public const ARCHIVE_REASONS = ['Client cancelled', 'Budget or priority changed', 'Duplicate or opened by mistake', 'Other'];

    public const PRIORITIES = ['urgent' => 'Urgent', 'normal' => 'Normal', 'low' => 'Low'];

    /** [key, label] (mock WL_TABS) */
    public const TABS = [['all', 'All'], ['project', 'Projects'], ['campaign', 'Campaigns'], ['wait', 'Awaiting My Action'], ['mine', 'My Work'],
        ['urgent', 'Urgent'], ['over', 'Overdue'], ['hold', 'On Hold'], ['done', 'Completed'], ['arch', 'Archived']];

    /** [key, label, colour] (mock WL_CARDS) */
    public const CARDS = [['open', 'Open projects', ''], ['confirm', 'Waiting to start', 'var(--amber)'], ['plan', 'Planning', 'var(--violet)'],
        ['dev', 'In development', 'var(--sky)'], ['hold', 'On hold', '#9a4300'], ['over', 'Overdue or past end date', 'var(--red)']];

    #[\Livewire\Attributes\Url(as: 'tab', history: false)]
    public string $tab = 'all';

    public string $card = '';

    #[Url(as: 'q', history: false)]
    public string $q = '';

    public string $fClient = '';

    public string $fLead = '';

    public string $sort = 'def';

    public int $dir = 1;

    public int $page = 1;

    public int $size = 10;

    /** Selected rows ("p12" / "c3"). */
    public array $sel = [];

    /* ===================== data ===================== */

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

    /** Every project and campaign this person may see, as rows (mock allRows / workRow). */
    #[Computed]
    public function rows(): Collection
    {
        $a = $this->access;
        $projects = Project::with(['members.user.employee.department', 'tasks', 'links', 'client', 'opener', 'featuresDoneBy'])->get()->filter(fn ($p) => $a->canOpenOverview($p));
        $campaigns = Campaign::with(['members.user.employee.department', 'rollouts.people.employee.department', 'rollouts.brand.client', 'links', 'opener', 'featuresDoneBy'])->get()
            ->filter(fn ($c) => $a->canOpenOverview($c));

        return $projects->map(fn ($p) => $this->projectRow($p))->concat($campaigns->map(fn ($c) => $this->campaignRow($c)))->values();
    }

    private function projectRow(Project $p): array
    {
        $ts = $this->access->seesAll($p) ? $p->tasks : $p->tasks->where('assignee_id', $this->me->id);
        $live = $p->isLive();

        return ['key' => 'p'.$p->id, 'x' => $p, 'kind' => 'Project', 'name' => $p->name, 'code' => $p->code(), 'clients' => [$p->clientLabel()],
            'pri' => $p->priority, 'done' => $ts->where('status', TaskStatus::Done)->count(), 'total' => $ts->count(),
            'pct' => $ts->count() ? (int) round($ts->avg(fn ($t) => $t->prog())) : 0,
            'overdue' => $live ? $p->tasks->filter->isOverdue()->count() : 0,
            'pastEnd' => $live && $p->stage < 5 && $p->end_date->lt(today()) && ! ($ts->count() && $ts->every(fn ($t) => $t->status === TaskStatus::Done)),
            'finished' => $live && $ts->count() > 0 && $ts->every(fn ($t) => $t->status === TaskStatus::Done), 'team' => $p->team()];
    }

    private function campaignRow(Campaign $c): array
    {
        $rs = $this->access->seesAll($c) ? $c->rollouts : $c->rollouts->filter(fn ($r) => $r->people->contains('id', $this->me->id));
        $n = $rs->count();
        $l = $rs->where('stage', 'Live')->count();
        $live = $c->isLive();

        return ['key' => 'c'.$c->id, 'x' => $c, 'kind' => 'Campaign', 'name' => $c->name, 'code' => $c->code(), 'clients' => $c->clientNames(),
            'pri' => $c->priority, 'done' => $l, 'total' => $n, 'pct' => $n ? (int) round($l / $n * 100) : 0,
            'overdue' => $live ? $rs->filter->isLate()->count() : 0,
            'pastEnd' => $live && $c->end_date->lt(today()) && $l < $n, 'team' => $c->team()];
    }

    private function shelved(array $r): bool
    {
        return $r['x']->isShelved();
    }

    /** Mock WL_TABS tests. */
    public function inTab(array $r, string $tab): bool
    {
        $x = $r['x'];
        $sh = $this->shelved($r);

        return match ($tab) {
            'project' => ! $sh && $r['kind'] === 'Project',
            'campaign' => ! $sh && $r['kind'] === 'Campaign',
            'wait' => ! $sh && $r['kind'] === 'Project' && $x->pendingFor($this->me) !== null,
            'mine' => ! $sh && $this->access->isMine($x),
            'urgent' => ! $sh && $r['pri'] === 'urgent' && ! $x->isClosed(),
            'over' => ! $sh && ($r['overdue'] > 0 || $r['pastEnd']),
            'hold' => ! $sh && $x->status === 'paused',
            'done' => ! $x->is_archived && $x->status === 'completed',
            'arch' => $sh,
            default => ! $sh,
        };
    }

    /** Mock WL_CARDS tests. */
    public function inCard(array $r, string $card): bool
    {
        $x = $r['x'];
        $sh = $this->shelved($r);
        $proj = $r['kind'] === 'Project';

        return match ($card) {
            'open' => ! $sh && ! $x->isClosed(),
            'confirm' => ! $sh && $proj && $x->isLive() && $x->stage === 1,
            'plan' => ! $sh && $proj && $x->isLive() && in_array($x->stage, [2, 3], true),
            'dev' => ! $sh && $x->isLive() && ($proj ? $x->stage === 4 : $x->stage()[0] === 'In progress'),
            'hold' => ! $sh && $x->status === 'paused',
            'over' => ! $sh && $x->isLive() && ($r['overdue'] > 0 || $r['pastEnd']),
            default => true,
        };
    }

    /** Search, client, manager and card filters (mock wlBase). */
    #[Computed]
    public function base(): Collection
    {
        $q = mb_strtolower(trim($this->q));

        return $this->rows->filter(fn ($r) => ($q === '' || str_contains(mb_strtolower(implode(' ', [$r['name'], $r['kind'], $r['code'], ...$r['clients'],
            ...array_map(fn ($t) => $t[0]->name, $r['team']), $r['x']->opener?->name])), $q))
            && ($this->fClient === '' || in_array($this->fClient, $r['clients'], true))
            && ($this->fLead === '' || collect($r['team'])->contains(fn ($t) => (string) $t[0]->id === $this->fLead))
            && ($this->card === '' || $this->inCard($r, $this->card)))->values();
    }

    /** The tab, then the sort (mock wlList / WL_SORTS). */
    #[Computed]
    public function list(): Collection
    {
        $pri = ['urgent' => 0, 'normal' => 1, 'low' => 2];
        $stageN = fn ($r) => $r['x']->isClosed() ? 99 : ($r['kind'] === 'Campaign' ? 40 + $r['pct'] / 100 : $r['x']->stage * 10 + ($r['x']->dev_stage ?? 0));
        $cmp = match ($this->sort) {
            'id' => fn ($a, $b) => strcmp($a['code'], $b['code']),
            'name' => fn ($a, $b) => strnatcasecmp($a['name'], $b['name']),
            'stage' => fn ($a, $b) => ($stageN($a) <=> $stageN($b)) ?: strnatcasecmp($a['name'], $b['name']),
            'end' => fn ($a, $b) => $a['x']->end_date <=> $b['x']->end_date,
            'prog' => fn ($a, $b) => $a['pct'] <=> $b['pct'],
            default => fn ($a, $b) => ((int) ($a['x']->isClosed() || ! empty($a['finished'])) <=> (int) ($b['x']->isClosed() || ! empty($b['finished']))) ?: (($pri[$a['pri']] ?? 1) <=> ($pri[$b['pri']] ?? 1)) ?: ($a['x']->end_date <=> $b['x']->end_date),
        };
        $dir = $this->sort === 'def' ? 1 : $this->dir;

        return $this->base->filter(fn ($r) => $this->inTab($r, $this->tab))->sort(fn ($a, $b) => $cmp($a, $b) * $dir)->values();
    }

    #[Computed]
    public function pages(): int
    {
        return max(1, (int) ceil($this->list->count() / $this->size));
    }

    #[Computed]
    public function pageRows(): Collection
    {
        return $this->list->forPage(min($this->page, $this->pages), $this->size)->values();
    }

    /** Projects waiting for my confirmation (mock #wl-wait). */
    #[Computed]
    public function pending(): Collection
    {
        return $this->rows->filter(fn ($r) => $r['kind'] === 'Project' && ! $this->shelved($r) && $r['x']->pendingFor($this->me));
    }

    /* ===================== list state ===================== */

    public function updated($name): void
    {
        if (in_array($name, ['q', 'fClient', 'fLead', 'size'], true)) {
            $this->page = 1;
        }
        if ($name === 'size' && ! in_array($this->size, self::SIZES, true)) {
            $this->size = 10;
        }
    }

    public function mount(): void
    {
        if (! in_array($this->tab, array_column(self::TABS, 0), true)) {   // a wrong ?tab= in the address
            $this->tab = 'all';
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, array_column(self::TABS, 0), true)) {
            $this->tab = $tab;
            $this->page = 1;
        }
    }

    public function setCard(string $card): void
    {
        if ($card === '' || in_array($card, array_column(self::CARDS, 0), true)) {
            $this->card = $this->card === $card ? '' : $card;
            $this->page = 1;
        }
    }

    public function sortBy(string $key): void
    {
        if (! in_array($key, ['id', 'name', 'stage', 'end', 'prog'], true)) {
            return;
        }
        $this->dir = $this->sort === $key ? -$this->dir : 1;
        $this->sort = $key;
        $this->page = 1;
    }

    /** Phones: the Sort select (value "key:direction"). */
    public function sortPick(string $value): void
    {
        [$key, $dir] = array_pad(explode(':', $value, 2), 2, '1');
        if (in_array($key, ['def', 'id', 'name', 'stage', 'end', 'prog'], true)) {
            $this->sort = $key;
            $this->dir = $dir === '-1' ? -1 : 1;
            $this->page = 1;
        }
    }

    public function goPage(int $p): void
    {
        $this->page = max(1, min($p, $this->pages));
    }

    public function clearFilters(): void
    {
        $this->reset('card', 'fClient', 'fLead', 'page');
        if (! in_array($this->tab, ['all', 'project', 'campaign'], true)) {
            $this->tab = 'all';
        }
    }

    public function selectPage(bool $on): void
    {
        $ids = $this->pageRows->pluck('key')->all();
        $this->sel = $on ? array_values(array_unique([...$this->sel, ...$ids])) : array_values(array_diff($this->sel, $ids));
    }

    /* ===================== items (WorkPopups) ===================== */

    protected function find(string $key): ?Model
    {
        $r = $this->rows->firstWhere('key', $key);

        return $r['x'] ?? null;
    }

    protected function selectedKeys(): array
    {
        return $this->sel;
    }

    public function clearSelection(): void
    {
        $this->sel = [];
    }

    protected function afterChange(): void
    {
        unset($this->rows, $this->base, $this->list, $this->pageRows, $this->pending, $this->pages);
    }

    public function openNew(): void
    {
        if ($this->access->canOpen()) {
            $this->openPopup('new', []);
        }
    }

    /** Live sync (user 2026-11-25): someone changed something — redraw, but never under an open popup (it redraws when it closes). */
    #[On('live-sync')]
    public function liveSync(): void
    {
        if ($this->modal !== null) {
            $this->skipRender();

            return;
        }
    }

    #[On('work-new')]
    public function newFromHead(): void
    {
        $this->openNew();
    }

    /** "New" → Project or Campaign. */
    public function choose(string $what): void
    {
        $this->closeModal();
        $this->dispatch($what === 'campaign' ? 'campaign-new' : 'project-new');
    }

    /* ===================== CSV (mock wlExport) ===================== */

    public function export(bool $selectedOnly = false)
    {
        $rows = $selectedOnly ? $this->rows->whereIn('key', $this->sel) : $this->list;
        if ($rows->isEmpty()) {
            $this->dispatch('toast', message: 'Nothing to export', icon: 'info');

            return null;
        }
        $names = fn ($x, $role) => $x->members->where('role', $role)->map(fn ($m) => $m->user?->name)->filter()->implode('; ');
        AuditLog::record('Export projects and campaigns', 'Projects & Campaigns', $rows->count().' rows');

        return Csv::download('projects-and-campaigns',
            ['ID', 'Type', 'Name', 'Client', 'Priority', 'Stage', 'Project managers', 'PIC', 'Designers', 'Start', 'End', 'Done', 'Total', 'Progress %', 'Overdue', 'Features finished', 'Archived', 'Staging link', 'Live link'],
            $rows->map(fn ($r) => [$r['code'], $r['kind'], $r['name'], implode('; ', $r['clients']), $r['pri'] ?: 'normal',
                $r['kind'] === 'Campaign' ? $r['x']->stage()[0] : $r['x']->stageLabel(), $names($r['x'], 'pm'), $names($r['x'], 'pic'), $names($r['x'], 'designer'),
                $r['x']->start_date->format('d/m/y'), $r['x']->end_date->format('d/m/y'), $r['done'], $r['total'], $r['pct'], $r['overdue'],
                $r['x']->features_done_on ? 'Yes' : 'No', $r['x']->is_archived ? 'Yes' : 'No', $r['x']->link('staging')?->url ?? '', $r['x']->link('live')?->url ?? '']));
    }

    public function render()
    {
        $actions = $this->access->canOpen() ? '<button type="button" class="btn" onclick="Livewire.dispatch(\'work-new\')">'.Icon::svg('plus').'New</button>' : '';

        return view('livewire.work-list')
            ->layout('layouts.pms', ['crumb' => 'Work', 'current' => 'work', 'actions' => new HtmlString($actions)])
            ->title('Projects & Campaigns');
    }
}
