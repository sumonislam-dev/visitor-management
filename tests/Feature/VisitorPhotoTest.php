<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorGuest;
use App\Services\VisitorPhotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisitorPhotoTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $department = Department::forceCreate(['name' => 'Admin', 'short_name' => 'ADM', 'slug' => 'admin']);
        $this->employee = Employee::forceCreate([
            'department_id' => $department->id, 'emply_id' => '001', 'name' => 'Host', 'designation' => 'Manager',
            'phone' => '01700000000', 'email' => 'host@example.com', 'status' => 1,
        ]);
    }

    private function pngDataUri(int $width = 20, int $height = 20): string
    {
        $img = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($img);
        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee' => $this->employee->id, 'name' => 'Jane Visitor', 'visitor_type' => 'factory',
            'organization' => 'Acme', 'phone' => '01811111111', 'address' => 'Dhaka',
            'visitor_card_id' => 'C-1', 'reason' => 'Meeting', 'image' => $this->pngDataUri(),
        ], $overrides);
    }

    public function test_kiosk_photo_is_stored_privately_as_jpeg(): void
    {
        $this->postJson('/visitor', $this->payload())->assertOk();

        $visitor = Visitor::firstOrFail();
        $this->assertStringStartsWith('visitor-photos/', $visitor->image);
        $this->assertStringEndsWith('.jpg', $visitor->image);
        Storage::disk('local')->assertExists($visitor->image);
        $this->assertSame(route('visitors.photo', $visitor->id), $visitor->photo_url);
    }

    public function test_large_photos_are_scaled_down(): void
    {
        $this->postJson('/visitor', $this->payload(['image' => $this->pngDataUri(1600, 1200)]))->assertOk();

        [$width] = getimagesizefromstring(Storage::disk('local')->get(Visitor::first()->image));
        $this->assertSame(640, $width);
    }

    public function test_photo_route_requires_login(): void
    {
        $this->postJson('/visitor', $this->payload())->assertOk();
        $visitor = Visitor::firstOrFail();

        $this->get(route('visitors.photo', $visitor->id))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('visitors.photo', $visitor->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_photo_route_404s_for_legacy_or_missing_photos(): void
    {
        $visitor = Visitor::forceCreate([
            'employee_id' => $this->employee->id, 'department_id' => $this->employee->department_id,
            'name' => 'Old', 'visitor_type' => 'factory', 'organization' => 'Old', 'image' => 'no-image.png',
        ]);

        $this->actingAs(User::factory()->create())->get(route('visitors.photo', $visitor->id))->assertNotFound();
    }

    public function test_photo_is_removed_if_registration_fails(): void
    {
        // Card taken between validation and save: simulate by occupying it from a guest
        // after validation would pass, using the registrar directly.
        $registrar = app(\App\Services\VisitorRegistrar::class);
        VisitorGuest::forceCreate([
            'visitor_id' => Visitor::forceCreate([
                'employee_id' => $this->employee->id, 'department_id' => $this->employee->department_id,
                'name' => 'Holder', 'visitor_type' => 'factory', 'organization' => 'X',
            ])->id,
            'name' => 'G', 'organization' => 'X', 'phone' => '1', 'address' => 'X', 'visitor_card_id' => 'C-1',
        ]);

        try {
            $registrar->register(
                ['employee_id' => $this->employee->id, 'name' => 'Jane', 'visitor_type' => 'factory', 'organization' => 'A',
                 'phone' => '01811111111', 'address' => 'D', 'reason' => 'M', 'visitor_card_id' => 'C-1'],
                [],
                $this->pngDataUri(),
            );
            $this->fail('Expected a validation error for the taken card');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('visitor_card_id', $e->errors());
        }

        $this->assertSame([], Storage::disk('local')->allFiles(VisitorPhotoService::DIRECTORY));
    }

    public function test_guest_without_email_is_saved_with_null(): void
    {
        $this->postJson('/visitor', $this->payload([
            'is_guest' => 1, 'guest_name' => ['G1'], 'guest_card_no' => ['G-1'], 'guest_organization' => ['Acme'],
            'guest_phone' => ['01833333333'], 'guest_address' => ['Dhaka'],
        ]))->assertOk();

        $this->assertNull(VisitorGuest::firstOrFail()->email);
    }

    public function test_admin_form_uses_the_same_rules_and_storage(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->from('/visitors/create')
            ->post('/visitors', $this->payload(['phone' => '123']))
            ->assertSessionHasErrors('phone');

        $this->actingAs($admin)->post('/visitors', $this->payload())->assertRedirect(route('visitors.index'));
        $this->assertStringStartsWith('visitor-photos/', Visitor::firstOrFail()->image);
    }

    public function test_move_photos_command_moves_legacy_files_into_private_storage(): void
    {
        $dir = public_path('uploads/visitors');
        @mkdir($dir, 0755, true);
        $legacy = 'uploads/visitors/phpunit-legacy-' . uniqid() . '.png';
        file_put_contents(public_path($legacy), base64_decode(explode(',', $this->pngDataUri())[1]));

        $base = ['employee_id' => $this->employee->id, 'department_id' => $this->employee->department_id,
                 'visitor_type' => 'factory', 'organization' => 'Old'];
        $withFile = Visitor::forceCreate($base + ['name' => 'Legacy', 'image' => $legacy]);
        $missing  = Visitor::forceCreate($base + ['name' => 'Missing', 'image' => 'uploads/visitors/does-not-exist.png']);

        try {
            $this->artisan('visitors:move-photos', ['--dry-run' => true])->assertSuccessful();
            $this->assertSame($legacy, $withFile->fresh()->image);

            $this->artisan('visitors:move-photos')->assertSuccessful();

            $moved = $withFile->fresh()->image;
            $this->assertStringStartsWith('visitor-photos/', $moved);
            Storage::disk('local')->assertExists($moved);
            $this->assertFileDoesNotExist(public_path($legacy));
            $this->assertSame('no-image.png', $missing->fresh()->image);
        } finally {
            @unlink(public_path($legacy));
        }
    }
}
