<?php

namespace App\Livewire;

use App\Models\Prerequisite;
use App\Models\PrerequisiteTemplate;
use App\Support\WorkPeople;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\WithFileUploads;

/**
 * "Prerequisites" card (mock preCard / preToggle / preModal / preDel / preAttach / preAttachSave / preDetach),
 * for projects and campaigns: not ready on top, ready at the bottom; tick off, edit, remove, attach links or files.
 */
class WorkPrerequisites extends WorkCard
{
    use WithFileUploads;

    public const TONE = ['Pending' => 'c-gray', 'In progress' => 'c-sky', 'Blocked' => 'c-amber', 'Done' => 'c-green'];

    public const ICON = ['Pending' => 'circle', 'In progress' => 'circle-dot', 'Blocked' => 'circle-alert', 'Done' => 'circle-check'];

    public string $rqKind = 'link';

    public $rqFile = null;

    /** Owner choices (mock projOwnerOpts): External / client, the team, then all staff. */
    public function ownerOptions(): Collection
    {
        $x = $this->work;
        $teamIds = $x->members->pluck('user_id')->all();
        $everyone = WorkPeople::everyone();

        return collect([['ext', 'External / client']])
            ->concat($everyone->whereIn('id', $teamIds)->map(fn ($u) => [(string) $u->id, $u->name]))
            ->concat($everyone->whereNotIn('id', $teamIds)->reject(fn ($u) => $u->employee?->is_partner)->map(fn ($u) => [(string) $u->id, $u->name]))
            ->values();
    }

    /** The same people for the searchable picker (<x-pick>): [id, label, group]. */
    public function ownerPick(): Collection
    {
        $x = $this->work;
        $teamIds = $x->members->pluck('user_id')->all();
        $everyone = WorkPeople::everyone();

        return collect([['id' => 'ext', 'label' => 'External / client', 'group' => 'Not a person on the team']])
            ->concat($everyone->whereIn('id', $teamIds)->map(fn ($u) => ['id' => $u->id, 'label' => $u->name.' · '.WorkPeople::line($u), 'group' => 'This '.($x instanceof \App\Models\Campaign ? 'campaign' : 'project').'\'s team']))
            ->concat($everyone->whereNotIn('id', $teamIds)->reject(fn ($u) => $u->employee?->is_partner)->map(fn ($u) => WorkPeople::option($u)))
            ->values();
    }

    /** The team, or the owner of that prerequisite (user 2026-11-25): mark it ready, attach a file or link. */
    private function mayTouch(?Prerequisite $r): bool
    {
        return $this->canFiles() || ($r && $r->owner_id === $this->me->id && ! $this->work->isClosed());
    }

    private function item(int $id): ?Prerequisite
    {
        return $this->work->prerequisites()->with('files')->find($id);
    }

    public function toggle(int $id): void
    {
        $r = $this->item($id);
        if (! $r || ! $this->mayTouch($r)) {
            return;
        }
        $r->update(['status' => $r->status === 'Done' ? 'Pending' : 'Done']);
        $this->record($r->status === 'Done' ? 'Prerequisite ready' : 'Prerequisite not ready', $r->item);
        $this->done($r->status === 'Done' ? "{$r->item}: marked as done" : "{$r->item}: back to not done");
    }

    public function openEdit(?int $id = null): void
    {
        if (! $this->canFiles()) {
            return;
        }
        $r = $id ? $this->item($id) : null;
        if ($id && ! $r) {
            return;
        }
        $pm = $this->work->members->firstWhere('role', 'pm')?->user_id;
        $this->modal = 'edit';
        $this->err = null;
        $this->f = ['id' => $r?->id, 'item' => $r?->item ?? '', 'owner' => $r ? ($r->owner_id ? (string) $r->owner_id : 'ext') : (string) $pm,
            'due' => $r?->due_date->toDateString() ?? today()->addDays(7)->toDateString(), 'status' => $r?->status ?? 'Pending', 'note' => (string) ($r?->note ?? '')];
    }

