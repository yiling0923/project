<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\WithFileUploads;

/**
 * "Requirements" card (mock reqCard / reqModal / addReq / removeReq): links (https) and files for a project or campaign.
 * Files are kept on the private disk and downloaded only by people who can see the work (WorkFileController).
 */
class WorkRequirements extends WorkCard
{
    use WithFileUploads;

    public string $rqKind = 'link';

    public $rqFile = null;

    public function openAdd(): void
    {
        if ($this->canFiles()) {
            $this->modal = 'add';
            $this->f = ['note' => '', 'url' => ''];
            $this->rqKind = 'link';
            $this->rqFile = null;
            $this->err = null;
        }
    }

    public function add(): void
    {
        if (! $this->canFiles()) {
            $this->closeModal();

            return;
        }
        $note = mb_substr(trim((string) ($this->f['note'] ?? '')), 0, 300);
        $x = $this->work;
        if ($this->rqKind === 'link') {
            $url = trim((string) ($this->f['url'] ?? ''));
            $this->err = match (true) {
                ! preg_match('#^https://[^\s/]+\.[^\s]+$#', $url) || mb_strlen($url) > 1000 => 'Enter a full link that starts with https://',
                $x->requirements()->where('url', $url)->exists() => 'This link is already in the list.',
                default => null,
            };
            if ($this->err) {
                return;
            }
            $x->requirements()->create(['kind' => 'link', 'note' => $note ?: null, 'url' => $url, 'added_by' => $this->me->id, 'added_on' => today()]);
            $what = $note ?: $url;
        } else {
            if (! $this->rqFile) {
                $this->err = 'Choose a file.';

                return;
            }
            $v = Validator::make(['file' => $this->rqFile], ['file' => NewProject::FILE_RULE]);
            if ($v->fails()) {
                $this->err = $v->errors()->first('file');

                return;
            }
            $name = mb_substr($this->rqFile->getClientOriginalName(), 0, 200);
            $path = $this->rqFile->store('work/'.$this->type.'-'.$this->wid, 'local');
            $x->requirements()->create(['kind' => 'file', 'note' => $note ?: null, 'file_path' => $path, 'file_name' => $name,
                'file_size' => $this->rqFile->getSize(), 'file_mime' => $this->rqFile->getMimeType(), 'added_by' => $this->me->id, 'added_on' => today()]);
            $this->rqFile = null;
            $what = $note ?: $name;
        }
        $this->record('Requirement added', $what);
        $this->done('Added to requirements');
    }

    public function askRemove(int $id): void
    {
        if ($this->canFiles() && $this->work->requirements()->whereKey($id)->exists()) {
            $this->modal = 'rm';
            $this->f = ['id' => $id];
        }
    }

    public function remove(): void
    {
        $r = $this->canFiles() ? $this->work->requirements()->find((int) ($this->f['id'] ?? 0)) : null;
        if (! $r) {
            $this->closeModal();

            return;
        }
        $r->delete();
        if ($r->file_path) {
            Storage::disk('local')->delete($r->file_path);
        }
        $this->record('Requirement removed', $r->note ?: ($r->url ?: $r->file_name));
        $this->done('Removed');
    }

    public function render()
    {
        return view('livewire.work-requirements', ['list' => $this->work->requirements()->with('adder')->get(),
            'toRemove' => $this->modal === 'rm' ? $this->work->requirements()->find((int) ($this->f['id'] ?? 0)) : null]);
    }
}
