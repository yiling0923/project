<?php

namespace App\Support;

use App\Enums\TaskStatus;
use App\Models\FeatureTask;
use App\Models\User;

/**
 * The life of a campaign feature task, the same as a project task (owner 2026-12-11):
 * Not started → (Start) In progress → (Write update, Submit) In review → (Accept) Done, or (Return) Rework → …;
 * a Done task can be Reopened with a reason. Also 🚩 Flag / Problem solved and "Request extension" (approved or rejected by the reviewer).
 * The person doing it starts, updates, submits, flags and asks for more time. The reviewer accepts, returns, reopens and decides
 * the extension: whoever gave the task, the campaign's PM / PIC, or a campaign manager — never the doer (managers excepted).
 * Every step is a line in the task's own history, goes to the campaign History and tells the people who need to know (the actor never).
 */
class FeatureTaskFlow
{
    private const WORKING = [TaskStatus::NotStarted, TaskStatus::InProgress, TaskStatus::Rework];

    /* ---------------- who may do what ---------------- */

    public static function isReviewer(FeatureTask $t, User $u, bool $manager = false): bool
    {
        $c = $t->feature->campaign;
        $ok = $manager || $u->id === $t->created_by || in_array($u->id, $c->leadIds(), true);

        return $ok && ($manager || $u->id !== $t->assignee_id);
    }

    /** Everyone on the task may comment: the person doing it, whoever gave it, the campaign team and managers. Clients never see it. */
    public static function canComment(FeatureTask $t, User $u, bool $manager = false): bool
    {
        if ($u->isClient()) {
            return false;
        }
        $t->loadMissing('feature.campaign.members');

        return $manager || $u->id === $t->assignee_id || $u->id === $t->created_by || $t->feature->campaign->members->contains('user_id', $u->id);
    }

