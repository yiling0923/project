<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Company › Templates › Project template (mock templates): milestones with their tasks.
 * milestones = [{name, stage (0–5), at (0–1, place between project start and end), tasks: [[name, hours]]}]
 */
class ProjectTemplate extends Model
{
    /** Mock BAR: the six steps of a project. */
    public const STAGES = ['Preparation', 'Foundation', 'Features', 'Integration', 'Testing', 'Launch and close'];

    protected $fillable = ['name', 'description', 'milestones', 'created_by', 'created_on', 'archived_on', 'archived_by', 'archive_reason'];

    protected function casts(): array
    {
        return ['milestones' => 'array', 'created_on' => 'date', 'archived_on' => 'date'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    /**
     * "Save as a template" from a project (project page, and Templates › New › Project template, user 2026-11-24):
     * its milestones and task names; people are not saved and dates become places between start and end.
     */
    public static function dataFrom(Project $p): array
    {
        $p->loadMissing('milestones', 'tasks');
        $span = max(1, $p->start_date->diffInDays($p->end_date));

        return $p->milestones->map(fn ($m) => [
            'name' => $m->name, 'stage' => (int) ($m->stage_index ?? 0),
            'at' => max(0, min(1, round($p->start_date->diffInDays($m->due_date, false) / $span, 2))),
            'tasks' => $p->tasks->where('milestone_id', $m->id)->pluck('name')->unique()->values()->map(fn ($n) => [$n, 0])->all(),
        ])->values()->all();
    }

    /** The same checks wherever a project template is saved. null = fine. */
    public static function checkNew(string $name, string $desc): ?string
    {
        return match (true) {
            $name === '' => 'Fill in "Template name".',
            mb_strlen($name) > 100 => 'Use at most 100 characters for the template name.',
            $desc === '' => 'Fill in "What is it for?".',
            mb_strlen($desc) > 1000 => 'Use at most 1000 characters for "What is it for?".',
            self::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists() => 'A template with this name already exists.',
            default => null,
        };
    }

    /** Save it and write it to the project's Activity. */
    public static function saveFrom(Project $p, string $name, string $desc, User $by): self
    {
        $data = self::dataFrom($p);
        $nt = collect($data)->sum(fn ($m) => count($m['tasks']));
        $t = self::create(['name' => $name, 'description' => $desc, 'milestones' => $data, 'created_by' => $by->id, 'created_on' => today()]);
        \App\Support\WorkLog::record($p, $by, 'Saved as a template', "{$name} · ".count($data)." milestones, {$nt} tasks");

        return $t;
    }

    public function taskCount(): int
    {
        return collect($this->milestones)->sum(fn ($m) => count($m['tasks'] ?? []));
    }

    public function hours(): float
    {
        return (float) collect($this->milestones)->flatMap(fn ($m) => $m['tasks'] ?? [])->sum(fn ($t) => (float) ($t[1] ?? 0));
    }
}
