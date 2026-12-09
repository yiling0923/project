<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A client company (mock P1 clients). Its people (PICs) sign in through client_contacts; its brands run per region. */
class Client extends Model
{
    protected $fillable = ['code', 'name', 'account_manager_id', 'note', 'status'];

    public function accountManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_manager_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class);
    }

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class)->orderBy('id');
    }

    public function isActive(): bool
    {
        return $this->status !== 'Inactive';
    }

    /** Next free code: C1, C2 … */
    public static function nextCode(): string
    {
        $n = static::pluck('code')->map(fn ($c) => (int) preg_replace('/\D/', '', (string) $c))->max() ?? 0;

        return 'C'.($n + 1);
    }
}
