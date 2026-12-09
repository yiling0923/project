<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\WorkFileController;
use App\Livewire\AccessRoles;
use App\Livewire\Departments;
use App\Livewire\Designations;
use App\Livewire\AuditLogPage;
use App\Livewire\CampaignPage;
use App\Livewire\ClientCampaign;
use App\Livewire\ClientDashboard;
use App\Livewire\ClientWork;
use App\Livewire\Clients;
use App\Livewire\EmployeeEdit;
use App\Livewire\Employees;
use App\Livewire\GlobalSettings;
use App\Livewire\MyTasks;
use App\Livewire\OrgChart;
use App\Livewire\ProjectPage;
use App\Livewire\RequirementsForm;
use App\Livewire\Teams;
use App\Livewire\Templates;
use App\Livewire\TimeReport;
use App\Livewire\WorkList;
use Illuminate\Support\Facades\Route;

/*
| Sign-in pages (login, 2FA challenge, logout) come from Fortify — see config/fortify.php.
| One login page for everybody: after sign-in, PmsLoginResponse sends employees to Overview and clients to the portal.
|
| Middleware used below:
|   auth                  must be signed in
|   usable                account still on / not locked; must choose own password first
|   account:employee      employee accounts only    account:client   client accounts only
|   permission:<key>      the role must have that permission (roles + permission_role tables)
*/

// The landing page: guests → /login, signed-in people → /dashboard (which sends them to their own home).
// Every other page below needs a sign-in (auth middleware); only sign-in, forgot / reset password are open.
Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

