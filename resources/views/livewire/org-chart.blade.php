{{--
    People › Organization Chart — same markup and classes as the People mockup (pages/orgchart.js).
--}}
@php
    use App\Models\User;
    use App\Support\Org;
    $staff = $this->staff;
    $depts = $this->departments;
    $heads = $this->heads;
    $n = $depts->count();
    $inDepts = $staff->filter(fn ($u) => $depts->has($u->employee->department_id))->count();
    $desig = fn (?User $u) => User::levels()[$u?->employee?->level] ?? '';
    $top = fn (string $lv) => $staff->first(fn ($u) => $u->employee->level === $lv);
    $person = fn (?User $u) => $u ? '<div class="oc-person"><span class="av" style="'.e($u->avatarStyle()).'">'.e($u->initials()).'</span><div><b>'.e($u->name).'</b><span class="t">'.e($desig($u)).'</span></div></div>' : '';
    $mem = fn (User $u) => '<div class="oc-mem"><span class="av sm0" style="'.e($u->avatarStyle()).'">'.e($u->initials()).'</span><span class="nm">'.e($u->name).'</span>'
        .($u->teamMember?->is_lead ? '<span class="crown" data-tip="Team Lead" aria-label="Team Lead">'.\App\Support\Icon::svg('crown').'</span>' : '').'<span class="lv">'.e($desig($u)).'</span></div>';
    $plural = fn (int $c, string $a, string $b) => $c === 1 ? $a : $b;
    $ceo = $top('CEO');
    $gm = $top('GM');
@endphp
<div>
    <section class="card oc-wrap">
        <div class="oc-bar">
            <span class="small muted" style="flex:1"><span class="crown" style="margin:0 4px 0 0"><x-ic name="crown" /></span>Team Lead · Every reporting line in one view. {{ $inDepts }} {{ $plural($inDepts, 'person', 'people') }} across {{ $n }} {{ $plural($n, 'department', 'departments') }}.</span>
            <div class="oc-zoom" wire:ignore><x-ib icon="zoom-out" tip="Zoom Out" onclick="zoomOrg(-.25)" /><span class="xs" id="oc-zl">Fit</span><x-ib icon="zoom-in" tip="Zoom In" onclick="zoomOrg(.25)" />
                <button type="button" class="btn sm sec" onclick="resetOrg()"><x-ic name="maximize" />Reset View</button></div>
            <details class="mm" wire:ignore><summary class="btn sm"><x-ic name="download" />Download<x-ic name="chevron-down" /></summary><div class="mmenu">
                @foreach ([['png', 'image', 'PNG Image', 'High resolution'], ['jpg', 'image', 'JPG Image', 'Smaller file for chat and email'], ['pdf', 'file-text', 'PDF (A4 Landscape)', 'Ready to print on one page']] as [$k, $i, $l, $h])
                    <button type="button" onclick="exportOrg('{{ $k }}')"><span class="mi"><x-ic :name="$i" /></span><span class="mt"><b>{{ $l }}</b><small>{{ $h }}</small></span></button>
                @endforeach
            </div></details>
        </div>
        <div class="oc-view" id="oc-view" x-data x-init="$nextTick(() => { fitOrg(); orgPanZoom(); })">
            <div class="oc-fit" id="oc-fit" data-company="{{ config('pms.company.name') }}" data-logo="{{ config('pms.company.logo') }}">
                <div class="oc-top">{!! $person($ceo) !!}@if ($ceo && $gm)<span class="stem"></span>@endif{!! $person($gm) !!}</div>
                <div class="oc-divider">{{ $n }} {{ $plural($n, 'department', 'departments') }}</div>
                <div class="oc-cols">
                    @foreach ($depts as $id => $d)
                        @php
                            $people = $staff->filter(fn ($u) => $u->employee->department_id === $id);
                            $head = $people->firstWhere('id', $heads[$id] ?? 0);
                            $groups = $this->teams->where('department_id', $id)->values();
                            $inGroup = $groups->flatMap(fn ($g) => $g->members->pluck('user_id'))->flip();
                            $loose = Org::byLevel($people->filter(fn ($u) => ! $inGroup->has($u->id) && $u->id !== $head?->id));
                        @endphp
                        <section class="oc-dept" wire:key="ocd-{{ $id }}"><header><b>{{ $d }}</b><span class="xs muted">{{ $people->count() }} {{ $plural($people->count(), 'person', 'people') }}</span></header>
                            @if ($head)<div class="oc-hod"><span class="av sm0" style="{{ $head->avatarStyle() }}">{{ $head->initials() }}</span><div><b>{{ $head->name }}</b><span class="t">Head of Department</span></div></div>@endif
                            @foreach ($loose as $u){!! $mem($u) !!}@endforeach
                            @foreach ($groups as $g)
                                @php $ms = Org::byLevel($g->members->sortBy('id')->map(fn ($m) => $staff->firstWhere('id', $m->user_id))->filter(fn ($u) => $u && $u->id !== $head?->id))->sortByDesc(fn ($u) => $u->teamMember?->is_lead ? 1 : 0)->values(); @endphp
                                @if ($ms->isNotEmpty())
                                    @if ($groups->count() > 1 || $g->name !== $d)<div class="oc-grp">{{ $g->name }}</div>@endif
                                    @foreach ($ms as $u){!! $mem($u) !!}@endforeach
                                @endif
                            @endforeach
                        </section>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
</div>
