<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_public_pages_render(): void
    {
        foreach (['home', 'login', 'register', 'password.request'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_registration_always_creates_a_customer(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Siti Rahma',
            'email' => 'Siti@Example.com',
            'phone' => '0812 3456 7890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'owner',
            'role_id' => 1,
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'siti@example.com')->firstOrFail();
        $this->assertSame(RoleName::Customer, $user->roleName());
        $this->assertSame('0812 3456 7890', $user->customerProfile->phone);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_errors_are_in_indonesian(): void
    {
        app()->setLocale('id');

        $this->post(route('register.store'), [])->assertSessionHasErrors(['name' => 'Nama wajib diisi.']);
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'ani@example.com']);

        $this->post(route('login.store'), ['email' => 'ANI@example.com', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'user_id' => $user->id]);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'salah']);
        }

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('auth.inactive')]);
        $this->assertGuest();
    }

    public function test_user_deactivated_mid_session_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_can_be_reset_through_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))->assertOk();
            $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'sandiBaru99',
                'password_confirmation' => 'sandiBaru99',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->assertTrue(Hash::check('sandiBaru99', $user->fresh()->password));
        $this->assertStringNotContainsString('sandiBaru99', AuditLog::all()->toJson());
    }

    public function test_forgot_password_does_not_reveal_unknown_emails(): void
    {
        $this->post(route('password.email'), ['email' => 'tidakada@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'));
    }

    public function test_user_can_update_profile_and_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('profile.edit'))->assertOk();
        $this->put(route('profile.update'), ['name' => 'Budi', 'phone' => '+62 812-0000-1111', 'address' => 'Medan'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Budi', $user->fresh()->name);
        $this->assertSame('Medan', $user->fresh()->customerProfile->address);

        $this->put(route('profile.password'), [
            'current_password' => 'salah', 'password' => 'sandiBaru99', 'password_confirmation' => 'sandiBaru99',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->put(route('profile.password'), [
            'current_password' => 'password', 'password' => 'sandiBaru99', 'password_confirmation' => 'sandiBaru99',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('sandiBaru99', $user->fresh()->password));
        $this->get(route('dashboard'))->assertOk();
    }
}
