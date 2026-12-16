<?php

namespace App\Support;

use App\Models\Campaign;
use App\Models\Rollout;
use App\Models\RolloutLog;
use App\Models\User;

/**
 * Brand tasks (mock js/campaign.js + campaign-req.js): who may move them, edit their requirements, and the stage step.
 */
class RolloutRules
{
    /** Mock STAGE_C / STAGE_IC */
    public const COLOR = ['To do' => '#8A9BA8', 'In progress' => '#1F6FB2', 'Client testing' => '#C98A0B', 'Scheduled' => '#0E8F8C', 'Live' => '#0F7A5C', 'On hold' => '#5B6B7A'];

    public const ICON = ['To do' => 'circle-dashed', 'In progress' => 'code-xml', 'Client testing' => 'flask-conical', 'Scheduled' => 'calendar-clock', 'Live' => 'rocket', 'On hold' => 'pause'];

    /** Mock NEXT_STEP: stage => [next stage, button label, icon] */
    public const NEXT = ['To do' => ['In progress', 'Start work', 'play'], 'In progress' => ['Client testing', 'Send to client for testing', 'flask-conical'],
        'Client testing' => ['Scheduled', 'Schedule go-live', 'calendar-clock'], 'Scheduled' => ['Live', 'Mark live now', 'rocket'], 'On hold' => ['To do', 'Resume', 'play']];

    public function __construct(public User $me)
    {
        $this->access = new WorkAccess($me);
    }

    public WorkAccess $access;

    /** Edit, People & roles, add features / brands (mock canManageCamp). */
    public function canManage(Campaign $c): bool
    {
        return $this->access->canEdit($c) || $this->access->isPM($c) || $this->access->isPIC($c);
    }

    /** Move the brand task along (mock canMoveRoll). */
    public function canMove(Campaign $c, Rollout $r): bool
    {
        return $c->isLive() && ! $c->isShelved()
            && ($this->canManage($c) || $r->people->contains('id', $this->me->id) || $this->access->isDesigner($c));
    }

    /** A client person sees the brand tasks of their own company's brands in campaigns that are not archived. */
    public function clientSees(Campaign $c, Rollout $r): bool
    {
        return $this->me->isClient() && ! $c->isShelved() && $r->brand?->client_id === $this->me->clientContact?->client_id;
    }

    public function canSee(Campaign $c, Rollout $r): bool
    {
        return $this->me->isClient() ? $this->clientSees($c, $r) : $this->access->campaignVisible($c);
    }

    /** Mock canEditReq */
    public function canEditRequirements(Campaign $c, Rollout $r): bool
    {
        return ! $c->isShelved() && $r->stage !== 'Live'
            && ($this->me->isClient() ? $this->clientSees($c, $r) : ($this->canMove($c, $r) || $this->canManage($c)));
    }

    /** Work can only start when someone is on it (mock needsTeam). */
    public static function needsTeam(Rollout $r, string $to): bool
    {
        return $r->people->isEmpty() && ! in_array($to, ['To do', 'On hold'], true);
    }

    /** Prerequisites still open (user 2026-11-25). */
    public static function prerequisitesLeft(Campaign $c): int
    {
        return $c->prerequisites()->where('status', '!=', 'Done')->count();
    }

    /**
     * Prerequisites left that stop this move: only going Live waits for them. A brand task can start (leave "To do") at any
     * time (owner 2026-12-11). 0 = nothing stops it.
     */
    public static function prerequisiteBlock(Campaign $c, Rollout $r, string $to): int
    {
        return $to === 'Live' ? self::prerequisitesLeft($c) : 0;
    }

    /**
     * Move to another stage (mock setStage). Returns false when it cannot:
     * same stage, nobody on it, or Scheduled without a go-live.
     */
    public function setStage(Campaign $c, Rollout $r, string $to, string $why = ''): bool
    {
        if ($r->stage === $to || ! in_array($to, Rollout::STAGES, true) || self::needsTeam($r, $to) || ($to === 'Scheduled' && ! $r->publish_at)
            || self::prerequisiteBlock($c, $r, $to) > 0) {
            return false;
        }
        $from = $r->stage;
        $r->update(['stage' => $to] + ($to === 'Live' ? ['lived_at' => now()] : []));
        self::log($r, $this->me, "{$from} → {$to}{$why}");
        WorkLog::record($c, $this->me, 'Brand task moved', "{$r->title} · {$r->brand->label()} · {$from} → {$to}{$why}");
        if ($to === 'Client testing') {   // tell the client: it is ready for them to test (they sign in to the portal to find it)
            $r->loadMissing('brand.client.contacts.user');
            $to_ = $r->brand->client?->contacts->map(fn ($ct) => $ct->user)->filter(fn ($u) => $u && $u->is_active && (new self($u))->clientSees($c, $r))->pluck('id')->all() ?? [];
            Notify::send($to_, 'act', 'Ready for you to test: '.$r->title, $r->brand->label().' · '.$c->name, 'roll', $r->id, $this->me);
        }

        return true;
    }

    public static function log(Rollout $r, ?User $by, string $text): void
    {
        RolloutLog::create(['rollout_id' => $r->id, 'user_id' => $by?->id, 'text' => mb_substr($text, 0, 500)]);
    }
}