// ---------- Forgot password (by email) ----------
Route::middleware('guest')->group(function () {
    Route::get('client/login', fn () => view('pages::auth.client-login'))->name('client.login');   // separate door for clients (user 2026-11-25)
    Route::get('forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}/{username}', [PasswordResetController::class, 'edit'])->where('username', '[A-Za-z0-9._-]{1,60}')->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::model('task', \App\Models\Task::class);
Route::model('roll', \App\Models\Rollout::class);
Route::model('department', \App\Models\Department::class);

Route::middleware(['auth', 'usable'])->group(function () {
    // where "home" is depends on the account type
    Route::get('dashboard', fn () => redirect()->route(auth()->user()->homeRoute()))->name('dashboard');

    // first sign-in with a password set by someone else (mock "Choose your password")
    Route::get('change-password', [ChangePasswordController::class, 'create'])->name('password.change');
    Route::post('change-password', [ChangePasswordController::class, 'store'])->name('password.change.store');

    // ---------- Employee area ----------
    Route::middleware('account:employee')->group(function () {
        // live sync: "anything new?" every few seconds from each open page (user 2026-11-25)
        Route::post('sync', SyncController::class)->middleware('throttle:240,1')->name('sync');   // POST body, no query string
        Route::get('overview', OverviewController::class)->middleware('permission:overview')->name('overview');
        Route::get('my-tasks', MyTasks::class)->middleware('permission:mytasks')->name('my-tasks');
        // a task straight from the bell / Overview: /my-tasks/{task uuid}/accept|approve|update (opens that popup)
        Route::get('my-tasks/{task}/{act?}', MyTasks::class)->middleware('permission:mytasks')->whereIn('act', ['view', 'accept', 'approve', 'update'])->name('my-tasks.task');
        // System Admin. Tabs are paths: /global-settings/general (default) · /global-settings/deployments; anything else is 404
        Route::get('global-settings/{tab?}', GlobalSettings::class)->middleware('permission:settings')->whereIn('tab', array_column(GlobalSettings::TABS, 0))->name('global-settings');
        Route::redirect('deployments', '/global-settings/deployments');   // old address (2026-12-01)

        // Work › Projects & Campaigns: the list, one project, one campaign (who sees what: "See all projects and campaigns")
        Route::get('work', WorkList::class)->middleware('permission:work')->name('work');
        // tabs are part of the path; anything else is 404 (user 2026-11-25)
        Route::get('projects/{project}/tasks/{task}/{act?}', ProjectPage::class)->middleware('permission:work')->whereIn('act', ['view', 'accept', 'approve', 'update'])->name('project.task');
        Route::get('projects/{project}/{tab?}', ProjectPage::class)->middleware('permission:work')->whereIn('tab', ['overview', 'milestones', 'tasks', 'activity'])->name('project');
        Route::get('campaigns/{campaign}/grid/{roll}', CampaignPage::class)->middleware('permission:work')->name('campaign.roll');
        Route::get('campaigns/{campaign}/{tab?}', CampaignPage::class)->middleware('permission:work')->whereIn('tab', ['overview', 'grid', 'activity'])->name('campaign');
        Route::get('work-files/{kind}/{file}', WorkFileController::class)->middleware(['permission:work', 'throttle:60,1'])->whereIn('kind', ['req', 'pre'])->name('work-file');

        // Work › Time report (scope: "See the time report" = own / own department / everyone)
        Route::get('time', TimeReport::class)->middleware('permission:time')->name('time-report');

        // Work › Clients: clients, brands + domains, and the client people (PICs) who sign in
        Route::get('clients', Clients::class)->middleware('permission:clients')->name('clients');

        // Company › Templates: project templates, prerequisite templates, campaign features ("Manage templates" may change them)
        Route::get('templates', Templates::class)->middleware('permission:templates')->name('templates');

        // People › Employees (minimal version): System Admin, C-Level, GM = everyone; Head of Dept = own department
        Route::get('employees', Employees::class)->middleware('permission:employees')->name('employees');
        Route::get('employees/department/{department}', Employees::class)->middleware('permission:employees')->name('employees.dept');
        Route::get('employees/designation/{lv}', Employees::class)->middleware('permission:employees')->where('lv', '[A-Za-z0-9_-]{1,12}')->name('employees.lv');
        Route::get('employees/{user}', Employees::class)->middleware('permission:employees')->where('user', '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}|[0-9]+')->name('employees.view');
        Route::get('employees/new', EmployeeEdit::class)->middleware('permission:employees')->name('employees.create');
        Route::get('employees/{user}/edit', EmployeeEdit::class)->middleware('permission:employees')->where('user', '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}|[0-9]+')->name('employees.edit');

        // People › Teams (everyone with the page sees the groups; "Manage groups and team leads" may change them)
        Route::get('teams', Teams::class)->middleware('permission:teams')->name('teams');

        // People › Organization Chart (read only): by department, and reporting lines
        Route::get('org-chart', OrgChart::class)->middleware('permission:orgchart')->name('org-chart');

        // System › Audit log (read only): System Admin, C-Level, GM
        Route::get('audit-log', AuditLogPage::class)->middleware('permission:audit')->name('audit-log');

        // System › Access Roles: page access and action levels per role (by default only System Admin)
        Route::get('access-roles', AccessRoles::class)->middleware('permission:access')->name('access-roles');
        // Organization › Departments and Designations (Meridian mockup, user 2026-11-24)
        Route::get('departments', Departments::class)->middleware('permission:departments')->name('departments');
        Route::get('designations', Designations::class)->middleware('permission:designations')->name('designations');

        // Menu pages that are built in later phases (mock "placeholder" card)
        Route::get('later/{page}', function (string $page) {
            $item = collect(config('pms.nav'))->flatMap(fn ($g) => collect($g[1])->map(fn ($i) => [...$i, $g[0]]))->firstWhere(0, $page);
            abort_unless($item, 404);
            abort_unless(auth()->user()->hasPermission($page), 403, 'You do not have permission to view this page.');

            return view('later', ['page' => $item]);
        })->name('later');
    });

    // ---------- Requirements form of a brand task: staff on the campaign, and the client's own PICs (checked inside) ----------
    Route::get('req/{rollout}', RequirementsForm::class)->name('requirements');

    // ---------- Client area ----------
    Route::middleware(['account:client', 'permission:portal'])->group(function () {
        Route::get('portal', ClientDashboard::class)->name('portal');   // the client's home: Dashboard (Meridian mockup, 2026-11-23)
        Route::get('portal/work', ClientWork::class)->name('client.work');   // Projects & Campaigns: only campaigns with their own brands
        Route::get('portal/campaigns/{campaign}/grid/{roll}', ClientCampaign::class)->name('client.campaign.roll');
        Route::get('portal/campaigns/{campaign}/{tab?}', ClientCampaign::class)->whereIn('tab', ['overview', 'grid'])->name('client.campaign');   // one campaign, read only, own brands
    });

    // ---------- JSON API (same session + CSRF, same RBAC) ----------
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('me', [AccountController::class, 'me'])->name('me');
        Route::get('my-tasks', [AccountController::class, 'myTasks'])->middleware(['account:employee', 'permission:mytasks'])->name('my-tasks');
        Route::get('portal', [AccountController::class, 'portal'])->middleware(['account:client', 'permission:portal'])->name('portal');
    });
});

require __DIR__.'/settings.php';
