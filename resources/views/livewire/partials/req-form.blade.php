{{-- Note · Type (Link / File) · the link or the file (mock reqFormHtml). Needs: f.note, f.url, rqKind, rqFile on the component. --}}
<div class="req-grid">
    <div><label for="rq-n">Note</label><input class="input" id="rq-n" maxlength="300" placeholder="{{ $rqKind === 'link' ? 'e.g. Figma · homepage design' : 'e.g. API Paypoll file' }}" wire:model="f.note" autofocus></div>
    <div><label for="rq-k">Type</label><select class="input" id="rq-k" wire:model.live="rqKind"><option value="link">Link</option><option value="file">File</option></select></div>
    @if ($rqKind === 'link')
        <div><label for="rq-u">Link</label><input class="input" id="rq-u" maxlength="1000" placeholder="https://www.figma.com/design/..." wire:model="f.url"></div>
    @else
        <div><label for="rq-f">File</label><input class="input file" id="rq-f" type="file" wire:model="rqFile"></div>
    @endif
</div>
<p class="xs muted">Files up to 10 MB (documents, images, design files, zip). Only people who can open this page can download them.</p>
