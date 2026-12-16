<?php

namespace App\Livewire;

use App\Livewire\Concerns\WorkPopups;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\CampaignBrand;
use App\Models\LibraryFeature;
use App\Models\Rollout;
use App\Models\User;
use App\Support\Icon;
use App\Support\Notify;
use App\Support\RolloutRules;
use App\Support\WorkAccess;
use App\Support\WorkLog;
use App\Support\WorkPeople;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Work › one campaign (mock js/campaign.js + campaign-req.js), 2026-11-22.
 *  - Header like the project page; tabs Overview (stages + bar, team, links, schedule, requirements, prerequisites) ·
 *    Brand tasks (grid features × brands, or list; search, filters, select + bulk) · Activity (History)
 *  - Brand-task drawer: track, next step (needs people; testing needs a test link; Scheduled needs a go-live), hold, move back,
 *    details, edit, requirements summary, change history, share the form link, its own activity
 *  - Grid: + quick add (copy from another brand), Add feature, Add brand, brand dates, rename feature
 */
class CampaignPage extends Component
{
    use WorkPopups;

    public const TABS = [['overview', 'layout-dashboard', 'Overview'], ['grid', 'layout-grid', 'Brand tasks'], ['activity', 'clock', 'History']];

    public const GOLIVE = [['late', 'Overdue'], ['week', 'Next 7 days'], ['month', 'Next 30 days'], ['none', 'No go-live date']];

    #[Locked]
    public int $cid;

    /** The open tab: from the path, then kept in the page only (2026-11-25). */
    /** The tab stays in the address (?tab=), so a refresh stays on it (owner 2026-12-16). */
    #[\Livewire\Attributes\Url(as: 'tab', history: false)]
    public string $tab = 'overview';

    public string $q = '';

    /** Filters: stage, market, feature, who, golive, client */
    public array $flt = [];

    public bool $showF = false;

    public string $mode = 'grid';

    public bool $selecting = false;

    public array $sel = [];

    /** Feature tasks pop-up: who each task is assigned to, by task id (the pickers in the rows). */
    public array $ftw = [];

    /** The brand task form inside the drawer (owner 2026-12-11): same fields as the Edit pop-up, saved with one button. */
    public array $rf = [];

    public ?string $rferr = null;

    public string $sort = 'golive';

    /** The open brand-task drawer. */
    #[Locked]
    public ?int $rid = null;

    public array $roles = ['pms' => [], 'pics' => [], 'designers' => [], 'members' => []];

