<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A brand in a campaign with its go-live and deadline (mock c.mdates). */
class CampaignBrand extends Model
{
    protected $fillable = ['campaign_id', 'brand_id', 'go_live_at', 'deadline_at'];

    protected function casts(): array
    {
        return ['go_live_at' => 'datetime', 'deadline_at' => 'datetime'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
