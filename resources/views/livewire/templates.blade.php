{{--
    Company › Templates — same markup and classes as the mock (js/templates.js PAGES.templates / projTplCard / preTplCard / featureLibSection).
--}}
@php
    use App\Models\ProjectTemplate;
    $mg = $this->canManage;
    $P = $this->projectTemplates;
    $Q = $this->preTemplates;
    $pa = $P->whereNull('archived_on');
    $qa = $Q->whereNull('archived_on');
    $arch = $P->whereNotNull('archived_on')->map(fn ($t) => ['p', $t])->concat($Q->whereNotNull('archived_on')->map(fn ($t) => ['q', $t]));
    $req = '<b class="req">*</b>';
    $foot = function (string $kind, $t) use ($mg) {
        $who = $t->archived_on
            ? 'Archived by '.e($t->archiver?->name ?? '—').' · '.$t->archived_on->format('d/m/y').($t->archive_reason ? ' · '.e($t->archive_reason) : '')
            : 'Made by '.e($t->creator?->name ?? '—').' · '.$t->created_on->format('d/m/y');
        $ic = fn ($n) => \App\Support\Icon::svg($n);
        $btns = ! $mg ? '' : ($t->archived_on
            ? '<button type="button" class="icon-btn" data-tip="Restore" aria-label="Restore" wire:click="openRestore(\''.$kind.'\', '.$t->id.')">'.$ic('archive-restore').'</button>'
            : ($kind === 'q'
                ? '<button type="button" class="icon-btn" data-tip="Edit" aria-label="Edit" wire:click="openPre('.$t->id.')">'.$ic('pencil').'</button>'
                : '<button type="button" class="icon-btn" data-tip="Rename" aria-label="Rename" wire:click="openRename('.$t->id.')">'.$ic('pencil').'</button>')
              .'<button type="button" class="icon-btn" data-tip="Archive" aria-label="Archive" wire:click="openArchive(\''.$kind.'\', '.$t->id.')">'.$ic('archive').'</button>');

        return '<div class="tpl-f"><span class="xs muted">'.$who.'</span><span class="tpl-btns">'.$btns.'</span></div>';
    };
