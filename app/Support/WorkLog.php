<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Mock logWork(x, action, detail, reason, task): the project / campaign history, the Audit log and the bell, in one call.
 */
class WorkLog
{
    public static function record(Model $x, ?User $by, string $action, string $detail = '', ?string $reason = null, ?Task $task = null): void
    {
        $camp = $x instanceof Campaign;
        ActivityLog::create([
            $camp ? 'campaign_id' : 'project_id' => $x->id, 'task_id' => $task?->id, 'user_id' => $by?->id,
            'action' => $action, 'detail' => $detail !== '' ? $detail : null, 'reason' => $reason ?: null,
        ]);
        AuditLog::record($action, ($camp ? 'Campaign' : 'Project').': '.$x->name, implode(' · ', array_filter([$detail, $reason])) ?: null);
        Notify::fanout($x, $action, $detail, $reason, $task, $by);
    }
}
