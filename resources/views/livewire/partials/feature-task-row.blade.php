            @php
                $fc = $ft->feature->campaign; $fdone = $ft->isDone(); $fst = $ft->st(); $fcan = \App\Support\FeatureTaskFlow::canSubmit($ft, auth()->user());
                $fd = $ft->due_date ? (int) today()->diffInDays($ft->due_date, false) : null;
                $flate = ! $fdone && $fd !== null && $fd < 0;
                $fnote = $fdone || $fd === null ? '' : ucfirst($fd < 0 ? (-$fd).' '.($fd === -1 ? 'day' : 'days').' late' : ($fd === 0 ? 'due today' : ($fd === 1 ? 'due tomorrow' : "in {$fd} days")));
                $flast = $ft->updates->where('kind', '!=', 'comment')->first(); $fpr = (int) $ft->progress;
            @endphp
            <tr wire:key="ft-{{ $ft->id }}" class="mrow ftrow {{ $fdone ? 'is-done' : '' }} {{ $ft->isFlagged() ? 'flagged' : '' }}">
                <td class="cbcol"><input type="checkbox" class="cb" @if (! $fcan) aria-disabled="true" onclick="return false" style="cursor:default" @else wire:click.prevent="openFeatureSubmit({{ $ft->id }})" data-tip="Submit for review" @endif aria-label="Submit for review: {{ $ft->name }}"></td>
                <td class="idcol"><span class="idtag">FTK-{{ str_pad((string) $ft->id, 3, '0', STR_PAD_LEFT) }}</span></td>
                <td class="tn">
                    <div class="tn-l"><b @if ($ft->description) data-tip="{{ $ft->description }}" @endif>{{ $ft->name }}</b><span class="chip sm c-violet">Campaign</span>
                        @if ($fst === \App\Enums\TaskStatus::Rework)<span class="chip sm c-red rw" data-tip="Returned for rework{{ $ft->return_note ? ': '.$ft->return_note : '' }}"><x-ic name="rotate-ccw" />Rework{{ $ft->rework_count > 1 ? ' ×'.$ft->rework_count : '' }}</span>@endif</div>
                    <div class="xs muted">{{ $fc->name }} · {{ $ft->feature->name }}</div>
                    @if ($ft->isFlagged() || $ft->hasExtension())
                        <div class="wc">
                            @if ($ft->isFlagged())<span class="chip sm c-red flag-c" data-tip="{{ $ft->blocker?->name }} · {{ $ft->blocked_since?->format('d/m/y') }}: {{ $ft->blocked_note }}">🚩 {{ $ft->blocked_category }}</span>@endif
                            @if ($ft->hasExtension())<span class="chip sm c-violet" data-tip="{{ $ft->ext_reason }}: {{ $ft->ext_details }}">Extension asked: +{{ $ft->ext_days }} {{ $ft->ext_days === 1 ? 'day' : 'days' }}</span>@endif
                        </div>
                    @endif
                </td>
                <td class="nowrap">{{ $ft->created_at?->format('d/m/y') }}</td>
                <td class="nowrap datec">@if ($ft->due_date)<div class="due {{ $flate ? 'late' : '' }}">{{ $ft->due_date->format('d M Y') }}</div>@if ($fnote)<span class="when {{ $flate ? 'late' : ($fd <= 1 ? 'soon' : '') }}">{{ $fnote }}</span>@endif @else<div class="due">No due date</div>@endif</td>
                <td class="nowrap"><span @if ($tt = $ft->timeTip()) data-tip="{{ $tt }}" @endif>{{ $ft->timeUsed() }}</span></td>
                <td class="pcol"><b>{{ $fpr }}%</b><div class="bar {{ $fpr >= 100 ? 'done' : '' }}"><i style="width:{{ $fpr }}%"></i></div><span class="xs muted">{{ $flast ? $flast->created_at->format('d/m/y H:i') : 'no update yet' }}</span></td>
                <td><span class="chip {{ $fst->chip() }}">{{ $fst->value }}</span>@if ($fst === \App\Enums\TaskStatus::InReview)<div class="xs muted" style="margin-top:4px">Waiting for the review</div>@endif</td>
                <td><div class="tact">@include('livewire.partials.feature-task-actions')</div></td>
                <td class="mc" colspan="{{ $hideWho ? 9 : 10 }}">
                    <div class="mc-top">
                        <input type="checkbox" class="cb" @if (! $fcan) aria-disabled="true" onclick="return false" style="cursor:default" @else wire:click.prevent="openFeatureSubmit({{ $ft->id }})" @endif aria-label="Submit for review: {{ $ft->name }}">
                        <button type="button" class="mc-t" wire:click="openFeatureModal({{ $ft->id }}, 'view')" aria-label="View {{ $ft->name }}"><b>{{ $ft->name }}</b><small>Campaign · {{ $fc->name }} · {{ $ft->feature->name }}</small></button>
                        <span class="chip sm {{ $fst->chip() }}">{{ $fst->value }}</span>
                    </div>
                    <div class="mc-mid"><div class="mc-meta">@if ($ft->due_date)<span>Due <b class="{{ $flate ? 'due-red' : '' }}">{{ $ft->due_date->format('d/m/y') }}</b></span>@if ($fnote)<span class="when {{ $flate ? 'late' : '' }}">{{ $fnote }}</span>@endif @endif
                        @if ($ft->isFlagged())<span class="chip sm c-red flag-c">🚩 {{ $ft->blocked_category }}</span>@endif @if ($ft->hasExtension())<span class="chip sm c-violet">Extension asked</span>@endif
                        <span><b>{{ $fpr }}%</b> done</span></div></div>
                    <div class="mc-act"><span class="mc-grow"></span>@include('livewire.partials.feature-task-actions')</div>
                </td>
            </tr>
