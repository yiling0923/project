<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A website of a brand: Live / Staging / Other, one primary live domain, domain and SSL expiry dates. */
class BrandDomain extends Model
{
    public const TYPES = ['Live', 'Staging', 'Other'];

    protected $fillable = ['brand_id', 'domain', 'type', 'is_primary', 'expires_on', 'ssl_expires_on', 'registrar'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'expires_on' => 'date', 'ssl_expires_on' => 'date'];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** The date is within the next 30 days, or already past (mock soonDate). */
    public function soon(string $field): bool
    {
        return $this->{$field} !== null && today()->diffInDays($this->{$field}, false) <= 30;
    }
}
