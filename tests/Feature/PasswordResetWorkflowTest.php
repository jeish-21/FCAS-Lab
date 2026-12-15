<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class PasswordResetWorkflowTest extends TestCase
{
    use DatabaseMigrations;

    public function test_user_can_submit_a_pending_password_reset_request_and_admin_is_notified(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'student',
            'status' => 'approved',
            'email' => 'student1@ssct.edu.ph',
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'approved',
            'email' => 'admin1@ssct.edu.ph',
        ]);

        $this->post(route('password.request.submit'), [
            'email' => 'student1',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('password_reset_requests', [
            'user_id' => $user->id,
            'email' => $user->email,
            'status' => 'pending',
        ]);

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use ($admin): bool {
            return $mail->to[0]['address'] === $admin->email
                && str_contains($mail->body, 'student1@ssct.edu.ph')
                && str_contains($mail->body, '/admin/password-reset-requests');
        });
    }

    public function test_check_if_approved_sends_a_fresh_secure_link_only_for_approved_requests(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'student',
            'status' => 'approved',
            'email' => 'student-approved-check@ssct.edu.ph',
        ]);

        $approvedRequest = PasswordResetRequest::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role,
            'status' => 'approved',
            'reset_token_hash' => hash('sha256', str_repeat('a', 64)),
            'approved_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        $this->post(route('password.request.submit'), [
            'email' => 'student-approved-check',
            'action' => 'check_status',
        ])->assertRedirect();

        $approvedRequest->refresh();
        $this->assertNotSame(hash('sha256', str_repeat('a', 64)), $approvedRequest->reset_token_hash);
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use ($user): bool {
            return $mail->to[0]['address'] === $user->email
                && str_contains($mail->body, '/reset-password/');
        });

        $rejected = PasswordResetRequest::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role,
            'status' => 'rejected',
            'created_at' => now()->addMinute(),
            'updated_at' => now()->addMinute(),
        ]);

        $this->post(route('password.request.submit'), [
            'email' => 'student-approved-check',
            'action' => 'check_status',
        ])->assertRedirect()
            ->assertSessionHas('info');

        $this->assertNull($rejected->fresh()->reset_token_hash);
    }

    public function test_admin_approval_creates_a_single_use_expiring_reset_token(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $user = User::factory()->create([
            'role' => 'student',
            'status' => 'approved',
            'email' => 'student2@ssct.edu.ph',
            'password' => bcrypt('old-password'),
        ]);

        $resetRequest = PasswordResetRequest::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.password-reset-requests.approve', $resetRequest))
            ->assertRedirect()
            ->assertSessionHas('success');

        $resetRequest->refresh();
        $this->assertSame('approved', $resetRequest->status);
        $this->assertNotNull($resetRequest->reset_token_hash);
        $this->assertNotNull($resetRequest->expires_at);

        $token = null;
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use ($user, &$token): bool {
            if ($mail->to[0]['address'] !== $user->email) {
                return false;
            }

            preg_match('#/(?:reset-password|password-reset)/([A-Za-z0-9]+)#', $mail->body, $matches);
            $token = $matches[1] ?? null;

            return $token !== null;
        });

        $this->assertNotNull($token);

        $this->get(route('password.reset', ['token' => $token]))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('welcome'))
            ->assertSessionHas('password_reset_success');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('new-password', $user->fresh()->password));
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('old-password', $user->fresh()->password));

        $this->assertNotNull($resetRequest->fresh()->used_at);

        $this->post(route('password.update'), [
            'token' => $token,
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertSessionHasErrors('token');
    }

    public function test_rejected_request_cannot_authorize_a_password_reset(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $user = User::factory()->create([
            'role' => 'student',
            'status' => 'approved',
            'password' => bcrypt('old-password'),
        ]);

        $resetRequest = PasswordResetRequest::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.password-reset-requests.reject', $resetRequest))
            ->assertRedirect();

        $this->assertSame('rejected', $resetRequest->fresh()->status);
        $this->assertNull($resetRequest->fresh()->reset_token_hash);
    }

    public function test_expired_reset_authorization_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $token = str_repeat('a', 64);

        $resetRequest = PasswordResetRequest::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role,
            'status' => 'approved',
            'reset_token_hash' => hash('sha256', $token),
            'expires_at' => now()->subMinute(),
            'approved_at' => now()->subHour(),
        ]);

        $this->get(route('password.reset', ['token' => $token]))
            ->assertStatus(410);
    }

    public function test_mail_failure_does_not_block_request_approval(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $user = User::factory()->create([
            'role' => 'student',
            'status' => 'approved',
            'email' => 'student-mail-failure@ssct.edu.ph',
        ]);

        $resetRequest = PasswordResetRequest::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'role' => $user->role,
            'status' => 'pending',
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with($user->email)
            ->andThrow(new RuntimeException('Mail transport unavailable'));

        $this->actingAs($admin)
            ->post(route('admin.password-reset-requests.approve', $resetRequest))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $resetRequest->fresh()->status);
    }

    public function test_student_cannot_access_password_reset_management(): void
    {
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);

        $this->actingAs($student)
            ->get(route('admin.password-reset-requests'))
            ->assertForbidden();
    }
}