    public function mount(Campaign $campaign, ?string $tab = null, ?Rollout $roll = null): void
    {
        $this->cid = $campaign->id;
        abort_unless($this->access->canOpenOverview($this->campaign), 404);
        // owns a prerequisite but is not on the team: the Overview and nothing else (user 2026-11-25)
        abort_if($this->access->overviewOnly($this->campaign) && ($roll || ($tab !== null && $tab !== 'overview')), 404);
        $q = request()->query('tab');   // a refresh keeps the tab the person was on
        if (! $roll && ! $this->access->overviewOnly($this->campaign) && is_string($q) && in_array($q, array_column(self::TABS, 0), true)) {
            $tab = $q;
        }
        $this->tab = in_array($tab, array_column(self::TABS, 0), true) ? $tab : 'overview';
        // a link from the bell or Overview (/campaigns/{uuid}/grid/{brand task uuid}) opens that brand task
        if ($roll) {
            abort_if($roll->campaign_id !== $campaign->id, 404);
            $this->tab = 'grid';
            $this->viewRoll($roll->id);
        }
        // a campaign task from the bell (?ft=): its brand task, with the Tasks list open on it
        $ft = (int) request()->query('ft');
        if ($ft > 0 && ! $this->me->isClient()) {
            $t = \App\Models\FeatureTask::with('feature')->find($ft);
            if ($t && $t->feature?->campaign_id === $campaign->id) {
                $rid = $t->rollout_id ?: ($campaign->rollouts()->where('campaign_feature_id', $t->campaign_feature_id)->value('id'));
                $this->tab = 'grid';
                if ($rid) {
                    $this->viewRoll($rid);
                }
                $this->openFeatureTasks($t->campaign_feature_id, $rid ?: null);
                $this->js("history.replaceState(history.state, '', location.pathname)");
            }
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
    public function rules(): RolloutRules
    {
        return new RolloutRules($this->me);
    }

    #[Computed]
    public function campaign(): Campaign
    {
        return Campaign::with(['members.user.employee.department', 'campaignBrands.brand.client', 'features.tasks.assignee', 'links.adder', 'opener', 'featuresDoneBy',
            'rollouts.people.employee.department', 'rollouts.brand.client', 'rollouts.feature', 'rollouts.requirements.user', 'rollouts.logs.user', 'rollouts.clientOkBy'])
            ->findOrFail($this->cid);
    }

    /** Brand tasks this person sees (mock visRolls). */
    #[Computed]
    public function rolls(): Collection
    {
        $c = $this->campaign;

        return $this->access->seesAll($c) ? $c->rollouts : $c->rollouts->filter(fn ($r) => $r->people->contains('id', $this->me->id))->values();
    }

    /** Brands in the campaign, in brand order (mock campMarkets). */
    #[Computed]
    public function markets(): Collection
    {
        $c = $this->campaign;
        $ids = $c->campaignBrands->pluck('brand_id')->merge($c->rollouts->pluck('brand_id'))->unique();

        return Brand::with('client')->whereIn('id', $ids)->orderBy('id')->get();
    }

    /** Columns: all brands, or only those with my brand tasks (mock campCols). */
    #[Computed]
    public function cols(): Collection
    {
        return $this->access->seesAll($this->campaign) ? $this->markets : $this->markets->filter(fn ($b) => $this->rolls->contains('brand_id', $b->id))->values();
    }

    public function brandDates(int $bid): ?CampaignBrand
    {
        return $this->campaign->campaignBrands->firstWhere('brand_id', $bid);
    }

    #[Computed]
    public function roll(): ?Rollout
    {
        return $this->rid ? $this->campaign->rollouts->firstWhere('id', $this->rid) : null;
    }

    protected function find(string $key): ?Model
    {
        return $key === 'c'.$this->cid ? $this->campaign : null;
    }

    protected function afterChange(): void
    {
        unset($this->campaign, $this->rolls, $this->markets, $this->cols, $this->roll);
        if ($this->rid) {
            $this->fillRollForm();
        }
        if ($this->modal === 'ftasks') {
            $this->syncFtw();
        }
        // the page-head buttons sit outside this component: send the new set (user 2026-11-25)
        if (\App\Models\Campaign::find($this->cid ?? 0)) {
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
    public function refreshCampaign(): void
    {
        $this->afterChange();
    }

    #[On('campaign-tab')]
    #[Computed]
    public function overviewOnly(): bool
    {
        return $this->access->overviewOnly($this->campaign);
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

    #[On('campaign-act')]
    public function act(string $act): void
    {
        $k = 'c'.$this->cid;
        match ($act) {
            'edit' => $this->openEdit($k),
            'hold', 'restart', 'feat', 'undo', 'archive', 'restore' => $this->openStatus($act, $k),
            'delete' => $this->openDelete($k),
            'close' => $this->openCloseCampaign(),
            'reopen' => $this->reopenCampaign(),
            default => null,
        };
    }

    public function canManage(): bool
    {
        return $this->rules->canManage($this->campaign);
    }

    /* ===================== filters (mock cgMatch) ===================== */

    public function matches(): Collection
    {
        $q = mb_strtolower(trim($this->q));
        $F = $this->flt;
        $now = now();
        $c = $this->campaign;

        return $this->rolls->filter(function (Rollout $r) use ($q, $F, $now) {
            $pub = $r->publish_at;

            return ($q === '' || str_contains(mb_strtolower(implode(' ', [$r->title, $r->code(), $r->feature?->name, $r->brand?->label(), ...$r->people->pluck('name')])), $q))
                && (empty($F['stage']) || $r->stage === $F['stage'])
                && (empty($F['market']) || (string) $r->brand_id === (string) $F['market'])
                && (empty($F['feature']) || (string) $r->campaign_feature_id === (string) $F['feature'])
                && (empty($F['who']) || $r->people->contains('id', (int) $F['who']))
                && (empty($F['client']) || (string) $r->brand?->client_id === (string) $F['client'])
                && (empty($F['golive']) || ($F['golive'] === 'none' ? ! $pub && $r->stage !== 'Live'
                    : ! in_array($r->stage, ['Live', 'On hold'], true) && $pub
                        && ($F['golive'] === 'late' ? $pub->lt($now) : $pub->gte($now) && $pub->toDateString() <= today()->addDays($F['golive'] === 'week' ? 7 : 30)->toDateString())));
        })->values();
    }

    public function filtered(): bool
    {
        return $this->q !== '' || (bool) array_filter($this->flt);
    }

    public function setFilter(string $k, string $v): void
    {
        if (in_array($k, ['stage', 'market', 'feature', 'who', 'golive', 'client'], true)) {
            $this->flt[$k] = $v;
        }
    }

    public function clearFilters(): void
    {
        $this->q = '';
        $this->flt = [];
    }

    /** A step on the Campaign stages card: open Brand tasks filtered to that stage (owner 2026-12-10). */
    public function showStage(string $stage): void
    {
        if (! $this->overviewOnly && in_array($stage, Rollout::STAGES, true)) {
            $this->tab = 'grid';
            $this->flt = ['stage' => $stage];
        }
    }

    public function showLate(): void
    {
        $this->tab = 'grid';
        $this->flt = ['golive' => 'late'];
    }

    /* ===================== select + bulk ===================== */

    public function toggleSelecting(): void
    {
        $this->selecting = ! $this->selecting;
        $this->sel = [];
    }

    public function toggleSel(int $id): void
    {
        $this->sel = in_array($id, $this->sel, true) ? array_values(array_diff($this->sel, [$id])) : [...$this->sel, $id];
    }

    public function selMany(array $ids, bool $on): void
    {
        $ids = array_map('intval', $ids);
        $this->sel = $on ? array_values(array_unique([...$this->sel, ...$ids])) : array_values(array_diff($this->sel, $ids));
    }

    /** Run something on every selected brand task this person may move (mock cgApply). */
    private function apply(callable $fn, string $label): void
    {
        $c = $this->campaign;
        $done = $skip = 0;
        foreach ($this->sel as $id) {
            $r = $c->rollouts->firstWhere('id', $id);
            if (! $r || ! $this->rules->canMove($c, $r) || $fn($c, $r) === false) {
                $skip++;
            } else {
                $done++;
            }
        }
        $this->sel = [];
        $this->closeModal();
        $this->afterChange();
        $this->dispatch('toast', message: "{$label} {$done}".($skip ? " · {$skip} skipped" : ''), icon: 'check');
    }

    public function bulkNext(): void
    {
        $this->apply(fn ($c, $r) => $r->stage !== 'Live' && $this->rules->setStage($c, $r, RolloutRules::NEXT[$r->stage][0], ' (bulk)'), 'Moved to the next step:');
    }

    public function openBulk(string $kind): void
    {
        if (! $this->sel || ! in_array($kind, ['status', 'shift', 'assign', 'hold'], true)) {
            return;
        }
        if ($kind === 'assign' && ! $this->access->canAssign($this->campaign)) {
            $this->dispatch('toast', message: ProjectMilestones::NO_ASSIGN, icon: 'lock');

            return;
        }
        $this->openPopup('bulk-'.$kind, [], ['s' => 'In progress', 'n' => '3', 'who' => [], 'note' => '']);
    }

    public function saveBulk(): void
    {
        $kind = str_replace('bulk-', '', (string) $this->modal);
        if ($kind === 'status') {
            $s = (string) ($this->f['s'] ?? '');
            if (! in_array($s, array_diff(Rollout::STAGES, ['On hold']), true)) {
                $this->err = 'Pick a status.';

                return;
            }
            $this->apply(fn ($c, $r) => $this->rules->setStage($c, $r, $s, ' (bulk)'), "Set to {$s}:");
        } elseif ($kind === 'shift') {
            $n = (int) ($this->f['n'] ?? 0);
            if (! $n || abs($n) > 365) {
                $this->err = 'Enter a number of days, e.g. 3 or -2.';

                return;
            }
            $this->apply(function ($c, $r) use ($n) {
                if ($r->stage === 'Live' || ! $r->publish_at) {
                    return false;
                }
                $r->update(['publish_at' => $r->publish_at->addDays($n)]);
                RolloutRules::log($r, $this->me, 'Go-live moved by '.$n.' '.(abs($n) === 1 ? 'day' : 'days'));
                WorkLog::record($c, $this->me, 'Go-live moved', "{$r->title} · {$r->brand->label()} → ".$r->publish_at->format('d/m/y H:i'));
                Notify::send([...$r->people->pluck('id')->all(), $r->pic_id], 'warn', 'Go-live moved: '.$r->title, $r->brand->label().' · now '.$r->publish_at->format('d/m/y H:i').' · '.$c->name, 'roll', $r->id, $this->me);
            }, 'Moved:');
        } elseif ($kind === 'assign') {
            $valid = WorkPeople::everyone()->pluck('id')->all();
            $who = array_values(array_intersect(array_map('intval', $this->f['who'] ?? []), $valid));
            if (! $who || ! $this->access->canAssign($this->campaign)) {
                $this->err = 'Fill in "Add these people".';

                return;
            }
            $this->apply(fn ($c, $r) => $this->addPeople($c, $r, $who), 'Assigned:');
        } elseif ($kind === 'hold') {
            $note = trim((string) ($this->f['note'] ?? ''));
            if ($note === '') {
                $this->err = 'Fill in "Why are they on hold?".';

                return;
            }
            $this->apply(function ($c, $r) use ($note) {
                if (in_array($r->stage, ['On hold', 'Live'], true)) {
                    return false;
                }
                $r->update(['note' => mb_substr($note, 0, 2000), 'hold_since' => today()]);

                return $this->rules->setStage($c, $r, 'On hold');
            }, 'On hold:');
        }
    }

    /** Add people to a brand task; tell them. */
    private function addPeople(Campaign $c, Rollout $r, array $ids): bool
    {
        $add = array_values(array_diff($ids, $r->people->pluck('id')->all()));
        if (! $add) {
            return false;
        }
        $r->people()->attach($add);
        $names = User::whereIn('id', $add)->pluck('name')->implode(', ');
        RolloutRules::log($r, $this->me, "{$this->me->name} added {$names}");
        WorkLog::record($c, $this->me, 'Assigned', "{$r->title} · {$r->brand->label()} · +{$names}");
        Notify::send($add, 'act', 'You were given a brand task', "{$c->name} · {$r->title} · {$r->brand->label()}", 'roll', $r->id, $this->me);

        return true;
    }

    /* ===================== drawer (mock viewRoll) + its actions ===================== */

    #[On('open-roll')]
    public function viewRoll(int $id): void
    {
        if ($this->rolls->contains('id', $id) && $this->rules->canSee($this->campaign, $this->rolls->firstWhere('id', $id))) {
            $this->closeModal();
            $this->rid = $id;
            unset($this->roll);
            $this->fillRollForm();
        }
    }

    public function closeDrawer(): void
    {
        $this->rid = null;
        $this->closeModal();
    }

    private function current(): ?array
    {
        $c = $this->campaign;
        $r = $this->roll;

        return $r && $this->rules->canMove($c, $r) ? [$c, $r] : null;
    }

    /** Mock moveRoll: the step + a toast, the drawer stays open. */
    private function move(Campaign $c, Rollout $r, string $to, string $why = ''): void
    {
        if (($left = RolloutRules::prerequisiteBlock($c, $r, $to)) > 0) {
            \App\Support\Notify::prerequisiteReminder($c, $this->me);
            $this->dispatch('toast', message: "Finish the Prerequisites first: {$left} not Done. A brand task can go Live once they are all Done; the owners were reminded.", icon: 'list-checks');

            return;
        }
        if (! $this->rules->setStage($c, $r, $to, $why)) {
            $this->dispatch('toast', message: 'This step is not possible yet', icon: 'info');

            return;
        }
        $this->afterChange();
        $c = $this->campaign;
        $fDone = $c->rollouts->where('campaign_feature_id', $r->campaign_feature_id)->every(fn ($x) => $x->stage === 'Live');
        $cDone = $c->rollouts->every(fn ($x) => $x->stage === 'Live');
        $this->closeModal();
        $this->dispatch('toast', message: $to.($fDone && $to === 'Live' ? ' · '.$r->feature?->name.' is complete' : '').($cDone ? ' · campaign complete' : ''), icon: RolloutRules::ICON[$to]);
    }

    public function goNext(): void
    {
        if (! [$c, $r] = $this->current()) {
            return;
        }
        $to = RolloutRules::NEXT[$r->stage][0] ?? null;
        if (! $to) {
            return;
        }
        if (RolloutRules::needsTeam($r, $to)) {
            $this->access->canAssign($c) ? $this->openEditRoll(true) : $this->dispatch('toast', message: 'Nobody is on it yet. '.ProjectMilestones::NO_ASSIGN, icon: 'lock');

            return;
        }
        if ($to === 'Scheduled') {
            $this->openPopup('schedule', [], ['d' => $r->publish_at?->toDateString() ?? '', 't' => $r->publish_at?->format('H:i') ?? '10:00']);

            return;
        }
        if ($to === 'Client testing' && ! $r->staging_url) {
            $this->openPopup('testing', [], ['url' => '']);

            return;
        }
        $this->move($c, $r, $to);
    }

    public function saveTesting(): void
    {
        if (! [$c, $r] = $this->current()) {
            return;
        }
        $url = trim((string) ($this->f['url'] ?? ''));
        if (! preg_match('#^https?://\S+$#', $url) || mb_strlen($url) > 500) {
            $this->err = 'Enter a full link that starts with https://';

            return;
        }
        $r->update(['staging_url' => $url]);
        $this->move($c, $r->fresh('people', 'brand', 'feature'), 'Client testing');
    }

    public function saveSchedule(): void
    {
        if (! [$c, $r] = $this->current()) {
            return;
        }
        $d = (string) ($this->f['d'] ?? '');
        $t = (string) ($this->f['t'] ?? '10:00');
        if (! $this->isDate($d)) {
            $this->err = 'Fill in "Date".';

            return;
        }
        $r->update(['publish_at' => $d.' '.(preg_match('/^\d\d:\d\d$/', $t) ? $t : '10:00')]);
        $this->move($c, $r->fresh('people', 'brand', 'feature'), 'Scheduled');
    }

    /** Copy this brand task's description, requirements, person in charge and team to the other brands of the same feature (owner 2026-12-11). */
    public function openCopyTo(): void
    {
        $r = $this->roll;
        if ($r && $this->campaign->isLive() && $this->mayEditRoll(false) && $this->copyTargets($r)->isNotEmpty()) {
            $this->openPopup('copyto', [], ['to' => [], 'people' => '1']);
        }
    }

    /** Boxes of the same feature that have not started yet. */
    public function copyTargets(Rollout $r)
    {
        return $this->campaign->rollouts->where('campaign_feature_id', $r->campaign_feature_id)->where('stage', 'To do')->where('id', '!=', $r->id)->values();
    }

    public function saveCopyTo(): void
    {
        $r = $this->roll;
        if (! $r || ! $this->campaign->isLive() || ! $this->mayEditRoll(false)) {
            return;
        }
        $c = $this->campaign;
        $ids = array_map('intval', (array) ($this->f['to'] ?? []));
        $targets = $this->copyTargets($r)->whereIn('id', $ids);
        if ($targets->isEmpty()) {
            $this->err = 'Choose at least one brand.';

            return;
        }
        $withPeople = ($this->f['people'] ?? '1') === '1' && $this->access->canAssign($c);
        $src = $r->load('requirements', 'people');
        DB::transaction(function () use ($targets, $src, $withPeople, $c) {
            foreach ($targets as $t) {
                $t->update(['description' => $src->description ?: $t->description, 'copied_from_id' => $src->id] + ($withPeople ? ['pic_id' => $src->pic_id] : []));
                if ($src->requirements->isNotEmpty() && $t->requirements()->count() === 0) {
                    $t->requirements()->create(['version' => 1, 'user_id' => $this->me->id, 'fields' => $src->requirements->last()->fields, 'copied_from_rollout_id' => $src->id]);
                }
                if ($withPeople) {
                    $t->people()->sync($src->people->pluck('id'));
                }
                RolloutRules::log($t, $this->me, 'Copied from '.$src->brand->label());
            }
            WorkLog::record($c, $this->me, 'Brand task copied', "{$src->title} · {$src->brand->label()} → {$targets->count()} brand(s)");
        });
        $n = $targets->count();
        $this->popupDone("Copied to {$n} brand".($n > 1 ? 's' : ''), 'copy-plus');
    }

    public function openHold(): void
    {
        if ($this->current() && $this->roll->stage !== 'On hold') {
            $this->openPopup('hold-roll', [], ['note' => '']);
        }
    }

    public function saveHold(): void
    {
        if (! [$c, $r] = $this->current()) {
            return;
        }
        $note = trim((string) ($this->f['note'] ?? ''));
        if ($note === '') {
            $this->err = 'Fill in "Why is it on hold?".';

            return;
        }
        $r->update(['note' => mb_substr($note, 0, 2000), 'hold_since' => today()]);
        $this->move($c, $r, 'On hold');
    }

    public function stepBack(): void
    {
        if (! [$c, $r] = $this->current()) {
            return;
        }
        $i = array_search($r->stage, Rollout::STAGES, true);
        if ($i > 0 && $r->stage !== 'On hold' && $r->stage !== 'Live') {
            $this->move($c, $r, Rollout::STAGES[$i - 1], ' (moved back)');
        }
    }

    /** Brand task PIC (user 2026-11-25): one of the campaign's PICs (plus the one it has now). */
    public function rollPicOptions(): \Illuminate\Support\Collection
    {
        $c = $this->campaign;
        $ids = $c->members->where('role', 'pic')->pluck('user_id')->push($this->roll?->pic_id)->filter()->map(fn ($i) => (int) $i)->unique()->values();

        return User::with('employee.department')->whereIn('id', $ids)->get()->sortBy(fn ($u) => $ids->search($u->id))->values()
            ->map(fn ($u) => ['id' => $u->id, 'label' => $u->name.' · '.WorkPeople::line($u), 'group' => '']);
    }

    /** Who works on it: the people of the PIC's department (whoever is on it now stays while the PIC is the same). */
    public function rollWhoOptions(?int $picId = null): \Illuminate\Support\Collection
    {
        $r = $this->roll;
        $pic = $picId ?? (int) ($this->f['pic'] ?? 0);

        return WorkPeople::picDeptOptions($pic ?: null, $r && $pic === (int) $r->pic_id ? $r->people->pluck('id')->all() : []);
    }

    /** A new PIC → a new department: drop anyone who is not in it. */
    /** A person picked in a task row of the Tasks pop-up = reassign it. */
    public function updatedFtw($value, ?string $key = null): void
    {
        if ($key !== null) {
            $this->reassignFeatureTask((int) $key, (string) $value);
        }
        $this->syncFtw();
    }

    private function syncFtw(): void
    {
        $fe = $this->campaign->features->firstWhere('id', (int) ($this->f['fid'] ?? 0));
        $this->ftw = $fe ? $fe->tasks->mapWithKeys(fn ($t) => [(string) $t->id => (string) ($t->assignee_id ?? '')])->all() : [];
    }

    /** Same look as the PIC picker: name, then position · department (owner 2026-12-10). */
    public function featureTaskOptions(): Collection
    {
        return $this->featureTaskPeople()->load('employee.department')->map(fn ($u) => ['id' => $u->id, 'label' => $u->name.' · '.WorkPeople::line($u), 'group' => '']);
    }

    public function updatedF($value, ?string $key = null): void
    {
        // Add task: a feature from Templates brings its details along (owner 2026-12-10)
        if ($key === 'name' && $this->modal === 'feature' && trim((string) ($this->f['desc'] ?? '')) === '') {
            $lib = LibraryFeature::whereNull('archived_on')->whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $value))])->first();
            $this->f['desc'] = (string) ($lib?->description ?? '');
        }
        if ($key === 'pic' && $this->modal === 'edit-roll') {
            $ok = $this->rollWhoOptions()->pluck('id')->map(fn ($i) => (string) $i)->all();
            $this->f['who'] = array_values(array_intersect($this->f['who'] ?? [], $ok));
        }
    }

    /** Who can be put on a brand task from the drawer: the people already on this campaign (PM / PIC / Designer / Member), plus whoever is on it now. */
    public function rollTeamOptions(): \Illuminate\Support\Collection
    {
        $keep = $this->roll?->people->pluck('id')->all() ?? [];
        $ids = $this->campaign->members->pluck('user_id')->merge($keep)->unique()->values();

        return WorkPeople::workers()->filter(fn ($u) => $ids->contains($u->id))->map(fn ($u) => WorkPeople::option($u))->values();
    }

    /** A new PIC in the drawer form → their department: drop anyone who is not in it. */
    public function updatedRf($value, ?string $key = null): void
    {
        if ($key === 'pic') {
            $ok = $this->rollWhoOptions((int) $value)->pluck('id')->map(fn ($i) => (string) $i)->all();
            $this->rf['who'] = array_values(array_intersect($this->rf['who'] ?? [], $ok));
        }
    }

    /** Who may edit a brand task (checked on open AND on save, 2026-11-25): PM / PIC, a Designer who may assign, or — to start it — someone who may move it and assign people. */
    private function mayEditRoll(bool $start): bool
    {
        $c = $this->campaign;
        $r = $this->roll;

        return $r && ($this->canManage() || ($this->access->isDesigner($c) && $this->access->canAssign($c))
            || ($start && $this->rules->canMove($c, $r) && $this->access->canAssign($c)));
    }

    /** Edit details, or "Assign people to start" (thenStart; mock editRoll). */
    public function openEditRoll(bool $thenStart = false): void
    {
        $c = $this->campaign;
        $r = $this->roll;
        if (! $r || ! $c->isLive() || ! $this->mayEditRoll($thenStart)) {
            return;
        }
        $pics = $this->rollPicOptions();
        $this->openPopup('edit-roll', [], ['start' => $thenStart, 'pic' => (string) ($r->pic_id ?? ($pics->count() === 1 ? $pics[0]['id'] : '')), 'title' => $r->title, 'd' => $r->publish_at?->toDateString() ?? '', 't' => $r->publish_at?->format('H:i') ?? '10:00',
            'staging' => (string) $r->staging_url, 'prod' => (string) $r->live_url, 'desc' => (string) $r->description, 'who' => $r->people->pluck('id')->map(fn ($i) => (string) $i)->all()]);
    }

    /** The pop-up form (kept for the other entry points). */
    public function saveEditRoll(): void
    {
        $r = $this->roll;
        if (! $r || ! $this->campaign->isLive() || ! $this->mayEditRoll((bool) ($in['start'] ?? false))) {
            $this->closeModal();

            return;
        }
        $start = (bool) ($in['start'] ?? false);
        $err = $this->applyRollForm($this->f);
        if ($err) {
            $this->err = $err;

            return;
        }
        $start ? null : $this->popupDone('Saved');
    }

    /** The form inside the brand task drawer: everything on one screen, one Save (owner 2026-12-11). */
    public function saveRollInline(bool $start = false): void
    {
        $r = $this->roll;
        if (! $r || ! $this->campaign->isLive() || ! $this->mayEditRoll($start)) {
            return;
        }
        $this->rferr = $this->applyRollForm($this->rf + ['start' => $start]);
        if (! $this->rferr) {
            $this->afterChange();
            $this->fillRollForm();
            if (! $start) {
                $this->dispatch('toast', message: 'Saved', icon: 'check');
                $this->dispatch('work-changed');
            }
        }
    }

    public function fillRollForm(): void
    {
        $r = $this->roll;
        if (! $r || ! $this->campaign->isLive() || ! $this->mayEditRoll(false)) {
            $this->rf = [];

            return;
        }
        $this->rf = ['title' => $r->title, 'd' => $r->publish_at?->toDateString() ?? '', 't' => $r->publish_at?->format('H:i') ?? '10:00',
            'staging' => (string) $r->staging_url, 'prod' => (string) $r->live_url, 'desc' => (string) $r->description, 'charge' => (string) ($r->pic_id ?: ($r->people->first()?->id ?? ($this->campaign->members->where('role', 'pic')->count() === 1 ? $this->campaign->members->firstWhere('role', 'pic')->user_id : '')))];
        $this->rferr = null;
    }

    /** Validates and saves a brand task form; returns the error text, or null once saved (and moved on when it started the work). */
    private function applyRollForm(array $in): ?string
    {
        $c = $this->campaign;
        $r = $this->roll;
        $canAssign = $this->access->canAssign($c);
        $title = preg_replace('/\s+/', ' ', trim((string) ($in['title'] ?? '')));
        $d = (string) ($in['d'] ?? '');
        $t = (string) ($in['t'] ?? '10:00');
        $staging = trim((string) ($in['staging'] ?? ''));
        $prod = trim((string) ($in['prod'] ?? ''));
        $hasPic = array_key_exists('pic', $in);   // the drawer form has no PIC field: the box keeps its PIC
        $pic = (int) ($in['pic'] ?? 0);
        $hasCharge = array_key_exists('charge', $in);   // the drawer form: one person in charge (owner 2026-12-11)
        $charge = (int) ($in['charge'] ?? 0);
        $desc = trim((string) ($in['desc'] ?? ''));
        $valid = ($hasPic ? $this->rollWhoOptions($pic) : $this->rollTeamOptions())->pluck('id')->all();   // pop-up: the PIC's department (user 2026-11-25); drawer: the campaign's own team (owner 2026-12-11)
        if ($hasCharge) {
            // the team is the person in charge plus whoever does a task of this box; nobody else is touched
            $doers = \App\Models\FeatureTask::where('campaign_feature_id', $r->campaign_feature_id)->where(fn ($q) => $q->whereNull('rollout_id')->orWhere('rollout_id', $r->id))->whereNotNull('assignee_id')->pluck('assignee_id')->map(fn ($i) => (int) $i)->all();
            $who = $r->people->pluck('id')->all();
            if ($canAssign && $charge && in_array($charge, $valid, true)) {
                $old = (int) $r->pic_id;
                if ($old && $old !== $charge && ! in_array($old, $doers, true)) {
                    $who = array_values(array_diff($who, [$old]));
                }
                $who = array_values(array_unique([...$who, $charge]));
            }
        } else {
            $who = $canAssign ? array_values(array_intersect(array_map('intval', $in['who'] ?? []), $valid)) : $r->people->pluck('id')->all();
        }
        $bad = collect([$staging, $prod])->first(fn ($u) => $u !== '' && (! preg_match('#^https?://\S+$#', $u) || mb_strlen($u) > 500));
        $err = match (true) {
            $canAssign && $hasPic && Rollout::hasPicColumn() && ! $this->rollPicOptions()->contains('id', $pic) => 'Pick the PIC.',
            $canAssign && $hasCharge && $charge && ! in_array($charge, $valid, true) => 'Pick the person in charge from the campaign team.',
            $canAssign && $hasCharge && ($in['start'] ?? false) && ! $charge => 'Choose the person in charge.',
            $title === '' => 'Fill in "Name the brand uses".',
            mb_strlen($title) > 150 => 'Use at most 150 characters for the name.',
            $desc === '' => 'Fill in "Description".',
            mb_strlen($desc) > 2000 => 'Use at most 2000 characters for the description.',
            $d !== '' && ! $this->isDate($d) => 'Check the go-live date.',
            (bool) $bad => "This link must start with https:// : {$bad}",
            ! $who && ! in_array($r->stage, ['To do', 'On hold'], true) => 'Keep at least one person on it. Work has already started.',
            ($in['start'] ?? false) && ! $who => 'Fill in "Assign to".',
            default => null,
        };
        if ($err) {
            return $err;
        }
        $pub = $d !== '' ? Carbon::parse($d.' '.(preg_match('/^\d\d:\d\d$/', $t) ? $t : '10:00')) : null;
        $fmt = fn ($x) => $x ? $x->format('d/m/y H:i') : '—';
        $ch = [];
        if ($pub?->format('Y-m-d H:i') !== $r->publish_at?->format('Y-m-d H:i')) {
            $ch[] = 'go-live '.$fmt($r->publish_at).' → '.$fmt($pub);
            RolloutRules::log($r, $this->me, 'Go-live moved from '.$fmt($r->publish_at).' to '.$fmt($pub));
        }
        $before = $r->people->pluck('id')->all();
        $add = array_values(array_diff($who, $before));
        $rm = array_values(array_diff($before, $who));
        if ($add || $rm) {
            $names = fn ($ids) => User::whereIn('id', $ids)->pluck('name')->all();
            $txt = implode(', ', [...array_map(fn ($n) => '+'.$n, $names($add)), ...array_map(fn ($n) => '−'.$n, $names($rm))]);
            $ch[] = $txt;
            RolloutRules::log($r, $this->me, "Team: {$txt}");
        }
        if ($canAssign && $hasCharge && $charge && $charge !== (int) $r->pic_id) {
            $ch[] = 'In charge → '.User::find($charge)?->name;
        }
        if ($canAssign && $hasPic && $pic !== (int) $r->pic_id) {
            $ch[] = 'PIC → '.User::find($pic)?->name;
        }
        DB::transaction(function () use ($r, $title, $pub, $staging, $prod, $who, $canAssign, $pic, $desc, $hasPic, $hasCharge, $charge) {
            $r->update([...($canAssign && $hasPic && Rollout::hasPicColumn() ? ['pic_id' => $pic] : []), ...($canAssign && $hasCharge && $charge && Rollout::hasPicColumn() ? ['pic_id' => $charge] : []), 'title' => $title, 'publish_at' => $pub, 'staging_url' => $staging ?: null, 'live_url' => $prod ?: null, 'description' => $desc]);
            $r->people()->sync($who);
        });
        WorkLog::record($c, $this->me, 'Brand task edited', "{$title} · {$r->brand->label()}".($ch ? ' · '.implode(' · ', $ch) : ''));
        // everyone on the brand task (and whoever was taken off it) hears about the change (user 2026-11-25)
        Notify::send(array_diff([...$who, ...$rm, $r->fresh()->pic_id], $add), 'warn', 'Brand task edited: '.$title, $r->brand->label().($ch ? ' · '.implode(' · ', $ch) : '').' · '.$c->name, 'roll', $r->id, $this->me);
        if ($add) {
            Notify::send($add, 'act', 'You were given a brand task', "{$c->name} · {$title} · {$r->brand->label()}", 'roll', $r->id, $this->me);
        }
        if ($in['start'] ?? false) {
            $this->afterChange();
            $this->move($this->campaign, $this->campaign->rollouts->firstWhere('id', $r->id), 'In progress');
        }

        return null;
    }

    /** Fill in / update the requirements in a pop-up (owner 2026-12-10); the full page stays for the client's shared link. */
    public function openReq(): void
    {
        $r = $this->roll;
        if ($r && $this->rules->canEditRequirements($this->campaign, $r)) {
            $cur = $r->requirements->last()?->fields ?? [];
            $this->openPopup('req', [], collect(\App\Models\RolloutRequirement::FIELDS)->map(fn ($l, $k) => (string) ($cur[$k] ?? ''))->all());
        }
    }

    public function saveReq(): void
    {
        $r = $this->roll;
        $c = $this->campaign;
        if (! $r || ! $this->rules->canEditRequirements($c, $r)) {
            $this->closeModal();

            return;
        }
        $next = collect(\App\Models\RolloutRequirement::FIELDS)->map(fn ($l, $k) => mb_substr(trim((string) ($this->f[$k] ?? '')), 0, 5000))->all();
        $cur = $r->requirements->last()?->fields ?? [];
        $changed = collect(\App\Models\RolloutRequirement::FIELDS)->filter(fn ($l, $k) => ($cur[$k] ?? '') !== $next[$k])->count();
        if (! $changed) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $v = $r->requirements->count() + 1;
        $r->requirements()->create(['version' => $v, 'user_id' => $this->me->id, 'fields' => $next]);
        RolloutRules::log($r, $this->me, "{$this->me->name} updated the requirements (version {$v})");
        WorkLog::record($c, $this->me, 'Requirements updated', "{$r->title} · {$r->brand->label()} · version {$v} by {$this->me->name} · {$changed} ".($changed === 1 ? 'thing' : 'things').' changed');
        $this->popupDone("Saved as version {$v} · the team is told", 'save');
    }

    /** Change history of the requirements (mock reqHistory). */
    public function openHistory(): void
    {
        if ($this->roll) {
            $this->openPopup('history', []);
        }
    }

    /** Share the requirements form (mock shareReqLink). */
    public function openShare(): void
    {
        $r = $this->roll;
        if ($r && $this->canManage()) {
            $this->openPopup('share', []);
            WorkLog::record($this->campaign, $this->me, 'Form link shared', "{$r->title} · {$r->brand->label()} · ".($r->brand->client?->name ?? ''));
        }
    }

    /* ===================== grid actions ===================== */

    /** + in an empty box: copy this feature for another brand (mock quickAdd). */
    public function openQuickAdd(int $fid, int $bid): void
    {
        $c = $this->campaign;
        if (! $this->canManage() || ! $c->isLive() || ! $c->features->contains('id', $fid) || $c->rollouts->contains(fn ($r) => $r->campaign_feature_id === $fid && $r->brand_id === $bid)) {
            return;
        }
        $src = $c->rollouts->firstWhere('campaign_feature_id', $fid);
        $pub = $src?->publish_at ?? $this->brandDates($bid)?->go_live_at;
        $this->openPopup('quick', [], ['fid' => $fid, 'bid' => $bid, 'src' => $src?->id, 'title' => $src?->title ?? $c->features->firstWhere('id', $fid)->name,
            'd' => $pub?->toDateString() ?? '', 't' => $pub?->format('H:i') ?? '10:00', 'copy' => 'yes']);
    }

    public function saveQuickAdd(): void
    {
        $c = $this->campaign;
        $fid = (int) ($this->f['fid'] ?? 0);
        $bid = (int) ($this->f['bid'] ?? 0);
        $brand = Brand::find($bid);
        if (! $this->canManage() || ! $c->isLive() || ! $brand || ! $c->features->contains('id', $fid) || $c->rollouts->contains(fn ($r) => $r->campaign_feature_id === $fid && $r->brand_id === $bid)) {
            $this->closeModal();

            return;
        }
        $title = preg_replace('/\s+/', ' ', trim((string) ($this->f['title'] ?? '')));
        $d = (string) ($this->f['d'] ?? '');
        if ($title === '' || mb_strlen($title) > 150) {
            $this->err = 'Fill in "Name the brand uses".';

            return;
        }
        if ($d !== '' && ! $this->isDate($d)) {
            $this->err = 'Check the go-live date.';

            return;
        }
        $src = ($this->f['src'] ?? null) ? $c->rollouts->firstWhere('id', (int) $this->f['src']) : null;
        $r = DB::transaction(function () use ($c, $fid, $bid, $title, $d, $src) {
            $r = $c->rollouts()->create(['campaign_feature_id' => $fid, 'brand_id' => $bid, 'title' => $title, 'stage' => 'To do',
                'description' => $src?->description ?: $c->features->firstWhere('id', $fid)?->description,
                'publish_at' => $d !== '' ? $d.' '.(preg_match('/^\d\d:\d\d$/', (string) ($this->f['t'] ?? '')) ? $this->f['t'] : '10:00') : null, 'copied_from_id' => $src?->id]);
            if ($src && $this->access->canAssign($c)) {
                $r->people()->sync($src->people->pluck('id'));
            }
            if ($src && ($this->f['copy'] ?? 'yes') === 'yes' && $src->requirements->isNotEmpty()) {
                $r->requirements()->create(['version' => 1, 'user_id' => $this->me->id, 'fields' => $src->requirements->last()->fields, 'copied_from_rollout_id' => $src->id]);
            }
            CampaignBrand::firstOrCreate(['campaign_id' => $c->id, 'brand_id' => $bid]);
            RolloutRules::log($r, $this->me, $src ? 'Copied from '.$src->brand->label() : 'Created');

            return $r;
        });
        WorkLog::record($c, $this->me, 'Brand task added', "{$title} · {$brand->label()}");
        $this->popupDone('Added for '.$brand->label(), 'copy-plus');
        $this->viewRoll($r->id);
    }

    public function openAddFeature(): void
    {
        if ($this->canManage() && $this->campaign->isLive()) {
            $this->openPopup('feature', [], ['name' => '', 'desc' => '', 'keep' => true, 'ms' => [], 'd' => '', 't' => '10:00']);
        }
    }

    /** The feature row with this name (any case), if the campaign has one: Add feature fills its empty boxes (user 2026-11-25). */
    public function sameFeature(string $name): ?\App\Models\CampaignFeature
    {
        $n = mb_strtolower(preg_replace('/\s+/', ' ', trim($name)));

        return $n === '' ? null : $this->campaign->features->first(fn ($fe) => mb_strtolower($fe->name) === $n);
    }

    /** Brands that already have this feature: one brand task per feature and brand, so they cannot be ticked again. */
    public function featureBrands(string $name): array
    {
        $fe = $this->sameFeature($name);

        return $fe ? $this->campaign->rollouts->where('campaign_feature_id', $fe->id)->pluck('brand_id')->map(fn ($i) => (int) $i)->all() : [];
    }

    public function saveFeature(): void
    {
        $c = $this->campaign;
        if (! $this->canManage() || ! $c->isLive()) {
            $this->closeModal();

            return;
        }
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $ms = array_values(array_intersect(array_map('intval', $this->f['ms'] ?? []), $this->markets->pluck('id')->all()));
        $d = (string) ($this->f['d'] ?? '');
        $desc = trim((string) ($this->f['desc'] ?? ''));
        if (mb_strlen($desc) > 1000) {
            $this->err = 'Use at most 1000 characters for the details.';

            return;
        }
        if ($name === '' || mb_strlen($name) > 100 || ! $ms) {
            $this->err = 'Name the feature and tick at least one brand.';

            return;
        }
        if ($d !== '' && ! $this->isDate($d)) {
            $this->err = 'Check the go-live date.';

            return;
        }
        // same name → the same row: only its empty boxes are filled (one brand task per feature and brand), 2026-11-25
        $same = $this->sameFeature($name);
        $ms = array_values(array_diff($ms, $this->featureBrands($name)));
        if (! $ms) {
            $this->err = ($same?->name ?? $name).' already has a brand task for every brand you ticked.';

            return;
        }
        $made = [];
        DB::transaction(function () use ($c, $name, $desc, $ms, $d, $same, &$made) {
            $feat = $same ?? $c->features()->create(['name' => $name, 'description' => $desc !== '' ? $desc : null]);
            if (! $same && ! empty($this->f['keep']) && ! LibraryFeature::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
                LibraryFeature::create(['name' => $name, 'description' => $desc !== '' ? $desc : null, 'created_by' => $this->me->id, 'created_on' => today()]);
            }
            foreach ($ms as $bid) {
                $r = $c->rollouts()->create(['campaign_feature_id' => $feat->id, 'brand_id' => $bid, 'title' => $name, 'stage' => 'To do', 'description' => $feat->description,
                    'publish_at' => $d !== '' ? $d.' '.(preg_match('/^\d\d:\d\d$/', (string) ($this->f['t'] ?? '')) ? $this->f['t'] : '10:00') : null]);
                RolloutRules::log($r, $this->me, 'Created');
                $made[] = $r->id;
            }
        });
        $name = $same?->name ?? $name;
        $labels = Brand::whereIn('id', $ms)->get()->map->label()->implode(', ');
        WorkLog::record($c, $this->me, 'Feature added', $name.' · '.$labels);
        // the bell: PM / PIC / Designer are told to add members so the work can start (user 2026-11-25)
        Notify::send($c->members->whereIn('role', ['pm', 'pic', 'designer'])->pluck('user_id')->all(), 'act',
            "{$this->me->name} added {$name} for {$labels}", 'Add members to start · '.$c->name, 'roll', $made[0] ?? null, $this->me);
        $this->popupDone("{$name} added for ".count($ms).' brand'.(count($ms) > 1 ? 's' : '').($same ? ' (same row)' : ''));
    }

    public function libraryNames(): Collection
    {
        return LibraryFeature::whereNull('archived_on')->orderBy('id')->pluck('name');
    }

    public function freeBrands(): Collection
    {
        return Brand::with('client')->whereNotIn('id', $this->markets->pluck('id'))->orderBy('id')->get();
    }

    public function openAddBrands(): void
    {
        if (! $this->canManage() || ! $this->campaign->isLive()) {
            return;
        }
        if ($this->freeBrands()->isEmpty()) {
            $this->dispatch('toast', message: 'Every brand is already in this campaign. Add new brands on the Clients page.', icon: 'info');

            return;
        }
        $this->openPopup('brands', [], ['brands' => []]);
    }

    public function saveBrands(): void
    {
        $c = $this->campaign;
        $ids = array_values(array_intersect(array_map('intval', $this->f['brands'] ?? []), $this->freeBrands()->pluck('id')->all()));
        if (! $this->canManage() || ! $this->campaign->isLive() || ! $ids) {
            $this->err = $this->canManage() ? 'Fill in "Brands".' : null;
            if (! $this->canManage()) {
                $this->closeModal();
            }

            return;
        }
        foreach ($ids as $bid) {
            CampaignBrand::firstOrCreate(['campaign_id' => $c->id, 'brand_id' => $bid]);
        }
        WorkLog::record($c, $this->me, 'Brand added', Brand::whereIn('id', $ids)->get()->map->label()->implode(', '));
        $this->popupDone('Brand added');
    }

    public function brandOptions(): Collection
    {
        return $this->freeBrands()->map(fn ($b) => ['id' => $b->id, 'label' => $b->label(), 'group' => $b->client?->name ?? '—']);
    }

    public function openBrandDates(int $bid): void
    {
        if (! $this->canManage() || ! $this->campaign->isLive() || ! $this->markets->contains('id', $bid)) {
            return;
        }
        $cb = $this->brandDates($bid);
        $this->openPopup('dates', [], ['bid' => $bid, 'ld' => $cb?->go_live_at?->toDateString() ?? '', 'lt' => $cb?->go_live_at?->format('H:i') ?? '10:00',
            'dd' => $cb?->deadline_at?->toDateString() ?? '', 'dt' => $cb?->deadline_at?->format('H:i') ?? '18:00']);
    }

    public function saveBrandDates(): void
    {
        $c = $this->campaign;
        $bid = (int) ($this->f['bid'] ?? 0);
        $brand = $this->markets->firstWhere('id', $bid);
        if (! $this->canManage() || ! $this->campaign->isLive() || ! $brand) {
            $this->closeModal();

            return;
        }
        $dd = (string) ($this->f['dd'] ?? '');
        if ($dd !== '' && ! $this->isDate($dd)) {
            $this->err = 'Check the deadline date.';

            return;
        }
        $due = $dd !== '' ? $dd.' '.(preg_match('/^\d\d:\d\d$/', (string) ($this->f['dt'] ?? '')) ? $this->f['dt'] : '18:00') : null;
        CampaignBrand::updateOrCreate(['campaign_id' => $c->id, 'brand_id' => $bid], ['deadline_at' => $due]);
        WorkLog::record($c, $this->me, 'Brand deadline changed', $brand->label().' · deadline '.($due ? date('d/m/y H:i', strtotime($due)) : '—'));
        $this->popupDone('Deadline saved');
    }

    /* ===================== Feature tasks: a small to-do list inside each feature (owner 2026-12-10) ===================== */

    /** $rid = opened from one brand box: shows that brand's tasks and the shared ones, and new tasks default to that brand (owner 2026-12-11). */
    public function openFeatureTasks(int $fid, ?int $rid = null, string $mode = '', int $tid = 0): void
    {
        $fe = $this->campaign->features->firstWhere('id', $fid);
        if ($fe && ! $this->me->isClient()) {
            $rid = $rid && $this->campaign->rollouts->where('campaign_feature_id', $fid)->contains('id', $rid) ? $rid : null;
            $this->openPopup('ftasks', [], ['fid' => $fid, 'bid' => $rid ?? '', 'scope' => $rid ? 'brand' : 'all', 'name' => '', 'desc' => '', 'who' => '', 'd' => '', 'mode' => in_array($mode, ['add', 'edit'], true) ? $mode : '']);
            $this->syncFtw();
            if ($mode === 'edit') {   // the pencil on one task: only that task's form opens (owner 2026-12-15)
                $this->editFeatureTask($tid);
                if (empty($this->f['eid'])) {
                    $this->closeModal();
                }
            }
        }
    }

    /** Who a feature task can be given to: the whole campaign team, i.e. PM / PIC / Designers and everyone on its brand tasks (same people as the Team card). */
    public function featureTaskPeople(): Collection
    {
        $c = $this->campaign;
        $ids = $c->members->pluck('user_id')->merge($c->rollouts->flatMap(fn ($r) => $r->people->pluck('id')))->unique()->values();

        return User::whereIn('id', $ids)->where('is_active', true)->orderBy('name')->get();
    }

    private function featureOf(): ?\App\Models\CampaignFeature
    {
        return $this->me->isClient() ? null : $this->campaign->features->firstWhere('id', (int) ($this->f['fid'] ?? 0));
    }

    /** Staff on the campaign (its team, or the people of one of the feature's brand boxes) may add a task for themself (owner 2026-12-16); the PM / PIC reviews it when it is done. */
    public function canAddOwnFeatureTask(): bool
    {
        if ($this->me->isClient() || ! $this->campaign->isLive()) {
            return false;
        }
        $c = $this->campaign;

        return $c->members->contains('user_id', $this->me->id)
            || $c->rollouts->contains(fn ($r) => $r->people->contains('id', $this->me->id));   // the same people the Team card lists: the team and everyone on a brand task
    }

    /** True when this person can only add tasks for themself. */
    public function ownFeatureTasksOnly(): bool
    {
        return ! $this->canManage() && $this->canAddOwnFeatureTask();
    }

    public function addFeatureTask(): void
    {
        $fe = $this->featureOf();
        $own = $this->ownFeatureTasksOnly();
        if (! $fe || ! ($this->canManage() || $own) || ! $this->campaign->isLive() || ($own && ! empty($this->f['eid']))) {
            return;
        }
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $desc = trim((string) ($this->f['desc'] ?? ''));
        $who = $own ? $this->me->id : (int) ($this->f['who'] ?? 0);
        $d = (string) ($this->f['d'] ?? '');
        $link = trim((string) ($this->f['link'] ?? ''));
        $this->err = match (true) {
            mb_strlen($link) > 1000 => 'Use at most 1000 characters for the material.',
            $name === '' => 'Fill in "Task name".',
            mb_strlen($name) > 200 => 'Use at most 200 characters for the task name.',
            $desc === '' => 'Fill in "Description".',
            mb_strlen($desc) > 1000 => 'Use at most 1000 characters for the description.',
            ! $who => 'Choose who it is for in "Assign to".',
            ! $own && ! $this->featureTaskPeople()->contains('id', $who) => 'Pick someone from the campaign team.',
            $d === '' => 'Fill in "Due date".',
            ! $this->isDate($d) => 'Check the due date.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        if (! empty($this->f['eid'])) {
            $this->saveFeatureTaskEdit($fe, (int) $this->f['eid'], $name, $desc, $who, $d);

            return;
        }
        $rid = ($this->f['scope'] ?? 'all') === 'brand' && ! empty($this->f['bid']) && $this->campaign->rollouts->where('campaign_feature_id', $fe->id)->contains('id', (int) $this->f['bid']) ? (int) $this->f['bid'] : null;
        $made = $fe->tasks()->create(['rollout_id' => $rid, 'name' => $name, 'description' => $desc, 'assignee_id' => $who, 'due_date' => $d, 'ref_link' => $link !== '' ? $link : null, 'created_by' => $this->me->id]);
        $this->joinBrandTeam($made);
        WorkLog::record($this->campaign, $this->me, 'Feature task added', "{$fe->name}".($rid ? ' · '.$this->campaign->rollouts->firstWhere('id', $rid)?->brand?->label() : ' · all brands')." · {$name}");
        Notify::send($who, 'act', "{$this->me->name} gave you a task: {$name}", "{$this->campaign->name} · {$fe->name}", 'ftask', $made->id, $this->me);
        Notify::send(array_diff(\App\Support\FeatureTaskFlow::audience($made), [$who]), 'info', "{$this->me->name} added a task: {$name}", "{$this->campaign->name} · {$fe->name}", 'ftask', $made->id, $this->me);   // shows in My Tasks too (owner 2026-12-10)
        $this->f['name'] = $this->f['desc'] = $this->f['who'] = $this->f['d'] = $this->f['link'] = '';
        $this->err = null;
        if (($this->f['mode'] ?? '') === 'add') {   // opened with "Add task": one task, then back to the brand box
            $this->closeModal();
        }
        $this->afterChange();
    }

    /** Giving someone a task also puts them on the team of the brand box it is for (every box of the feature for a shared task), so nobody is assigned twice (owner 2026-12-11). */
    private function joinBrandTeam(\App\Models\FeatureTask $t): void
    {
        if (! $t->assignee_id) {
            return;
        }
        // one brand's task: that brand's team; a shared task: the team of every brand box of the feature
        $boxes = $t->rollout_id ? \App\Models\Rollout::whereKey($t->rollout_id)->get() : \App\Models\Rollout::where('campaign_feature_id', $t->campaign_feature_id)->get();
        foreach ($boxes as $r) {
            $r->people()->syncWithoutDetaching([$t->assignee_id]);
        }
    }

    /** Pencil on an open task: the add form fills with it and saves as an edit. */
    public function editFeatureTask(int $id): void
    {
        $t = $this->featureOf()?->tasks->firstWhere('id', $id);
        if (! $t || $t->isDone() || ! $this->canManage() || ! $this->campaign->isLive()) {
            return;
        }
        $this->f = ['fid' => $t->campaign_feature_id, 'eid' => $t->id, 'name' => $t->name, 'desc' => (string) $t->description, 'who' => (string) $t->assignee_id, 'd' => $t->due_date?->toDateString() ?? '', 'link' => (string) $t->ref_link, 'mode' => $this->f['mode'] ?? '', 'bid' => $this->f['bid'] ?? '', 'scope' => $this->f['scope'] ?? 'all'];
        $this->err = null;
    }

    public function cancelFeatureTaskEdit(): void
    {
        if (($this->f['mode'] ?? '') === 'edit') {   // opened from one task's pencil: done or cancelled means close
            $this->closeModal();

            return;
        }
        $this->f = ['fid' => $this->f['fid'] ?? 0, 'name' => '', 'desc' => '', 'who' => '', 'd' => '', 'link' => '', 'mode' => $this->f['mode'] ?? '', 'bid' => $this->f['bid'] ?? '', 'scope' => $this->f['scope'] ?? 'all'];
        $this->err = null;
    }

    /** Save the edit: what changed goes to History, and the people on the task are told (a new assignee is asked, the old one hears it moved). */
    private function saveFeatureTaskEdit(\App\Models\CampaignFeature $fe, int $id, string $name, string $desc, int $who, string $d): void
    {
        $t = $fe->tasks->firstWhere('id', $id);
        if (! $t || $t->isDone()) {
            $this->cancelFeatureTaskEdit();

            return;
        }
        $ch = [];
        $changed = false;
        if ($name !== $t->name) {
            $ch[] = "name “{$t->name}” → “{$name}”";
        }
        if ($desc !== (string) $t->description) {
            $ch[] = 'description changed';
        }
        if ($d !== ($t->due_date?->toDateString() ?? '')) {
            $ch[] = 'due '.($t->due_date?->format('d/m/y') ?? '—').' → '.date('d/m/y', strtotime($d));
        }
        $link = trim((string) ($this->f['link'] ?? ''));
        if ($link !== (string) $t->ref_link) {
            $ch[] = 'material changed';
        }
        $old = $t->assignee_id;
        $names = fn ($i) => $i ? (User::find($i)?->name ?? '—') : 'Not assigned';
        if ($who !== $old) {
            $ch[] = 'assigned '.$names($old).' → '.$names($who);
        }
        if (! $ch) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $t->update(['name' => $name, 'description' => $desc, 'assignee_id' => $who, 'due_date' => $d, 'ref_link' => $link !== '' ? $link : null] + ($who !== $old ? ['status' => 'Not started', 'submitted_at' => null] : []));
        $this->joinBrandTeam($t);
        $c = $this->campaign;
        $sub = "{$c->name} · {$fe->name}";
        WorkLog::record($c, $this->me, 'Feature task edited', "{$fe->name} · {$name} · ".implode(' · ', $ch));
        if ($who !== $old) {   // a new person is asked; the old person and the giver hear it moved
            Notify::send($who, 'act', "{$this->me->name} gave you a task: {$name}", $sub, 'ftask', $t->id, $this->me);
            Notify::send(array_diff([$old, ...\App\Support\FeatureTaskFlow::audience($t)], [$who]), 'info', "Task moved: {$name}", "Now with {$names($who)} · {$sub}", 'ftask', $t->id, $this->me);
        } else {   // the same person keeps it: they and the giver hear what changed
            Notify::send([$old, ...\App\Support\FeatureTaskFlow::audience($t)], 'warn', "{$this->me->name} edited a task: {$name}", implode(' · ', $ch).' · '.$sub, 'ftask', $t->id, $this->me);
        }
        $this->cancelFeatureTaskEdit();
        $this->afterChange();
    }

    /* The life of a feature task (same as a project task, owner 2026-12-11): see App\Support\FeatureTaskFlow */

    private function featureTaskFor(int $id): ?\App\Models\FeatureTask
    {
        return $this->featureOf()?->tasks->firstWhere('id', $id);
    }

    public function startFeatureTask(int $id): void
    {
        $t = $this->featureTaskFor($id);
        if ($t && \App\Support\FeatureTaskFlow::start($t, $this->me)) {
            $this->afterChange();
        }
    }

    public function acceptFeatureTask(int $id): void
    {
        $t = $this->featureTaskFor($id);
        if ($t && \App\Support\FeatureTaskFlow::accept($t, $this->me, $this->canManage())) {
            $this->afterChange();
        }
    }

    public function decideFeatureExtension(int $id, bool $approve): void
    {
        $t = $this->featureTaskFor($id);
        if ($t && \App\Support\FeatureTaskFlow::decideExtension($t, $this->me, $approve, $this->canManage())) {
            $this->afterChange();
        }
    }

    public function clearFeatureFlag(int $id): void
    {
        $t = $this->featureTaskFor($id);
        if ($t && \App\Support\FeatureTaskFlow::clearFlag($t, $this->me, $this->canManage())) {
            $this->afterChange();
        }
    }

    /** Return (from In review) and Reopen (from Done) ask for a reason first: a small box under the task. */
    public function askFeatureReason(int $id, string $mode): void
    {
        $t = $this->featureTaskFor($id);
        $ok = $t && match ($mode) {
            'return' => \App\Support\FeatureTaskFlow::canReview($t, $this->me, $this->canManage()),
            'reopen' => \App\Support\FeatureTaskFlow::canReopen($t, $this->me, $this->canManage()),
            'submit' => \App\Support\FeatureTaskFlow::canSubmit($t, $this->me),
            'flag' => \App\Support\FeatureTaskFlow::canFlag($t, $this->me, $this->canManage()),
            'ext' => \App\Support\FeatureTaskFlow::canAskExtension($t, $this->me),
            'comments' => \App\Support\FeatureTaskFlow::canComment($t, $this->me, $this->canManage()),
            default => false,
        };
        if ($ok) {
            $this->f = ['fid' => $t->campaign_feature_id, 'bid' => $this->f['bid'] ?? '', 'scope' => $this->f['scope'] ?? 'all', 'name' => '', 'desc' => '', 'who' => '', 'd' => '', 'rid' => $id, 'rmode' => $mode, 'reason' => '', 'links' => '', 'cat' => '', 'days' => '', 'extreason' => config('pms.ext_reasons')[0], 'details' => ''];
            $this->err = null;
        }
    }

    /** Post the comment typed in the open task's Comments box (the box stays open). */
    public function postFeatureComment(): void
    {
        $t = $this->featureTaskFor((int) ($this->f['rid'] ?? 0));
        if (! $t || ($this->f['rmode'] ?? '') !== 'comments') {
            return;
        }
        $r = \App\Support\FeatureTaskFlow::comment($t, $this->me, (string) ($this->f['reason'] ?? ''), $this->canManage());
        if ($r !== true) {
            $this->err = $r;

            return;
        }
        $this->err = null;
        $this->f['reason'] = '';
        $this->dispatch('toast', message: 'Comment posted · the team is told', icon: 'message-square');
    }

    public function cancelFeatureReason(): void
    {
        $this->cancelFeatureTaskEdit();
    }

    public function confirmFeatureReason(): void
    {
        $t = $this->featureTaskFor((int) ($this->f['rid'] ?? 0));
        $reason = trim((string) ($this->f['reason'] ?? ''));
        if (! $t) {
            return;
        }
        $mode = $this->f['rmode'] ?? '';
        if ($mode === 'ext') {   // asking for more time: days, a reason and details (the reviewer decides)
            $r = \App\Support\FeatureTaskFlow::askExtension($t, $this->me, (int) round((float) ($this->f['days'] ?? 0)), (string) ($this->f['extreason'] ?? ''), (string) ($this->f['details'] ?? ''));
            if (is_string($r)) {
                $this->err = $r;

                return;
            }
            $this->cancelFeatureTaskEdit();
            if ($r) {
                $this->afterChange();
            }

            return;
        }
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) {
            $this->err = $mode === 'submit' ? 'Say what was delivered, in 5 to 1000 characters.' : ($mode === 'flag' ? 'Say what happened, in 5 to 1000 characters.' : 'Write the reason in 5 to 1000 characters.');

            return;
        }
        $done = false;
        if ($mode === 'flag') {
            if (! in_array($this->f['cat'] ?? '', config('pms.flag_causes'), true)) {
                $this->err = 'Choose a cause.';

                return;
            }
            $done = \App\Support\FeatureTaskFlow::flag($t, $this->me, $this->f['cat'], $reason, $this->canManage());
        } elseif ($mode === 'submit') {
            $links = \App\Support\FeatureTaskFlow::readLinks((string) ($this->f['links'] ?? ''));
            if (is_string($links)) {
                $this->err = $links;

                return;
            }
            $done = \App\Support\FeatureTaskFlow::submit($t, $this->me, $reason, $links);
        } else {
            $done = $mode === 'reopen'
                ? \App\Support\FeatureTaskFlow::reopen($t, $this->me, $reason, $this->canManage())
                : \App\Support\FeatureTaskFlow::sendBack($t, $this->me, $reason, $this->canManage());
        }
        $this->cancelFeatureTaskEdit();
        if ($done) {
            $this->afterChange();
        }
    }

