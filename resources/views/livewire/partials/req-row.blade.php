{{-- One requirement / attachment row (mock reqRowHtml): note on top, the link or file below. $r, $kind (req | pre), $remove (wire action or null), $meta --}}
<div class="req-row"><span class="req-ic" data-tip="{{ $r->kind === 'link' ? 'Link' : 'File' }}"><x-ic :name="$r->kind === 'link' ? 'link' : 'file'" /></span>
    <div class="req-txt">@if ($r->note)<b>{{ $r->note }}</b>@endif
        @if ($r->kind === 'link')<a class="link small" href="{{ $r->url }}" target="_blank" rel="noopener noreferrer">{{ $r->url }}</a>
        @else<span class="small muted">{{ $r->file_name }} · {{ $r->sizeLabel() }}</span>@endif
        @if (! empty($meta))<span class="xs muted">{{ $meta }}</span>@endif</div>
    @if ($r->kind === 'file')<a class="icon-btn" href="{{ route('work-file', [$kind, $r]) }}" data-tip="Download" aria-label="Download {{ $r->file_name }}"><x-ic name="download" /></a>@endif
    @if (! empty($remove))<x-ib icon="x" tip="Remove" wire:click="{{ $remove }}" />@endif
</div>
