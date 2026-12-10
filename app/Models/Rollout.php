<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A brand task: one campaign feature for one brand (mock "rollout").
 * stage: To do → In progress → Client testing → Scheduled → Live; On hold → To do.
 */
class Rollout extends Model
{
    use \App\Models\Concerns\HasPublicUuid;   // links use a uuid, not the id (2026-11-25)

    protected $table = 'campaign_rollouts';

    public const STAGES = ['To do', 'In progress', 'Client testing', 'Scheduled', 'Live', 'On hold'];

    /** Mock NEXT_STEP */
    public const NEXT = ['To do' => 'In progress', 'In progress' => 'Client testing', 'Client testing' => 'Scheduled', 'Scheduled' => 'Live', 'On hold' => 'To do'];

    protected $fillable = [
        'campaign_id', 'campaign_feature_id', 'brand_id', 'pic_id', 'title', 'stage', 'publish_at', 'staging_url', 'live_url',
        'note', 'description', 'hold_since', 'lived_at', 'copied_from_id', 'client_ok_by', 'client_ok_at',
    ];

    protected function casts(): array
    {
        return ['publish_at' => 'datetime', 'lived_at' => 'datetime', 'hold_since' => 'date', 'client_ok_at' => 'datetime'];
    }

    /** BRT-001 */
    public function code(): string
    {
        return 'BRT-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(CampaignFeature::class, 'campaign_feature_id');
    }

    /** Is the pic_id column there yet (migration 2026_11_25_000002)? */
    public static function hasPicColumn(): bool
    {
        static $has = null;

        return $has ??= (bool) rescue(fn () => \Illuminate\Support\Facades\Schema::hasColumn('campaign_rollouts', 'pic_id'), false, false);
    }

    /** The brand task's PIC (user 2026-11-25): one of the campaign's PICs; "Who works on it" comes from their department. */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'rollout_user', 'rollout_id')->withTimestamps();
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(RolloutRequirement::class, 'rollout_id')->orderBy('version');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RolloutLog::class, 'rollout_id')->latest('id');
    }

    public function copiedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'copied_from_id');
    }

    public function clientOkBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_ok_by');
    }

    public function isLive(): bool
    {
        return $this->stage === 'Live';
    }

    /** Not live, not on hold, and the go-live day has passed (mock rollLate). */
    public function isLate(): bool
    {
        return ! $this->isLive() && $this->stage !== 'On hold' && $this->publish_at && $this->publish_at->copy()->startOfDay()->lt(today());
    }

    /** No requirements yet and still being worked on (mock needsReq). */
    public function needsRequirements(): bool
    {
        return $this->requirements->isEmpty() && ! in_array($this->stage, ['Live', 'On hold'], true);
    }
}
