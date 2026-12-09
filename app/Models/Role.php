<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Access role (mock "Access Roles"). account_type = which kind of account may hold it. */
class Role extends Model
{
    protected $fillable = ['key', 'name', 'account_type', 'requires_two_factor'];

    protected function casts(): array
    {
        return ['requires_two_factor' => 'boolean'];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
