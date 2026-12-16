<?php

namespace App\Livewire;

use App\Models\Brand;
use App\Models\Campaign;
use App\Models\CampaignBrand;
use App\Models\Rollout;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Client › one campaign on /portal/campaigns/{id} (2026-11-23; docs/ui-standards.md #22).
 * Layout = PMS-live campaign page (header card, Overview / Brand tasks tabs, grid or list, brand-task drawer);
 * what it shows = Meridian mockup for a client: only this client's brands, nothing internal
 * (no Activity tab, links, prerequisites, team per brand task, or change buttons).
 * Read only. Filling in and approving happen on the requirements form (/req/{id}), which checks access again.
 */
class ClientCampaign extends Component
{
    public const TABS = [['overview', 'layout-dashboard', 'Overview'], ['grid', 'layout-grid', 'Brand tasks']];

    #[Locked]
    public int $cid;

    /** The open tab: from the path, then kept in the page only (2026-11-25). */
    #[\Livewire\Attributes\Url(as: 'tab', history: false)]
    public string $tab = 'overview';

    public string $q = '';

    /** Filters: stage, brand, feature */
    public array $flt = [];

    public string $mode = 'grid';

    /** The open brand-task drawer. */
    #[Locked]
    public ?int $rid = null;

    /** The requirements form is open as a pop-up over the brand task. */
    #[\Livewire\Attributes\Url(as: 'req', history: false)]
    public bool $reqOpen = false;

    public function mount(Campaign $campaign, ?string $tab = null, ?\App\Models\Rollout $roll = null): void
    {
        $this->cid = $campaign->id;
        // not this client's campaign, archived or cancelled: same answer as a campaign that does not exist
        abort_if($campaign->is_archived || $campaign->status === 'cancelled' || $this->rolls->isEmpty(), 404);
        $q = request()->query('tab');   // a refresh keeps the tab the person was on
        if (! $roll && is_string($q) && in_array($q, array_column(self::TABS, 0), true)) {
            $tab = $q;
        }
        $this->tab = in_array($tab, array_column(self::TABS, 0), true) ? $tab : 'overview';
        // /portal/campaigns/{uuid}/grid/{brand task uuid} (from the Dashboard) opens that brand task
        if ($roll) {
            abort_if($roll->campaign_id !== $campaign->id, 404);
            $this->tab = 'grid';
            $this->viewRoll($roll->id);
        }
    }

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('clientContact.client');
    }

    #[Computed]
    public function campaign(): Campaign
    {
        return Campaign::with(['members.user', 'campaignBrands', 'features'])->findOrFail($this->cid);
    }

    /** Only this client's brand tasks. */
    #[Computed]
    public function rolls(): Collection
    {
        $cid = $this->me->clientContact?->client_id;
        if (! $cid) {
            return collect();
        }

        return Rollout::with(['brand.client', 'feature', 'requirements.user'])->where('campaign_id', $this->cid)
            ->whereHas('brand', fn ($b) => $b->where('client_id', $cid))->orderBy('id')->get();
    }

    /** Grid columns: this client's brands in the campaign. */
    #[Computed]
    public function cols(): Collection
    {
        return Brand::whereIn('id', $this->rolls->pluck('brand_id')->unique())->orderBy('id')->get();
    }

    public function brandDates(int $bid): ?CampaignBrand
    {
        return $this->cols->contains('id', $bid) ? $this->campaign->campaignBrands->firstWhere('brand_id', $bid) : null;   // own brands only (2026-11-25)
    }

    #[Computed]
    public function roll(): ?Rollout
    {
        return $this->rid ? $this->rolls->firstWhere('id', $this->rid) : null;
    }

    /* ===================== brand tasks: search, filters, grid / list ===================== */

    public function filtered(): bool
    {
        return trim($this->q) !== '' || array_filter($this->flt) !== [];
    }

    public function matches(): Collection
    {
        $q = mb_strtolower(trim($this->q));
        $f = $this->flt;

        return $this->rolls->filter(fn (Rollout $r) => ($q === '' || str_contains(mb_strtolower($r->title.' '.$r->brand?->label().' '.$r->feature?->name), $q))
            && (empty($f['stage']) || $r->stage === $f['stage'])
            && (empty($f['brand']) || (string) $r->brand_id === $f['brand'])
            && (empty($f['feature']) || (string) $r->campaign_feature_id === $f['feature']))->values();
    }

    public function setFilter(string $key, string $value): void
    {
        if (in_array($key, ['stage', 'brand', 'feature'], true)) {
            $this->flt[$key] = $value;
        }
    }

    public function clearFilters(): void
    {
        $this->flt = [];
        $this->q = '';
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, array_column(self::TABS, 0), true)) {
            $this->tab = $tab;
        }
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'list' ? 'list' : 'grid';
    }

    /* ===================== brand-task drawer ===================== */

    public function viewRoll(int $id): void
    {
        $this->rid = $this->rolls->contains('id', $id) ? $id : null;
        unset($this->roll);
    }

    #[\Livewire\Attributes\On('req-close')]
    public function closeReq(): void
    {
        $this->reqOpen = false;
        unset($this->roll);
    }

    public function closeDrawer(): void
    {
        $this->rid = null;
        unset($this->roll);
    }

    public function render()
    {
        $c = $this->campaign;

        return view('livewire.client-campaign')
            ->layout('layouts.pms', ['crumb' => new \Illuminate\Support\HtmlString('Work › <a class="link" href="'.e(route('client.work')).'">Campaigns</a>'), 'current' => 'cwork', 'back' => route('client.work')])
            ->title($c->name);
    }
}