    /** Give a feature task to someone else (or to nobody): the new person, the old person and the giver are told. */
    public function reassignFeatureTask(int $id, string $to): void
    {
        $fe = $this->featureOf();
        $t = $fe?->tasks->firstWhere('id', $id);
        $new = (int) $to ?: null;
        if (! $t || ! $this->canManage() || ! $this->campaign->isLive() || $t->isDone() || $new === $t->assignee_id) {
            return;
        }
        if ($new && ! $this->featureTaskPeople()->contains('id', $new)) {
            return;
        }
        $old = $t->assignee_id;
        $t->update(['assignee_id' => $new, 'status' => 'Not started', 'submitted_at' => null]);
        $this->joinBrandTeam($t);
        $names = fn ($i) => $i ? (User::find($i)?->name ?? '—') : 'Not assigned';
        WorkLog::record($this->campaign, $this->me, 'Feature task reassigned', "{$fe->name} · {$t->name} · {$names($old)} → {$names($new)}");
        $sub = "{$this->campaign->name} · {$fe->name}";
        Notify::send($new, 'act', "{$this->me->name} gave you a task: {$t->name}", $sub, 'ftask', $t->id, $this->me);
        Notify::send(array_diff([$old, ...\App\Support\FeatureTaskFlow::audience($t)], [$new]), 'info', "Task moved: {$t->name}", "Now with {$names($new)} · {$sub}", 'ftask', $t->id, $this->me);
        $this->afterChange();
    }

