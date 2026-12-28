<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\LoginHistory;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function person(array $attributes = []): User
    {
        $user = $this->staff(['dashboard' => ['view']]);
        $user->forceFill($attributes + ['password' => 'Strong#Pass123'])->save();

        return $user;
    }

    public function test_sign_in_is_recorded_and_the_session_is_renewed(): void
    {
        $user = $this->person();

        $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'Strong#Pass123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('login_histories', ['user_id' => $user->id, 'successful' => true]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'event' => 'login']);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_wrong_password_is_recorded_as_failed(): void
    {
        $user = $this->person();

        $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'nope'])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('login_histories', ['user_id' => $user->id, 'successful' => false]);
    }

    public function test_switched_off_accounts_cannot_sign_in(): void
    {
        $user = $this->person(['is_active' => false]);

        $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'Strong#Pass123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_switching_off_a_signed_in_account_ends_its_session(): void
    {
        $user = $this->person();
        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user->fresh())->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_repeated_failures_lock_the_account_for_a_while(): void
    {
        $user = $this->person();

        foreach (range(1, 5) as $i) {
            $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'wrong'.$i]);
        }

        $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'Strong#Pass123'])
            ->assertSessionHasErrors(['email' => 'Too many attempts. Try again in 15 minutes.']);
        $this->assertGuest();
    }

    public function test_sign_out_closes_the_login_record(): void
    {
        $user = $this->person();
        $this->post(route('admin.login.submit'), ['email' => $user->email, 'password' => 'Strong#Pass123']);

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest();
        $this->assertNotNull(LoginHistory::where('user_id', $user->id)->latest('id')->value('logged_out_at'));
        $this->assertTrue(ActivityLog::where('user_id', $user->id)->where('event', 'logout')->exists());
    }
}
