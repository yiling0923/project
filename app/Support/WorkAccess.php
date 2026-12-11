<?php

namespace App\Support;

use App\Models\Campaign;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Who may see and do what on projects and campaigns (mock js/work-list.js, PERMS in Access Roles).
 * Levels come from System › Access Roles: open, seeall, editwork, links, assign, plan, delwork.
 */
class WorkAccess
{
    public function __construct(public User $me)
    {
        $me->loadMissing('role', 'employee.department');
    }

    public function lv(string $key): int|string
    {
        return $this->me->actionLevel($key);
    }

    public function roleKey(): ?string
    {
        return $this->me->role?->key;
    }

    public function myDept(): ?string
    {
        return $this->me->employee?->department?->name;
    }

    /** "New" on Projects & Campaigns. */
    public function canOpen(): bool
    {
        return $this->lv('open') === 1;
    }

    /** Checkboxes and the bulk bar: everyone except Staff (mock canBulk). */
    public function canBulk(): bool
    {
        return $this->roleKey() !== 'staff';
    }

    public function isPM(Model $x): bool
    {
        return $x->hasRole($this->me, 'pm');
    }

    public function isPIC(Model $x): bool
    {
        return $x->hasRole($this->me, 'pic');
    }

    public function isDesigner(Model $x): bool
    {
        return $x->hasRole($this->me, 'designer');
    }

    public function isOpener(Model $x): bool
    {
        return $x->opened_by === $this->me->id;
    }

    /** PM, PIC, opener or designer (mock isMine). */
    public function isMine(Model $x): bool
    {
        return $this->isPM($x) || $this->isPIC($x) || $this->isOpener($x) || $this->isDesigner($x);
    }

    /* ---------- seeing (mock projVisible / campVisible / seeAllP / seeAllC) ---------- */

    public function projectVisible(Project $p): bool
    {
        $see = $this->lv('seeall');
        if ($see === 1) {
            return true;
        }
        $mine = $p->tasks->contains(fn ($t) => $t->assignee_id === $this->me->id || $t->reviewer_id === $this->me->id);
        $onIt = $this->isPM($p) || $this->isPIC($p) || $this->isDesigner($p) || $p->hasRole($this->me, 'member') || $this->isOpener($p) || $mine;   // a Member sees it too (user 2026-12-11)   // a Designer assigned to the project sees it (user 2026-11-25)

        return $see === 'dept' ? $onIt || in_array($this->myDept(), $p->departments ?? [], true) : $onIt;
    }

    public function campaignVisible(Campaign $c): bool
    {
        $see = $this->lv('seeall');
        // a Member, or anyone given a feature task, can open the campaign (a 404 from My Tasks, user 2026-12-11)
        if ($see === 1 || $this->isPM($c) || $this->isPIC($c) || $this->isDesigner($c) || $c->hasRole($this->me, 'member')
            || \App\Models\FeatureTask::where('assignee_id', $this->me->id)->whereHas('feature', fn ($f) => $f->where('campaign_id', $c->id))->exists()
            || $c->rollouts->contains(fn ($r) => $r->people->contains('id', $this->me->id))) {
            return true;
        }

        return $see === 'dept' && $this->myDept() !== null
            && $c->rollouts->contains(fn ($r) => $r->people->contains(fn ($u) => $u->employee?->department?->name === $this->myDept()));
    }

    /** Owns a prerequisite of this project / campaign (user 2026-11-25). */
    public function ownsPrerequisite(Model $x): bool
    {
        return $x->prerequisites()->where('owner_id', $this->me->id)->exists();
    }

    /** May open the page: whoever is on it, or owns one of its prerequisites. */
    public function canOpenOverview(Model $x): bool
    {
        return $this->visible($x) || $this->ownsPrerequisite($x);
    }

    /** Sees only the Overview: owns a prerequisite but is not on the team (user 2026-11-25). */
    public function overviewOnly(Model $x): bool
    {
        return ! $this->visible($x) && $this->ownsPrerequisite($x);
    }

    public function visible(Model $x): bool
    {
        return $x instanceof Project ? $this->projectVisible($x) : $this->campaignVisible($x);
    }

    /** Sees every task / brand task, not only their own. */
    public function seesAll(Model $x): bool
    {
        $see = $this->lv('seeall');
        if ($see === 1 || $this->isPM($x) || $this->isPIC($x) || $this->isOpener($x)) {
            return true;
        }

        return $x instanceof Project
            ? $see === 'dept' && in_array($this->myDept(), $x->departments ?? [], true)
            : $this->isDesigner($x);
    }

    /* ---------- doing ---------- */

    public function canEdit(Model $x): bool
    {
        return $this->lv('editwork') === 1 || $this->isOpener($x);
    }

    /** Hold, restart, features finished, archive, restore, close, reopen (mock canStatusWork). */
    public function canStatus(Model $x): bool
    {
        return $this->lv('editwork') === 1 || ($this->roleKey() === 'partner' && $this->isOpener($x));
    }

    /** Delete archived work (mock canDeleteWork; "own department" works for projects only). */
    public function canDelete(Model $x): bool
    {
        $lv = $this->lv('delwork');

        return $lv === 1 || ($lv === 'dept' && $x instanceof Project && in_array($this->myDept(), $x->departments ?? [], true));
    }

    public function canAssign(Model $x): bool
    {
        return $this->isPM($x) || $this->isPIC($x) || $this->isDesigner($x) || $this->lv('assign') === 1;
    }

    public function canLinks(Model $x): bool
    {
        return $this->isPM($x) || $this->isPIC($x) || $this->lv('links') === 1;
    }
}
