<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Live sync (user 2026-11-25): every open page asks /sync every few seconds (config pms.sync_seconds) "anything new?".
 * The answer is one tiny query (stamp). Only when it changed do the lists redraw, the bell number change and new
 * notifications ding, shake the bell and pop out as cards next to it (they stay until opened or closed).
 * The first page of the day opens the bell panel by itself.
 */
class LiveSync
{
    /** Changes whenever any work changes (History, tasks, progress updates) or a new notification comes for this person. */
    public static function stamp(User $me): string
    {
        $r = (array) DB::selectOne('select (select max(id) from activity_logs) a, (select max(updated_at) from tasks) t,
            (select max(id) from task_updates) u, (select max(id) from user_notifications where user_id = ?) n', [$me->id]);

        return substr(md5(implode('|', array_map('strval', $r))), 0, 16);
    }

    /** The newest notification this person has (so only newer ones count as "new"). */
    public static function lastNote(User $me): int
    {
        return (int) UserNotification::where('user_id', $me->id)->max('id');
    }

    /** Ids of the notifications that came after $after (they ding). */
    public static function fresh(User $me, int $after): array
    {
        return UserNotification::where('user_id', $me->id)->where('id', '>', $after)->whereNull('read_at')->pluck('id')->all();
    }

    /**
     * Pop-out cards (user 2026-11-25): today's unread notifications, newest first. A card stays until it is opened
     * (then it is read, in the bell too) or closed with ✕ (it stays unread in the bell).
     * Review / Extension cards open the Accept / Approve popup straight away.
     */
    public static function pops(User $me): array
    {
        return UserNotification::where('user_id', $me->id)->whereNull('read_at')->where('created_at', '>=', today())
            ->latest('id')->take(10)->get()
            ->map(fn (UserNotification $n) => ['id' => $n->id, 'kind' => $n->kind, 'title' => $n->title, 'sub' => (string) $n->sub,
                'when' => $n->created_at->format('H:i'), 'lt' => (string) $n->link_type, 'lid' => (int) $n->link_id,
                'act' => self::actFor((string) $n->title)])->values()->all();
    }

    /**
     * The popup an update opens straight away (user 2026-11-25): a review opens Accept work, an extension opens Approve /
     * Reject — never "View task". The copy that goes to the rest of the task's people ("Gary · Submitted for review: …")
     * does the same; the page opens View task instead when that person is not allowed to decide.
     */
    public static function actFor(string $title): string
    {
        return match (true) {
            str_starts_with($title, 'Ready for your review: '), str_starts_with($title, 'Review: '), str_contains($title, ' · Submitted for review: ') => 'accept',
            str_starts_with($title, 'Extension asked: '), str_contains($title, ' · Extension requested: ') => 'extDecide',
            default => '',
        };
    }

    /** First page of the day with something waiting: the bell panel opens by itself (once a day per person). */
    public static function firstToday(User $me): bool
    {
        $key = 'pms.daily.'.$me->id;
        $today = today()->toDateString();
        if (Cache::get($key) === $today) {
            return false;
        }
        Cache::put($key, $today, now()->endOfDay());

        return Waiting::for($me) !== [];
    }
}
