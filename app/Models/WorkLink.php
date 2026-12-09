<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The staging or live site link of a project or campaign (mock x.links). */
class WorkLink extends Model
{
    protected $fillable = ['project_id', 'campaign_id', 'kind', 'url', 'added_by', 'added_on'];

    protected function casts(): array
    {
        return ['added_on' => 'date'];
    }

    public function adder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
