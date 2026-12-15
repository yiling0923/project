<?php

namespace Tests\Feature;

use App\Livewire\EmployeeEdit;
use App\Livewire\Employees;
use App\Models\User;
use App\Support\People;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** People › Employees, minimal version (mock js/people.js), 2026-11-22. */
class EmployeesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    public function test_who_can_open_the_page_and_whom_they_see(): void
    {
        foreach (['tang', 'ahfa', 'leon.ong'] as $boss) {
            $this->actingAs($this->user($boss))->get('/employees')->assertOk()->assertSee('Gary')->assertSee('Ivan')->assertSee('All Teams')->assertSee('By Team');
        }
        // Head of Dept (Back End): only their own department, no account controls
        // (the "Today" card already shown, so its list of waiting work — which may name Ivan — is not on the page)
        \Illuminate\Support\Facades\Cache::put('pms.daily.'.$this->user('gan.siong.yi')->id, today()->toDateString());
        $this->actingAs($this->user('gan.siong.yi'))->get('/employees')->assertOk()
            ->assertSee('You see the people in your department')->assertSee('Gary')->assertDontSee('Ivan')
            ->assertDontSee('role="switch"', false)->assertDontSee('Reset password');
        $this->actingAs($this->user('gary'))->get('/employees')->assertForbidden();
        $this->actingAs($this->user('orchid.minhanh'))->get('/employees')->assertStatus(403);
        // the sidebar now opens the real page
        $this->actingAs($this->user('tang'))->get('/overview')->assertSee(route('employees'), false);
    }

    public function test_system_admin_and_partners_are_not_listed_like_the_mock(): void
    {
        $this->actingAs($this->user('tang'));
        $names = Livewire::test(Employees::class)->instance()->people->pluck('username');
        $this->assertNotContains('tang', $names);
        $this->assertNotContains('designer.a', $names);
        $this->assertContains('gary', $names);
    }

    public function test_search_and_filters(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(Employees::class)->set('q', 'gary');
        $this->assertSame(['gary'], $c->instance()->list->pluck('username')->all());
        $frontEnd = $this->user('ivan')->employee->department_id;
        $c->set('q', '')->set('fDept', (string) $frontEnd);
        $this->assertTrue($c->instance()->list->every(fn ($u) => $u->employee->department_id === $frontEnd));
        $c->call('clearFilters')->assertSet('fDept', '');
    }

    /* Phones (2026-11-22): one card cell per row, Sort select instead of the hidden headers */
    public function test_phone_cards_and_sort_select(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(Employees::class)->call('setView', 'list');
        $html = $c->html();
        $this->assertStringContainsString('class="tbl emp mcards"', $html);
        $this->assertSame($c->instance()->rows->count(), substr_count($html, '<td class="mc"'));
        $this->assertStringContainsString('Sort: Name A–Z', $html);

        $c->call('sortPick', 'desig:-1')->assertSet('sort', 'desig')->assertSet('dir', -1);
        $c->call('sortPick', 'email:1')->assertSet('sort', 'desig');   // unknown keys are ignored
    }

    public function test_account_switch_off_and_on_also_unlocks(): void
    {
        config(['session.driver' => 'database']);
        $gary = $this->user('gary');
        DB::table('sessions')->insert(['id' => 'gary-device', 'user_id' => $gary->id, 'ip_address' => '203.0.113.9', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($this->user('tang'));

        $c = Livewire::test(Employees::class)->call('toggleAccount', $gary->id, false)->assertSet('modal', 'off')->assertSeeHtml("Switch off Gary's account?");
        $c->call('switchOff')->assertSet('modal', null)->assertDispatched('toast');
        $this->assertFalse($gary->refresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'gary-device']);   // signed out at once
        $this->assertDatabaseHas('audit_logs', ['action' => 'Account switched off']);

        // locked after 3 wrong passwords: switching the account on unlocks it
        $gary->forceFill(['locked_at' => now(), 'failed_login_count' => 3])->save();
        $c->call('toggleAccount', $gary->id, true)->assertDispatched('toast');
        $gary->refresh();
        $this->assertTrue($gary->is_active);
        $this->assertNull($gary->locked_at);
        $this->assertSame(0, $gary->failed_login_count);
        $this->assertDatabaseHas('security_logs', ['user_id' => $gary->id, 'event' => 'account_switched_on']);
    }

    public function test_nobody_switches_off_their_own_account_and_heads_cannot_switch_at_all(): void
    {
        $leon = $this->user('leon.ong');
        $this->actingAs($leon);
        Livewire::test(Employees::class)->call('toggleAccount', $leon->id, false)->assertSet('modal', null);
        $this->assertTrue($leon->refresh()->is_active);

        $gary = $this->user('gary');
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(Employees::class)->call('toggleAccount', $gary->id, false)->assertSet('modal', null)->call('switchOff');
        $this->assertTrue($gary->refresh()->is_active);
    }

    public function test_reset_password(): void
    {
        $gary = $this->user('gary');
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(Employees::class)->call('openReset', $gary->id)->assertSet('modal', 'reset')->assertSee('Reset password for Gary');
        $c->call('resetPassword')->assertSet('err', 'Type a password or press Generate.');
        $c->set('pw', 'weakpass')->call('resetPassword')->assertSet('pw', '');
        $this->assertNotNull($c->get('err'));
        $c->set('pw', 'Temp_Pass2026')->call('resetPassword')->assertSet('modal', null)->assertSet('pw', '')->assertDispatched('toast');

        $gary->refresh();
        $this->assertTrue(Hash::check('Temp_Pass2026', $gary->password));
        $this->assertTrue($gary->must_change_password);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Password reset']);
        $this->assertDatabaseHas('security_logs', ['user_id' => $gary->id, 'event' => 'password_reset_by_admin']);

        // they must choose their own at the next sign-in
        auth()->logout();
        $this->post(route('login.store'), ['username' => 'gary', 'password' => 'Temp_Pass2026']);
        $this->get('/overview')->assertRedirect('/change-password');
    }

    public function test_no_reset_of_your_own_password_here_and_not_for_heads(): void
    {
        $tang = $this->user('tang');
        $this->actingAs($tang);
        Livewire::test(Employees::class)->call('openReset', $tang->id)->assertSet('modal', null);
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(Employees::class)->call('openReset', $this->user('gary')->id)->assertSet('modal', null);
    }

    public function test_edit_employee_saves_and_audits(): void
    {
        $gary = $this->user('gary');
        $this->actingAs($this->user('tang'));
        // the old page address opens the Employees list (the pop-up is opened by an event)
        $this->get(route('employees.edit', $gary))->assertOk()->assertSee('Add Employee');

        Livewire::test(EmployeeEdit::class, ['user' => $gary])->assertSee('Edit Gary')->assertSee('Work Email')->assertSee('Employee No')
            ->assertSee('Display Name (Nickname)')->assertSee('Blank to keep current password')->assertDontSee('Employment Type')
            ->set('f.email', 'Gary.New@LN.test')->set('f.title', 'Backend Developer')
            ->call('save')->assertHasNoErrors()->assertDispatched('employees-changed')->assertSet('open', false);

        $gary->refresh();
        $this->assertSame('gary.new@ln.test', $gary->email);
        $this->assertSame('Backend Developer', $gary->employee->position);
        $log = DB::table('audit_logs')->where('action', 'Employee updated')->latest('id')->first();
        $this->assertStringContainsString('Work email: gary@ln.test → gary.new@ln.test', $log->detail);
        $this->assertDatabaseHas('security_logs', ['user_id' => $gary->id, 'event' => 'email_changed']);
    }

    /** Names can be changed when editing (user 2026-11-23, ui-standards #24). */
    public function test_edit_employee_can_change_the_name(): void
    {
        $gary = $this->user('gary');
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(EmployeeEdit::class, ['user' => $gary]);
        $c->set('f.name', '  ')->call('save')->assertHasErrors('f.name');
        $c->set('f.name', $this->user('ivan')->name)->call('save')->assertHasErrors('f.name');   // someone else has it (any case)
        $c->set('f.name', 'Gary  Tan')->call('save')->assertHasNoErrors()->assertDispatched('employees-changed');

        $this->assertSame('Gary Tan', $gary->refresh()->name);   // spaces tidied
        $this->assertSame('gary', $gary->username);               // username stays
        $log = DB::table('audit_logs')->where('action', 'Employee updated')->latest('id')->first();
        $this->assertSame('Gary Tan · '.$gary->employee->staff_no, $log->item);
        $this->assertStringContainsString('Name: Gary → Gary Tan', $log->detail);

        // keeping your own name is not "someone else has this name"
        Livewire::test(EmployeeEdit::class, ['user' => $gary])->set('f.title', 'Senior Backend')->call('save')->assertHasNoErrors();
        // the Audit log button still finds him by employee no. after the rename
        $this->assertNotNull((new \App\Livewire\AuditLogPage)->openLink(['type' => 'Employee', 'item' => 'Gary · '.$gary->employee->staff_no]));
    }

    public function test_edit_employee_checks_the_fields(): void
    {
        $gary = $this->user('gary');
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(EmployeeEdit::class, ['user' => $gary]);
        $c->set('f.email', 'not-an-email')->call('save')->assertHasErrors('f.email');
        $c->set('f.email', $this->user('ivan')->email)->call('save')->assertHasErrors(['f.email']);
        // Employee no. is fixed (2026-11-24): whatever is sent, the number stays
        $c->set('f.email', 'gary@ln.test')->set('f.no', $this->user('ivan')->employee->staff_no)->set('f.username', 'Not Valid')->call('save')->assertHasErrors('f.username');
        $this->assertNotSame($this->user('ivan')->employee->staff_no, $gary->employee->fresh()->staff_no);
        $c->set('f.username', 'ivan')->call('save')->assertHasErrors('f.username');
        $c->set('f.username', 'gary')->set('f.title', '')->call('save')->assertHasErrors('f.title');
        $c->set('f.title', $gary->employee->position)->call('save')->assertHasNoErrors()->assertDispatched('toast', message: 'No changes', icon: 'info');
        $this->assertSame('gary@ln.test', $gary->refresh()->email);
    }

    public function test_head_of_dept_edits_only_own_department_and_not_top_designations(): void
    {
        $gan = $this->user('gan.siong.yi');
        $gary = $this->user('gary');
        $this->actingAs($gan);
        $this->get(route('employees.edit', $gary))->assertOk();
        $this->get(route('employees.edit', $this->user('ivan')))->assertForbidden();   // Front End
        $this->get(route('employees.edit', $gan))->assertForbidden();                  // not themselves

        $other = (string) $this->user('ivan')->employee->department_id;
        Livewire::test(EmployeeEdit::class, ['user' => $gary])->set('f.lv', 'HEAD')->call('save')->assertHasErrors('f.lv');
        Livewire::test(EmployeeEdit::class, ['user' => $gary])->set('f.dept', $other)->call('save')->assertHasErrors('f.dept');
        Livewire::test(EmployeeEdit::class, ['user' => $gary])->set('f.username', 'gary.changed')->call('save')->assertHasNoErrors();
        $this->assertSame('gary', $gary->refresh()->username);   // only System Admin, C-Level, GM change usernames
    }

    public function test_system_admin_and_partners_cannot_be_edited_here(): void
    {
        $this->actingAs($this->user('tang'));
        $this->get(route('employees.edit', $this->user('tang')))->assertForbidden();
        $this->get(route('employees.edit', $this->user('designer.a')))->assertForbidden();
    }

    /* ===================== full version (2026-11-22): status, team lead, quick view, bulk bar, CSV, add, import ===================== */

    public function test_status_chip_team_lead_crown_and_quick_view(): void
    {
        $this->actingAs($this->user('tang'));
        $rex = User::where('name', 'Rex')->firstOrFail();
        $c = Livewire::test(Employees::class)->set('q', 'rex');
        $c->assertSeeHtml('data-tip="Team lead"')->assertSeeHtml('<span class="chip sm c-green">Permanent</span>');

        $c->call('view', $rex->id)->assertSet('modal', 'view')
            ->assertSee('Gan Siong Yi')                                   // reports to
            ->assertSee('Reports To Them (')->assertSee('Gary')            // people under Rex
            ->assertSee($rex->employee->joined_on->format('d/m/y').' · ')
            ->assertSee('years');

        // status filter
        $c->set('q', '')->set('fStatus', 'Permanent');
        $this->assertTrue($c->instance()->list->every(fn ($u) => $u->employee->status === 'Permanent'));
        $c->call('sortBy', 'status')->assertSet('sort', 'status');
    }

    public function test_bulk_account_off_and_on_skips_your_own_account(): void
    {
        $tang = $this->user('ahfa');   // C-Level: accounts permission
        $gary = $this->user('gary');
        $ivan = $this->user('ivan');
        $this->actingAs($tang);
        $c = Livewire::test(Employees::class)->set('sel', [(string) $gary->id, (string) $ivan->id, (string) $tang->id])
            ->assertSee('3 selected')
            ->call('bulkAccount', false)->assertSet('modal', 'bulk-off')->assertSee('Switch off 2 accounts?')
            ->call('bulkOff')->assertSet('sel', []);
        $this->assertFalse($gary->refresh()->is_active);
        $this->assertFalse($ivan->refresh()->is_active);
        $this->assertTrue($tang->refresh()->is_active);
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'Account switched off')->count());

        $c->set('sel', [(string) $gary->id, (string) $ivan->id])->call('bulkAccount', true)->assertSet('modal', null);
        $this->assertTrue($gary->refresh()->is_active);
        $this->assertTrue($ivan->refresh()->is_active);

        // a Head of Dept has no account rights: nothing happens
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(Employees::class)->set('sel', [(string) $gary->id])->call('bulkAccount', false)->assertSet('modal', null)->call('bulkOff');
        $this->assertTrue($gary->refresh()->is_active);
    }

    public function test_export_csv_is_audited(): void
    {
        $this->actingAs($this->user('tang'));
        Livewire::test(Employees::class)->call('exportCsv', false)->assertFileDownloaded('employees-'.today()->format('Y-m-d').'.csv');
        Livewire::test(Employees::class)->set('sel', [(string) $this->user('gary')->id])->call('exportCsv', true)->assertFileDownloaded();
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'Export employees')->count());
        $this->assertSame('1 people', DB::table('audit_logs')->where('action', 'Export employees')->latest('id')->value('detail'));
    }

    public function test_add_employee_gives_an_account_with_a_temporary_password(): void
    {
        $this->actingAs($this->user('tang'));
        $this->get(route('employees.create'))->assertOk();
        Livewire::test(EmployeeEdit::class)->assertSee('Add Employee')->assertSee('Blank to let the system make one');   // password note (2026-11-24)
        $back = (string) $this->user('gary')->employee->department_id;
        // 2026-11-24: username is required (no longer made from the name); every word of the name gets a capital
        Livewire::test(EmployeeEdit::class)->set('f.name', 'sarah lim')->set('f.email', 'sarah@ln.test')->set('f.title', 'QA Engineer')
            ->set('f.lv', 'J1')->set('f.dept', $back)->call('save')->assertHasErrors(['f.username' => 'Enter a username.']);
        $c = Livewire::test(EmployeeEdit::class)
            ->set('f.name', 'sarah  lim')->set('f.username', 'sarah.lim')->set('f.email', 'Sarah@LN.test')->set('f.title', 'QA Engineer')
            // Reports to rule (2026-11-24): a team lead or senior of the department, so Rex (team lead of Back End)
            ->set('f.lv', 'J1')->set('f.dept', $back)->set('f.reports', (string) User::where('name', 'Rex')->value('id'))
            ->call('save')->assertHasNoErrors();
        $sarah = User::where('name', 'Sarah Lim')->firstOrFail();   // "sarah  lim" got capitals
        $this->assertMatchesRegularExpression(People::numberRegex(), $sarah->employee->staff_no);   // the system's number, not typed
        $this->assertSame('sarah.lim', $sarah->username);
        $this->assertSame('sarah@ln.test', $sarah->email);
        $this->assertTrue($sarah->must_change_password);
        $this->assertSame('staff', $sarah->role->key);
        $this->assertSame(User::where('name', 'Rex')->value('id'), $sarah->employee->reports_to_id);
        // the password popup (2026-11-24): how to get a new one, and a question before closing without copying
        $c->assertSee('Lost it?')->assertSee("You haven't copied the password yet", false)->assertSee('Close anyway');
        $temp = $c->get('temp');
        $this->assertSame(['Sarah Lim', 'sarah.lim'], array_slice($temp, 0, 2));
        $this->assertTrue(Hash::check($temp[2], $sarah->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'Employee added']);
        $c->call('done')->assertDispatched('employees-changed')->assertSet('temp', null);

        // the same name again is refused
        Livewire::test(EmployeeEdit::class)->set('f.name', 'sarah lim')->set('f.email', 'x@ln.test')->set('f.title', 'QA')->call('save')->assertHasErrors('f.name');
        // a Head of Dept cannot add a Head of Dept
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(EmployeeEdit::class)->set('f.name', 'New Head')->set('f.email', 'nh@ln.test')->set('f.title', 'Head')->set('f.lv', 'HEAD')->call('save')->assertHasErrors('f.lv');
    }

    public function test_page_head_buttons_follow_access_roles(): void
    {
        $this->actingAs($this->user('tang'))->get('/employees')->assertSee('Import CSV')->assertSee('Add Employee');
        $this->actingAs($this->user('gan.siong.yi'))->get('/employees')->assertDontSee('Import CSV')->assertSee('Add Employee');
    }

    /* People mockup (owner 2026-12-15): By Team and List, one-row filter bar, team boxes */
    public function test_by_team_is_the_default_view_and_the_choice_is_kept(): void
    {
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(Employees::class)->assertSet('mode', 'team')->assertSee('New Team')->assertSee('Add People');
        $c->call('setView', 'list')->assertSet('mode', 'list')->assertDontSee('New Team');
        Livewire::test(Employees::class)->assertSet('mode', 'list');   // remembered in the session
        Livewire::test(Employees::class)->call('setView', 'team')->assertSet('mode', 'team');
    }

    public function test_by_team_groups_people_into_their_team_with_the_lead_first(): void
    {
        $this->actingAs($this->user('tang'));
        $g = Livewire::test(Employees::class)->get('groups');
        $everyone = collect($g['top'])->merge(collect($g['depts'])->flatMap(fn ($d) => collect($d[3])->merge($d[2]->flatMap(fn ($p) => $p[1]))));
        $this->assertSame($everyone->count(), $everyone->pluck('id')->unique()->count());   // nobody twice
        $team = collect($g['depts'])->flatMap(fn ($d) => $d[2])->first(fn ($p) => $p[1]->contains(fn ($u) => $u->teamMember->is_lead) && $p[1]->count() > 1);
        $this->assertNotNull($team);
        $this->assertTrue($team[1]->first()->teamMember->is_lead);   // the team lead sits on top of the team
        // CEO and GM work across departments: they are in the top table, not in a team
        $this->assertTrue(collect($g['top'])->contains(fn ($u) => $u->employee->level === 'CEO'));
    }

    public function test_team_filter_and_filters_hide_empty_teams(): void
    {
        $this->actingAs($this->user('tang'));
        $team = \App\Models\Team::whereHas('members')->firstOrFail();
        $c = Livewire::test(Employees::class)->set('fTeam', (string) $team->id);
        $names = $c->get('list')->pluck('name')->sort()->values()->all();
        $this->assertSame($team->members->map(fn ($m) => $m->user->name)->sort()->values()->all(), $names);
        $shown = collect($c->get('groups')['depts'])->flatMap(fn ($d) => $d[2])->map(fn ($p) => $p[0]->id)->all();
        $this->assertSame([$team->id], $shown);   // while filtering, the other teams are not shown
        $c->call('clearFilters')->assertSet('fTeam', '');
        $none = Livewire::test(Employees::class)->set('fTeam', 'none')->get('list');
        $this->assertTrue($none->every(fn ($u) => ! $u->teamMember));
    }

    public function test_teams_and_departments_can_be_closed_and_opened(): void
    {
        $this->actingAs($this->user('tang'));
        $t = \App\Models\Team::firstOrFail();
        Livewire::test(Employees::class)->call('toggleTeam', $t->id)->assertSet('closed', [$t->id])->call('toggleTeam', $t->id)->assertSet('closed', [])
            ->call('toggleDept', $t->department_id)->assertSet('closedDepts', [$t->department_id]);
        Livewire::test(Employees::class)->assertSet('closedDepts', [$t->department_id]);   // departments are remembered
    }

    public function test_the_team_editor_opens_from_the_page_and_changes_the_team(): void
    {
        $this->actingAs($this->user('tang'));
        $dept = \App\Models\Department::where('name', 'General')->firstOrFail();
        $c = Livewire::test(\App\Livewire\Teams::class)->dispatch('team-new', dept: $dept->id)->assertSet('modal', 'edit')->assertSet('dept', (string) $dept->id)
            ->set('name', 'Mock Team')->call('save')->assertSet('modal', null)->assertDispatched('employees-changed');
        $team = \App\Models\Team::where('name', 'Mock Team')->firstOrFail();
        $this->assertSame($dept->id, $team->department_id);
        $c->dispatch('team-delete', tid: $team->id)->assertSet('modal', 'del')->call('deleteTeam')->assertSet('modal', null);
        $this->assertNull(\App\Models\Team::find($team->id));
    }

    public function test_only_team_managers_see_new_team(): void
    {
        $this->actingAs($this->user('gan.siong.yi'));   // Head of Dept: own department only
        $c = Livewire::test(Employees::class);
        $own = $this->user('gan.siong.yi')->employee->department_id;
        $this->assertTrue($c->instance()->canTeam($own));
        $this->assertFalse($c->instance()->canTeam($own + 1000));
    }

    /** Edit Employee pop-up (People mockup, 2026-12-15): events open it, nickname is saved, a password can be reset on Save. */
    public function test_edit_popup_opens_by_event_and_saves_nickname_and_password(): void
    {
        $gary = $this->user('gary');
        $this->actingAs($this->user('tang'));
        $c = Livewire::test(EmployeeEdit::class, ['embedded' => true])->assertSet('open', false)->assertDontSee('Employee No');
        $c->dispatch('employee-edit', id: $gary->id)->assertSet('open', true)->assertSee('Employee No')->assertSet('f.nick', '');
        $c->set('f.nick', '  Gazza ')->set('pw', 'short')->call('save')->assertHasErrors('f.pw');
        $c->set('pw', 'Str0ng!Passw0rd#2026')->call('save')->assertHasNoErrors()->assertSet('open', false)->assertDispatched('employees-changed');

        $gary->refresh();
        $this->assertSame('Gazza', $gary->employee->display_name);
        $this->assertTrue(Hash::check('Str0ng!Passw0rd#2026', $gary->password));
        $this->assertTrue($gary->must_change_password);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Password reset']);
        $this->assertStringContainsString('Display name: — → Gazza', DB::table('audit_logs')->where('action', 'Employee updated')->latest('id')->value('detail'));

        Livewire::test(EmployeeEdit::class, ['embedded' => true])->dispatch('employee-new')->assertSet('open', true)->assertSee('Add Employee')->assertDontSee('Reset Password');
    }

    public function test_edit_button_in_the_list_asks_the_popup_to_open(): void
    {
        $gary = $this->user('gary');
        $this->actingAs($this->user('tang'));
        Livewire::test(Employees::class)->call('edit', $gary->id)->assertDispatched('employee-edit', id: $gary->id);
        $this->actingAs($this->user('gan.siong.yi'));
        Livewire::test(Employees::class)->call('edit', $this->user('ivan')->id)->assertNotDispatched('employee-edit');   // other department
    }

    /** Add Employee with a typed password (owner 2026-12-15): used as is, no temporary-password pop-up. */
    public function test_add_employee_with_a_typed_password(): void
    {
        $this->actingAs($this->user('tang'));
        $back = (string) $this->user('gary')->employee->department_id;
        $c = Livewire::test(EmployeeEdit::class)->set('f.name', 'Mia Tan')->set('f.username', 'mia.tan')->set('f.email', 'mia@ln.test')->set('f.title', 'Designer')
            ->set('f.lv', 'J1')->set('f.dept', $back)->set('pw', 'short')->call('save')->assertHasErrors('f.pw');
        $c->set('pw', 'Str0ng!Passw0rd#2026')->call('save')->assertHasNoErrors()->assertSet('temp', null)->assertDispatched('employees-changed');
        $mia = User::where('username', 'mia.tan')->firstOrFail();
        $this->assertTrue(Hash::check('Str0ng!Passw0rd#2026', $mia->password));
        $this->assertTrue($mia->must_change_password);
    }
}
