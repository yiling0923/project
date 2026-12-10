{{-- One task row on the Milestones list (mock taskRow). Needs $t, $sub, $addT, $openTask, $fmt, $bar, $prChip, $dueLv from the parent view. --}}
@php
    use App\Enums\TaskStatus;
    use App\Support\WorkPeople;
    $lv = $dueLv($t);
    $pl = $t->progressLevel();
    $d = (int) today()->diffInDays($t->due_date, false);
    $note = match (true) {
        $t->status === TaskStatus::Done => '',
        $t->status === TaskStatus::InReview => '<span class="when">Submitted</span>',
        default => '<span class="when '.(['red' => 'late', 'amber' => 'soon'][$lv] ?? '').'">'.ucfirst($d < 0 ? -$d.' '.($d === -1 ? 'day' : 'days').' late' : ($d === 0 ? 'due today' : ($d === 1 ? 'due tomorrow' : "in {$d} days"))).'</span>',
    };
    $flags = collect([
        $t->isFlagged() ? '<span class="chip sm c-red flag-c" data-tip="'.e($t->blocker?->name.' · '.$t->blocked_since?->format('d/m/y').': '.$t->blocked_note).'">🚩 '.e($t->blocked_category).'</span>' : null,
        $t->from_template ? '<span class="chip sm c-violet" data-tip="Given to the PIC for now. Use Edit task to give it to the right person.">From template</span>' : null,
        $t->rework_count ? '<span class="chip sm c-red">Rework</span>' : null,
    ])->filter()->implode('');
@endphp
<tr class="{{ $sub ? 'gsub' : '' }} {{ $t->isFlagged() ? 'flagged' : '' }}" wire:key="mt-{{ $t->id }}"><td class="tn"><span class="idtag">{{ $t->code() }}</span> <b>{{ $t->name }}</b> {!! $prChip($t->priority->value ?? $t->priority) !!}@if ($flags)<div class="wc">{!! $flags !!}</div>@endif</td>
    <td><span class="who-c"><span class="av sm0" style="{{ $t->assignee?->avatarStyle() }}">{{ $t->assignee?->initials() }}</span><span><b>{{ $t->assignee?->name }}</b><small>{{ $t->assignee ? WorkPeople::line($t->assignee) : '' }}</small></span></span></td>
    <td class="nowrap">{{ $fmt($t->created_on) }}</td>
    <td class="nowrap duec datec"><div class="due {{ $lv === 'red' ? 'late' : '' }}">{{ $t->due_date->format('d M Y') }}</div>{!! $note !!}</td>
    <td class="nowrap"><span @if ($tt = $t->timeTip()) data-tip="{{ $tt }}" @endif>{{ $t->timeUsed() }}</span></td>
    <td class="pcol"><b class="{{ $pl ? 'pct-'.$pl : '' }}">{{ $t->prog() }}%</b>{!! $bar($t->prog(), $pl) !!}</td>
    <td><span class="chip {{ \App\Livewire\ProjectMilestones::TC[$t->status->value] ?? 'c-gray' }}">{{ $t->status->value }}</span></td>
    <td><div class="tact"><x-ib icon="eye" tip="View task" onclick="{{ $openTask('view', $t->id) }}" />@if ($addT && $t->status !== TaskStatus::Done)<x-ib icon="pencil" tip="Edit task" onclick="{{ $openTask('edit', $t->id) }}" />@endif
        {{-- In review: Accept the work, right of the pencil (user 2026-11-24); same rule as My tasks (reviewer, PM or PIC) --}}
        @if ($t->status === TaskStatus::InReview && (new \App\Support\TaskRules(auth()->user()))->canReview($t))<x-ib icon="circle-check" tip="Accept the work" tone="ok" onclick="{{ $openTask('accept', $t->id) }}" />@endif
        @if ($t->status === TaskStatus::Done && (new \App\Support\TaskRules(auth()->user()))->canReopen($t))<x-ib icon="rotate-ccw" tip="Reopen the task" onclick="{{ $openTask('reopen', $t->id) }}" />@endif
        {{-- the red flag: whoever raised it or the PM / PIC can say the problem is solved (user 2026-12-10) --}}
        @php $tr = new \App\Support\TaskRules(auth()->user()); @endphp
        @if ($tr->canClearFlag($t))<x-ib icon="flag-off" tip="Problem solved" tone="ok" onclick="{{ $openTask('unblock', $t->id) }}" />@elseif ($tr->canFlag($t))<x-ib icon="flag" tip="Flag a problem" onclick="{{ $openTask('block', $t->id) }}" />@endif</div></td></tr>
