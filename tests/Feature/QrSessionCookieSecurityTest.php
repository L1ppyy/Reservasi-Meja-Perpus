<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

class QrSessionCookieSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeMember(): User
    {
        return User::create([
            'name' => 'QR Cookie Member',
            'email' => 'qr-cookie-member@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function sessionCookie($response): Cookie
    {
        $cookieName = (string) config('session.cookie');

        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === $cookieName) {
                return $cookie;
            }
        }

        $this->fail('Session cookie was not present in the response.');
    }

    public function test_session_cookie_is_http_only_and_same_site_lax(): void
    {
        config([
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.secure' => false,
        ]);

        $response = $this->actingAs($this->makeMember())->get(route('scan'));

        $response->assertOk();

        $cookie = $this->sessionCookie($response);

        $this->assertTrue($cookie->isHttpOnly(), 'Session cookie must be HttpOnly.');
        $this->assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
    }

    public function test_session_cookie_is_secure_when_secure_cookie_is_enabled(): void
    {
        config([
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.secure' => true,
        ]);

        $response = $this->actingAs($this->makeMember())->get(route('scan'));

        $response->assertOk();

        $cookie = $this->sessionCookie($response);

        $this->assertTrue($cookie->isSecure(), 'Session cookie must be Secure when session.secure is enabled.');
        $this->assertTrue($cookie->isHttpOnly(), 'Session cookie must remain HttpOnly.');
        $this->assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
    }
}
