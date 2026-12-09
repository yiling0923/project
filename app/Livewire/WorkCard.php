<?php

namespace App\Livewire;

use App\Models\Campaign;
use App\Models\Project;
use App\Models\User;
use App\Support\WorkAccess;
use App\Support\WorkLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Base for the cards a project page and a campaign page share (links, requirements, prerequisites).
 * $type = project | campaign, $wid = its id. Changes go to the history, the Audit log and the bell, then "work-changed" is sent.
 */
abstract class WorkCard extends Component
{
    #[Locked]
    public string $type = 'project';

    #[Locked]
    public int $wid;

    public ?string $modal = null;

    public array $f = [];

    public ?string $err = null;

    public function mount(string $type, int $wid): void
    {
        $this->type = $type === 'campaign' ? 'campaign' : 'project';
        $this->wid = $wid;
        abort_unless($this->access->canOpenOverview($this->work), 404);   // also the owner of a prerequisite (Overview only)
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
    public function work(): Model
    {
        return ($this->type === 'campaign' ? Campaign::with('members', 'rollouts') : Project::with('members'))->findOrFail($this->wid);
    }

    /** Requirements and prerequisites: whoever may edit it, or its PM / PIC / designer (mock canFiles). */
    public function canFiles(): bool
    {
        $x = $this->work;

        return ! $x->isClosed() && ($this->access->canEdit($x) || $this->access->isPM($x) || $this->access->isPIC($x) || $this->access->isDesigner($x));
    }

    protected function record(string $action, string $detail = '', ?string $reason = null): void
    {
        WorkLog::record($this->work, $this->me, $action, $detail, $reason);
    }

    /** Live sync (user 2026-11-25): someone changed something — redraw, but never under an open popup (it redraws when it closes). */
    #[On('live-sync')]
    public function liveSync(): void
    {
        if ($this->modal !== null) {
            $this->skipRender();

            return;
        }
        unset($this->work);
    }

    #[On('work-changed')]
    public function refreshWork(): void
    {
        unset($this->work);
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'f', 'err');
    }

    protected function done(string $message, string $icon = 'check'): void
    {
        $this->closeModal();
        unset($this->work);
        $this->dispatch('toast', message: $message, icon: $icon);
        $this->dispatch('work-changed');
    }

    protected function isDate(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
