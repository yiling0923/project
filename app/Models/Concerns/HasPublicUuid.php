<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Links use a random uuid, never the numeric id (user 2026-11-25): /projects/a3f9c2e1-… cannot be guessed by counting.
 * The numeric primary key stays for the database and foreign keys. route('project', $p) writes the uuid by itself and
 * route model binding looks it up by uuid; a row made without one (a raw insert) gets one the first time it is linked.
 * Until the migration that adds the column has run, links keep the old numeric id (so nothing breaks in between).
 */
trait HasPublicUuid
{
    public static function bootHasPublicUuid(): void
    {
        static::creating(function ($m) {
            if (empty($m->uuid) && static::hasUuidColumn()) {
                $m->uuid = (string) Str::uuid();
            }
        });
        // a copy (->replicate()) gets its own uuid, never the original's
        static::replicating(function ($m) {
            $m->uuid = null;
        });
    }

    /** Is the uuid column there yet? (asked once a minute per table) */
    public static function hasUuidColumn(): bool
    {
        static $seen = [];
        $table = (new static)->getTable();

        return $seen[$table] ??= (bool) rescue(
            fn () => app()->runningUnitTests() ? Schema::hasColumn($table, 'uuid')
                : Cache::remember('uuid-col:'.$table, 60, fn () => Schema::hasColumn($table, 'uuid') ? 1 : 0),
            false, false);
    }

    public function getRouteKeyName(): string
    {
        return static::hasUuidColumn() ? 'uuid' : $this->getKeyName();
    }

    public function getRouteKey(): mixed
    {
        if (! static::hasUuidColumn()) {
            return $this->getKey();
        }
        if (empty($this->uuid) && $this->exists) {
            $this->forceFill(['uuid' => (string) Str::uuid()])->saveQuietly();
        }

        return $this->uuid;
    }
}
