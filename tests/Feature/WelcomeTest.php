<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class WelcomeTest extends TestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_are_redirected_to_dashboard(): void
    {
        $this->actingAs(new User)->get(route('home'))->assertRedirect(route('dashboard'));
    }
}
