<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\CampaignFeature;
use App\Models\LibraryFeature;
use App\Models\PrerequisiteTemplate;
use App\Models\ProjectTemplate;
use App\Models\User;
use App\Support\Icon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Company › Templates (mock js/templates.js), 2026-11-22.
 *  - Project templates: milestones with their tasks (a guide), picked in New project. Made from a planned project's page.
 *  - Prerequisite templates: lists of things to prepare; their items show as quick "Add:" buttons in New project.
 *  - Campaign features: the features that can be picked in New campaign.
 * Rename / edit, archive (with a reason) and restore. Who: "Manage templates" in Access Roles (CEO, GM, Product Team).
 */
class Templates extends Component
{
    public bool $showArch = false;

    /** Which section is shown: project, pre, features or archived. */
    #[\Livewire\Attributes\Url(as: 'tab')]
    public string $tab = 'project';

    /** Open popup: rename | pre | archive | restore | feat | feat-archive */
    public ?string $modal = null;

    /** p = project template · q = prerequisite template · f = campaign feature */
    #[Locked]
    public string $kind = 'p';

    #[Locked]
    public ?int $tid = null;

    public array $f = [];

    public ?string $err = null;

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role');
    }

    #[Computed]
    public function canManage(): bool
    {
        return $this->me->actionLevel('tpl') === 1;
    }

    #[Computed]
    public function projectTemplates(): Collection
    {
        return ProjectTemplate::with('creator', 'archiver')->orderBy('id')->get();
    }

    #[Computed]
    public function preTemplates(): Collection
    {
        return PrerequisiteTemplate::with('creator', 'archiver')->orderBy('id')->get();
    }

    #[Computed]
    public function features(): Collection
    {
        return LibraryFeature::with('creator')->orderBy('id')->get();
    }

    /** How many campaigns use a feature (mock featUses). Campaigns come with Projects & Campaigns. */
    public function featureUses(string $name): int
    {
        return CampaignFeature::where('name', $name)->distinct()->count('campaign_id');
    }

    private function model(string $kind): string
    {
        return match ($kind) {
            'p' => ProjectTemplate::class,
            'q' => PrerequisiteTemplate::class,
            default => LibraryFeature::class,
        };
    }

    #[Computed]
    public function target(): ?Model
    {
        return $this->tid ? $this->model($this->kind)::find($this->tid) : null;
    }

    private function word(string $kind): string
    {
        return $kind === 'p' ? 'project template' : 'prerequisite template';
    }

    /* ===================== project templates: rename ===================== */

    public function openRename(int $id): void
    {
        if ($this->canManage && ($t = ProjectTemplate::find($id)) && ! $t->archived_on) {
            $this->open('rename', 'p', $id, ['name' => $t->name, 'desc' => $t->description]);
        }
    }

    public function saveRename(): void
    {
        $t = $this->target;
        if (! $this->canManage || ! $t instanceof ProjectTemplate) {
            $this->closeModal();

            return;
        }
        [$name, $desc] = [$this->clean($this->f['name'] ?? ''), trim((string) ($this->f['desc'] ?? ''))];
        if ($this->err = $this->checkNameDesc($name, $desc, ProjectTemplate::class, $t->id)) {
            return;
        }
        if ($name === $t->name && $desc === $t->description) {
            $this->err = 'Nothing was changed.';

            return;
        }
        $was = $t->name;
        $t->update(['name' => $name, 'description' => $desc]);
        AuditLog::record('Template renamed', "Template: {$name}", $was !== $name ? "{$was} → {$name}" : 'description changed');
        $this->done('Template saved');
    }

    /* ===================== New → Project template or Prerequisite template (like Projects & Campaigns › New, user 2026-11-24) ===================== */

    #[On('template-new')]
    public function openNew(): void
    {
        if ($this->canManage) {
            $this->closeModal();
            $this->modal = 'new';
        }
    }

    public function chooseNew(string $what): void
    {
        if (! $this->canManage) {
            return;
        }
        if ($what === 'pre') {
            $this->closeModal();
            $this->openPre(null);
        } elseif ($what === 'project') {
            $this->closeModal();
            $this->modal = 'pick';   // a project template is copied from a planned project: pick it
        }
    }

    /** Picked a project: "Save as a template" right here, no jump to the project page (user 2026-11-24). */
    public function pickSource(int $pid): void
    {
        if ($this->canManage && $this->templateSources->contains('id', $pid)) {
            $this->closeModal();
            $this->modal = 'fromProject';
            $this->f = ['pid' => $pid, 'name' => '', 'desc' => ''];
        }
    }

    public function saveFromProject(): void
    {
        $p = $this->templateSources->firstWhere('id', (int) ($this->f['pid'] ?? 0));
        if (! $this->canManage || ! $p) {
            $this->closeModal();

            return;
        }
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $desc = trim((string) ($this->f['desc'] ?? ''));
        if ($this->err = ProjectTemplate::checkNew($name, $desc)) {
            return;
        }
        ProjectTemplate::saveFrom($p, $name, $desc, $this->me);
        AuditLog::record('Template added', "Template: {$name}", 'Saved from project '.$p->name);
        $this->done('Template saved');
    }

    /** Projects with milestones this person can see, newest first (the "Save as template" source). */
    #[Computed]
    public function templateSources(): Collection
    {
        $access = new \App\Support\WorkAccess($this->me);

        return \App\Models\Project::with('milestones', 'members')->whereHas('milestones')->where('status', '!=', 'cancelled')
            ->orderByDesc('id')->get()->filter(fn ($p) => $access->projectVisible($p))->values();
    }

    /* ===================== prerequisite templates: new / edit ===================== */

    #[On('pre-template-new')]
    public function newPre(): void
    {
        $this->openPre(null);
    }

    public function openPre(?int $id): void
    {
        $t = $id ? PrerequisiteTemplate::find($id) : null;
        if (! $this->canManage || ($id && (! $t || $t->archived_on))) {
            return;
        }
        $this->open('pre', 'q', $t?->id, ['name' => $t?->name ?? '', 'desc' => $t?->description ?? '', 'items' => implode("\n", $t?->items ?? [])]);
    }

    public function savePre(): void
    {
        $t = $this->tid ? $this->target : null;
        if (! $this->canManage || ($this->tid && ! $t instanceof PrerequisiteTemplate)) {
            $this->closeModal();

            return;
        }
        [$name, $desc] = [$this->clean($this->f['name'] ?? ''), trim((string) ($this->f['desc'] ?? ''))];
        $items = array_values(array_unique(array_filter(array_map(fn ($s) => $this->clean($s), explode("\n", (string) ($this->f['items'] ?? ''))), fn ($s) => $s !== '')));
        $this->err = $this->checkNameDesc($name, $desc, PrerequisiteTemplate::class, $t?->id) ?? match (true) {
            ! $items => 'Add at least one item.',
            count($items) > 50 => 'Use at most 50 items.',
            collect($items)->contains(fn ($i) => mb_strlen($i) > 150) => 'Keep each item under 150 characters.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        $n = count($items);
        if ($t) {
            $t->update(['name' => $name, 'description' => $desc, 'items' => $items]);
            AuditLog::record('Template edited', "Template: {$name}", "{$n} items");
            $this->done('Template saved');

            return;
        }
        PrerequisiteTemplate::create(['name' => $name, 'description' => $desc, 'items' => $items, 'created_by' => $this->me->id, 'created_on' => today()]);
        AuditLog::record('Template created', "Template: {$name}", "{$n} items");
        $this->done('Template created');
    }

    /* ===================== archive / restore (both kinds) ===================== */

    public function openArchive(string $kind, int $id): void
    {
        if ($this->canManage && in_array($kind, ['p', 'q'], true) && ($t = $this->model($kind)::find($id)) && ! $t->archived_on) {
            $this->open('archive', $kind, $id, ['reason' => '']);
        }
    }

    public function archive(): void
    {
        $t = $this->target;
        if (! $this->canManage || ! $t || $t->archived_on || $this->kind === 'f') {
            $this->closeModal();

            return;
        }
        $reason = trim((string) ($this->f['reason'] ?? ''));
        $this->err = $reason === '' ? 'Fill in "Reason".' : (mb_strlen($reason) > 500 ? 'Use at most 500 characters for the reason.' : null);
        if ($this->err) {
            return;
        }
        $t->update(['archived_on' => today(), 'archived_by' => $this->me->id, 'archive_reason' => $reason]);
        AuditLog::record('Template archived', "Template: {$t->name}", $this->word($this->kind).' · '.$reason);
        $this->done('Template archived');
    }

    public function openRestore(string $kind, int $id): void
    {
        if ($this->canManage && in_array($kind, ['p', 'q'], true) && $this->model($kind)::find($id)?->archived_on) {
            $this->open('restore', $kind, $id, []);
        }
    }

    public function restore(): void
    {
        $t = $this->target;
        if (! $this->canManage || ! $t?->archived_on || $this->kind === 'f') {
            $this->closeModal();

            return;
        }
        $t->update(['archived_on' => null, 'archived_by' => null, 'archive_reason' => null]);
        AuditLog::record('Template restored', "Template: {$t->name}", $this->word($this->kind));
        $this->done('Template restored');
    }

    /* ===================== campaign features ===================== */

    public function openFeature(?int $id = null): void
    {
        $x = $id ? LibraryFeature::find($id) : null;
        if ($this->canManage && (! $id || ($x && ! $x->archived_on))) {
            $this->open('feat', 'f', $x?->id, ['name' => $x?->name ?? '', 'desc' => (string) ($x?->description ?? '')]);
        }
    }

    public function saveFeature(): void
    {
        $x = $this->tid ? $this->target : null;
        if (! $this->canManage || ($this->tid && ! $x instanceof LibraryFeature)) {
            $this->closeModal();

            return;
        }
        $name = $this->clean($this->f['name'] ?? '');
        $desc = trim((string) ($this->f['desc'] ?? ''));
        $this->err = match (true) {
            $name === '' => 'Fill in "Feature name".',
            mb_strlen($name) > 100 => 'Use at most 100 characters for the feature name.',
            mb_strlen($desc) > 1000 => 'Use at most 1000 characters for the details.',
            $x && $name === $x->name && $desc === (string) $x->description => 'Nothing was changed.',
            LibraryFeature::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->when($x, fn ($q) => $q->whereKeyNot($x->id))->exists() => 'This feature is already in the list.',
            default => null,
        };
        if ($this->err) {
            return;
        }
        if ($x) {
            $was = $x->name;
            $x->update(['name' => $name, 'description' => $desc !== '' ? $desc : null]);
            AuditLog::record($was !== $name ? 'Feature renamed' : 'Feature changed', "Template: {$name}", $was !== $name ? "{$was} → {$name}" : 'Details updated');
            $this->done($was !== $name ? 'Feature renamed' : 'Feature saved');

            return;
        }
        LibraryFeature::create(['name' => $name, 'description' => $desc !== '' ? $desc : null, 'created_by' => $this->me->id, 'created_on' => today()]);
        AuditLog::record('Feature added', "Template: {$name}");
        $this->done('Feature added');
    }

    public function openFeatureArchive(int $id): void
    {
        if ($this->canManage && ($x = LibraryFeature::find($id)) && ! $x->archived_on) {
            $this->open('feat-archive', 'f', $id, []);
        }
    }

    public function archiveFeature(): void
    {
        $x = $this->target;
        if (! $this->canManage || ! $x instanceof LibraryFeature || $x->archived_on) {
            $this->closeModal();

            return;
        }
        $x->update(['archived_on' => today(), 'archived_by' => $this->me->id]);
        AuditLog::record('Feature archived', "Template: {$x->name}");
        $this->done('Feature archived');
    }

    public function restoreFeature(int $id): void
    {
        if ($this->canManage && ($x = LibraryFeature::find($id)) && $x->archived_on) {
            $x->update(['archived_on' => null, 'archived_by' => null]);
            AuditLog::record('Feature restored', "Template: {$x->name}");
            $this->done('Feature restored');
        }
    }

    /* ===================== helpers ===================== */

    private function checkNameDesc(string $name, string $desc, string $model, ?int $self): ?string
    {
        return match (true) {
            $name === '' => 'Fill in "Template name".',
            mb_strlen($name) > 100 => 'Use at most 100 characters for the template name.',
            $desc === '' => 'Fill in "What is it for?".',
            mb_strlen($desc) > 1000 => 'Use at most 1000 characters for "What is it for?".',
            $model::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->when($self, fn ($q) => $q->whereKeyNot($self))->exists() => 'A template with this name already exists.',
            default => null,
        };
    }

    private function open(string $modal, string $kind, ?int $id, array $f): void
    {
        $this->modal = $modal;
        $this->kind = $kind;
        $this->tid = $id;
        $this->f = $f;
        $this->err = null;
        unset($this->target);
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'tid', 'f', 'err');
        $this->kind = 'p';
    }

    private function done(string $message): void
    {
        $this->closeModal();
        unset($this->projectTemplates, $this->preTemplates, $this->features);
        $this->dispatch('toast', message: $message, icon: 'check');
    }

    private function clean(mixed $s): string
    {
        return preg_replace('/\s+/', ' ', trim((string) $s));
    }

    public function render()
    {
        // one "New" that asks Project template or Prerequisite template, like Projects & Campaigns (user 2026-11-24)
        $actions = $this->canManage ? '<button type="button" class="btn" onclick="Livewire.dispatch(\'template-new\')">'.Icon::svg('plus').'New</button>' : '';

        return view('livewire.templates')
            ->layout('layouts.pms', ['crumb' => 'Company', 'current' => 'templates', 'actions' => new HtmlString($actions)])
            ->title('Templates');
    }
}
