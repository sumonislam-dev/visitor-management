<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorGuest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();

        $department = Department::forceCreate(['name' => 'Admin', 'short_name' => 'ADM', 'slug' => 'admin']);
        $this->employee = Employee::forceCreate([
            'department_id' => $department->id, 'emply_id' => '001', 'name' => 'Host Employee', 'designation' => 'Manager',
            'phone' => '01700000000', 'email' => 'host@example.com', 'status' => 1,
        ]);
    }

    private function visitor(array $attributes = []): Visitor
    {
        return Visitor::forceCreate($attributes + [
            'employee_id' => $this->employee->id, 'department_id' => $this->employee->department_id,
            'name' => 'Jane Visitor', 'visitor_type' => 'factory', 'organization' => 'Acme',
            'visitor_card_id' => 'C-1', 'in_time' => now(),
        ]);
    }

    public function test_employee_changes_are_logged_with_a_diff(): void
    {
        $this->actingAs($this->admin)->postJson("/employees/status/{$this->employee->id}")->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'employee.disabled', 'user_id' => $this->admin->id,
            'subject_type' => Employee::class, 'subject_id' => $this->employee->id,
        ]);

        $this->actingAs($this->admin)->put("/employees/{$this->employee->id}", [
            'department' => $this->employee->department_id, 'name' => 'Renamed', 'designation' => 'Director',
            'phone' => '01700000000', 'email' => 'host@example.com',
        ]);

        $log = ActivityLog::where('action', 'employee.updated')->firstOrFail();
        $this->assertSame(['old' => 'Host Employee', 'new' => 'Renamed'], $log->properties['changes']['name']);
        $this->assertSame(['old' => 'Manager', 'new' => 'Director'], $log->properties['changes']['designation']);
        $this->assertArrayNotHasKey('phone', $log->properties['changes']);
    }

    public function test_saving_without_changes_is_not_logged(): void
    {
        $this->actingAs($this->admin)->put("/employees/{$this->employee->id}", [
            'department' => $this->employee->department_id, 'name' => 'Host Employee', 'designation' => 'Manager',
            'phone' => '01700000000', 'email' => 'host@example.com',
        ]);

        $this->assertDatabaseMissing('activity_logs', ['action' => 'employee.updated']);
    }

    public function test_department_create_update_delete_are_logged(): void
    {
        $this->actingAs($this->admin)->post('/departments', ['name' => 'Quality', 'short_name' => 'QA']);
        $department = Department::where('name', 'Quality')->firstOrFail();

        $this->actingAs($this->admin)->put("/departments/{$department->id}", ['name' => 'Quality Control', 'short_name' => 'QA']);
        $this->actingAs($this->admin)->delete("/departments/{$department->id}");

        $this->assertSame(
            ['department.created', 'department.updated', 'department.deleted'],
            ActivityLog::where('subject_type', Department::class)->orderBy('id')->pluck('action')->all(),
        );
        $this->assertSame('Quality Control', ActivityLog::where('action', 'department.deleted')->first()->properties['name']);
    }

    public function test_checkouts_are_logged_with_who_did_them(): void
    {
        $author  = User::factory()->create();
        $visitor = $this->visitor();
        VisitorGuest::forceCreate(['visitor_id' => $visitor->id, 'name' => 'G1', 'organization' => 'Acme', 'phone' => '1', 'address' => 'X', 'visitor_card_id' => 'G-1']);
        $guest = VisitorGuest::forceCreate(['visitor_id' => $visitor->id, 'name' => 'G2', 'organization' => 'Acme', 'phone' => '2', 'address' => 'X', 'visitor_card_id' => 'G-2']);

        $this->actingAs($author)->postJson("/visitors/guest-checkout/{$guest->id}")->assertOk();
        $this->actingAs($author)->postJson("/visitors/checkout/{$visitor->id}")->assertOk();

        $this->assertDatabaseHas('activity_logs', ['action' => 'guest.checked_out', 'user_id' => $author->id, 'subject_id' => $guest->id]);
        $log = ActivityLog::where('action', 'visitor.checked_out')->firstOrFail();
        $this->assertSame($author->id, $log->user_id);
        $this->assertSame(1, $log->properties['guests_checked_out']);
        $this->assertStringContainsString('Jane Visitor', $log->description);
    }

    public function test_admin_added_visitors_are_logged_but_kiosk_registrations_are_not(): void
    {
        $payload = [
            'employee' => $this->employee->id, 'name' => 'Kiosk Person', 'visitor_type' => 'factory',
            'organization' => 'Acme', 'phone' => '01811111111', 'address' => 'Dhaka',
            'visitor_card_id' => 'K-1', 'reason' => 'Meeting',
        ];

        $this->postJson('/visitor', $payload)->assertOk();
        $this->assertSame(0, ActivityLog::count());

        $this->actingAs($this->admin)->post('/visitors', ['name' => 'Desk Person', 'visitor_card_id' => 'K-2'] + $payload)
            ->assertRedirect(route('visitors.index'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'visitor.created', 'user_id' => $this->admin->id]);
    }

    public function test_password_change_is_logged_without_the_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $this->actingAs($user)->put('/password', [
            'current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ]);

        $log = ActivityLog::where('action', 'password.changed')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertNull($log->properties);
    }

    public function test_activity_page_lists_and_filters_entries(): void
    {
        $this->actingAs($this->admin);
        ActivityLog::record('employee.disabled', 'Disabled employee Host Employee', $this->employee);
        ActivityLog::record('department.created', 'Created department Quality');
        ActivityLog::record('user.updated', 'Updated user <script>x</script>', null, ['changes' => ['name' => ['old' => 'A', 'new' => 'B']]]);

        $this->get('/activity-log')->assertOk()
            ->assertSee('Disabled employee Host Employee')
            ->assertSee('Created department Quality')
            ->assertSee('Employee disabled')
            ->assertDontSee('<script>x</script>', false);

        $this->get('/activity-log?action=department.created')->assertOk()
            ->assertSee('Created department Quality')
            ->assertDontSee('Disabled employee Host Employee');

        $this->get('/activity-log?search=Host')->assertOk()
            ->assertSee('Disabled employee Host Employee')
            ->assertDontSee('Created department Quality');

        $this->get('/activity-log?date_from=bad')->assertSessionHasErrors('date_from');
    }
}
