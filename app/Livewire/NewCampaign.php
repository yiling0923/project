<?php

namespace App\Livewire;

use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\LibraryFeature;
use App\Models\PrerequisiteTemplate;
use App\Models\RolloutLog;
use App\Models\User;
use App\Support\WorkAccess;
use App\Support\WorkLog;
use App\Support\WorkPeople;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * New campaign wizard (mock js/campaign-new.js), 2026-11-22:
 * ① Details (+ requirements) ② Team (People & roles + team members) ② Brands (+ go-live and deadline per brand) ③ Features (new ones: keep or this campaign only)
 * ④ Who gets what (feature × brand, optional go-live per feature) ⑤ Review (+ prerequisites, optional). Back and Next never lose anything.
 */
class NewCampaign extends Component
{
    use WithFileUploads;

    public const STEPS = ['Details', 'Team', 'Brands', 'Features', 'Who gets what', 'Review'];

    public const PRE_DEFAULT = ['Brand assets & copy', 'Promo terms & conditions', 'Reward budget approved'];

    public bool $open = false;

    public int $step = 0;

    public array $f = [];

    public array $roles = ['pms' => [], 'pics' => [], 'designers' => [], 'members' => []];

    /** The people ticked by default when the form opened (the opener + System Admin): they stay at the top of the list. */
    #[\Livewire\Attributes\Locked]
    public array $pin = [];

    /** Brand ids (strings) and their dates: [bid => ['ld', 'lt', 'dd', 'dt']] */
    public array $markets = [];

    public array $mdates = [];

    /** Feature names picked, new ones typed here, new ones kept in the library, the one being asked about. */
    public array $feats = [];

    public array $extra = [];

    public array $keep = [];

    public string $ask = '';

    public string $newFeat = '';

    /** Optional details for a feature typed here (name => text); saved with the feature, and with the library if it is kept. */
    public string $newDesc = '';

    public array $featDesc = [];

    /** Who gets what: [featureKey-bid => false] for unticked boxes; go-live per feature: [featureKey => ['d', 't']] */
    public array $pick = [];

    public array $dates = [];

    public array $pre = [];

    #[\Livewire\Attributes\Locked]   // changed only through addReq / removeReq (a link is checked there), 2026-11-25
    public array $reqs = [];

    public array $files = [];

    public string $rqKind = 'link';

    public $rqFile = null;

    public ?string $rqErr = null;

