<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\Visitor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VisitorDateRangeTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-29 14:00:00'));

        $department = Department::forceCreate(['name' => 'Admin', 'short_name' => 'ADM', 'slug' => 'admin']);
        $this->employee = Employee::forceCreate([
            'department_id' => $department->id, 'emply_id' => '001', 'name' => 'Host', 'designation' => 'Manager',
            'phone' => '01700000000', 'email' => 'host@example.com', 'status' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function visitAt(string $inTime, string $name, bool $checkedOut = false): Visitor
    {
        return Visitor::forceCreate([
            'employee_id' => $this->employee->id, 'department_id' => $this->employee->department_id,
            'name' => $name, 'visitor_type' => 'factory', 'organization' => 'Acme',
            'in_time' => $inTime, 'checkout' => $checkedOut,
        ]);
    }

    public function test_date_range_includes_whole_first_and_last_day(): void
    {
        $this->visitAt('2026-11-26 23:59:59', 'before');
        $this->visitAt('2026-11-27 00:00:00', 'first-start');
        $this->visitAt('2026-11-28 23:59:59', 'last-end');
        $this->visitAt('2026-11-29 00:00:00', 'after');

        $names = Visitor::checkedInBetween('2026-11-27', '2026-11-28')->orderBy('in_time')->pluck('name')->all();
        $this->assertSame(['first-start', 'last-end'], $names);

        $this->assertSame(3, Visitor::checkedInBetween('2026-11-27')->count());
        $this->assertSame(3, Visitor::checkedInBetween(null, '2026-11-28')->count());
    }

    public function test_dashboard_counts_use_calendar_days(): void
    {
        $this->visitAt('2026-10-29 23:59:59', 'outside 30 days', true);
        $this->visitAt('2026-10-30 00:00:00', 'day -30', true);
        $this->visitAt('2026-11-22 08:00:00', 'day -7', true);
        $this->visitAt('2026-11-28 00:00:00', 'yesterday start', true);
        $this->visitAt('2026-11-28 23:59:59', 'yesterday end', true);
        $this->visitAt('2026-11-29 00:00:00', 'today start');
        $this->visitAt('2026-11-29 13:00:00', 'today');

        $response = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();

        $response->assertViewHas('total', 7);
        $response->assertViewHas('uncheckout', 2);
        $response->assertViewHas('visitors30', 6);
        $response->assertViewHas('visitors7', 5);
        $response->assertViewHas('yesterday', 2);
        $response->assertViewHas('todayCount', 2);
    }

    public function test_visitor_list_date_filter(): void
    {
        $this->visitAt('2026-11-27 09:00:00', 'Before');
        $this->visitAt('2026-11-28 23:30:00', 'Late on the day');
        $this->visitAt('2026-11-29 09:00:00', 'After');

        $response = $this->actingAs(User::factory()->create())
            ->getJson('/visitors/data?draw=1&date_from=2026-11-28&date_to=2026-11-28')
            ->assertOk()
            ->assertJson(['recordsTotal' => 3, 'recordsFiltered' => 1]);

        $this->assertSame('Late on the day', $response->json('data.0.3'));

        $this->actingAs(User::factory()->create())
            ->getJson('/visitors/data?draw=1&date_from=not-a-date')
            ->assertStatus(422);
    }

    public function test_query_indexes_exist(): void
    {
        foreach ([
            'visitors_in_time_index', 'visitors_checkout_in_time_index',
            'visitors_card_checkout_index', 'visitors_phone_created_at_index',
        ] as $index) {
            $this->assertTrue(Schema::hasIndex('visitors', $index), $index);
        }
        $this->assertTrue(Schema::hasIndex('visitor_guests', 'visitor_guests_card_checkout_index'));
    }
}
