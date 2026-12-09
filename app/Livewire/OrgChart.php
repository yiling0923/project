<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use App\Support\Icon;
use App\Support\Org;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * People › Organization Chart (mock js/org.js PAGES.orgchart, orgBoard, orgTree, fitOrg, orgPanZoom, exportOrg), 2026-11-22. Read only.
 *  - By department: CEO → General Manager, then one card per department: Head of Dept, its groups (team leads), people in no group.
 *  - Reporting lines: a tree built from each employee's "Reports to"; people with nobody under them are boxed per group
 *    under their superior. Zoom, fit to width, drag to move, wheel to zoom, export PNG / JPG / PDF (Audit log).
 */
class OrgChart extends Component
{
    /** dept = By department · tree = Reporting lines */
    public string $view = 'dept';

    public function show(string $view): void
    {
        $this->view = $view === 'tree' ? 'tree' : 'dept';
    }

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

    /** Department order for the tree and legend: CEO / GM departments first (mock "Management"), then the real ones. */
    private function deptOrder(?string $d): int
    {
        $i = $this->departments->values()->search($d);

        return $i === false ? 0 : $i + 1;
    }

    /** The legend: departments that have people, in order. */
    public function legend(): Collection
    {
        return $this->staff->map(fn ($u) => $u->employee->department?->name)->filter()->unique()
            ->sortBy(fn ($d) => [$this->deptOrder($d), $d])->values();
    }

    /* ===================== Reporting lines (mock orgTree) ===================== */

    public function treeHtml(): string
    {
        $staff = $this->staff;
        $ids = $staff->pluck('id')->flip();
        $kids = $staff->groupBy(fn ($u) => (int) $u->employee->reports_to_id);
        $teamIx = $this->teams->pluck('id')->flip();

        $kidsOf = fn (User $u) => $kids->get($u->id, collect());
        $unitOf = function (User $u) use ($teamIx) {
            $t = $u->teamMember?->team;
            $d = $u->employee->department?->name;

            return $t ? ['name' => $t->name, 'dept' => $t->department?->name, 'ix' => $teamIx[$t->id] ?? 0] : ['name' => (string) $d, 'dept' => $d, 'ix' => -1];
        };
        $label = fn (array $u) => '<div class="org-team" style="--c:'.Org::color($u['dept']).'">'.e($u['name']).'</div>';
        $crown = fn (User $u) => $u->teamMember?->is_lead ? '<span class="crown" data-tip="Team lead">'.Icon::svg('crown').'</span>' : '';
        $status = fn (User $u) => $u->employee->status && $u->employee->status !== 'Permanent';
        $card = fn (User $u) => '<div class="org-node"><span class="strip" style="background:'.Org::color($u->employee->department?->name).'"></span>'.$crown($u)
            .'<span class="av sm0" style="'.e($u->avatarStyle()).'">'.e($u->initials()).'</span><div class="nm">'.e($u->name).'</div><div class="ps">'.e((string) $u->employee->position).'</div>'
            .'<div class="lv">'.e(User::levels()[$u->employee->level] ?? '').($status($u) ? ' · <span class="st">'.e($u->employee->status).'</span>' : '').'</div></div>';
        $leaf = fn (User $u) => '<div class="org-leaf"><span class="dot" style="background:'.Org::color($u->employee->department?->name).'"></span><span class="nm">'.e($u->name).'</span>'.$crown($u)
            .'<span class="lv">'.e(User::levels()[$u->employee->level] ?? '').'</span>'.($status($u) ? '<span class="st">'.e($u->employee->status).'</span>' : '').'</div>';
        $byLevel = fn (Collection $c) => $c->sortBy(fn ($u) => [\App\Models\Designation::order($u->employee->level), $u->name])->values();

        // People with reports become branches; people without reports are boxed per group under their superior
        $node = function (User $e, ?array $parent, bool $always, bool $hideOwnLabel = false, array $seen = []) use (&$node, $kidsOf, $unitOf, $label, $card, $leaf, $byLevel) {
            $seen[$e->id] = true;   // never loops, but stay safe with old data
            $u = $unitOf($e);
            $show = ! $hideOwnLabel && ($always || ! $parent || $parent['name'] !== $u['name']);
            $units = [];
            foreach ($kidsOf($e) as $k) {
                if ($kidsOf($k)->isNotEmpty() && ! isset($seen[$k->id])) {
                    $units[] = ['u' => $unitOf($k), 'm' => 1, 'html' => fn () => $node($k, $u, false, false, $seen)];
                }
            }
            $boxes = [];
            foreach ($byLevel($kidsOf($e)->filter(fn ($k) => $kidsOf($k)->isEmpty())) as $k) {
                $ku = $unitOf($k);
                $boxes[$ku['name']] ??= ['u' => $ku, 'list' => []];
                $boxes[$ku['name']]['list'][] = $k;
            }
            foreach ($boxes as $b) {
                $units[] = ['u' => $b['u'], 'm' => 0, 'html' => fn () => '<li class="leaves">'.($always || $b['u']['name'] !== $u['name'] ? $label($b['u']) : '')
                    .'<div class="org-stack">'.implode('', array_map($leaf, $b['list'])).'</div></li>'];
            }
            usort($units, fn ($a, $b) => [$this->deptOrder($a['u']['dept']), $a['u']['ix'], -$a['m']] <=> [$this->deptOrder($b['u']['dept']), $b['u']['ix'], -$b['m']]);

            return '<li>'.($show ? $label($u) : '').$card($e).($units ? '<ul>'.implode('', array_map(fn ($x) => $x['html'](), $units)).'</ul>' : '').'</li>';
        };

        // CEO → GM at the top; every branch under the GM is labelled
        $roots = $staff->filter(fn ($u) => ! $u->employee->reports_to_id || ! $ids->has($u->employee->reports_to_id))->values();
        $gm = $roots->count() === 1 && $kidsOf($roots[0])->count() === 1 ? $kidsOf($roots[0])->first() : null;

        return $roots->map(fn ($r) => $gm
            ? '<li>'.$label($unitOf($r)).$card($r).'<ul>'.$node($gm, $unitOf($gm), true, true, [$r->id => true]).'</ul></li>'
            : $node($r, null, false))->implode('');
    }

    /** The tree was exported as an image or PDF in the browser (mock audit "Export org chart"). */
    #[On('org-exported')]
    #[Renderless]
    public function logExport(string $kind): void
    {
        if (in_array($kind, ['png', 'jpg', 'pdf'], true)) {
            AuditLog::record('Export org chart', 'Reporting lines', strtoupper($kind));
        }
    }

    public function render()
    {
        return view('livewire.org-chart')
            ->layout('layouts.pms', ['crumb' => 'People', 'current' => 'orgchart'])
            ->title('Organization Chart');
    }
}
