<?php

namespace App\Livewire;

use App\Models\Client;
use App\Models\Employee;
use App\Models\Milestone;
use App\Models\PrerequisiteTemplate;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\WorkAccess;
use App\Support\WorkLog;
use App\Support\WorkPeople;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * New project popup (mock js/project-new.js), 2026-11-22.
 * Name, client, start, deadline (+ duration), description, People & roles (PM / PIC / Design per person), priority,
 * project template (its milestones are added), prerequisites to prepare, requirements (links or files).
 * 2026-12-09 (user): four steps (Details · People & Roles · Team Members · Prerequisites & Requirements), several PMs / PICs /
 * Designers, the PIC's team is ticked as members for you to trim, and the project starts by itself when it is created
 * (Planning at once, nobody presses Start). Prerequisites do not hold the start; they must be Done before Testing (ProjectStages).
 */
class NewProject extends Component
{
    use WithFileUploads;

    /** Mock PRE_DEFAULTS: rows already in "Prerequisites to prepare". */
    public const PRE_DEFAULTS = ['Domain name', 'Staging server', 'Production server + backups', 'SSL certificate', 'Git repository & CI'];

    /** Files people may attach (max 10 MB; stored privately, only downloaded as attachments). */
    public const FILE_RULE = 'file|max:10240|mimes:pdf,doc,docx,xls,xlsx,csv,ppt,pptx,txt,rtf,odt,ods,png,jpg,jpeg,gif,webp,svg,zip,rar,7z,fig,sketch,psd,ai,xd,json,xml,md';

    public bool $open = false;

    /** 1 Details · 2 People & Roles · 3 Team Members · 4 Prerequisites & Requirements (user 2026-12-09). */
    public int $step = 1;

    public const STEPS = ['Details', 'People & Roles', 'Team Members', 'Prerequisites & Requirements'];

    /** The people who will work on it (ids as strings): the PIC's team is ticked for you, you can tick or untick anyone. */
    public array $members = [];

    /** The PICs the team was built from: when they change, the whole team is ticked again; when not, your unticks stay. */
    public string $teamKey = '';

    /** The "Add Requirement" form is closed until the button is pressed (user 2026-12-09). */
    public bool $rqOpen = false;

    public array $f = [];

    /** ['pms' => [ids], 'pics' => [ids], 'designers' => [ids]] (strings) */
    public array $roles = ['pms' => [], 'pics' => [], 'designers' => []];

    /** The people ticked by default when the form opened (the opener + System Admin): they stay at the top of the list. */
    #[\Livewire\Attributes\Locked]
    public array $pin = [];

    /** [['item' => '', 'owner' => 'pm' | 'ext' | user id, 'due' => 'Y-m-d'], …] */
    public array $pre = [];

    /** Requirements added: [['kind' => 'link', 'note', 'url'] | ['kind' => 'file', 'note', 'i' => index in $files]] */
    #[\Livewire\Attributes\Locked]   // changed only through addReq / removeReq (a link is checked there), 2026-11-25
    public array $reqs = [];

    public array $files = [];

    /** The requirement form under the list. */
    public string $rqKind = 'link';

    public string $rqNote = '';

    public string $rqUrl = '';

    public $rqFile = null;

    public ?string $rqErr = null;

    public ?string $err = null;

    #[Computed]
    public function me(): User
    {
        return Auth::user()->loadMissing('role', 'employee.department');
    }

    #[Computed]
    public function people(): Collection
    {
        return WorkPeople::everyone();
    }

    #[Computed]
    public function templates(): Collection
    {
        return ProjectTemplate::whereNull('archived_on')->orderBy('id')->get();
    }

    #[Computed]
    public function clients(): Collection
    {
        return Client::orderBy('name')->pluck('name');
    }

