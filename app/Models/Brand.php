<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Work › Clients: one brand in one region, owned by one client (mock "market", e.g. EU9 (VN)). */
class Brand extends Model
{
    /** Mock REGIONS. */
    public const REGIONS = ['VN', 'SG', 'MY', 'TH', 'ID', 'PH'];

    protected $fillable = ['client_id', 'name', 'region', 'site'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(BrandDomain::class)->orderBy('id');
    }

    /** "EU9 (VN)" (mock mLabel). */
    public function label(): string
    {
        return "{$this->name} ({$this->region})";
    }

    /** A domain or its SSL certificate runs out within 30 days (mock brandWarn). */
    public function expiresSoon(): bool
    {
        return $this->domains->contains(fn (BrandDomain $d) => $d->soon('expires_on') || $d->soon('ssl_expires_on'));
    }
}
