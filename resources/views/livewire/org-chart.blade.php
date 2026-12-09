{{--
    People › Organization Chart — same markup and classes as the mock (js/org.js PAGES.orgchart / orgBoard / orgTree).
--}}
@php
    use App\Models\User;
    use App\Support\Org;
    $staff = $this->staff;
    $desig = fn (?User $u) => User::levels()[$u?->employee?->level] ?? '';
@endphp
<div>
    <div class="tabs oc-tabs" role="tablist">
        @foreach ([['dept', 'building-2', 'By department'], ['tree', 'git-fork', 'Reporting lines']] as [$k, $i, $l])
            <button type="button" role="tab" class="tab {{ $view === $k ? 'on' : '' }}" aria-selected="{{ $view === $k ? 'true' : 'false' }}" wire:click="show('{{ $k }}')"><x-ic :name="$i" />{{ $l }}</button>
        @endforeach
    </div>

    @if ($view === 'dept')
        @php
            $top = fn (string $lv) => $staff->first(fn ($u) => $u->employee->level === $lv);
            $person = fn (?User $u, string $label) => $u ? '<div class="oc-person"><span class="av" style="'.e($u->avatarStyle()).'">'.e($u->initials()).'</span><div><b>'.e($u->name).'</b><span class="t">'.e($label).'</span></div></div>' : '';
            $mem = fn (User $u) => '<div class="oc-mem"><span class="av sm0" style="'.e($u->avatarStyle()).'">'.e($u->initials()).'</span><span class="nm">'.e($u->name).'</span>'
                // crown only, from the person's group in People › Teams; no "Team lead" word (user 2026-11-24)
                .($u->teamMember?->is_lead ? '<span class="crown" data-tip="Team lead" aria-label="Team lead">'.\App\Support\Icon::svg('crown').'</span>' : '').'<span class="lv">'.e($desig($u)).'</span></div>';
            $depts = $this->departments;
        @endphp
        <section class="card oc-board">
            <div class="oc-top">{!! $person($top('CEO'), 'Chief Executive Officer') !!}<span class="stem"></span>{!! $person($top('GM'), 'General Manager') !!}</div>
            <div class="oc-divider">{{ $depts->count() }} departments</div>
            <div class="oc-cols">
                @foreach ($depts as $id => $d)
                    @php
                        $people = $staff->filter(fn ($u) => $u->employee->department_id === $id);
                        // no separate "Head of department" box: everyone sits in their group, team leads first with a crown (user 2026-11-24)
                        $groups = $this->teams->where('department_id', $id)->values();
                        $inGroup = $groups->flatMap(fn ($g) => $g->members->pluck('user_id'))->flip();
                        $loose = Org::byLevel($people->filter(fn ($u) => ! $inGroup->has($u->id)));
                    @endphp
                    <section class="oc-dept" style="--c:{{ Org::color($d) }}" wire:key="ocd-{{ $id }}"><header><b>{{ $d }}</b><span class="xs muted">{{ $people->count() }} {{ $people->count() === 1 ? 'person' : 'people' }}</span></header>
                        @foreach ($groups as $g)
                            @if ($groups->count() > 1 || $g->name !== $d)<div class="oc-grp">{{ $g->name }}</div>@endif
                            @php $ms = $g->members->sortByDesc('is_lead')->map(fn ($m) => $staff->firstWhere('id', $m->user_id))->filter(); @endphp
                            @forelse ($ms as $u){!! $mem($u) !!}@empty<div class="oc-mem muted xs">No members yet</div>@endforelse
                        @endforeach
                        @if ($loose->isNotEmpty())<div class="oc-grp">Not in a group</div>@foreach ($loose as $u){!! $mem($u) !!}@endforeach @endif
                    </section>
                @endforeach
            </div>
        </section>
        <p class="xs muted" style="margin-top:12px">Each department shows its groups. The crown marks a team lead; a group may have none, one or several. Switch to <b>Reporting lines</b> for who reports to whom.</p>
    @else
        <section class="card" wire:key="oc-tree">
            <div class="oc-bar">
                <div class="oc-legend">@foreach ($this->legend() as $d)<span><i style="background:{{ Org::color($d) }}"></i>{{ $d }}</span>@endforeach<span class="lead"><x-ic name="crown" />Team lead</span></div>
                <div class="oc-zoom" wire:ignore><x-ib icon="zoom-out" tip="Zoom out" onclick="zoomOrg(-.1)" /><span class="xs" id="oc-zl">Fit</span><x-ib icon="zoom-in" tip="Zoom in" onclick="zoomOrg(.1)" />
                    <button type="button" class="btn sm sec" onclick="OC.zoom = 1; fitOrg()"><x-ic name="maximize" />Fit to width</button></div>
                <details class="mm"><summary class="btn sm"><x-ic name="image-down" />Export<x-ic name="chevron-down" /></summary><div class="mmenu">
                    @foreach ([['png', 'image', 'PNG image', 'High resolution'], ['jpg', 'image', 'JPG image', 'Smaller file for chat and email'], ['pdf', 'file-text', 'PDF (A4 landscape)', 'Ready to print on one page']] as [$k, $i, $l, $h])
                        <button type="button" onclick="exportOrg('{{ $k }}')"><span class="mi"><x-ic :name="$i" /></span><span class="mt"><b>{{ $l }}</b><small>{{ $h }}</small></span></button>
                    @endforeach
                </div></details>
            </div>
            <div class="org-scroll" id="org-scroll" x-data x-init="$nextTick(() => { fitOrg(); orgPanZoom(); })">
                <div class="tree" id="tree" data-company="{{ config('pms.company.name') }}" data-logo="{{ config('pms.company.logo') }}"><ul>{!! $this->treeHtml() !!}</ul></div>
            </div>
        </section>
        <p class="xs muted" style="margin-top:12px"><b>Drag</b> to move around and <b>scroll</b> to zoom. Built from each employee's <b>Reports to</b>. People with nobody under them are boxed per group under their superior.</p>
    @endif
</div>
