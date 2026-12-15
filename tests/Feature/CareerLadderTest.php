<?php

namespace Tests\Feature;

use App\Livewire\Designations;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Career Ladder card on Departments (People mockup, owner 2026-12-15, ui-standards #41). */
class CareerLadderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PmsDemoSeeder::class);
    }

    private function admin(): User
    {
        return User::where('username', 'tang')->firstOrFail();
    }

    public function test_the_card_sits_on_the_departments_page_with_a_colour_per_bar(): void
    {
        $this->actingAs($this->admin())->get('/departments')->assertOk()
            ->assertSee('Career Ladder')->assertSee('Click a bar to open it. Drag to reorder.')
            ->assertSee('background:'.Designation::ladder()->first()->barColor(), false);
    }

    public function test_every_designation_has_a_colour_after_the_migration(): void
    {
        $this->assertSame(0, Designation::whereNull('color')->count());
    }

    public function test_rename_and_recolour_a_designation_and_it_is_audited(): void
    {
        $this->actingAs($this->admin());
        $d = Designation::ladder()->last();
        Livewire::test(Designations::class)->call('openEdit', $d->code)->assertSet('modal', 'edit')
            ->set('name', 'new intern')->set('color', '#112233')->call('save')->assertSet('modal', null);
        $d = $d->fresh();
        $this->assertSame(['New Intern', '#112233'], [$d->name, $d->color]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Designation updated', 'item' => 'New Intern']);
    }

    public function test_add_goes_to_the_bottom_and_a_taken_name_is_refused(): void
    {
        $this->actingAs($this->admin());
        $taken = Designation::ladder()->first()->name;
        Livewire::test(Designations::class)->call('openAdd')->set('name', $taken)->call('save')->assertSet('err', 'Another designation already has this name.')
            ->set('name', 'staff partner')->set('color', '#445566')->call('save')->assertSet('modal', null);
        $new = Designation::where('name', 'Staff Partner')->firstOrFail();
        $this->assertSame((int) Designation::max('rank'), $new->rank);
        $this->assertSame('#445566', $new->color);
    }

    public function test_delete_only_when_nobody_holds_it(): void
    {
        $this->actingAs($this->admin());
        $held = Designation::ladder()->first(fn ($d) => Employee::where('level', $d->code)->exists());
        Livewire::test(Designations::class)->call('openDelete', $held->code)->call('delete')->assertSet('modal', 'delete');
        $this->assertNotNull(Designation::where('code', $held->code)->first());

        $c = Livewire::test(Designations::class)->call('openAdd')->set('name', 'Temp Role')->call('save');
        $code = Designation::where('name', 'Temp Role')->value('code');
        Livewire::test(Designations::class)->call('openDelete', $code)->call('delete')->assertSet('modal', null);
        $this->assertNull(Designation::where('code', $code)->first());
    }

    public function test_dragging_a_bar_saves_the_order(): void
    {
        $this->actingAs($this->admin());
        $last = Designation::ladder()->last();
        Livewire::test(Designations::class)->call('sortTo', $last->code, 0);
        $this->assertSame($last->code, Designation::ladder()->first()->code);
    }

    public function test_people_who_cannot_edit_do_not_change_it(): void
    {
        $gm = User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail();
        $this->actingAs($gm);
        $d = Designation::ladder()->first();
        Livewire::test(Designations::class)->call('openEdit', $d->code)->assertSet('modal', null)->call('sortTo', Designation::ladder()->last()->code, 0);
        $this->assertSame($d->code, Designation::ladder()->first()->code);
    }
}
