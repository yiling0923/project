<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** System audit log (mock "Audit log": action · item · detail · result · who). Never edited. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'item', 'detail', 'result', 'ip_address'];

    public static function record(string $action, ?string $item = null, ?string $detail = null, string $result = 'Success'): void
    {
        static::create([
            'user_id' => auth()->id(), 'action' => $action, 'item' => $item, 'detail' => $detail,
            'result' => $result, 'ip_address' => request()?->ip(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
