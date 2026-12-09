<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Small JSON API on the same signed-in session (cookie + CSRF), protected by the same RBAC middleware.
 *   GET /api/me         who am I, account type, role, permissions
 *   GET /api/my-tasks   employee only (permission mytasks)
 *   GET /api/portal     client only (permission portal)
 */
class AccountController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $u = $request->user()->load('role', 'employee.department', 'clientContact.client');

        return response()->json([
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username,
            'account_type' => $u->account_type,
            'role' => ['key' => $u->role?->key, 'name' => $u->role?->name],
            'permissions' => $u->permissionKeys(),
            'two_factor_enabled' => $u->hasEnabledTwoFactorAuthentication(),
            'employee' => $u->isEmployee() ? ['staff_no' => $u->employee?->staff_no, 'position' => $u->employee?->position, 'department' => $u->employee?->department?->name] : null,
            'client' => $u->isClient() ? ['code' => $u->clientContact?->client?->code, 'name' => $u->clientContact?->client?->name, 'title' => $u->clientContact?->title] : null,
            'home' => route($u->homeRoute()),
        ]);
    }

    public function myTasks(Request $request): JsonResponse
    {
        $tasks = Task::with('project:id,name', 'milestone:id,name')
            ->where('assignee_id', $request->user()->id)
            ->whereHas('project', fn ($p) => $p->where('status', '!=', 'cancelled'))
            ->orderBy('due_date')->get();

        return response()->json(['data' => $tasks->map(fn (Task $t) => [
            'id' => $t->id, 'code' => $t->code(), 'name' => $t->name, 'status' => $t->status->value, 'priority' => $t->priority->value,
            'progress' => $t->prog(), 'due_date' => $t->due_date->toDateString(), 'overdue' => $t->isOverdue(),
            'project' => $t->project->name, 'milestone' => $t->milestone?->name,
        ])]);
    }

    public function portal(Request $request): JsonResponse
    {
        $c = $request->user()->clientContact?->client;

        return response()->json(['client' => $c ? ['code' => $c->code, 'name' => $c->name] : null, 'forms' => []]);
    }
}
