<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A link or file attached to a prerequisite (same shape as a requirement). */
class PrerequisiteFile extends Model
{
    use \App\Models\Concerns\HasPublicUuid;   // links use a uuid, not the id (2026-11-25)

    protected $fillable = ['prerequisite_id', 'kind', 'note', 'url', 'file_path', 'file_name', 'file_size', 'file_mime', 'added_by', 'added_on'];

    protected function casts(): array
    {
        return ['added_on' => 'date'];
    }

    public function prerequisite(): BelongsTo
    {
        return $this->belongsTo(Prerequisite::class);
    }

    public function adder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function sizeLabel(): string
    {
        $b = (int) $this->file_size;

        return $b >= 1e6 ? number_format($b / 1e6, 1).' MB' : max(1, (int) round($b / 1e3)).' KB';
    }
}
