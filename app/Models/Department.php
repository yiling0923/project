<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use \App\Models\Concerns\HasPublicUuid;   // links use a uuid, not the id (2026-11-25)

    /** Organization › Departments (user 2026-11-24): Delivery or Support. */
    public const KINDS = ['Delivery', 'Support'];

    protected $fillable = ['name', 'kind', 'color', 'position', 'head_id'];

    /**
     * A department made without a place in the list (from code, an import, a seeder) gets one, like the migration
     * 2026_12_01_000005 did: the old fixed order (config pms.dept_colors) when its name is there, else at the end.
     */
    protected static function booted(): void
    {
        static::creating(function (self $d) {
            if (! $d->position) {
                $i = array_search($d->name, array_keys((array) config('pms.dept_colors')), true);
                $d->position = $i !== false ? $i + 1 : max(count((array) config('pms.dept_colors')), (int) static::max('position')) + 1;
            }
        });
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /** Head of department (shown on Departments; the designation "Head of Dept" is separate, it is only a position). */
    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_id');
    }
}