    /**
     * The PIC's team (user 2026-12-09): the people in the same group as a chosen PIC, plus the people who report to a PIC.
     * Without the PICs, PMs and Designers (they already have a role) and without Leadership. Ids as strings.
     */
    #[Computed]
    public function autoTeam(): array
    {
        $pics = array_map('intval', $this->roles['pics'] ?? []);
        if (! $pics) {
            return [];
        }
        $skip = array_map('intval', array_merge($this->roles['pms'] ?? [], $this->roles['pics'] ?? [], $this->roles['designers'] ?? []));

        return array_map('strval', WorkPeople::picTeam($pics, $skip));
    }

    /** Quick "Add:" items from the prerequisite templates that are not in the list yet (max 10). */
    #[Computed]
    public function preChips(): array
    {
        $have = array_column($this->pre, 'item');

        return PrerequisiteTemplate::whereNull('archived_on')->orderBy('id')->get()->flatMap(fn ($t) => $t->items)->unique()
            ->reject(fn ($i) => in_array($i, $have, true))->take(10)->values()->all();
    }

    #[On('project-new')]
    public function start(): void
    {
        if (! (new WorkAccess($this->me))->canOpen()) {
            $this->dispatch('toast', message: 'You cannot open projects.', icon: 'lock');

            return;
        }
        $this->resetExcept();
        $this->step = 1;
        $e = $this->me->employee;
        $this->roles = [
            'pms' => $e?->department?->name === 'Product Team' ? [(string) $this->me->id] : [],
            'pics' => \App\Support\WorkPeople::defaultPics($this->me->id),   // the opener + System Admin ticked, can be unticked (user 2026-11-25)
            'designers' => $e?->is_partner ? [(string) $this->me->id] : [],
        ];
        $this->pin = array_values(array_unique(array_merge(...array_values($this->roles))));
        $this->members = [];
        $this->teamKey = '';
        $this->f = ['name' => '', 'client' => '', 'start' => today()->addDays(6)->toDateString(), 'end' => today()->addDays(36)->toDateString(),
            'desc' => '', 'pri' => 'normal', 'tpl' => ''];
        $this->pre = array_map(fn ($i) => ['item' => $i, 'owner' => 'pm', 'due' => today()->addDays(9)->toDateString()], self::PRE_DEFAULTS);
        $this->open = true;
    }

    public function close(): void
    {
        $this->resetExcept();
    }

    /* ---------- steps (user 2026-12-09) ---------- */

    /** Enter on a step goes to the next one; on the last step it creates the project. */
    public function submit()
    {
        if ($this->step < count(self::STEPS)) {
            $this->next();

            return null;
        }

        return $this->create();
    }

    public function next(): void
    {
        $this->err = $this->problem($this->step);
        if ($this->err || $this->step >= count(self::STEPS)) {
            return;
        }
        if ($this->step === 2) {   // only the PIC's team can be chosen: nothing is ticked for you (user 2026-12-09); your picks stay while the PICs stay the same
            $key = collect($this->roles['pics'])->map(fn ($i) => (string) $i)->sort()->implode(',');
            $this->members = $key === $this->teamKey ? array_values(array_intersect($this->members, $this->autoTeam)) : [];
            $this->teamKey = $key;
        }
        $this->step++;
    }

    /** A click on a step at the top: back is free; forward goes one step at a time and stops at the first mistake (owner 2026-12-16). */
    public function goTo(int $n): void
    {
        $n = max(1, min(count(self::STEPS), $n));
        if ($n < $this->step) {
            $this->err = null;
            $this->step = $n;

            return;
        }
        while ($this->step < $n) {
            $before = $this->step;
            $this->next();
            if ($this->err || $this->step === $before) {
                break;
            }
        }
    }

    public function back(): void
    {
        $this->err = null;
        $this->step = max(1, $this->step - 1);
    }

