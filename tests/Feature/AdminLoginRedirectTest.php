<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;
use Illuminate\Support\Facades\Route;

class AdminLoginRedirectTest extends TestCase
{
    public function test_guest_visiting_admin_dashboard_is_sent_to_admin_login(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect(route('login', ['role' => 'admin']));
    }

    public function test_guest_visiting_faculty_dashboard_is_sent_to_faculty_login(): void
    {
        $response = $this->get('/faculty/dashboard');

        $response->assertRedirect(route('login', ['role' => 'faculty']));
    }

    public function test_superadmin_can_access_admin_role_routes(): void
    {
        Route::middleware('role:admin')->get('/test-admin-role', fn () => response()->noContent());

        $response = $this->actingAs(new User(['role' => 'superadmin']))
            ->get('/test-admin-role');

        $response->assertNoContent();
    }
}