    public function deleteFeatureTask(int $id): void
    {
        $fe = $this->featureOf();
        $t = $fe?->tasks->firstWhere('id', $id);
        if (! $t || ! $this->canManage() || ! $this->campaign->isLive()) {
            return;
        }
        $aud = \App\Support\FeatureTaskFlow::audience($t);
        $t->delete();
        if (($this->f['mode'] ?? '') === 'edit') {
            $this->closeModal();
        }
        WorkLog::record($this->campaign, $this->me, 'Feature task removed', "{$fe->name} · {$t->name}");
        Notify::send([...$aud, $t->assignee_id], 'warn', "{$this->me->name} removed a task: {$t->name}", "{$this->campaign->name} · {$fe->name}", 'campaign', $this->campaign->id, $this->me);
        $this->afterChange();
    }

    public function openRenameFeature(int $fid): void
    {
        $fe = $this->campaign->features->firstWhere('id', $fid);
        if ($fe && $this->canManage() && $this->campaign->isLive()) {
            $this->openPopup('rename', [], ['fid' => $fid, 'name' => $fe->name]);
        }
    }

    public function saveRenameFeature(): void
    {
        $fe = $this->campaign->features->firstWhere('id', (int) ($this->f['fid'] ?? 0));
        if (! $fe || ! $this->canManage() || ! $this->campaign->isLive()) {
            $this->closeModal();

            return;
        }
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $this->err = $name === '' || mb_strlen($name) > 100 ? 'Fill in "Feature name".' : ($name === $fe->name ? 'Nothing was changed.' : null);
        if ($this->err) {
            return;
        }
        $was = $fe->name;
        $fe->update(['name' => $name]);
        WorkLog::record($this->campaign, $this->me, 'Feature renamed', "{$was} → {$name}");
        $this->popupDone('Feature renamed');
    }

