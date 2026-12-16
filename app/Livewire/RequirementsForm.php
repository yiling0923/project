<?php

namespace App\Livewire;

use App\Models\Rollout;
use App\Models\RolloutRequirement;
use App\Models\User;
use App\Support\RolloutRules;
use App\Support\WorkLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Requirements form of one brand task (mock js/campaign-req.js PAGES.req / saveReq / reqHistory / clientTestBox / clientApprove), 2026-11-22.
 * Staff and the client's own PICs. Each save is a new version (v1, v2 …) with who and when; old versions cannot be changed.
 * In "Client testing" the client sees the test site and can approve it for go-live (a change after approving asks again).
 */
class RequirementsForm extends Component
{
    #[Locked]
    public int $rid;

    public array $f = [];

    public bool $history = false;

    /** Shown as a pop-up inside the client campaign page (not as its own page). */
    #[Locked]
    public bool $popup = false;

    public ?string $err = null;

    public function mount(Rollout $rollout, bool $popup = false): void
    {
        $this->rid = $rollout->id;
        $this->popup = $popup;
        abort_unless($this->allowed(), 404);   // before anything is loaded into the page (2026-11-25)
        if (! $popup && $this->me->isClient()) {   // the client's form is a pop-up on the campaign page
            $this->redirect(route('client.campaign.roll', [$rollout->campaign, $rollout]).'?req=1');

            return;
        }
        $cur = $rollout->requirements()->reorder('version', 'desc')->first()?->fields ?? [];
        $this->f = collect(RolloutRequirement::FIELDS)->map(fn ($l, $k) => (string) ($cur[$k] ?? ''))->all();
    }

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee.department', 'clientContact');
    }

    #[Computed]
    public function rules(): RolloutRules
    {
        return new RolloutRules($this->me);
    }

    #[Computed]
    public function roll(): Rollout
    {
        return Rollout::with(['campaign.members', 'campaign.rollouts.people', 'brand.client', 'feature', 'people', 'requirements.user', 'clientOkBy'])->findOrFail($this->rid);
    }

    public function allowed(): bool
    {
        return $this->rules->canSee($this->roll->campaign, $this->roll);
    }

    public function canEdit(): bool
    {
        return $this->allowed() && $this->rules->canEditRequirements($this->roll->campaign, $this->roll);
    }

    public function save(): void
    {
        $r = $this->roll;
        $c = $r->campaign;
        if (! $this->canEdit()) {
            return;
        }
        $next = collect(RolloutRequirement::FIELDS)->map(fn ($l, $k) => mb_substr(trim((string) ($this->f[$k] ?? '')), 0, 5000))->all();
        $cur = $r->requirements->last()?->fields ?? [];
        $changed = collect(RolloutRequirement::FIELDS)->filter(fn ($l, $k) => ($cur[$k] ?? '') !== $next[$k])->count();
        if (! $changed) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $this->err = null;
        $v = $r->requirements->count() + 1;
        DB::transaction(function () use ($r, $next, $v) {
            $r->requirements()->create(['version' => $v, 'user_id' => $this->me->id, 'fields' => $next]);
            if ($r->stage === 'Client testing' && $this->me->isClient()) {
                $r->update(['client_ok_by' => null, 'client_ok_at' => null]);   // the client changed something: approval needed again
            }
        });
        RolloutRules::log($r, $this->me, "{$this->me->name} updated the requirements (version {$v})");
        $who = $this->me->isClient() ? $this->me->name.' from '.($r->brand->client?->name ?? '') : $this->me->name;
        WorkLog::record($c, $this->me, 'Requirements updated', "{$r->title} · {$r->brand->label()} · version {$v} by {$who} · {$changed} ".($changed === 1 ? 'thing' : 'things').' changed');
        unset($this->roll);
        $this->dispatch('toast', message: "Saved as version {$v} · the team is told", icon: 'save');
    }

    /** "Looks good, approve" (client only, while in Client testing). */
    public function approve(): void
    {
        $r = $this->roll;
        if (! $this->me->isClient() || ! $this->allowed() || $r->stage !== 'Client testing' || $r->client_ok_at) {
            return;
        }
        $r->update(['client_ok_by' => $this->me->id, 'client_ok_at' => now()]);
        RolloutRules::log($r, $this->me, "{$this->me->name} approved it for go-live");
        WorkLog::record($r->campaign, $this->me, 'Client approved', "{$r->title} · {$r->brand->label()} · by {$this->me->name} from ".($r->brand->client?->name ?? ''));
        unset($this->roll);
        $this->dispatch('toast', message: 'Thank you. The team has been told it is approved.', icon: 'badge-check');
    }

    public function render()
    {
        $r = $this->roll;
        $crumb = $this->me->isClient()
            ? new HtmlString('<a class="link" href="'.e(route('client.work')).'">Campaigns</a> › <a class="link" href="'.e(route('client.campaign.roll', [$r->campaign, $r])).'">'.e($r->campaign->name).'</a>')
            : new HtmlString('Work › <a class="link" href="'.e(route('campaign', $r->campaign)).'">'.e($r->campaign->name).'</a>');

        return view('livewire.requirements-form')
            ->layout('layouts.pms', ['crumb' => $crumb, 'current' => $this->me->isClient() ? 'portal' : 'work',
                // Back: to its campaign (then Back again → Campaigns)
                'back' => $this->me->isClient() ? route('client.campaign.roll', [$r->campaign, $r]) : route('campaign', $r->campaign)])
            ->title('Requirements');
    }
}