    public ?string $err = null;

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee.department');
    }

    #[Computed]
    public function people(): Collection
    {
        return WorkPeople::everyone();
    }

    /**
     * The people PICs can bring, grouped by team so two PICs of the same team show it once (owner 2026-12-11).
     * A PIC's team = the same group on People › Teams, or the people reporting to them; anyone already holding a role is left out.
     * Each group: key, label (team name), pics (users), people (users, each person once across all groups).
     */
    #[Computed]
    public function picTeams(): Collection
    {
        $taken = collect(array_merge($this->roles['pms'], $this->roles['pics'], $this->roles['designers']))->map(fn ($i) => (string) $i);
        $seen = collect();
        $groups = [];
        foreach ($this->people->whereIn('id', array_map('intval', $this->roles['pics'])) as $pic) {
            $teamId = \App\Models\TeamMember::where('user_id', $pic->id)->value('team_id');
            $key = $teamId ? 't'.$teamId : 'p'.$pic->id;
            $ids = ($teamId ? \App\Models\TeamMember::where('team_id', $teamId)->pluck('user_id') : collect())
                ->merge(\App\Models\Employee::where('reports_to_id', $pic->id)->pluck('user_id'))->unique();
            $groups[$key] ??= ['key' => $key, 'label' => $teamId ? (\App\Models\Team::find($teamId)?->name ?? 'Team') : 'Reports to '.$pic->name, 'pics' => collect(), 'ids' => collect()];
            $groups[$key]['pics']->push($pic);
            $groups[$key]['ids'] = $groups[$key]['ids']->merge($ids)->unique();
        }

        return collect($groups)->map(function ($g) use ($taken, &$seen) {
            $people = $this->people->whereIn('id', $g['ids']->all())->reject(fn ($u) => $taken->contains((string) $u->id) || $seen->contains($u->id))->values();
            $seen = $seen->merge($people->pluck('id'));

            return ['key' => $g['key'], 'label' => $g['label'], 'pics' => $g['pics'], 'people' => $people];
        })->filter(fn ($g) => $g['people']->isNotEmpty())->values();
    }

    #[Computed]
    public function brands(): Collection
    {
        return Brand::with('client')->orderBy('id')->get();
    }

    public static function fkey(string $name): string
    {
        return substr(md5(mb_strtolower($name)), 0, 10);
    }

    #[On('campaign-new')]
    public function start(): void
    {
        if (! (new WorkAccess($this->me))->canOpen()) {
            $this->dispatch('toast', message: 'You cannot open campaigns.', icon: 'lock');

            return;
        }
        $this->resetExcept();
        $e = $this->me->employee;
        $this->roles = ['pms' => $e?->department?->name === 'Product Team' ? [(string) $this->me->id] : [], 'pics' => \App\Support\WorkPeople::defaultPics($this->me->id), 'designers' => $e?->is_partner ? [(string) $this->me->id] : [], 'members' => []];
        $this->pin = array_values(array_unique(array_merge(...array_values($this->roles))));
        $this->f = ['name' => '', 'desc' => '', 'start' => today()->toDateString(), 'end' => '', 'note' => '', 'url' => ''];
        $this->pre = array_map(fn ($i) => ['item' => $i, 'owner' => 'pm', 'due' => ''], self::PRE_DEFAULT);
        $this->open = true;
    }

    public function close(): void
    {
        $this->resetExcept();
    }

    /* ===================== steps ===================== */

    /** Mock wizCheck */
    private function check(): ?string
    {
        return match ($this->step) {
            0 => match (true) {
                trim((string) $this->f['name']) === '' => 'Give the campaign a name.',
                mb_strlen(trim((string) $this->f['name'])) > 150 => 'Use at most 150 characters for the name.',
                ! $this->isDate((string) $this->f['start']) => 'Fill in "Starts".',
                $this->f['end'] !== '' && (! $this->isDate((string) $this->f['end']) || $this->f['end'] < $this->f['start']) => 'The end date cannot be before the start.',
                default => null,
            },
            1 => ! $this->validRoles()['pms'] ? 'Pick at least one Project Manager in People & roles.' : null,
            2 => ! $this->validMarkets() ? 'Tick at least one brand.' : $this->badDates(),
            3 => ! $this->feats ? 'Pick at least one feature.' : null,
            4 => ! $this->tasks() ? 'Tick at least one box.' : $this->missingGoLive(),
            default => null,
        };
    }

    /** Step 5: every feature needs its go-live date (user 2026-11-25). */
    private function missingGoLive(): ?string
    {
        foreach ($this->feats as $ft) {
            $d = (string) ($this->dates[self::fkey($ft)]['d'] ?? '');
            if (! $this->isDate($d)) {
                return 'Fill in "Go-live" for '.$ft.'.';
            }
            if ($d < today()->toDateString()) {
                return 'The go-live for '.$ft.' cannot be in the past.';
            }
        }

        return null;
    }

    /** A click on a step at the top: back is free; forward goes one step at a time and stops at the first mistake (owner 2026-12-16). */
    public function goTo(int $n): void
    {
        $n = max(0, min(count(self::STEPS) - 1, $n));
        if ($n < $this->step) {
            $this->err = null;
            $this->step = $n;

            return;
        }
        while ($this->step < $n) {
            $before = $this->step;
            $this->go(1);
            if ($this->err || $this->step === $before) {
                break;
            }
        }
    }

    public function go(int $d): void
    {
        $this->err = $d > 0 ? $this->check() : null;
        if (! $this->err) {
            $this->step = max(0, min(5, $this->step + $d));
        }
    }

    /* ---------- ② Brands ---------- */

    public function toggleBrand(string $bid, bool $on): void
    {
        $this->markets = $on ? array_values(array_unique([...$this->markets, $bid])) : array_values(array_diff($this->markets, [$bid]));
        if ($on && ! isset($this->mdates[$bid])) {
            $this->mdates[$bid] = ['ld' => '', 'lt' => '10:00', 'dd' => '', 'dt' => '18:00'];
        }
    }

    public function sameDates(): void
    {
        $first = $this->mdates[$this->markets[0] ?? ''] ?? null;
        if (! $first || ($first['ld'] === '' && $first['dd'] === '')) {
            $this->dispatch('toast', message: 'Set the dates for '.($this->brands->firstWhere('id', (int) ($this->markets[0] ?? 0))?->label() ?? 'the first brand').' first', icon: 'info');

            return;
        }
        foreach (array_slice($this->markets, 1) as $b) {
            $this->mdates[$b] = $first;
        }
        $this->dispatch('toast', message: 'Dates copied to every ticked brand', icon: 'copy');
    }

    private function validMarkets(): array
    {
        return array_values(array_intersect($this->markets, $this->brands->pluck('id')->map(fn ($i) => (string) $i)->all()));
    }

    private function dt(string $bid, string $k): ?string
    {
        $m = $this->mdates[$bid] ?? [];
        $d = (string) ($m[$k === 'live' ? 'ld' : 'dd'] ?? '');
        $t = (string) ($m[$k === 'live' ? 'lt' : 'dt'] ?? '');

        return $this->isDate($d) ? $d.' '.(preg_match('/^\d\d:\d\d$/', $t) ? $t : ($k === 'live' ? '10:00' : '18:00')) : null;
    }

    private function badDates(): ?string
    {
        foreach ($this->validMarkets() as $b) {
            $live = $this->dt($b, 'live');
            $due = $this->dt($b, 'due');
            $label = $this->brands->firstWhere('id', (int) $b)?->label();
            foreach (['go-live' => $live, 'deadline' => $due] as $what => $d) {
                if ($d && substr($d, 0, 10) < today()->toDateString()) {
                    return $label.': the '.$what.' cannot be in the past.';
                }
            }
            if ($live && $due && substr($due, 0, 10) > substr($live, 0, 10)) {
                return $this->brands->firstWhere('id', (int) $b)?->label().': the deadline is after its go-live. The deadline is when everything must be ready, so it comes first.';
            }
        }

        return null;
    }

    /* ---------- ③ Features ---------- */

    #[Computed]
    public function library(): array
    {
        return array_values(array_unique([...LibraryFeature::whereNull('archived_on')->orderBy('id')->pluck('name')->all(), ...$this->extra]));
    }

    public function toggleFeat(string $name, bool $on): void
    {
        if (! in_array($name, $this->library, true)) {
            return;
        }
        $this->feats = $on ? array_values(array_unique([...$this->feats, $name])) : array_values(array_diff($this->feats, [$name]));
    }

    public function addFeat(): void
    {
        $n = preg_replace('/\s+/', ' ', trim($this->newFeat));
        if ($n === '' || mb_strlen($n) > 100) {
            return;
        }
        $known = LibraryFeature::whereRaw('LOWER(name) = ?', [mb_strtolower($n)])->value('name');
        $name = $known ?? $n;
        if (! in_array($name, $this->feats, true)) {
            $this->feats[] = $name;
        }
        if (! $known && ! in_array($name, $this->extra, true)) {
            $this->extra[] = $name;
            $this->ask = $name;
            if (trim($this->newDesc) !== '') {
                $this->featDesc[$name] = mb_substr(trim($this->newDesc), 0, 2000);
            }
        }
        $this->newFeat = $this->newDesc = '';
        unset($this->library);
    }

    public function keepFeat(bool $keep): void
    {
        if ($keep && $this->ask !== '' && ! in_array($this->ask, $this->keep, true)) {
            $this->keep[] = $this->ask;
        }
        if (! $keep) {
            $this->keep = array_values(array_diff($this->keep, [$this->ask]));
        }
        $this->ask = '';
    }

    /* ---------- ④ Who gets what ---------- */

    public function isPicked(string $feat, string $bid): bool
    {
        return ($this->pick[self::fkey($feat).'-'.$bid] ?? true) !== false;
    }

    public function setPick(string $feat, string $bid, bool $on): void
    {
        $this->pick[self::fkey($feat).'-'.$bid] = $on;
    }

    public function rowAll(string $feat): void
    {
        $all = collect($this->validMarkets())->every(fn ($b) => $this->isPicked($feat, $b));
        foreach ($this->validMarkets() as $b) {
            $this->setPick($feat, $b, ! $all);
        }
    }

    /** [[feature name, [brand ids]]] with at least one brand (mock wizTasks). */
    public function tasks(): array
    {
        $out = [];
        foreach ($this->feats as $f) {
            $ms = array_values(array_filter($this->validMarkets(), fn ($b) => $this->isPicked($f, $b)));
            if ($ms) {
                $out[] = [$f, $ms];
            }
        }

        return $out;
    }

    public function featureGoLive(string $feat): ?string
    {
        $d = (string) ($this->dates[self::fkey($feat)]['d'] ?? '');
        $t = (string) ($this->dates[self::fkey($feat)]['t'] ?? '10:00');

        return $this->isDate($d) ? $d.' '.(preg_match('/^\d\d:\d\d$/', $t) ? $t : '10:00') : null;
    }

    /* ---------- ⑤ prerequisites ---------- */

    #[Computed]
    public function preChips(): array
    {
        $have = array_column($this->pre, 'item');

        return PrerequisiteTemplate::whereNull('archived_on')->orderBy('id')->get()->flatMap(fn ($t) => $t->items)->unique()
            ->reject(fn ($i) => in_array($i, $have, true))->take(8)->values()->all();
    }

    public function addPre(string $item = ''): void
    {
        $this->pre[] = ['item' => mb_substr($item, 0, 150), 'owner' => 'pm', 'due' => ''];
    }

    public function removePre(int $i): void
    {
        unset($this->pre[$i]);
        $this->pre = array_values($this->pre);
    }

    /* ---------- requirements (same as New project) ---------- */

    public function addReq(): void
    {
        $this->rqErr = null;
        $note = mb_substr(trim((string) ($this->f['note'] ?? '')), 0, 300);
        if ($this->rqKind === 'link') {
            $url = trim((string) ($this->f['url'] ?? ''));
            $this->rqErr = ! preg_match('#^https://[^\s/]+\.[^\s]+$#', $url) || mb_strlen($url) > 1000 ? 'Enter a full link that starts with https://'
                : (collect($this->reqs)->contains('url', $url) ? 'This link is already in the list.' : null);
            if ($this->rqErr) {
                return;
            }
            $this->reqs[] = ['kind' => 'link', 'note' => $note, 'url' => $url];
        } else {
            $v = $this->rqFile ? Validator::make(['file' => $this->rqFile], ['file' => NewProject::FILE_RULE]) : null;
            if (! $v || $v->fails()) {
                $this->rqErr = $v ? $v->errors()->first('file') : 'Choose a file.';

                return;
            }
            $this->files[] = $this->rqFile;
            $this->reqs[] = ['kind' => 'file', 'note' => $note, 'i' => count($this->files) - 1, 'name' => mb_substr($this->rqFile->getClientOriginalName(), 0, 200), 'size' => $this->rqFile->getSize()];
            $this->rqFile = null;
        }
        $this->f['note'] = $this->f['url'] = '';
    }

    public function removeReq(int $i): void
    {
        unset($this->reqs[$i]);
        $this->reqs = array_values($this->reqs);
    }

    /* ===================== create (mock wizCreate) ===================== */

    private function validRoles(): array
    {
        $valid = $this->people->pluck('id')->map(fn ($i) => (string) $i)->all();

        $R = array_map(fn ($ids) => array_values(array_intersect(array_unique($ids), $valid)), $this->roles);
        // a Member only counts while one of the chosen PICs still has them in their team
        $inTeams = $this->picTeams->flatMap(fn ($g) => $g['people']->pluck('id'))->map(fn ($i) => (string) $i)->all();
        $R['members'] = array_values(array_intersect($R['members'] ?? [], $inTeams));

        return $R;
    }

    public function create()
    {
        $me = $this->me;
        if (! (new WorkAccess($me))->canOpen()) {
            $this->close();

            return null;
        }
        foreach ([0, 1, 2, 3, 4] as $s) {   // check every step again before saving
            $this->step = $s;
            if ($this->err = $this->check()) {
                return null;
            }
        }
        $this->step = 5;
        $valid = $this->people->pluck('id')->map(fn ($i) => (string) $i)->all();
        $pre = array_values(array_filter($this->pre, fn ($r) => trim((string) $r['item']) !== ''));
        if (collect($pre)->contains(fn ($r) => ($r['due'] !== '' && ! $this->isDate((string) $r['due'])) || ! (in_array($r['owner'], ['pm', 'ext'], true) || in_array($r['owner'], $valid, true)))) {
            $this->err = 'Each prerequisite needs an owner and a due date.';

            return null;
        }
        $R = $this->validRoles();
        $T = $this->tasks();
        $markets = $this->validMarkets();
        $start = (string) $this->f['start'];
        $end = $this->f['end'] !== '' ? (string) $this->f['end']
            : (collect($markets)->map(fn ($b) => substr((string) $this->dt($b, 'live'), 0, 10))->filter()->sort()->last() ?: $start);
        $stored = [];

        $c = DB::transaction(function () use ($me, $R, $T, $markets, $start, $end, $pre, &$stored) {
            $c = Campaign::create(['name' => preg_replace('/\s+/', ' ', trim((string) $this->f['name'])), 'description' => trim((string) $this->f['desc']) ?: null,
                'start_date' => $start, 'end_date' => max($end, $start), 'status' => 'active', 'priority' => 'normal', 'opened_by' => $me->id, 'opened_on' => today()]);
            foreach (['pms' => 'pm', 'pics' => 'pic', 'designers' => 'designer', 'members' => 'member'] as $k => $role) {
                foreach ($k === 'members' ? array_diff($R[$k] ?? [], $R['pms'], $R['pics'], $R['designers']) : $R[$k] as $id) {
                    $c->members()->create(['user_id' => (int) $id, 'role' => $role]);
                }
            }
            foreach ($markets as $b) {
                $c->campaignBrands()->create(['brand_id' => (int) $b, 'go_live_at' => $this->dt($b, 'live'), 'deadline_at' => $this->dt($b, 'due')]);
            }
            foreach ($T as [$name, $ms]) {
                $desc = ($this->featDesc[$name] ?? null) ?: LibraryFeature::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->value('description');
                $feat = $c->features()->create(['name' => $name, 'description' => $desc ?: null]);
                foreach ($ms as $b) {
                    $r = $c->rollouts()->create(['campaign_feature_id' => $feat->id, 'brand_id' => (int) $b, 'title' => $name, 'stage' => 'To do', 'description' => $feat->description,
                        'publish_at' => $this->featureGoLive($name) ?? $this->dt($b, 'live')]);
                    RolloutLog::create(['rollout_id' => $r->id, 'user_id' => $me->id, 'text' => 'Created with the campaign wizard']);
                }
            }
            foreach ($pre as $r) {
                $o = (string) $r['owner'];
                $c->prerequisites()->create(['item' => mb_substr(trim((string) $r['item']), 0, 150), 'owner_id' => $o === 'pm' ? (int) $R['pms'][0] : ($o === 'ext' ? null : (int) $o),
                    'owner_label' => $o === 'ext' ? 'External / client' : null, 'due_date' => $r['due'] ?: date('Y-m-d', strtotime($start.' +3 days')), 'status' => 'Pending']);
            }
            foreach ($this->reqs as $q) {
                if ($q['kind'] === 'link') {
                    $c->requirements()->create(['kind' => 'link', 'note' => $q['note'] ?: null, 'url' => $q['url'], 'added_by' => $me->id, 'added_on' => today()]);
                } elseif ($file = $this->files[$q['i']] ?? null) {
                    $path = $file->store('work/campaign-'.$c->id, 'local');
                    $stored[] = $path;
                    $c->requirements()->create(['kind' => 'file', 'note' => $q['note'] ?: null, 'file_path' => $path, 'file_name' => $q['name'], 'file_size' => $q['size'],
                        'file_mime' => $file->getMimeType(), 'added_by' => $me->id, 'added_on' => today()]);
                }
            }
            foreach ($this->keep as $n) {
                if (in_array($n, $this->feats, true) && ! LibraryFeature::whereRaw('LOWER(name) = ?', [mb_strtolower($n)])->exists()) {
                    LibraryFeature::create(['name' => mb_substr($n, 0, 100), 'description' => $this->featDesc[$n] ?? null, 'created_by' => $me->id, 'created_on' => today()]);
                }
            }

            return $c;
        });

        $names = fn ($ids) => User::whereIn('id', $ids)->pluck('name')->implode(', ');
        $nR = collect($T)->sum(fn ($x) => count($x[1]));
        WorkLog::record($c, $me, 'Created', count($T).' features · '.$nR.' brand tasks · PM: '.$names($R['pms']).($R['pics'] ? ' · PIC: '.$names($R['pics']) : '')
            .($this->keep ? ' · kept new features: '.implode(', ', $this->keep) : ''));
        \App\Support\Notify::prerequisiteReminder($c, $me);
        session()->flash('toast', 'Campaign created · '.$names($R['pms']).' '.(count($R['pms']) === 1 ? 'is' : 'are').' told');

        return $this->redirectRoute('campaign', $c);
    }

    private function isDate(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** Clients that have brands, with their brands (mock wizBrands). */
    public function clientsWithBrands(): Collection
    {
        return Client::orderBy('id')->get()->map(fn ($c) => [$c, $this->brands->where('client_id', $c->id)->values()])->filter(fn ($x) => $x[1]->isNotEmpty())->values();
    }

    public function render()
    {
        return view('livewire.new-campaign');
    }
}
