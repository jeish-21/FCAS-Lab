<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CorPreviewTest extends TestCase
{
    use DatabaseMigrations;

    public function test_admin_can_view_a_student_cor_inline(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('cor/submitted.pdf', '%PDF-1.4 test document');

        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'student',
            'student_id' => '2024-01111',
            'cor_path' => 'cor/submitted.pdf',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.cor', $student->id));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString(
            'student-2024-01111-cor.pdf',
            $response->headers->get('Content-Disposition')
        );
    }

    public function test_missing_cor_file_returns_not_found(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'student',
            'cor_path' => 'cor/missing.pdf',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.cor', $student->id))
            ->assertNotFound();
    }
}
