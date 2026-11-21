<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrCsrfRouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_checkin_post_route_uses_the_web_middleware_group(): void
    {
        $route = app('router')->getRoutes()->getByName('checkin.store');

        $this->assertNotNull($route, 'The named QR check-in route must exist.');
        $this->assertContains('POST', $route->methods());
        $this->assertContains('web', $route->gatherMiddleware());
    }

    public function test_web_middleware_group_contains_laravels_csrf_middleware(): void
    {
        /** @var HttpKernel $kernel */
        $kernel = app(HttpKernel::class);
        $groups = $kernel->getMiddlewareGroups();

        $this->assertArrayHasKey('web', $groups, 'Laravel HTTP Kernel must register the web middleware group.');

        $this->assertContains(
            ValidateCsrfToken::class,
            $groups['web'],
            'The web middleware group must include Laravel CSRF token validation.'
        );
    }

    public function test_qr_checkin_route_is_not_exempted_from_csrf_validation_by_route_middleware(): void
    {
        $route = app('router')->getRoutes()->getByName('checkin.store');

        $this->assertNotNull($route);

        $excluded = method_exists($route, 'excludedMiddleware')
            ? $route->excludedMiddleware()
            : [];

        $this->assertNotContains(ValidateCsrfToken::class, $excluded);
    }
}
