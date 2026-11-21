<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegistrationThrottleTest extends TestCase
{
    public function test_registration_post_route_is_rate_limited_to_five_attempts_per_minute(): void
    {
        $route = Route::getRoutes()->match(Request::create('/register', 'POST'));

        $this->assertContains('throttle:5,1', $route->gatherMiddleware());
    }
}
