<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class StudentIntegrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_student_import_creates_a_pending_student_account(): void
    {
        $before = User::query()->count();

        $response = $this->postJson('/api/students/import', [
            'student_id' => '2026-001',
            'full_name' => 'Maria Santos',
            'email_address' => 'maria@example.com',
            'year_level' => '2',
        ]);

        $response->assertCreated()
            ->assertExactJson([
                'student_code' => '2026-001',
                'name' => 'Maria Santos',
                'email' => 'maria@example.com',
                'year' => 2,
                'action' => 'created',
            ]);

        $this->assertSame($before + 1, User::query()->count());
        $this->assertDatabaseHas('users', [
            'student_id' => '2026-001',
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'year_level' => 2,
            'role' => 'student',
            'status' => 'pending',
        ]);
    }

    public function test_student_import_is_idempotent_and_updates_existing_student_data(): void
    {
        $student = User::factory()->create([
            'student_id' => '2026-002',
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'role' => 'student',
            'status' => 'approved',
            'year_level' => 1,
        ]);
        $before = User::query()->count();

        $this->postJson('/api/students/import', [
            'student_id' => '2026-002',
            'full_name' => 'Updated Name',
            'email_address' => 'updated@example.com',
            'year_level' => '3',
        ])->assertOk()
            ->assertJson([
                'action' => 'updated',
                'student_code' => '2026-002',
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
                'year' => 3,
            ]);

        $this->assertSame($before, User::query()->count());
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'role' => 'student',
            'status' => 'approved',
            'year_level' => 3,
        ]);
    }

    public function test_student_import_rejects_year_level_9(): void
    {
        $this->postJson('/api/students/import', [
            'student_id' => '2026-001',
            'full_name' => 'Maria Santos',
            'email_address' => 'maria@example.com',
            'year_level' => 9,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('year_level');
    }

    public function test_valid_hmac_webhook_returns_202_without_modifying_students(): void
    {
        config(['services.classroom.webhook_secret' => 'classroom-test-secret']);

        $rawBody = '{"event":"student.demo","payload":{"student_id":"2026-001"}}';
        $signature = 'sha256='.hash_hmac('sha256', $rawBody, 'classroom-test-secret');
        $before = User::query()->count();

        $response = $this->call(
            'POST',
            '/api/partner/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_PARTNER_SIGNATURE' => $signature,
            ],
            $rawBody
        );

        $response->assertStatus(202)
            ->assertJson([
                'accepted' => true,
                'event' => 'student.demo',
            ]);
        $this->assertSame($before, User::query()->count());
    }

    public function test_webhook_returns_401_when_signature_is_missing(): void
    {
        $this->postJson('/api/partner/webhook', [
            'event' => 'student.demo',
            'payload' => ['student_id' => '2026-001'],
        ], ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    public function test_webhook_returns_401_when_signature_is_incorrect(): void
    {
        config(['services.classroom.webhook_secret' => 'classroom-test-secret']);

        $rawBody = '{"event":"student.demo","payload":{"student_id":"2026-001"}}';

        $response = $this->call(
            'POST',
            '/api/partner/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_PARTNER_SIGNATURE' => 'sha256='.str_repeat('0', 64),
            ],
            $rawBody
        );

        $response->assertStatus(401);
    }

    public function test_valid_signature_with_invalid_event_payload_returns_422(): void
    {
        config(['services.classroom.webhook_secret' => 'classroom-test-secret']);

        $rawBody = '{"event":"","payload":[]}';
        $signature = 'sha256='.hash_hmac('sha256', $rawBody, 'classroom-test-secret');

        $response = $this->call(
            'POST',
            '/api/partner/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_PARTNER_SIGNATURE' => $signature,
            ],
            $rawBody
        );

        $response->assertStatus(422)
            ->assertJsonValidationErrors('event');
    }
}
