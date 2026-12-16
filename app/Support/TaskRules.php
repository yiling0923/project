<?php

namespace App\Support;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;

/**
 * Who may do what on a task (mock js/tasks.js "who may do what", P2 rules).
 */
class TaskRules
{
    public function __construct(public User $me) {}

    public function isMine(Task $t): bool
    {
        return $t->assignee_id === $this->me->id;
    }

    /** PM / PIC of the project, or a role with the "manage_all_projects" permission (System Admin, CEO, GM). */
    public function canManage(Task $t): bool
    {
        return $this->me->hasPermission('manage_all_projects')
            || $t->project->isManagedBy($this->me);
    }

    /** Everyone on the task: the person doing it, its reviewer, the project team (PM, PIC, Designer) and managers. Clients never. */
    public function canComment(Task $t): bool
    {
        if ($this->me->isClient()) {
            return false;
        }

        return $this->isMine($t) || $t->reviewer_id === $this->me->id || $this->canManage($t) || $t->project->members->contains('user_id', $this->me->id);
    }

    public function canEdit(Task $t): bool
    {
        $p = $t->project;

        return ($this->canManage($t) || $p->isDesigner($this->me)) && $p->isActive() && $p->allConfirmed()
            && $t->status !== TaskStatus::Done;
    }

    public function canWorkOn(Task $t): bool
    {
        return $t->isLive() && ($this->isMine($t) || $this->canManage($t));
    }

    /**
     * Start the clock (mock: own tasks only). Not started → Start; Rework shows Start again (user 2026-11-24),
     * so the time waiting for review is not counted. In progress has no Start button.
     */
    public function canStart(Task $t): bool
    {
        return $t->isLive() && $this->isMine($t)
            && ($t->status === TaskStatus::NotStarted || ($t->status === TaskStatus::Rework && ! $t->isRunning()));
    }

    /** Write an update: only after Start (the clock is running). */
    public function canUpdate(Task $t): bool
    {
        return $this->canWorkOn($t) && $t->isRunning();
    }

    public function canSubmit(Task $t): bool
    {
        return $this->canWorkOn($t) && $t->isRunning() && in_array($t->status, [TaskStatus::InProgress, TaskStatus::Rework], true);
    }

    public function canReview(Task $t): bool
    {
        return $t->isLive() && $t->status === TaskStatus::InReview && ! $this->isMine($t)
            && ($t->reviewer_id === $this->me->id || $this->canManage($t));
    }

    /** Accepted (Done) work needs more: the reviewer or a manager opens it again, with a reason. */
    public function canReopen(Task $t): bool
    {
        return $t->isLive() && $t->status === TaskStatus::Done && ! $this->isMine($t)
            && ($t->reviewer_id === $this->me->id || $this->canManage($t));
    }

    public function canDecideExtension(Task $t): bool
    {
        return (bool) $t->pendingExtension && ! $this->isMine($t)
            && ($t->reviewer_id === $this->me->id || $this->canManage($t));
    }

    /** Not while Blocked: then the person asks to unblock it instead (user 2026-11-24). */
    public function canRequestExtension(Task $t): bool
    {
        return $this->canWorkOn($t) && ! in_array($t->status, [TaskStatus::Done, TaskStatus::InReview, TaskStatus::Blocked], true) && ! $t->pendingExtension;
    }

    /**
     * PM / PIC / Designer of the project, or System Admin / CEO / GM (user 2026-11-23, ui-standards #26; the mock let anyone
     * on the project). Staff do not record delays: they Request extension (reason + what is blocking them) and wait for approval.
     */
    public function canLead(Task $t): bool
    {
        return $this->canManage($t) || $t->project->isDesigner($this->me);
    }

    /**
     * 🚩 Flag (user 2026-11-25): the person doing the task, or its PM / PIC / Designer, writes down what went wrong
     * (Cause + What happened). Nothing is locked; one 🚩 per row (Record delay / blocker is gone, it was the same thing).
     */
    public function canFlag(Task $t): bool
    {
        return $t->isLive() && $t->status !== TaskStatus::Done && ! $t->isFlagged() && ($this->isMine($t) || $this->canLead($t));
    }

    /** Problem solved: the person who raised the flag, or the PM / PIC / Designer (user 2026-11-25). */
    public function canClearFlag(Task $t): bool
    {
        return $t->isLive() && $t->isFlagged() && ($t->blocked_by === $this->me->id || $this->canLead($t));
    }

    /** Not started yet, so it can move to another person. */
    public function canReassign(Task $t): bool
    {
        return $t->isLive() && $t->status === TaskStatus::NotStarted && ($this->canManage($t) || $t->project->isDesigner($this->me));
    }

    /** Needs attention first in the default order (mock needsAttention). */
    public function needsAttention(Task $t): bool
    {
        return $t->status !== TaskStatus::Done && ($t->isOverdue() || $t->noUpdateToday() || $t->isFlagged()
            || $t->daysLeft() <= 1 || $this->canReview($t) || $this->canDecideExtension($t));
    }

    /**
     * Row actions in the mock's order: [icon, tooltip, modal, tone]
     */
    public function actions(Task $t): array
    {
        $a = [['eye', 'View task', 'view', '']];
        if ($this->canEdit($t)) {
            $a[] = ['pencil', 'Edit task', 'edit', ''];
        }
        if ($this->canStart($t)) {
            $a[] = ['play', $t->status === TaskStatus::Rework ? 'Start the rework' : 'Start', 'start', 'pri'];
        }
        if ($this->canUpdate($t)) {
            $a[] = ['message-square-plus', $this->isMine($t) ? 'Write update' : 'Write their update', 'update', $t->noUpdateToday() ? 'warn' : ''];
        }
        if ($this->canSubmit($t)) {
            $a[] = ['send', 'Submit the work for review', 'submit', 'ok'];
        }
        if ($this->canReview($t)) {
            $a[] = ['circle-check', 'Accept the work', 'accept', 'ok'];
            $a[] = ['undo-2', 'Return the work', 'return', ''];
        }
        if ($this->canReopen($t)) {
            $a[] = ['rotate-ccw', 'Reopen the task', 'reopen', ''];
        }
        if ($this->canDecideExtension($t)) {
            $a[] = ['calendar-check', 'Review the extension request', 'extDecide', 'warn'];
        }
        if ($this->canRequestExtension($t)) {
            $a[] = ['calendar-plus', 'Request extension', 'ext', ''];
        }
        // one 🚩, right of Request extension
        if ($this->canFlag($t)) {
            $a[] = ['flag', 'Flag', 'block', ''];
        }
        if ($this->canClearFlag($t)) {
            $a[] = ['flag-off', 'Problem solved', 'unblock', 'ok'];
        }

        return $a;
    }

    /** Is this modal allowed for this task right now? (checked again on save) */
    public function allows(string $modal, Task $t): bool
    {
        return in_array($modal, array_column($this->actions($t), 2), true);
    }
}
