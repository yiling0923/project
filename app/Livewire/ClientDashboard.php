<?php

namespace App\Livewire;

use App\Models\Rollout;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Client Dashboard = the client's home page on /portal (Meridian mockup dashClient, user 2026-11-23; docs/ui-standards.md #20).
 * It replaces the PM mock's "Requirements forms" page. Only the brand tasks of this client's own brands,
 * in campaigns that are not archived or cancelled, in 4 boxes:
 *   1 Needs your input (no requirements yet) · 2 Ready for you to test (Client testing) · 3 Coming up · 4 Live.
 * Read only: filling in and approving happen on the requirements form (/req/{id}), which checks access again.
 */
class ClientDashboard extends Component
{
    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('clientContact.client');
    }

    /** This client's brand tasks, by go-live (no date last). */
    #[Computed]
    public function rolls(): Collection
    {
        $cid = $this->me->clientContact?->client_id;
        if (! $cid) {
            return collect();
        }

        return Rollout::with(['brand', 'campaign:id,name', 'requirements:id,rollout_id'])
            ->whereHas('brand', fn ($b) => $b->where('client_id', $cid))
            ->whereHas('campaign', fn ($c) => $c->where('is_archived', false)->where('status', '!=', 'cancelled'))
            ->get()->sortBy(fn (Rollout $r) => $r->publish_at?->format('Y-m-d H:i') ?? '~')->values();
    }

    /** [key, title, icon, chip tone, brand tasks, text when empty] — same boxes and rules as Meridian */
    #[Computed]
    public function boxes(): array
    {
        $rs = $this->rolls;

        return [
            ['input', '1 · Needs your input', 'file-pen-line', 'c-red', $rs->filter->needsRequirements()->values(), 'Nothing needed from you right now.'],
            ['test', '2 · Ready for you to test', 'flask-conical', 'c-amber', $rs->where('stage', 'Client testing')->values(), 'Nothing to test right now.'],
            ['soon', '3 · Coming up', 'calendar-clock', 'c-blue', $rs->filter(fn (Rollout $r) => in_array($r->stage, ['To do', 'In progress', 'Scheduled'], true) && ! $r->needsRequirements())->values(), 'Nothing scheduled yet.'],
            ['live', '4 · Live', 'rocket', 'c-green', $rs->where('stage', 'Live')->values(), 'Nothing live yet.'],
        ];
    }

    public function render()
    {
        return view('livewire.client-dashboard')->layout('layouts.pms', ['crumb' => 'Overview', 'current' => 'portal'])->title('Dashboard');
    }
}
