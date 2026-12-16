<?php

namespace App\Livewire;

use App\Models\Campaign;
use App\Models\Rollout;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Client › Projects & Campaigns on /portal/work (2026-11-23; docs/ui-standards.md #20).
 * Layout = PMS-live Work list (tabs, toolbar, sortable table, pager, phone cards); what it shows = Meridian mockup
 * (pgProjects / workItems for a client): only campaigns with this client's own brands, counted on those brand tasks only.
 *   Tabs: Active · Going live this week · Needs attention · Done.
 *   Columns: Name · Progress (stage bar, "1/8 live") · Next go-live · Managed by · Needs attention · Last updated.
 * Read only: no New, no bulk select, no row actions. Archived or cancelled campaigns are not shown.
 */
class ClientWork extends Component
{
    public const SIZES = [10, 25, 50, 100];

    /** [key, label] (Meridian WL_TABS; a client never sees the Archived tab) */
    public const TABS = [['active', 'Active'], ['soon', 'Going Live This Week'], ['attention', 'Requires Attention'], ['done', 'Completed']];

    public const SORTS = ['next', 'name', 'prog', 'upd'];

    #[\Livewire\Attributes\Url(as: 'tab', history: false)]
    public string $tab = 'active';

    public string $q = '';

    public string $fLead = '';

    public string $sort = 'next';

    public int $dir = 1;

    public int $page = 1;

    public int $size = 10;

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('clientContact.client');
    }

    /** One row per campaign that has this client's brands (Meridian workItems). */
    #[Computed]
    public function rows(): Collection
    {
        $cid = $this->me->clientContact?->client_id;
        if (! $cid) {
            return collect();
        }
        $own = fn ($q) => $q->whereHas('brand', fn ($b) => $b->where('client_id', $cid));

        return Campaign::with(['members.user', 'opener', 'rollouts' => $own, 'rollouts.brand.client', 'rollouts.feature', 'rollouts.requirements.user', 'rollouts.logs.user'])
            ->where('is_archived', false)->where('status', '!=', 'cancelled')
            ->whereHas('rollouts', $own)->get()
            ->map(fn (Campaign $c) => $this->row($c))->values();
    }

    private function row(Campaign $c): array
    {
        $rs = $c->rollouts;                                   // only this client's brand tasks (see rows())
        $act = $rs->where('stage', '!=', 'On hold')->values();
        $live = $act->where('stage', 'Live')->count();
        $next = $act->filter(fn (Rollout $r) => ! $r->isLive() && $r->publish_at)->sortBy(fn (Rollout $r) => $r->publish_at->timestamp)->first();
        $late = $act->filter->isLate()->count();
        $test = $rs->filter(fn (Rollout $r) => $r->stage === 'Client testing' && ! $r->client_ok_at)->count();
        $need = $rs->filter->needsRequirements()->count();
        $weekEnd = today()->addDays(7)->endOfDay();
        // last change the client can see: a brand task step or a requirements version (else: when the campaign was opened)
        $upd = $rs->flatMap(fn (Rollout $r) => $r->logs->map(fn ($l) => [$l->created_at, $l->user]))
            ->concat($rs->flatMap(fn (Rollout $r) => $r->requirements->map(fn ($v) => [$v->created_at, $v->user])))
            ->filter(fn ($e) => $e[0] !== null)->sortByDesc(fn ($e) => $e[0]->timestamp)->first() ?? [$c->created_at ?? now(), $c->opener];

        return ['key' => 'c'.$c->id, 'x' => $c, 'name' => $c->name, 'clients' => $rs->map(fn ($r) => $r->brand?->client?->name)->filter()->unique()->values()->all(),
            'team' => $c->team(), 'rolls' => $rs, 'act' => $act->count(), 'live' => $live, 'pct' => $act->count() ? (int) round($live / $act->count() * 100) : 0,
            'next' => $next, 'done' => $act->isNotEmpty() && $live === $act->count(),
            'soon' => $act->contains(fn (Rollout $r) => ! $r->isLive() && $r->publish_at && $r->publish_at->between(now(), $weekEnd)),
            'att' => array_values(array_filter([
                $late ? ["{$late} overdue", 'c-red'] : null,
                $test ? ["{$test} waiting for client testing", 'c-amber'] : null,
                $need ? ["{$need} need requirements", 'c-violet'] : null,
            ])),
            'upd' => $upd];
    }

    public function inTab(array $r, string $tab): bool
    {
        return match ($tab) {
            'soon' => $r['soon'],
            'attention' => ! $r['done'] && $r['att'] !== [],
            'done' => $r['done'],
            default => ! $r['done'],
        };
    }

    /** Search (name, client, people) and the "Managed by" filter. */
    #[Computed]
    public function base(): Collection
    {
        $q = mb_strtolower(trim($this->q));

        return $this->rows->filter(fn ($r) => ($q === '' || str_contains(mb_strtolower(implode(' ', [$r['name'], ...$r['clients'], ...array_map(fn ($t) => $t[0]->name, $r['team'])])), $q))
            && ($this->fLead === '' || collect($r['team'])->contains(fn ($t) => (string) $t[0]->id === $this->fLead)))->values();
    }

    /** The tab, then the sort (Meridian default: next go-live, finished ones last). */
    #[Computed]
    public function list(): Collection
    {
        $cmp = match ($this->sort) {
            'name' => fn ($a, $b) => strnatcasecmp($a['name'], $b['name']),
            'prog' => fn ($a, $b) => ($a['pct'] <=> $b['pct']) ?: strnatcasecmp($a['name'], $b['name']),
            'upd' => fn ($a, $b) => $a['upd'][0] <=> $b['upd'][0],
            default => fn ($a, $b) => strcmp($a['done'] ? '~' : ($a['next']?->publish_at->format('Y-m-d H:i') ?? '9'), $b['done'] ? '~' : ($b['next']?->publish_at->format('Y-m-d H:i') ?? '9')),
        };

        return $this->base->filter(fn ($r) => $this->inTab($r, $this->tab))->sort(fn ($a, $b) => $cmp($a, $b) * $this->dir)->values();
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

    public function updated($name): void
    {
        if (in_array($name, ['q', 'fLead', 'size'], true)) {
            $this->page = 1;
        }
        if ($name === 'size' && ! in_array($this->size, self::SIZES, true)) {
            $this->size = 10;
        }
    }

    public function mount(): void
    {
        if (! in_array($this->tab, array_column(self::TABS, 0), true)) {   // a wrong ?tab= in the address
            $this->tab = 'active';
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, array_column(self::TABS, 0), true)) {
            $this->tab = $tab;
            $this->page = 1;
        }
    }

    /** Column headers. "Last updated" starts with the newest. */
    public function sortBy(string $key): void
    {
        if (! in_array($key, self::SORTS, true)) {
            return;
        }
        $this->dir = $this->sort === $key ? -$this->dir : ($key === 'upd' ? -1 : 1);
        $this->sort = $key;
        $this->page = 1;
    }

    /** Phones: the Sort select (value "key:direction"). */
    public function sortPick(string $value): void
    {
        [$key, $dir] = array_pad(explode(':', $value, 2), 2, '1');
        if (in_array($key, self::SORTS, true)) {
            $this->sort = $key;
            $this->dir = $dir === '-1' ? -1 : 1;
            $this->page = 1;
        }
    }

    /** "Managed by" popup: campaign id (only campaigns in this client's list). */
    public ?int $teamId = null;

    public function openTeam(int $id): void
    {
        $this->teamId = $this->rows->contains(fn ($r) => $r['x']->id === $id) ? $id : null;
    }

    public function closeTeam(): void
    {
        $this->teamId = null;
    }

    public function goPage(int $p): void
    {
        $this->page = max(1, min($p, $this->pages));
    }

    public function render()
    {
        return view('livewire.client-work')->layout('layouts.pms', ['crumb' => 'Work', 'current' => 'cwork'])->title('Campaigns');   // clients only have campaigns (user 2026-11-25)
    }

    public function clearFilters(): void
    {
        $this->reset('fLead');
        $this->page = 1;
    }
}
