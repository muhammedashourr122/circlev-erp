<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoPublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_there_is_no_public_registration_or_email_password_reset(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'password-1234', 'password_confirmation' => 'password-1234'])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_guests_go_to_login_and_the_owner_sees_the_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
    }
}