@endphp
<div>
    @php
        $projCard = function ($t) use ($foot) {
            $h = $t->hours();
            $html = '<div class="card tpl-card '.($t->archived_on ? 'arch' : '').'" wire:key="tp-'.$t->id.'"><div><h3>'.e($t->name).'</h3><div class="small muted">'.e($t->description).'</div></div>'
                .'<div class="wc"><span class="chip c-sky">'.count($t->milestones).' milestones</span><span class="chip c-gray">'.$t->taskCount().' tasks</span>'.($h ? '<span class="chip c-gray">about '.rtrim(rtrim(number_format($h, 1), '0'), '.').'h</span>' : '').'</div><div class="tpl-ms">';
            foreach ($t->milestones as $i => $m) {
                $n = count($m['tasks'] ?? []);
                $html .= '<details class="tpl-m"><summary><span class="dot sm">'.($i + 1).'</span><b>'.e($m['name']).'</b><span class="chip sm c-gray">'.e(ProjectTemplate::STAGES[$m['stage']] ?? '').'</span><span class="xs muted">'.$n.' '.($n === 1 ? 'task' : 'tasks').'</span></summary><ul>';
                foreach ($m['tasks'] ?? [] as [$tn, $hh]) {
                    $html .= '<li>'.e($tn).($hh ? ' <span class="xs muted">· '.e($hh).'h</span>' : '').'</li>';
                }
                $html .= '</ul></details>';
            }

            return $html.'</div>'.$foot('p', $t).'</div>';
        };
        $preCard = fn ($t) => '<div class="card tpl-card '.($t->archived_on ? 'arch' : '').'" wire:key="pt-'.$t->id.'"><div><h3>'.e($t->name).'</h3><div class="small muted">'.e($t->description).'</div></div>'
            .'<div class="wc"><span class="chip c-sky">'.count($t->items).' items</span></div><ul class="pre-list">'
            .collect($t->items)->map(fn ($i) => '<li>'.\App\Support\Icon::svg('square').e($i).'</li>')->implode('').'</ul>'.$foot('q', $t).'</div>';
        $empty = fn ($icon, $title, $text, $btn = '') => '<div class="empty"><span class="big">'.\App\Support\Icon::svg($icon).'</span><h3>'.e($title).'</h3><p class="muted small">'.e($text).'</p>'.$btn.'</div>';
    @endphp

    @php $tabs = ['project' => ['Project Templates', $pa->count()], 'pre' => ['Prerequisite Templates', $qa->count()], 'features' => ['Campaign Features', $this->features->whereNull('archived_on')->count()]] + ($arch->isNotEmpty() ? ['archived' => ['Archived', $arch->count()]] : []); $tab = isset($tabs[$this->tab]) ? $this->tab : 'project'; @endphp
    @php $tabIc = ['project' => 'folder-kanban', 'pre' => 'clipboard-list', 'features' => 'sparkles', 'archived' => 'archive']; @endphp
    <nav class="ptabs" role="tablist" aria-label="Templates" style="margin-bottom:16px">@foreach ($tabs as $k => [$l, $n])<button type="button" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" class="ptab {{ $tab === $k ? 'on' : '' }}" wire:click="$set('tab', '{{ $k }}')"><x-ic :name="$tabIc[$k]" />{{ $l }} <span class="n">{{ $n }}</span></button>@endforeach</nav>

    @if ($tab === 'project')
    <section class="tpl-sec">
        <div class="sec-title"><div><h2><x-ic name="layers" />Project templates <span class="n">{{ $pa->count() }}</span></h2>
            <p class="small muted">Pick one in New Project to add its milestones.</p></div></div>
        <div class="tpl-grid">{!! $pa->isNotEmpty() ? $pa->map($projCard)->implode('') : $empty('layers', 'No project templates yet', 'Save a planned project as a template from its project page.') !!}</div>
    </section>

    @endif

    @if ($tab === 'pre')
    <section class="tpl-sec">
        <div class="sec-title"><div><h2><x-ic name="clipboard-list" />Prerequisite templates <span class="n">{{ $qa->count() }}</span></h2>
            <p class="small muted">Things to get ready before work starts. Shown as quick Add buttons in New Project.</p></div></div>
        <div class="tpl-grid">{!! $qa->isNotEmpty() ? $qa->map($preCard)->implode('') : $empty('clipboard-list', 'No prerequisite templates yet', 'Make a list you can reuse in every new project.', $mg ? '<button type="button" class="btn" wire:click="openPre(null)">'.\App\Support\Icon::svg('plus').'template</button>' : '') !!}</div>
    </section>

    @endif

    {{-- Campaign features (mock featureLibSection) --}}
    @php $act = $this->features->whereNull('archived_on'); $fArch = $this->features->whereNotNull('archived_on'); @endphp
    @if ($tab === 'features')
    <section class="tpl-sec">
        <div class="sec-title fl-head"><div><h2><x-ic name="puzzle" />Campaign features <span class="n">{{ $act->count() }}</span></h2>
            <p class="small muted">Features you can pick in New Campaign.</p></div>
            @if ($mg)<button type="button" class="btn sm sec" wire:click="openFeature"><x-ic name="plus" />New feature</button>@endif</div>
        <div class="card fl-list">
            @forelse ($act as $x)
                @include('livewire.partials.feature-row', ['x' => $x, 'mg' => $mg, 'uses' => $this->featureUses($x->name)])
            @empty
                <p class="small muted" style="padding:14px">No features yet.</p>
            @endforelse
            @if ($fArch->isNotEmpty())
                <div class="fl-arch">Archived ({{ $fArch->count() }}) · cannot be picked in New campaign</div>
                @foreach ($fArch as $x)@include('livewire.partials.feature-row', ['x' => $x, 'mg' => $mg, 'uses' => $this->featureUses($x->name)])@endforeach
            @endif
        </div>
    </section>

    @endif

    @if ($tab === 'archived' && $arch->isNotEmpty())
        <section class="tpl-sec">
            <p class="small muted">Restore one to use it again.</p>
            <div class="tpl-grid">{!! $arch->map(fn ($x) => $x[0] === 'p' ? $projCard($x[1]) : $preCard($x[1]))->implode('') !!}</div>
        </section>
    @endif

    {{-- ================= New: what to create (like Projects & Campaigns › New, user 2026-11-24) ================= --}}
    @if (in_array($modal, ['new', 'pick', 'fromProject'], true))
        <div class="overlay" id="overlay" wire:key="ov-tpl-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            @if ($modal === 'new')
                <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title">
                    <div class="modal-h"><span class="modal-ico"><x-ic name="plus" /></span><h3 id="m-title">What do you want to create?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="choices">
                        <button type="button" class="choice" wire:click="chooseNew('project')"><x-ic name="layout-template" /><b>Project template</b><span>Milestones copied from a planned project, picked later in New project.</span></button>
                        <button type="button" class="choice" wire:click="chooseNew('pre')"><x-ic name="clipboard-list" /><b>Prerequisite template</b><span>A list of things to get ready before work starts, e.g. domain and SSL.</span></button>
                    </div>
                </div>
            @elseif ($modal === 'fromProject')
                {{-- Save as a template, right here (user 2026-11-24): same checks and data as the project page --}}
                @php
                    $sp = $this->templateSources->firstWhere('id', (int) ($f['pid'] ?? 0));
                    $data = $sp ? \App\Models\ProjectTemplate::dataFrom($sp) : [];
                    $nt = collect($data)->sum(fn ($m) => count($m['tasks']));
                    $req = '<b class="req">*</b>';
                @endphp
                <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="saveFromProject" novalidate>
                    <div class="modal-h"><span class="modal-ico"><x-ic name="copy-plus" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">Save as a template</h3><div class="small muted">{{ $sp?->name }}</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="fgrid">
                        <div class="note full"><x-ic name="info" /><span>This saves {{ count($data) }} {{ count($data) === 1 ? 'milestone' : 'milestones' }} and {{ $nt }} {{ $nt === 1 ? 'task' : 'tasks' }}. People are not saved, and dates become positions inside the project dates.</span></div>
                        <div class="full"><label for="tp-tn">Template name {!! $req !!}</label><input class="input" id="tp-tn" maxlength="100" placeholder="e.g. Online shop build" wire:model="f.name" autofocus></div>
                        <div class="full"><label for="tp-td">What is it for? {!! $req !!}</label><textarea class="input" id="tp-td" rows="3" maxlength="1000" wire:model="f.desc"></textarea></div>
                    </div>
                    @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="chooseNew('project')"><x-ic name="arrow-left" />Back</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="check" />Save template</button></div>
                </form>
            @else
                <div class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title">
                    <div class="modal-h"><span class="modal-ico"><x-ic name="layout-template" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">Pick a project to copy</h3><div class="small muted">Its milestones become the template.</div></div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    @if ($this->templateSources->isEmpty())
                        <div class="note"><x-ic name="info" /><span>No project has milestones yet. Plan a project first, then save it as a template.</span></div>
                    @else
                        <div class="pick-list">
                            @foreach ($this->templateSources as $sp)
                                <button type="button" class="pick-row" wire:click="pickSource({{ $sp->id }})" wire:key="src-{{ $sp->id }}"><x-ic name="folder-kanban" /><span><b>{{ $sp->name }}</b><small>{{ $sp->client_name ?: 'Internal' }} · {{ $sp->milestones->count() }} {{ $sp->milestones->count() === 1 ? 'milestone' : 'milestones' }}</small></span><x-ic name="chevron-right" /></button>
                            @endforeach
                        </div>
                    @endif
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="openNew"><x-ic name="arrow-left" />Back</button></div>
                </div>
            @endif
        </div>
    @endif

    {{-- ================= popups (mock openForm / confirmBox), centred ================= --}}
    @if ($modal && ($modal === 'pre' || $modal === 'feat' || $this->target))
        @php $t = $this->target; @endphp
        <div class="overlay" id="overlay" wire:key="ov-tpl-{{ $modal }}" x-data x-on:mousedown.self="$wire.closeModal()" x-on:keydown.escape.window="$wire.closeModal()">
            @if ($modal === 'restore')
                <form class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="restore" novalidate>
                    <div class="modal-h"><span class="modal-ico"><x-ic name="archive-restore" /></span><h3 id="m-title">Restore the template?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="modal-b" id="m-body">{{ $t->name }} can be picked in New project again.</div>
                    @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn" wire:loading.attr="disabled"><x-ic name="archive-restore" />Restore</button></div>
                </form>
            @elseif ($modal === 'feat-archive')
                <form class="modal" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="archiveFeature" novalidate>
                    <div class="modal-h"><span class="modal-ico bad"><x-ic name="archive" /></span><h3 id="m-title">Archive this feature?</h3><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="modal-b" id="m-body">{{ $t->name }} can no longer be picked in New campaign. Campaigns that use it are not changed. You can restore it.</div>
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal">Close</button><button type="submit" class="btn danger" wire:loading.attr="disabled"><x-ic name="archive" />Archive</button></div>
                </form>
            @else
                @php
                    [$title, $sub, $icon, $tone, $submit, $ok, $okIcon, $okCls] = match ($modal) {
                        'rename' => ['Rename the template', $t?->name, 'pencil', '', 'saveRename', 'Save', 'check', ''],
                        'pre' => [$t ? 'Edit prerequisite template' : 'template', $t?->name, 'clipboard-list', '', 'savePre', $t ? 'Save' : 'Create template', 'check', ''],
                        'archive' => ['Archive the template', $t?->name, 'archive', 'bad', 'archive', 'Archive', 'archive', 'danger'],
                        'feat' => [$t ? 'Edit the feature' : 'New campaign feature', $t?->name, $t ? 'pencil' : 'puzzle', '', 'saveFeature', $t ? 'Save' : 'Add feature', 'check', ''],
                    };
                @endphp
                <form class="modal wide" role="dialog" aria-modal="true" aria-labelledby="m-title" wire:submit="{{ $submit }}" novalidate>
                    <div class="modal-h"><span class="modal-ico {{ $tone }}"><x-ic :name="$icon" /></span><div style="flex:1;min-width:0"><h3 id="m-title" style="padding-top:0">{{ $title }}</h3>@if ($sub)<div class="small muted">{{ $sub }}</div>@endif</div><x-ib icon="x" tip="Close" wire:click="closeModal" /></div>
                    <div class="fgrid">
                        @if (in_array($modal, ['rename', 'pre'], true))
                            <div class="full"><label for="f-name">Template name {!! $req !!}</label><input class="input" id="f-name" maxlength="100" autocomplete="off" @if ($modal === 'pre') placeholder="e.g. Website / app launch" @endif wire:model="f.name" autofocus></div>
                            <div class="full"><label for="f-desc">What is it for? {!! $req !!}</label><textarea class="input" id="f-desc" rows="3" maxlength="1000" wire:model="f.desc"></textarea></div>
                            @if ($modal === 'pre')
                                <div class="full"><label for="f-items">Items (one per line) {!! $req !!}</label><textarea class="input" id="f-items" rows="6" placeholder="Domain name&#10;SSL certificate&#10;Staging server" wire:model="f.items"></textarea></div>
                            @endif
                        @elseif ($modal === 'archive')
                            <div class="note full"><x-ic name="info" /><span>It can no longer be picked in New project. Projects that already used it keep their items. You can restore it later.</span></div>
                            <div class="full"><label for="f-reason">Reason {!! $req !!}</label><textarea class="input" id="f-reason" rows="3" maxlength="500" wire:model="f.reason" autofocus></textarea></div>
                        @else
                            <div class="full"><label for="f-fname">Feature name {!! $req !!}</label><input class="input" id="f-fname" maxlength="100" autocomplete="off" @unless ($t) placeholder="e.g. Lucky Draw" @endunless wire:model="f.name" autofocus>
                                @if ($t)<div class="xs muted" style="margin-top:4px">Campaigns that already use it keep the old name.</div>@endif</div>
                            <div class="full"><label for="f-fdesc">Details <span class="muted xs">(Optional)</span></label><textarea class="input" id="f-fdesc" rows="3" maxlength="1000" placeholder="What is this feature? What does the team need to know or prepare?" wire:model="f.desc"></textarea></div>
                        @endif
                    </div>
                    @if ($err)<div class="err" role="alert">{{ $err }}</div>@endif
                    <div class="modal-f"><button type="button" class="btn sec" wire:click="closeModal"><x-ic name="x" />Cancel</button><button type="submit" class="btn {{ $okCls }}" wire:loading.attr="disabled"><x-ic :name="$okIcon" />{{ $ok }}</button></div>
                </form>
            @endif
        </div>
    @endif
</div>
