<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function authorRoleId(): int
    {
        User::factory()->create(); // ensures the author role exists

        return Role::where('slug', 'author')->value('id');
    }

    private function newUserPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Person', 'username' => 'new.person', 'email' => 'new@example.com',
            'phone' => '01712345678', 'role_id' => $this->authorRoleId(),
            'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ], $overrides);
    }

    public function test_only_admins_can_manage_users_and_see_the_log(): void
    {
        $author = User::factory()->create();

        $this->actingAs($author)->get('/users')->assertRedirect(route('dashboard'));
        $this->actingAs($author)->get('/activity-log')->assertRedirect(route('dashboard'));
        $this->actingAs($author)->post("/users/{$author->id}/status")->assertRedirect(route('dashboard'));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/users')->assertOk()->assertSee($author->email);
        $this->actingAs($admin)->get('/dashboard')->assertSee(route('users.index'), false)->assertSee(route('activity.index'), false);
    }

    public function test_admin_creates_a_user_who_can_then_sign_in(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/users/create')->assertOk();
        $this->actingAs($admin)->post('/users', $this->newUserPayload())->assertRedirect(route('users.index'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($user->is_active);
        $this->assertSame('author', $user->role->slug);
        $this->assertSame(User::DEFAULT_IMAGE, $user->image);
        $this->assertTrue(Hash::check('secret-pass', $user->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.created', 'user_id' => $admin->id, 'subject_id' => $user->id]);

        auth()->logout();
        $this->post('/login', ['email' => 'new@example.com', 'password' => 'secret-pass'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_create_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->from('/users/create')
            ->post('/users', $this->newUserPayload(['email' => $admin->email, 'username' => $admin->username, 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasErrors(['email', 'username', 'password']);

        $this->actingAs($admin)->from('/users/create')
            ->post('/users', $this->newUserPayload(['role_id' => 999, 'password_confirmation' => 'different']))
            ->assertSessionHasErrors(['role_id', 'password']);
    }

    public function test_admin_edits_a_user_and_optionally_resets_the_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user  = User::factory()->create(['name' => 'Old Name', 'password' => Hash::make('original-pass')]);
        $base  = ['name' => 'New Name', 'username' => $user->username, 'email' => $user->email, 'phone' => $user->phone, 'role_id' => $user->role_id];

        // Blank password keeps the current one
        $this->actingAs($admin)->put("/users/{$user->id}", $base + ['password' => '', 'password_confirmation' => ''])
            ->assertRedirect(route('users.index'));
        $this->assertSame('New Name', $user->fresh()->name);
        $this->assertTrue(Hash::check('original-pass', $user->fresh()->password));

        $log = ActivityLog::where('action', 'user.updated')->firstOrFail();
        $this->assertSame(['old' => 'Old Name', 'new' => 'New Name'], $log->properties['changes']['name']);
        $this->assertArrayNotHasKey('password', $log->properties['changes']);

        // Reset
        $this->actingAs($admin)->put("/users/{$user->id}", $base + ['password' => 'reset-pass-1', 'password_confirmation' => 'reset-pass-1'])
            ->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('reset-pass-1', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.password_reset', 'subject_id' => $user->id]);
    }

    public function test_admin_cannot_demote_or_disable_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->from("/users/{$admin->id}/edit")->put("/users/{$admin->id}", [
            'name' => $admin->name, 'username' => $admin->username, 'email' => $admin->email,
            'phone' => $admin->phone, 'role_id' => $this->authorRoleId(),
        ])->assertSessionHasErrors('role_id');
        $this->assertTrue($admin->fresh()->isAdmin());

        $this->actingAs($admin)->post("/users/{$admin->id}/status")->assertRedirect(route('users.index'));
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_disabled_user_cannot_sign_in(): void
    {
        $user = User::factory()->disabled()->create(['password' => Hash::make('secret-pass')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors(['email' => 'Your account has been disabled. Please contact an administrator.']);
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.blocked', 'subject_id' => $user->id]);

        // A wrong password still gets the generic message, so disabled accounts aren't revealed
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => trans('auth.failed')]);
    }

    public function test_disabling_a_signed_in_user_signs_them_out(): void
    {
        $admin = User::factory()->admin()->create();
        $user  = User::factory()->create();

        $this->actingAs($admin)->post("/users/{$user->id}/status")->assertRedirect(route('users.index'));
        $this->assertFalse($user->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.disabled', 'user_id' => $admin->id, 'subject_id' => $user->id]);

        $this->app['auth']->forgetGuards();
        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        // Enable again
        $this->actingAs($admin)->post("/users/{$user->id}/status");
        $this->assertTrue($user->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.enabled', 'subject_id' => $user->id]);
    }

    public function test_sign_in_sign_out_and_failures_are_logged(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret-pass')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        $failed = ActivityLog::where('action', 'auth.failed')->firstOrFail();
        $this->assertNull($failed->user_id);
        $this->assertSame($user->email, $failed->properties['email']);
        $this->assertNotNull($failed->ip_address);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $user->id]);

        $this->post('/logout');
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.logout', 'user_id' => $user->id]);
    }
}