    /** The first mistake on this step (1 Details · 2 People & Roles · 4 Prerequisites), or null. 0 = all of them. */
    private function problem(int $step): ?string
    {
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $company = preg_replace('/\s+/', ' ', trim((string) ($this->f['client'] ?? ''))) ?: 'Internal';
        $start = (string) ($this->f['start'] ?? '');
        $end = (string) ($this->f['end'] ?? '');
        $valid = $this->people->pluck('id')->map(fn ($i) => (string) $i)->all();
        $R = array_map(fn ($ids) => array_values(array_intersect(array_unique($ids), $valid)), $this->roles);
        $tpl = ($this->f['tpl'] ?? '') !== '' ? $this->templates->firstWhere('id', (int) $this->f['tpl']) : null;
        $pre = array_values(array_filter($this->pre, fn ($r) => trim((string) $r['item']) !== ''));

        return match (true) {
            in_array($step, [0, 1], true) && $name === '' => 'Fill in "Project Name".',
            in_array($step, [0, 1], true) && mb_strlen($name) > 150 => 'Use at most 150 characters for the project name.',
            in_array($step, [0, 1], true) && Project::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->where('is_archived', false)->where('status', '!=', 'cancelled')->exists() => 'A project with this name already exists.',
            in_array($step, [0, 1], true) && mb_strlen($company) > 150 => 'Use at most 150 characters for the company.',
            in_array($step, [0, 1], true) && (! $this->validDate($start) || ! $this->validDate($end)) => 'Fill in the start and the deadline.',
            in_array($step, [0, 1], true) && $end < $start => 'The deadline cannot be before the start.',
            in_array($step, [0, 1], true) && $end < today()->toDateString() => 'The deadline cannot be in the past.',
            in_array($step, [0, 1], true) && mb_strlen(trim((string) ($this->f['desc'] ?? ''))) > 5000 => 'Use at most 5000 characters for the description.',
            in_array($step, [0, 1], true) && ! array_key_exists((string) ($this->f['pri'] ?? 'normal'), WorkList::PRIORITIES) => 'Pick a priority.',
            in_array($step, [0, 1], true) && ($this->f['tpl'] ?? '') !== '' && ! $tpl => 'Pick a template from the list.',
            in_array($step, [0, 2], true) && ! $R['pms'] => 'Pick at least one Project Manager in People & Roles.',
            in_array($step, [0, 2], true) && ! $R['pics'] => 'Pick at least one PIC in People & Roles.',
            in_array($step, [0, 4], true) && collect($pre)->contains(fn ($r) => ! $this->validDate((string) $r['due']) || ! $this->validOwner((string) $r['owner'], $valid)) => 'Each prerequisite needs an owner and a due date.',
            default => null,
        };
    }

    /* ---------- prerequisites ---------- */

    public function addPre(string $item = ''): void
    {
        $start = $this->f['start'] ?? today()->toDateString();
        $this->pre[] = ['item' => mb_substr($item, 0, 150), 'owner' => 'pm', 'due' => $this->validDate($start) ? date('Y-m-d', strtotime($start.' +3 days')) : today()->addDays(3)->toDateString()];
    }

    public function removePre(int $i): void
    {
        unset($this->pre[$i]);
        $this->pre = array_values($this->pre);
    }

    /* ---------- requirements (mock readReqForm) ---------- */

    public function addReq(): void
    {
        $this->rqErr = null;
        $note = mb_substr(trim($this->rqNote), 0, 300);
        if ($this->rqKind === 'link') {
            $url = trim($this->rqUrl);
            if (! preg_match('#^https://[^\s/]+\.[^\s]+$#', $url) || mb_strlen($url) > 1000) {
                $this->rqErr = 'Enter a full link that starts with https://';

                return;
            }
            if (collect($this->reqs)->contains('url', $url)) {
                $this->rqErr = 'This link is already in the list.';

                return;
            }
            $this->reqs[] = ['kind' => 'link', 'note' => $note, 'url' => $url];
        } else {
            if (! $this->rqFile) {
                $this->rqErr = 'Choose a file.';

                return;
            }
            $v = Validator::make(['file' => $this->rqFile], ['file' => self::FILE_RULE]);
            if ($v->fails()) {
                $this->rqErr = $v->errors()->first('file');

                return;
            }
            $this->files[] = $this->rqFile;
            $this->reqs[] = ['kind' => 'file', 'note' => $note, 'i' => count($this->files) - 1,
                'name' => mb_substr($this->rqFile->getClientOriginalName(), 0, 200), 'size' => $this->rqFile->getSize()];
            $this->rqFile = null;
        }
        $this->rqNote = $this->rqUrl = '';
        $this->rqOpen = false;
    }