    public function save(): void
    {
        if (! $this->canFiles()) {
            $this->closeModal();

            return;
        }
        $r = ($this->f['id'] ?? null) ? $this->item((int) $this->f['id']) : null;
        $item = preg_replace('/\s+/', ' ', trim((string) ($this->f['item'] ?? '')));
        $owner = (string) ($this->f['owner'] ?? '');
        $due = (string) ($this->f['due'] ?? '');
        $status = (string) ($this->f['status'] ?? '');
        $note = trim((string) ($this->f['note'] ?? ''));
        $this->err = match (true) {
            $item === '' => 'Fill in "Item".',
            mb_strlen($item) > 150 => 'Use at most 150 characters for the item.',
            ! $this->ownerOptions()->contains(fn ($o) => $o[0] === $owner) => 'Pick the owner from the list.',
            ! $this->isDate($due) => 'Fill in "Due".',
            ! in_array($status, Prerequisite::STATUSES, true) => 'Pick a status.',
            mb_strlen($note) > 1000 => 'Use at most 1000 characters for the note.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        $data = ['item' => $item, 'owner_id' => $owner === 'ext' ? null : (int) $owner, 'owner_label' => $owner === 'ext' ? Prerequisite::EXTERNAL : null,
            'due_date' => $due, 'status' => $status, 'note' => $note ?: null];
        if ($r) {
            $was = $r->owner_id;
            $r->update($data);
            $this->record('Prerequisite updated', "{$item} · {$status}");
            if ($r->owner_id && $r->owner_id !== $was) {   // a new owner is asked to do it
                \App\Support\Notify::prerequisiteTo($this->work, $r->fresh(), $this->me);
            }
        } else {
            $new = $this->work->prerequisites()->create($data);
            $this->record('Prerequisite added', $item);
            \App\Support\Notify::prerequisiteTo($this->work, $new, $this->me);   // the owner is told at once (bell + pop-out)
        }
        $this->done('Saved');
    }

    public function delete(): void
    {
        $r = $this->canFiles() ? $this->item((int) ($this->f['id'] ?? 0)) : null;
        if (! $r) {
            $this->closeModal();

            return;
        }
        $paths = $r->files->pluck('file_path')->filter();
        $r->delete();
        $paths->each(fn ($p) => Storage::disk('local')->delete($p));
        $this->record('Prerequisite removed', $r->item);
        $this->done('Removed');
    }

    /* ---------- attach a file or link ---------- */

    public function openAttach(int $id): void
    {
        if ($this->mayTouch($this->item($id)) && $this->item($id)) {
            $this->modal = 'attach';
            $this->f = ['id' => $id, 'note' => '', 'url' => ''];
            $this->rqKind = 'link';
            $this->rqFile = null;
            $this->err = null;
        }
    }

    public function attach(): void
    {
        $r = $this->item((int) ($this->f['id'] ?? 0));
        if (! $r || ! $this->mayTouch($r)) {
            $this->closeModal();

            return;
        }
        $note = mb_substr(trim((string) ($this->f['note'] ?? '')), 0, 300);
        if ($this->rqKind === 'link') {
            $url = trim((string) ($this->f['url'] ?? ''));
            $this->err = match (true) {
                ! preg_match('#^https://[^\s/]+\.[^\s]+$#', $url) || mb_strlen($url) > 1000 => 'Enter a full link that starts with https://',
                $r->files->contains('url', $url) => 'This link is already in the list.',
                default => null,
            };
            if ($this->err) {
                return;
            }
            $r->files()->create(['kind' => 'link', 'note' => $note ?: null, 'url' => $url, 'added_by' => $this->me->id, 'added_on' => today()]);
            $what = $note ?: $url;
        } else {
            $v = $this->rqFile ? Validator::make(['file' => $this->rqFile], ['file' => NewProject::FILE_RULE]) : null;
            if (! $v || $v->fails()) {
                $this->err = $v ? $v->errors()->first('file') : 'Choose a file.';

                return;
            }
            $name = mb_substr($this->rqFile->getClientOriginalName(), 0, 200);
            $r->files()->create(['kind' => 'file', 'note' => $note ?: null, 'file_path' => $this->rqFile->store('work/'.$this->type.'-'.$this->wid, 'local'),
                'file_name' => $name, 'file_size' => $this->rqFile->getSize(), 'file_mime' => $this->rqFile->getMimeType(), 'added_by' => $this->me->id, 'added_on' => today()]);
            $this->rqFile = null;
            $what = $note ?: $name;
        }
        $this->record('Attached to prerequisite', "{$r->item}: {$what}");
        $id = $r->id;
        $this->done('Attached');
        $this->openAttach($id);   // stay in the popup, like the mock list
    }

    public function detach(int $fileId): void
    {
        $r = $this->canFiles() ? $this->item((int) ($this->f['id'] ?? 0)) : null;
        $file = $r?->files->firstWhere('id', $fileId);
        if (! $file) {
            return;
        }
        $file->delete();
        if ($file->file_path) {
            Storage::disk('local')->delete($file->file_path);
        }
        $this->record('Removed from prerequisite', "{$r->item}: ".($file->note ?: ($file->url ?: $file->file_name)));
        $id = $r->id;
        $this->done('Removed');
        $this->openAttach($id);
    }

    public function render()
    {
        $list = $this->work->prerequisites()->with('owner', 'files')->get()
            ->sortBy(fn ($r) => [(int) ($r->status === 'Done'), $r->due_date->toDateString()])->values();

        return view('livewire.work-prerequisites', ['list' => $list, 'current' => in_array($this->modal, ['edit', 'attach'], true) && ($this->f['id'] ?? null) ? $this->item((int) $this->f['id']) : null,
            'examples' => PrerequisiteTemplate::whereNull('archived_on')->get()->flatMap(fn ($t) => $t->items)->unique()->values()]);
    }
}
