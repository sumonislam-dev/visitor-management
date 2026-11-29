<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorGuest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->employee = $this->makeEmployee();
    }

    private function makeEmployee(int $status = 1): Employee
    {
        $department = Department::forceCreate(['name' => 'Admin', 'short_name' => 'ADM', 'slug' => 'admin']);

        return Employee::forceCreate([
            'department_id' => $department->id,
            'emply_id'      => (string) random_int(100, 999),
            'name'          => 'Host Employee',
            'designation'   => 'Manager',
            'phone'         => '01700000000',
            'email'         => 'host@example.com',
            'status'        => $status,
        ]);
    }

    private function kioskPayload(array $overrides = []): array
    {
        return array_merge([
            'employee'        => $this->employee->id,
            'name'            => 'Jane Visitor',
            'visitor_type'    => 'factory',
            'organization'    => 'Acme Ltd',
            'phone'           => '01811111111',
            'address'         => 'Dhaka',
            'visitor_card_id' => 'C-100',
            'reason'          => 'Meeting',
        ], $overrides);
    }

    private function register(array $overrides = [])
    {
        return $this->postJson('/visitor', $this->kioskPayload($overrides));
    }

    public function test_kiosk_registers_a_visitor(): void
    {
        $this->register()->assertOk()->assertJson(['status' => 201]);

        $visitor = Visitor::firstOrFail();
        $this->assertSame('C-100', $visitor->visitor_card_id);
        $this->assertFalse((bool) $visitor->checkout);
        $this->assertSame($this->employee->department_id, $visitor->department_id);
    }

    public function test_public_form_cannot_mark_a_visitor_as_checked_out(): void
    {
        $this->register(['checkout' => 1, 'out_time' => now()->toDateTimeString(), 'remarks' => 'x'])->assertOk();

        $visitor = Visitor::firstOrFail();
        $this->assertFalse((bool) $visitor->checkout);
        $this->assertNull($visitor->out_time);
        $this->assertNull($visitor->remarks);
    }

    public function test_inactive_employee_cannot_be_selected(): void
    {
        $this->employee->forceFill(['status' => 0])->save();

        $this->register()->assertStatus(422)->assertJsonValidationErrors('employee');
    }

    public function test_redesigned_kiosk_lists_only_active_employees(): void
    {
        Employee::forceCreate([
            'department_id' => $this->employee->department_id,
            'emply_id'      => '999',
            'name'          => 'Former Employee',
            'designation'   => 'Officer',
            'phone'         => '01700000001',
            'email'         => 'former@example.com',
            'status'        => 0,
        ]);

        $this->get('/register/new')
            ->assertOk()
            ->assertSee('Host Employee')
            ->assertSee('Manager · ADM')
            ->assertDontSee('Former Employee');
    }

    public function test_card_in_use_is_rejected_until_checkout(): void
    {
        $this->register()->assertOk();
        $this->register(['phone' => '01822222222'])->assertStatus(422)->assertJsonValidationErrors('visitor_card_id');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->postJson('/visitors/checkout/' . Visitor::first()->id)->assertOk();

        $this->register(['phone' => '01822222222'])->assertOk();
        $this->assertSame(2, Visitor::count());
    }

    public function test_live_card_check_and_submit_agree_on_inconsistent_records(): void
    {
        // Legacy record: flagged as checked out but with no out_time
        Visitor::forceCreate($this->visitorRow(['visitor_card_id' => 'C-200', 'checkout' => true, 'out_time' => null]));

        $this->postJson('/check-card-id', ['card_id' => 'C-200'])->assertJson(['available' => true]);
        $this->register(['visitor_card_id' => 'C-200'])->assertOk();
    }

    public function test_guest_cards_are_checked_against_visitors_and_guests(): void
    {
        $this->register([
            'is_guest'           => 1,
            'guest_name'         => ['Guest One'],
            'guest_card_no'      => ['G-1'],
            'guest_organization' => ['Acme Ltd'],
            'guest_phone'        => ['01833333333'],
            'guest_address'      => ['Dhaka'],
        ])->assertOk();

        $this->assertSame(1, VisitorGuest::count());
        $this->postJson('/check-card-id', ['card_id' => 'G-1'])
            ->assertJson(['available' => false, 'message' => 'This card ID is currently in use by a guest visitor']);
        $this->register(['visitor_card_id' => 'G-1', 'phone' => '01844444444'])
            ->assertStatus(422)->assertJsonValidationErrors('visitor_card_id');
    }

    public function test_phone_lookup_only_returns_autofill_fields(): void
    {
        $this->register()->assertOk();

        $data = $this->postJson('/get-visitor-by-phone', ['phone' => '01811111111'])->assertOk()->json('data');
        $this->assertEqualsCanonicalizing(['name', 'email', 'organization', 'address', 'visitor_type'], array_keys($data));
    }

    public function test_photo_url_falls_back_to_placeholder(): void
    {
        $withoutPhoto = new Visitor(['image' => 'no-image.png']);
        $withPhoto    = new Visitor(['image' => 'uploads/visitors/jane-1.png']);

        $this->assertSame(asset(Visitor::PLACEHOLDER_IMAGE), $withoutPhoto->photo_url);
        $this->assertSame(asset('uploads/visitors/jane-1.png'), $withPhoto->photo_url);
        $this->assertFileExists(public_path(Visitor::PLACEHOLDER_IMAGE));
    }

    public function test_visitor_pages_return_404_for_unknown_or_removed_routes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/visitors/999')->assertNotFound();
        $this->actingAs($admin)->get('/employees/999')->assertNotFound();
        $this->actingAs($admin)->get('/visitors/1/edit')->assertNotFound();
        $this->get('/test')->assertNotFound();
        $this->get('/camera')->assertNotFound();
    }

    private function visitorRow(array $overrides = []): array
    {
        return array_merge([
            'employee_id'   => $this->employee->id,
            'department_id' => $this->employee->department_id,
            'name'          => 'Old Visitor',
            'visitor_type'  => 'factory',
            'organization'  => 'Old Ltd',
            'in_time'       => now()->subDay(),
        ], $overrides);
    }
}