    /** Add a comment to the task (any time, also after it is Done). Returns an error text, or true. */
    public static function comment(FeatureTask $t, User $u, string $text, bool $manager = false): bool|string
    {
        $text = trim($text);
        if (! self::canComment($t, $u, $manager)) {
            return 'You cannot comment on this task.';
        }
        if (mb_strlen($text) < 2) {
            return 'Write your comment first.';
        }
        if (mb_strlen($text) > 1000) {
            return 'Use at most 1000 characters for a comment.';
        }
        self::note($t, $u, 'comment', $text);
        self::log($t, $u, 'Feature task comment', mb_strimwidth($text, 0, 120, '…'));
        [$c, $sub] = self::where($t);
        Notify::send(array_values(array_unique(array_filter([...self::audience($t), $t->assignee_id]))), 'info', $u->name.' commented on a task: '.$t->name, mb_strimwidth($text, 0, 140, '…').' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    public static function canStart(FeatureTask $t, User $u): bool
    {
        return $t->assignee_id === $u->id && in_array($t->st(), [TaskStatus::NotStarted, TaskStatus::Rework], true);
    }

    public static function canUpdate(FeatureTask $t, User $u): bool
    {
        return $t->assignee_id === $u->id && in_array($t->st(), self::WORKING, true);
    }

    public static function canSubmit(FeatureTask $t, User $u): bool
    {
        return self::canUpdate($t, $u);
    }

    public static function canReview(FeatureTask $t, User $u, bool $manager = false): bool
    {
        return $t->st() === TaskStatus::InReview && self::isReviewer($t, $u, $manager);
    }

    public static function canReopen(FeatureTask $t, User $u, bool $manager = false): bool
    {
        return $t->st() === TaskStatus::Done && self::isReviewer($t, $u, $manager);
    }

    public static function canFlag(FeatureTask $t, User $u, bool $manager = false): bool
    {
        return ! $t->isDone() && ! $t->isFlagged() && ($t->assignee_id === $u->id || self::isReviewer($t, $u, $manager));
    }

    public static function canClearFlag(FeatureTask $t, User $u, bool $manager = false): bool
    {
        return $t->isFlagged() && ($t->assignee_id === $u->id || $t->blocked_by === $u->id || self::isReviewer($t, $u, $manager));
    }

    public static function canAskExtension(FeatureTask $t, User $u): bool
    {
        return $t->assignee_id === $u->id && $t->due_date && ! $t->hasExtension() && in_array($t->st(), self::WORKING, true);
    }

    public static function canDecideExtension(FeatureTask $t, User $u, bool $manager = false): bool
    {
        return $t->hasExtension() && self::isReviewer($t, $u, $manager);
    }

    /* ---------------- the steps ---------------- */

    public static function start(FeatureTask $t, User $u): bool
    {
        if (! self::live($t) || ! self::canStart($t, $u)) {
            return false;
        }
        $t->update(['status' => TaskStatus::InProgress->value, 'started_at' => $t->started_at ?? now()]);
        self::note($t, $u, 'start');
        self::log($t, $u, 'Feature task started');
        [$c, $sub] = self::where($t);
        Notify::send(self::audience($t), 'info', $u->name.' started a task: '.$t->name, $sub, 'campaign', $c->id, $u);

        return true;
    }

    /** Today's update: how far it is (0–100) and what was done. The first one starts the task. */
    public static function update(FeatureTask $t, User $u, int $progress, string $note): bool
    {
        $note = trim($note);
        if (! self::live($t) || ! self::canUpdate($t, $u) || mb_strlen($note) < 5 || $progress < 0 || $progress > 100) {
            return false;
        }
        $t->update(['progress' => $progress, 'status' => TaskStatus::InProgress->value, 'started_at' => $t->started_at ?? now()]);
        self::note($t, $u, 'update', $note, $progress);
        self::log($t, $u, 'Feature task update', "{$progress}% · {$note}");
        [$c, $sub] = self::where($t);
        Notify::send(self::audience($t), 'info', $u->name.' updated a task ('.$progress.'%): '.$t->name, $note.' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    /** "One link per line" → the links, or a message when one is not a web address. */
    public static function readLinks(string $text): array|string
    {
        $links = collect(preg_split('/\n+/', $text))->map(fn ($x) => trim($x))->filter()->values();
        $bad = $links->first(fn ($u) => ! preg_match('/^https?:\/\/\S+$/i', $u));

        return $bad ? "This link must start with http:// or https:// : {$bad}" : $links->all();
    }

    /** Submit for review with what was delivered (required) and links (optional), like a project task. */
    public static function submit(FeatureTask $t, User $u, string $note, array $links = []): bool
    {
        $note = trim($note);
        if (! self::live($t) || ! self::canSubmit($t, $u) || mb_strlen($note) < 5) {
            return false;
        }
        $t->update(self::stopClock($t) + ['status' => TaskStatus::InReview->value, 'progress' => 100, 'submitted_at' => now(), 'submit_note' => $note, 'submit_links' => $links ?: null]);
        self::note($t, $u, 'submit', $note, 100);
        self::log($t, $u, 'Feature task submitted', $note);
        [$c, $sub] = self::where($t);
        Notify::send(self::audience($t), 'act', $u->name.' submitted a task for review: '.$t->name, $note.' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    public static function accept(FeatureTask $t, User $u, bool $manager = false): bool
    {
        if (! self::live($t) || ! self::canReview($t, $u, $manager)) {
            return false;
        }
        $t->update(['status' => TaskStatus::Done->value, 'progress' => 100, 'done_at' => now(), 'done_by' => $u->id, 'blocked_category' => null, 'blocked_note' => null, 'blocked_since' => null, 'blocked_by' => null]);
        self::note($t, $u, 'accept');
        self::log($t, $u, 'Feature task accepted');
        [$c, $sub] = self::where($t);
        Notify::send($t->assignee_id, 'good', $u->name.' accepted your task: '.$t->name, $sub, 'campaign', $c->id, $u);
        Notify::send(array_diff(self::audience($t), [$t->assignee_id]), 'info', $u->name.' accepted a task: '.$t->name, ($t->assignee?->name ? 'Done by '.$t->assignee->name.' · ' : '').$sub, 'campaign', $c->id, $u);

        return true;
    }

    public static function sendBack(FeatureTask $t, User $u, string $reason, bool $manager = false): bool
    {
        if (! self::live($t) || ! self::canReview($t, $u, $manager)) {
            return false;
        }
        $t->update(['status' => TaskStatus::Rework->value, 'progress' => min($t->progress, 90), 'rework_count' => $t->rework_count + 1, 'return_note' => $reason]);
        self::note($t, $u, 'return', $reason);
        self::log($t, $u, 'Feature task returned', $reason);
        [$c, $sub] = self::where($t);
        Notify::send($t->assignee_id, 'warn', $u->name.' returned a task for rework: '.$t->name, $reason.' · '.$sub, 'campaign', $c->id, $u);
        Notify::send(array_diff(self::audience($t), [$t->assignee_id]), 'info', $u->name.' returned a task: '.$t->name, $reason.' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    public static function reopen(FeatureTask $t, User $u, string $reason, bool $manager = false): bool
    {
        if (! self::live($t) || ! self::canReopen($t, $u, $manager)) {
            return false;
        }
        $t->update(['status' => TaskStatus::Rework->value, 'progress' => min($t->progress, 90), 'done_at' => null, 'done_by' => null, 'rework_count' => $t->rework_count + 1, 'return_note' => $reason]);
        self::note($t, $u, 'reopen', $reason);
        self::log($t, $u, 'Feature task reopened', $reason);
        [$c, $sub] = self::where($t);
        Notify::send($t->assignee_id, 'warn', $u->name.' reopened a task: '.$t->name, $reason.' · '.$sub, 'campaign', $c->id, $u);
        Notify::send(array_diff(self::audience($t), [$t->assignee_id]), 'info', $u->name.' reopened a task: '.$t->name, $reason.' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    /** 🚩 Flag: something is in the way. Nothing is locked; the row turns red and the people on the task are told. */
    public static function flag(FeatureTask $t, User $u, string $cause, string $note, bool $manager = false): bool
    {
        $note = trim($note);
        if (! self::live($t) || ! self::canFlag($t, $u, $manager) || ! in_array($cause, config('pms.flag_causes'), true) || mb_strlen($note) < 5) {
            return false;
        }
        $t->update(['blocked_category' => $cause, 'blocked_note' => $note, 'blocked_since' => today(), 'blocked_by' => $u->id]);
        self::note($t, $u, 'flag', "{$cause}: {$note}");
        self::log($t, $u, 'Feature task flagged', "{$cause} · {$note}");
        [$c, $sub] = self::where($t);
        Notify::send(array_unique([$t->assignee_id, ...self::audience($t)]), 'warn', $u->name.' flagged a task: '.$t->name, "{$cause} · {$sub}", 'campaign', $c->id, $u);

        return true;
    }

    public static function clearFlag(FeatureTask $t, User $u, bool $manager = false): bool
    {
        if (! self::live($t) || ! self::canClearFlag($t, $u, $manager)) {
            return false;
        }
        $t->update(['blocked_category' => null, 'blocked_note' => null, 'blocked_since' => null, 'blocked_by' => null]);
        self::note($t, $u, 'unflag');
        self::log($t, $u, 'Feature task problem solved');
        [$c, $sub] = self::where($t);
        Notify::send(array_unique([$t->assignee_id, ...self::audience($t)]), 'info', $u->name.' solved the problem: '.$t->name, $sub, 'campaign', $c->id, $u);

        return true;
    }

    /** The person asks for more time (1 to 30 days); the reviewer decides. Returns a message when it is refused. */
    public static function askExtension(FeatureTask $t, User $u, int $days, string $reason, string $details): bool|string
    {
        $details = trim($details);
        if (! self::live($t) || ! self::canAskExtension($t, $u)) {
            return false;
        }
        if ($days < 1 || $days > 30) {
            return 'Extra days must be between 1 and 30.';
        }
        if (! in_array($reason, config('pms.ext_reasons'), true)) {
            return 'Select a reason.';
        }
        if (mb_strlen($details) < 5) {
            return 'Please say a little more in "Details".';
        }
        $due = $t->due_date->copy()->addDays($days);
        $t->update(['ext_days' => $days, 'ext_due' => $due, 'ext_reason' => $reason, 'ext_details' => $details, 'ext_by' => $u->id]);
        self::note($t, $u, 'ext', "+{$days} ".($days === 1 ? 'day' : 'days')." → {$due->format('d/m/y')} · {$reason}: {$details}");
        self::log($t, $u, 'Feature task extension asked', "+{$days} ".($days === 1 ? 'day' : 'days')." · {$reason}");
        [$c, $sub] = self::where($t);
        Notify::send(self::audience($t), 'act', $u->name.' asked for more time: '.$t->name, "+{$days} ".($days === 1 ? 'day' : 'days')." → {$due->format('d/m/y')} · {$reason} · {$sub}", 'campaign', $c->id, $u);

        return true;
    }

    public static function decideExtension(FeatureTask $t, User $u, bool $approve, bool $manager = false): bool
    {
        if (! self::live($t) || ! self::canDecideExtension($t, $u, $manager)) {
            return false;
        }
        $days = $t->ext_days;
        $due = $t->ext_due;
        $old = $t->due_date;
        $t->update(($approve ? ['due_date' => $due] : []) + ['ext_days' => null, 'ext_due' => null, 'ext_reason' => null, 'ext_details' => null, 'ext_by' => null]);
        self::note($t, $u, $approve ? 'ext-yes' : 'ext-no', $approve ? 'Due '.$old->format('d/m/y').' → '.$due->format('d/m/y') : "Asked for +{$days} ".($days === 1 ? 'day' : 'days'));
        self::log($t, $u, $approve ? 'Feature task extension approved' : 'Feature task extension rejected', "+{$days} ".($days === 1 ? 'day' : 'days'));
        [$c, $sub] = self::where($t);
        Notify::send($t->assignee_id, $approve ? 'good' : 'warn', $u->name.($approve ? ' approved' : ' rejected').' your extra time: '.$t->name, ($approve ? 'New due date '.$due->format('d/m/y') : 'The due date stays '.$old->format('d/m/y')).' · '.$sub, 'campaign', $c->id, $u);
        Notify::send(array_diff(self::audience($t), [$t->assignee_id]), 'info', $u->name.($approve ? ' approved' : ' rejected').' extra time: '.$t->name, ($approve ? 'New due date '.$due->format('d/m/y') : 'The due date stays '.$old->format('d/m/y')).' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    /** The finished stretch goes into the used time and the clock stops (Submit). */
    private static function stopClock(FeatureTask $t): array
    {
        return ['started_at' => null, 'recorded_minutes' => $t->usedMinutes()];
    }

    /** Who has to review: whoever gave the task and the campaign's PM and PIC. */
    public static function reviewers(FeatureTask $t): array
    {
        // a task the person gave themself is reviewed by the PM / PIC, not by that person
        $giver = $t->created_by && $t->created_by === $t->assignee_id ? null : $t->created_by;

        return array_values(array_unique(array_filter([$giver, ...$t->feature->campaign->leadIds()])));
    }

    /** Who hears about what happens to a task: the reviewers plus the campaign's Designers (owner 2026-12-16: everyone related is told). */
    public static function audience(FeatureTask $t): array
    {
        $t->loadMissing('feature.campaign.members');

        return array_values(array_unique(array_filter([...self::reviewers($t), ...$t->feature->campaign->members->where('role', 'designer')->pluck('user_id')->all()])));
    }

    private static function live(FeatureTask $t): bool
    {
        $t->loadMissing('feature.campaign.members');

        return $t->feature->campaign->isLive();
    }

    private static function where(FeatureTask $t): array
    {
        $c = $t->feature->campaign;

        return [$c, $c->name.' · '.$t->feature->name];
    }

    /** A line in the task's own history. */
    private static function note(FeatureTask $t, User $u, string $kind, ?string $note = null, ?int $progress = null): void
    {
        $t->updates()->create(['user_id' => $u->id, 'kind' => $kind, 'note' => $note, 'progress' => $progress]);
    }

    private static function log(FeatureTask $t, User $u, string $action, ?string $why = null): void
    {
        WorkLog::record($t->feature->campaign, $u, $action, $t->feature->name.' · '.$t->name.($why ? ' · '.$why : ''));
    }
}
