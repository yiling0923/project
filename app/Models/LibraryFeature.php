<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Company › Templates › Campaign features: the features that can be picked in New campaign (mock featureLib). */
class LibraryFeature extends Model
{
    protected $table = 'feature_library';

    protected $fillable = ['name', 'description', 'created_by', 'created_on', 'archived_on', 'archived_by'];

    protected function casts(): array
    {
        return ['created_on' => 'date', 'archived_on' => 'date'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
