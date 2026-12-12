<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class AdminLoginFeedbackTest extends TestCase
{
    use DatabaseMigrations;

    public function test_failed_admin_login_shows_a_friendly_error_and_keeps_only_the_email_input(): void
    {
        User::factory()->create([
            'email' => 'jeishel@ssct.edu.ph',
            'role' => 'superadmin',
            'status' => 'approved',
        ]);

        $response = $this->from(route('login', ['role' => 'admin']))
            ->post(route('login.post'), [
                'email' => 'jeishel',
                'password' => 'incorrect-password',
                'role' => 'admin',
            ]);

        $response->assertRedirect(route('login', ['role' => 'admin']));
        $response->assertSessionHasErrors([
            'email' => "Sorry, we couldn't log you in. Please check your email and password and try again.",
        ]);
        $response->assertSessionHas('_old_input.email', 'jeishel');
        $response->assertSessionMissing('_old_input.password');

        $this->get(route('login', ['role' => 'admin']))
            ->assertSee("Sorry, we couldn't log you in. Please check your email and password and try again.")
            ->assertSee('value="jeishel"', false);
    }
}
