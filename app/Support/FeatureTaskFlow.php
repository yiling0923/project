<?php

namespace App\Support;

use App\Enums\TaskStatus;
use App\Models\FeatureTask;
use App\Models\User;

/**
 * The life of a campaign feature task, the same as a project task (owner 2026-12-11):
 * Not started → (Start) In progress → (Submit) In review → (Accept) Done, or (Return) Rework → …; a Done task can be Reopened with a reason.
 * The person doing it starts and submits. The reviewer accepts, returns or reopens: whoever gave the task, the campaign's PM / PIC,
 * or a campaign manager — never the person who did it (unless they are a manager).
 * Every step goes to the campaign History and tells the people who need to know (the actor is never told).
 */
class FeatureTaskFlow
{
    public static function isReviewer(FeatureTask $t, User $u, bool $manager = false): bool
    {
        $c = $t->feature->campaign;
        $ok = $manager || $u->id === $t->created_by || in_array($u->id, $c->leadIds(), true);

        return $ok && ($manager || $u->id !== $t->assignee_id);
    }

    public static function canStart(FeatureTask $t, User $u): bool
    {
        return $t->assignee_id === $u->id && in_array($t->st(), [TaskStatus::NotStarted, TaskStatus::Rework], true);
    }

    public static function canSubmit(FeatureTask $t, User $u): bool
    {
        return $t->assignee_id === $u->id && in_array($t->st(), [TaskStatus::NotStarted, TaskStatus::InProgress, TaskStatus::Rework], true);
    }

    public static function canReview(FeatureTask $t, User $u, bool $manager = false): bool
    {
        return $t->st() === TaskStatus::InReview && self::isReviewer($t, $u, $manager);
    }

    public static function canReopen(FeatureTask $t, User $u, bool $manager = false): bool
    {
        return $t->st() === TaskStatus::Done && self::isReviewer($t, $u, $manager);
    }

    public static function start(FeatureTask $t, User $u): bool
    {
        if (! self::live($t) || ! self::canStart($t, $u)) {
            return false;
        }
        $t->update(['status' => TaskStatus::InProgress->value]);
        self::log($t, $u, 'Feature task started');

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
        $t->update(['status' => TaskStatus::InReview->value, 'submitted_at' => now(), 'submit_note' => $note, 'submit_links' => $links ?: null]);
        self::log($t, $u, 'Feature task submitted', $note);
        [$c, $sub] = self::where($t);
        Notify::send(self::reviewers($t), 'act', $u->name.' submitted a task for review: '.$t->name, $note.' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    public static function accept(FeatureTask $t, User $u, bool $manager = false): bool
    {
        if (! self::live($t) || ! self::canReview($t, $u, $manager)) {
            return false;
        }
        $t->update(['status' => TaskStatus::Done->value, 'done_at' => now(), 'done_by' => $u->id]);
        self::log($t, $u, 'Feature task accepted');
        [$c, $sub] = self::where($t);
        Notify::send($t->assignee_id, 'good', $u->name.' accepted your task: '.$t->name, $sub, 'campaign', $c->id, $u);
        Notify::send(array_diff(self::reviewers($t), [$t->assignee_id]), 'info', $u->name.' accepted a task: '.$t->name, ($t->assignee?->name ? 'Done by '.$t->assignee->name.' · ' : '').$sub, 'campaign', $c->id, $u);

        return true;
    }

    public static function sendBack(FeatureTask $t, User $u, string $reason, bool $manager = false): bool
    {
        if (! self::live($t) || ! self::canReview($t, $u, $manager)) {
            return false;
        }
        $t->update(['status' => TaskStatus::Rework->value, 'rework_count' => $t->rework_count + 1, 'return_note' => $reason]);
        self::log($t, $u, 'Feature task returned', $reason);
        [$c, $sub] = self::where($t);
        Notify::send($t->assignee_id, 'warn', $u->name.' returned a task for rework: '.$t->name, $reason.' · '.$sub, 'campaign', $c->id, $u);
        Notify::send(array_diff(self::reviewers($t), [$t->assignee_id]), 'info', $u->name.' returned a task: '.$t->name, $reason.' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    public static function reopen(FeatureTask $t, User $u, string $reason, bool $manager = false): bool
    {
        if (! self::live($t) || ! self::canReopen($t, $u, $manager)) {
            return false;
        }
        $t->update(['status' => TaskStatus::Rework->value, 'done_at' => null, 'done_by' => null, 'rework_count' => $t->rework_count + 1, 'return_note' => $reason]);
        self::log($t, $u, 'Feature task reopened', $reason);
        [$c, $sub] = self::where($t);
        Notify::send($t->assignee_id, 'warn', $u->name.' reopened a task: '.$t->name, $reason.' · '.$sub, 'campaign', $c->id, $u);
        Notify::send(array_diff(self::reviewers($t), [$t->assignee_id]), 'info', $u->name.' reopened a task: '.$t->name, $reason.' · '.$sub, 'campaign', $c->id, $u);

        return true;
    }

    /** Who has to review: whoever gave the task and the campaign's PM and PIC. */
    public static function reviewers(FeatureTask $t): array
    {
        return array_values(array_unique(array_filter([$t->created_by, ...$t->feature->campaign->leadIds()])));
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

    private static function log(FeatureTask $t, User $u, string $action, ?string $why = null): void
    {
        WorkLog::record($t->feature->campaign, $u, $action, $t->feature->name.' · '.$t->name.($why ? ' · '.$why : ''));
    }
}
