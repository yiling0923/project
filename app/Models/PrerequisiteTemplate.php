<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Company › Templates › Prerequisite template: things to prepare before work starts (items = ["Domain name", …]). */
class PrerequisiteTemplate extends Model
{
    protected $fillable = ['name', 'description', 'items', 'created_by', 'created_on', 'archived_on', 'archived_by', 'archive_reason'];

    protected function casts(): array
    {
        return ['items' => 'array', 'created_on' => 'date', 'archived_on' => 'date'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }
}
