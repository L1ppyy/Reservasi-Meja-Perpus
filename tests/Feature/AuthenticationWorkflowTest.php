<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class AuthenticationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulasi CAPTCHA hanya untuk test ini, tanpa request ke Google.
        Validator::extend('captcha', function ($attribute, $value) {
            return $value === 'test-captcha-token';
        });
    }

    private function makeUser(
        string $email,
        string $role = 'member',
        ?string $memberId = null,
        bool $isActive = true
    ): User {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'member_id' => $memberId,
            'password' => 'test-password',
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    private function captchaToken(): string
    {
        return 'test-captcha-token';
    }

    public function test_member_can_login_using_email(): void
    {
        $user = $this->makeUser('member-email@example.test');

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'test-password',
            'g-recaptcha-response' => $this->captchaToken(),
        ])
            ->assertRedirect(route('denah'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_member_can_login_using_member_id(): void
    {
        $user = $this->makeUser(
            'member-id@example.test',
            'member',
            'LIB-001'
        );

        $this->post(route('login'), [
            'login' => 'LIB-001',
            'password' => 'test-password',
            'g-recaptcha-response' => $this->captchaToken(),
        ])
            ->assertRedirect(route('denah'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_is_redirected_to_admin_dashboard_after_login(): void
    {
        $admin = $this->makeUser(
            'admin@example.test',
            'admin'
        );

        $this->post(route('login'), [
            'login' => $admin->email,
            'password' => 'test-password',
            'g-recaptcha-response' => $this->captchaToken(),
        ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_rejects_wrong_password(): void
    {
        $user = $this->makeUser('wrong-password@example.test');

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'incorrect-password',
            'g-recaptcha-response' => $this->captchaToken(),
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        $user = $this->makeUser(
            'inactive@example.test',
            'member',
            null,
            false
        );

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'test-password',
            'g-recaptcha-response' => $this->captchaToken(),
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_member_can_register_successfully(): void
    {
        $this->post(route('register'), [
            'name' => 'New Member',
            'email' => 'new-member@example.test',
            'member_id' => 'LIB-NEW-001',
            'password' => 'Strong-Test-123',
            'password_confirmation' => 'Strong-Test-123',
            'g-recaptcha-response' => $this->captchaToken(),
        ])
            ->assertRedirect(route('denah'));

        $this->assertDatabaseHas('users', [
            'name' => 'New Member',
            'email' => 'new-member@example.test',
            'member_id' => 'LIB-NEW-001',
            'role' => 'member',
            'is_active' => true,
            'has_password' => true,
        ]);

        $this->assertAuthenticated();
    }

    public function test_login_requires_captcha(): void
    {
        $user = $this->makeUser('captcha-required@example.test');

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'test-password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('g-recaptcha-response');

        $this->assertGuest();
    }
}