    public function removeReq(int $i): void
    {
        unset($this->reqs[$i]);
        $this->reqs = array_values($this->reqs);
    }

    /* ---------- create (mock createProject) ---------- */

    public function create()
    {
        if (! (new WorkAccess($this->me))->canOpen()) {
            $this->close();

            return null;
        }
        $this->err = $this->problem(0);
        if ($this->err) {
            return null;
        }
        $name = preg_replace('/\s+/', ' ', trim((string) ($this->f['name'] ?? '')));
        $clientTxt = preg_replace('/\s+/', ' ', trim((string) ($this->f['client'] ?? ''))) ?: 'Internal';
        $start = (string) ($this->f['start'] ?? '');
        $end = (string) ($this->f['end'] ?? '');
        $pri = (string) ($this->f['pri'] ?? 'normal');
        $desc = trim((string) ($this->f['desc'] ?? ''));
        $valid = $this->people->pluck('id')->map(fn ($i) => (string) $i)->all();
        $R = array_map(fn ($ids) => array_values(array_intersect(array_unique($ids), $valid)), $this->roles);
        $pre = array_values(array_filter($this->pre, fn ($r) => trim((string) $r['item']) !== ''));
        $tpl = ($this->f['tpl'] ?? '') !== '' ? $this->templates->firstWhere('id', (int) $this->f['tpl']) : null;
        // team members: anyone ticked who is not already a PM, PIC or Designer (nobody twice)
        $roleIds = array_merge($R['pms'], $R['pics'], $R['designers']);
        $M = array_values(array_diff(array_intersect(array_unique($this->members), $this->autoTeam), $roleIds));

        $me = $this->me;
        $client = Client::whereRaw('LOWER(name) = ?', [mb_strtolower($clientTxt)])->first();
        $picDepts = User::with('employee.department')->whereIn('id', $R['pics'])->get()->map(fn ($u) => $u->employee?->department?->name)->filter()->unique()->values()->all();
        $stored = [];

        $p = DB::transaction(function () use ($name, $clientTxt, $client, $desc, $picDepts, $start, $end, $pri, $R, $M, $pre, $me, &$stored) {
            $p = Project::create(['name' => $name, 'client_name' => $client?->name ?? $clientTxt, 'client_id' => $client?->id, 'description' => $desc ?: null,
                'departments' => $picDepts, 'stage' => 3, 'dev_stage' => 0, 'status' => 'active', 'priority' => $pri,
                'start_date' => $start, 'end_date' => $end, 'opened_by' => $me->id, 'opened_on' => today()]);
            foreach (['pms' => 'pm', 'pics' => 'pic', 'designers' => 'designer'] as $k => $role) {
                foreach ($R[$k] as $id) {
                    $p->members()->create(['user_id' => (int) $id, 'role' => $role] + ($role !== 'designer' ? ['confirmation' => 'accepted'] : []));
                }
            }
            foreach ($M as $id) {
                $p->members()->create(['user_id' => (int) $id, 'role' => 'member']);
            }
            foreach ($this->reqs as $r) {
                if ($r['kind'] === 'link') {
                    $p->requirements()->create(['kind' => 'link', 'note' => $r['note'] ?: null, 'url' => $r['url'], 'added_by' => $me->id, 'added_on' => today()]);
                } elseif ($file = $this->files[$r['i']] ?? null) {
                    $path = $file->store('work/project-'.$p->id, 'local');
                    $stored[] = $path;
                    $p->requirements()->create(['kind' => 'file', 'note' => $r['note'] ?: null, 'file_path' => $path, 'file_name' => $r['name'],
                        'file_size' => $r['size'], 'file_mime' => $file->getMimeType(), 'added_by' => $me->id, 'added_on' => today()]);
                }
            }
            foreach ($pre as $r) {
                $owner = (string) $r['owner'];
                $p->prerequisites()->create(['item' => mb_substr(trim((string) $r['item']), 0, 150),
                    'owner_id' => $owner === 'pm' ? (int) $R['pms'][0] : ($owner === 'ext' ? null : (int) $owner),
                    'owner_label' => $owner === 'ext' ? 'External / client' : null, 'due_date' => $r['due'], 'status' => 'Pending']);
            }
            $p->load('members');

            return $p;
        });

        $names = fn ($ids) => User::whereIn('id', $ids)->pluck('name')->implode(', ');
        WorkLog::record($p, $me, 'Created', 'PM: '.$names($R['pms']).' · PIC: '.$names($R['pics']).($R['designers'] ? ' · Designers: '.$names($R['designers']) : '')
            .($M ? ' · Members: '.$names($M) : '')
            .' · '.date('d/m/y', strtotime($start)).' → '.date('d/m/y', strtotime($end)).($pri !== 'normal' ? ' · priority: '.$pri : ''));
        \App\Models\ActivityLog::create(['project_id' => $p->id, 'user_id' => null, 'action' => 'Started', 'detail' => 'automatically when it was created · Waiting to start → Planning']);   // no bell: the Created message already says it started
        \App\Support\Notify::prerequisiteReminder($p, $me);
        if ($tpl) {
            self::applyTemplate($p, $tpl, $me);
        }
        session()->flash('toast', 'Project created and started · add the milestones first, then the tasks');

        return $this->redirectRoute('project', $p);
    }

