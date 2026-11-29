<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function makeEmployee(): Employee
    {
        $department = Department::forceCreate(['name' => 'Admin', 'short_name' => 'ADM', 'slug' => 'admin']);

        return Employee::forceCreate([
            'department_id' => $department->id,
            'emply_id'      => '001',
            'name'          => 'Host Employee',
            'designation'   => 'Manager',
            'phone'         => '01700000000',
            'email'         => 'host@example.com',
            'status'        => 1,
        ]);
    }

    public function test_author_cannot_manage_departments_or_employees(): void
    {
        $author   = User::factory()->create();
        $employee = $this->makeEmployee();

        $this->actingAs($author)->get('/employees')->assertRedirect(route('dashboard'));
        $this->actingAs($author)->get('/departments')->assertRedirect(route('dashboard'));
        $this->actingAs($author)->postJson("/employees/status/{$employee->id}")->assertForbidden();
        $this->assertSame(1, (int) $employee->fresh()->status);
    }

    public function test_author_can_use_visitor_screens(): void
    {
        $author = User::factory()->create();

        $this->actingAs($author)->get('/dashboard')->assertOk()->assertDontSee('<span>Employees</span>', false);
        $this->actingAs($author)->get('/visitors')->assertOk();
        $this->actingAs($author)->get('/pending-visitors')->assertOk();
    }

    public function test_admin_can_toggle_employee_status_via_ajax(): void
    {
        $admin    = User::factory()->admin()->create();
        $employee = $this->makeEmployee();

        $this->actingAs($admin)->get('/employees')->assertOk();
        $this->actingAs($admin)->postJson("/employees/status/{$employee->id}")
            ->assertOk()
            ->assertJson(['employee' => ['status' => 0], 'counts' => ['active' => 0, 'inactive' => 1]]);

        // Editing must not silently re-enable a disabled employee
        $this->actingAs($admin)->put("/employees/{$employee->id}", [
            'department'  => $employee->department_id,
            'name'        => 'Renamed',
            'designation' => 'Manager',
            'phone'       => '01700000000',
            'email'       => 'host@example.com',
        ])->assertRedirect(route('employees.index'));

        $this->assertSame(0, (int) $employee->fresh()->status);
        $this->assertSame('Renamed', $employee->fresh()->name);
    }

    public function test_employee_without_phone_gets_a_validation_error_not_a_crash(): void
    {
        $admin    = User::factory()->admin()->create();
        $employee = $this->makeEmployee();

        $this->actingAs($admin)->from("/employees/{$employee->id}/edit")->put("/employees/{$employee->id}", [
            'department'  => $employee->department_id,
            'name'        => 'Renamed',
            'designation' => 'Manager',
        ])->assertSessionHasErrors(['phone', 'email']);
    }

    public function test_uploading_a_photo_keeps_the_shared_placeholder(): void
    {
        $admin    = User::factory()->admin()->create();
        $employee = $this->makeEmployee();
        $employee->forceFill(['image' => 'no-image.png'])->save();
        $placeholder = public_path('images/employee/no-image.png');
        $this->assertFileExists($placeholder);

        $this->actingAs($admin)->put("/employees/{$employee->id}", [
            'department'  => $employee->department_id,
            'name'        => 'Phpunit Photo',
            'designation' => 'Manager',
            'phone'       => '01700000000',
            'email'       => 'host@example.com',
            'image'       => \Illuminate\Http\UploadedFile::fake()->image('me.jpg', 50, 50),
        ])->assertRedirect(route('employees.index'));

        $newImage = public_path('images/employee/' . $employee->fresh()->image);
        try {
            $this->assertFileExists($placeholder);
            $this->assertNotSame('no-image.png', $employee->fresh()->image);
            $this->assertFileExists($newImage);
        } finally {
            @unlink($newImage);
        }
    }

    public function test_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
