<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_requires_login_and_is_linked_from_the_menu(): void
    {
        $this->get('/password')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get('/password')->assertOk()->assertSee('Change Password');
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee(route('password.edit'), false);
    }

    public function test_user_can_change_their_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $this->actingAs($user)->from('/password')->put('/password', [
            'current_password'      => 'old-password',
            'password'              => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('password.edit'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        $this->actingAs($user)->from('/password')->put('/password', [
            'current_password'      => 'not-it',
            'password'              => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_long_enough_and_different(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);
        $put = fn (array $data) => $this->actingAs($user)->from('/password')
            ->put('/password', $data + ['current_password' => 'old-password']);

        $put(['password' => 'new-password', 'password_confirmation' => 'other'])->assertSessionHasErrors('password');
        $put(['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $put(['password' => 'old-password', 'password_confirmation' => 'old-password'])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_other_sessions_are_signed_out_after_a_password_change(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);

        // A session on another device: logged in with the old password hash stored
        $this->post('/login', ['email' => $user->email, 'password' => 'old-password']);
        $this->get('/dashboard')->assertOk();
        $otherSession = session()->all();

        // Password changed elsewhere
        $user->forceFill(['password' => Hash::make('new-password')])->save();

        // The old session is no longer accepted
        $this->flushSession();
        $this->app['auth']->forgetGuards(); // a new request loads the user fresh
        $this->withSession($otherSession)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
