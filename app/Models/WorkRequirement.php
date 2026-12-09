<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A requirement of a project or campaign: a link (https) or a file kept on the private disk (mock reqs). */
class WorkRequirement extends Model
{
    use \App\Models\Concerns\HasPublicUuid;   // links use a uuid, not the id (2026-11-25)

    protected $fillable = ['project_id', 'campaign_id', 'kind', 'note', 'url', 'file_path', 'file_name', 'file_size', 'file_mime', 'added_by', 'added_on'];

    protected function casts(): array
    {
        return ['added_on' => 'date'];
    }

    public function adder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /** 1.2 MB / 340 KB (mock fmtSize) */
    public function sizeLabel(): string
    {
        $b = (int) $this->file_size;

        return $b >= 1e6 ? number_format($b / 1e6, 1).' MB' : max(1, (int) round($b / 1e3)).' KB';
    }
}