    /* ===================== People & roles (campaigns need a PM and a PIC) ===================== */

    public function openRoles(): void
    {
        $c = $this->campaign;
        if ($this->access->canEdit($c) && ! $c->isClosed()) {
            $ids = fn ($role) => array_map('strval', $c->roleIds($role));
            $this->roles = ['pms' => $ids('pm'), 'pics' => $ids('pic'), 'designers' => $ids('designer'), 'members' => $ids('member')];
            $this->openPopup('roles', ['c'.$this->cid]);
        }
    }

    public function saveRoles(): void
    {
        $c = $this->campaign;
        if (! $this->access->canEdit($c) || $c->isClosed()) {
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
        $old = ['pm' => $c->roleIds('pm'), 'pic' => $c->roleIds('pic'), 'designer' => $c->roleIds('designer'), 'member' => $c->roleIds('member')];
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
        DB::transaction(fn () => $this->applyRoles($c, ['pm' => $R['pms'], 'pic' => $R['pics'], 'designer' => $R['designers'], 'member' => $R['members']], $old));
        WorkLog::record($c->fresh('members'), $this->me, 'People & roles updated', implode('; ', $diff));
        $this->popupDone('People & roles saved');
    }

    /* ===================== render ===================== */

    private function headActions(): string
    {
        $c = $this->campaign;
        $a = $this->access;
        $btn = fn ($act, $icon, $label, $cls = 'sec') => '<button type="button" class="btn '.$cls.'" onclick="Livewire.dispatch(\'campaign-act\', { act: \''.$act.'\' })">'.Icon::svg($icon).$label.'</button>';
        $ib = fn ($act, $icon, $tip, $tone = 'bd') => '<button type="button" class="icon-btn '.$tone.'" data-tip="'.e($tip).'" aria-label="'.e($tip).'" onclick="Livewire.dispatch(\'campaign-act\', { act: \''.$act.'\' })">'.Icon::svg($icon).'</button>';
        if ($c->isShelved()) {
            return ($a->canStatus($c) ? $btn('restore', 'archive-restore', 'Restore from the Archive') : '').($a->canDelete($c) ? $btn('delete', 'trash-2', 'Delete permanently', 'danger-o') : '');
        }
        $b = [];
        if ($a->canEdit($c) && ! $c->isClosed()) {
            $b[] = $btn('edit', 'pencil', 'Edit campaign');
        }
        // one visible "Change Status" button: the status moves, plus Finish features (owner 2026-12-10)
        $more = [];
        if ($a->canStatus($c)) {
            $st = $c->status;
            // [act, icon, label, sub, danger, current]
            $more[] = [$st === 'completed' ? 'reopen' : 'restart', 'play', 'Active', $st === 'active' ? 'Current status' : 'Back to active', false, $st === 'active'];
            $more[] = ['hold', 'pause', 'On Hold', $st === 'paused' ? 'Current status' : 'Pause it for a while', false, $st === 'paused'];
            $more[] = ['close', 'circle-check', 'Completed', $st === 'completed' ? 'Current status' : 'Close it, even before every brand task is Live', false, $st === 'completed'];
            $more[] = ['archive', 'archive', 'Archive', 'Stop it and move it to the Archive', true, false];
        }
        if ($more) {
            $b[] = '<details class="mm wl-dd" ontoggle="wlMenuPos(this)"><summary class="btn sec">'.Icon::svg('refresh-cw').'Change Status</summary><div class="mmenu wl-menu">'
                .collect($more)->map(fn ($it) => $it[5]
                    ? '<button type="button" class="cur" disabled><span class="mi">'.Icon::svg('check').'</span><span class="mt"><b>'.e($it[2]).'</b><small>'.e($it[3]).'</small></span></button>'
                    : '<button type="button" class="'.($it[4] ? 'dng' : '').'" onclick="this.closest(\'details\').open=false;Livewire.dispatch(\'campaign-act\', { act: \''.$it[0].'\' })"><span class="mi">'.Icon::svg($it[1]).'</span><span class="mt"><b>'.e($it[2]).'</b><small>'.e($it[3]).'</small></span></button>')->implode('').'</div></details>';
        }

        return implode('', $b);
    }

    /** Close the campaign (status Completed) any time, even before every brand task is Live (owner 2026-12-11). */
    public function openCloseCampaign(): void
    {
        $c = $this->campaign;
        if ($this->access->canStatus($c) && ! $c->isClosed() && ! $c->isShelved()) {
            $left = $c->rollouts->where('stage', '!=', 'Live')->count();
            $this->openPopup('close-camp', [], ['note' => '', 'left' => $left]);
        }
    }

    public function saveCloseCampaign(): void
    {
        $c = $this->campaign;
        if (! $this->access->canStatus($c) || $c->isClosed() || $c->isShelved()) {
            $this->closeModal();

            return;
        }
        $note = trim((string) ($this->f['note'] ?? ''));
        $left = $c->rollouts->where('stage', '!=', 'Live')->count();
        $c->update(['status' => 'completed']);
        WorkLog::record($c, $this->me, 'Completed', $left ? "{$left} brand task".($left > 1 ? 's' : '').' not Live yet' : 'Every brand task is Live', $note);
        $this->popupDone('Campaign closed');
    }

    public function reopenCampaign(): void
    {
        $c = $this->campaign;
        if ($this->access->canStatus($c) && $c->status === 'completed') {
            $c->update(['status' => 'active']);
            WorkLog::record($c, $this->me, 'Reopened', 'Back to active');
            $this->afterChange();
            $this->dispatch('toast', message: 'Campaign reopened', icon: 'rotate-ccw');
        }
    }

    private function isDate(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public function render()
    {
        return view('livewire.campaign-page')
            ->layout('layouts.pms', ['crumb' => new HtmlString('<a class="link" href="'.e(route('work')).'">Campaigns</a>'), 'current' => 'work', 'back' => route('work'),
                'actions' => new HtmlString($this->headActions())])
            ->title($this->campaign->name);
    }
}
