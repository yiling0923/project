<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Team;
use App\Models\User;
use App\Support\Org;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * People › Organization Chart (People mockup, owner 2026-12-15; mock pages/orgchart.js). Read only, one board:
 * CEO → General Manager, then one card per department (Head of Department row, people in no team, then each team).
 * Zoom out / Fit / zoom in / Reset View, drag to move, wheel to zoom, Download PNG / JPG / PDF (Audit log).
 */
class OrgChart extends Component
{
    /** Everyone on the Employees list, in staff number order (like the mock's employee list). */
    #[Computed]
    public function staff(): Collection
    {
        return Org::staff()->sortBy(fn ($u) => [$u->employee->staff_no === null ? 1 : 0, $u->employee->staff_no, $u->name])->values();
    }

    #[Computed]
    public function departments(): Collection
    {
        return Org::departments();
    }

    #[Computed]
    public function teams(): Collection
    {
        return Team::with(['department', 'members' => fn ($q) => $q->orderBy('id')])->orderBy('id')->get();
    }

    /** department id => head of department user id (the head gets the highlighted row, no crown). */
    #[Computed]
    public function heads(): Collection
    {
        return Department::pluck('head_id', 'id');
    }

    /** The chart was exported as an image or PDF in the browser (mock audit "Export org chart"). */
    #[On('org-exported')]
    #[Renderless]
    public function logExport(string $kind): void
    {
        if (in_array($kind, ['png', 'jpg', 'pdf'], true)) {
            AuditLog::record('Export org chart', 'Organization Chart', strtoupper($kind));
        }
    }

    public function render()
    {
        return view('livewire.org-chart')
            ->layout('layouts.pms', ['crumb' => 'People', 'current' => 'orgchart'])
            ->title('Organization Chart');
    }
}
