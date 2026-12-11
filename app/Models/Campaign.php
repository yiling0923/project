<?php

namespace App\Models;

use App\Models\Concerns\IsWork;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A campaign: one event across several brands (mock js/campaign*.js).
 * Brand tasks (rollouts) are one feature for one brand. status: active | paused | cancelled (= archived);
 * "Done" is worked out when every brand task is Live.
 */
class Campaign extends Model
{
    use IsWork;
    use \App\Models\Concerns\HasPublicUuid;   // links use a uuid, not the id (2026-11-25)

    protected $fillable = [
        'name', 'description', 'start_date', 'end_date', 'status', 'priority', 'opened_by', 'opened_on',
        'hold_since', 'hold_category', 'hold_note', 'hold_until',
        'is_archived', 'prev_status', 'archived_on', 'archive_category', 'archive_note',
        'features_done_by', 'features_done_on', 'features_done_note',
    ];

    protected function casts(): array
    {
        return [
            'is_archived' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'opened_on' => 'date',
            'hold_since' => 'date',
            'hold_until' => 'date',
            'archived_on' => 'date',
            'features_done_on' => 'date',
        ];
    }

    /** CMP-001 */
    public function code(): string
    {
        return 'CMP-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    /** Automatic "All features live": there is at least one brand task and every one is Live (owner 2026-12-10, replaces the Finish features button). */
    /** The campaign's PM and PIC: they hear when a feature task is finished or reopened. */
    public function leadIds(): array
    {
        return $this->members->whereIn('role', ['pm', 'pic'])->pluck('user_id')->unique()->values()->all();
    }

    public function allFeaturesLive(): bool
    {
        return $this->rollouts->isNotEmpty() && $this->rollouts->every(fn ($r) => $r->stage === 'Live');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CampaignMember::class);
    }

    public function campaignBrands(): HasMany
    {
        return $this->hasMany(CampaignBrand::class)->orderBy('id');
    }

    public function features(): HasMany
    {
        return $this->hasMany(CampaignFeature::class)->orderBy('id');
    }

    public function rollouts(): HasMany
    {
        return $this->hasMany(Rollout::class)->orderBy('id');
    }

    /** Clients of the brands on its brand tasks (mock campClients). */
    public function clientNames(): array
    {
        return $this->rollouts->map(fn ($r) => $r->brand?->client?->name)->filter()->unique()->values()->all();
    }

    /** [label, chip class] (mock campStage). */
    public function stage(): array
    {
        $n = $this->rollouts->count();
        $l = $this->rollouts->where('stage', 'Live')->count();

        return match (true) {
            $this->status === 'paused' => ['On hold', 'c-orange'],
            $this->status === 'cancelled' => ['Archived', 'c-gray'],
            $this->status === 'completed' || ($n && $l === $n) => ['Done', 'c-green'],
            ! $this->rollouts->contains(fn ($r) => $r->stage !== 'To do') => ['Planning', 'c-violet'],
            default => ['In progress', 'c-sky'],
        };
    }
}
