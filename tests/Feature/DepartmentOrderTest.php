<?php

namespace Tests\Feature;

use App\Livewire\Departments;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use App\Support\DataPackage;
use App\Support\Org;
use Database\Seeders\PmsDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Livewire\Livewire;
use Tests\TestCase;

/** Organization › Departments: drag and drop ordering, used everywhere departments are listed (user 2026-12-01). */
class DepartmentOrderTest extends TestCase
{
    use RefreshDatabase;

    private const START = ['General', 'Back End', 'WordPress', 'Front End', 'Mobile', 'Product Team', 'Admin', 'Customer Service', 'System'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PmsDemoSeeder::class);
        $this->actingAs(User::where('username', 'tang')->firstOrFail());
    }

    private function order(): array
    {
        Once::flush();

        return Org::departments()->values()->all();
    }

    public function test_drag_to_reorder_and_it_is_used_everywhere(): void
    {
        $this->assertSame(self::START, $this->order());   // same as the old fixed order
        $this->get('/departments')->assertSee('wire:sort="sortTo"', false)->assertSee('wire:sort:handle', false);

        $sys = Department::where('name', 'System')->value('id');
        Livewire::test(Departments::class)->call('sortTo', $sys, 0);
        $this->assertSame(['System', 'General', 'Back End', 'WordPress', 'Front End', 'Mobile', 'Product Team', 'Admin', 'Customer Service'], $this->order());
        $this->assertSame(['Department moved', 'System', 'To the top, above General'], [AuditLog::latest('id')->value('action'), AuditLog::latest('id')->value('item'), AuditLog::latest('id')->value('detail')]);

        // keyboard: one down again
        Livewire::test(Departments::class)->call('move', $sys, 1);
        $this->assertSame('General', $this->order()[0]);
        $this->assertSame('Between General and Back End', AuditLog::latest('id')->value('detail'));

        // the Employees filter and the Org chart follow the new order
        $html = $this->get('/employees')->getContent();
        $this->assertLessThan(strpos($html, '>Back End<'), strpos($html, '>System<'));

        // a new department goes to the end
        Livewire::test(Departments::class)->call('openNew')->set('f.name', 'QA')->set('f.kind', 'Delivery')->set('f.color', '#123456')->call('save');
        $this->assertSame('QA', last($this->order()));
    }

    public function test_only_editors_can_reorder(): void
    {
        $this->actingAs(User::whereHas('employee', fn ($e) => $e->where('level', 'GM'))->firstOrFail());
        $this->get('/departments')->assertOk()->assertDontSee('wire:sort="sortTo"', false);
        Livewire::test(Departments::class)->call('sortTo', Department::where('name', 'System')->value('id'), 0);
        $this->assertSame(self::START, $this->order());
    }

    public function test_the_order_travels_with_the_data_export(): void
    {
        Livewire::test(Departments::class)->call('sortTo', Department::where('name', 'Admin')->value('id'), 0);
        $pkg = json_decode(json_encode(app(DataPackage::class)->export()), true);
        DB::table('departments')->update(['position' => 0]);   // lose the order
        $this->assertSame([], app(DataPackage::class)->import($pkg)['errors']);
        $this->assertSame('Admin', $this->order()[0]);

        // an old file without positions (A–Z) does not reorder anything
        foreach ($pkg['sections']['departments'] as &$d) {
            unset($d['position']);
        }
        unset($d);
        usort($pkg['sections']['departments'], fn ($a, $b) => strcmp($a['name'], $b['name']));
        $this->assertSame([], app(DataPackage::class)->import($pkg)['errors']);
        $this->assertSame('Admin', $this->order()[0]);
    }
}