    /**
     * Template = milestones only (mock applyTemplate): placed between start and end by their position,
     * owned by the first PIC for now. No tasks are created.
     */
    public static function applyTemplate(Project $p, ProjectTemplate $t, User $by): void
    {
        $span = max(1, $p->start_date->diffInDays($p->end_date));
        $owner = $p->members()->where('role', 'pic')->orderBy('id')->value('user_id');
        foreach ($t->milestones as $m) {
            $due = $p->start_date->copy()->addDays((int) round(($m['at'] ?? 0) * $span));
            Milestone::create(['project_id' => $p->id, 'name' => $m['name'], 'due_date' => $due->gt($p->end_date) ? $p->end_date : $due,
                'owner_id' => $owner, 'stage_index' => (int) ($m['stage'] ?? 0), 'template_id' => $t->id]);
        }
        $p->update(['template_id' => $t->id]);
        WorkLog::record($p, $by, 'Template applied', $t->name.' · '.count($t->milestones).' milestones (owner '.(User::find($owner)?->name ?? '—').' for now)');
    }

    private function validDate(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    private function validOwner(string $o, array $valid): bool
    {
        return in_array($o, ['pm', 'ext'], true) || in_array($o, $valid, true);
    }

    /** "31 days · 23 working days" (mock npDur). */
    public function duration(): array
    {
        $s = (string) ($this->f['start'] ?? '');
        $e = (string) ($this->f['end'] ?? '');
        if (! $this->validDate($s) || ! $this->validDate($e)) {
            return ['—', false];
        }
        if ($e < $s) {
            return ['Deadline is before the start', true];
        }
        $n = (int) round((strtotime($e) - strtotime($s)) / 86400) + 1;
        $work = 0;
        for ($d = strtotime($s); $d <= strtotime($e); $d += 86400) {
            $work += (int) (date('N', $d) < 6);
        }

        return ["{$n} days · {$work} working days", false];
    }

    public function render()
    {
        return view('livewire.new-project');
    }
}
