<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentRegistrationValidationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_duplicate_student_id_shows_a_friendly_error_without_storing_the_cor(): void
    {
        Storage::fake('local');
        User::factory()->create(['student_id' => '2023-01111']);

        $response = $this->from(route('register', ['role' => 'student']))
            ->post(route('register.post', ['role' => 'student']), [
                'first_name' => 'Jeishel',
                'last_name' => 'Rivas',
                'student_id' => '2023-01111',
                'course' => 'BSIT',
                'email' => 'jeishel.student',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'cor' => UploadedFile::fake()->create('cor.pdf', 100, 'application/pdf'),
            ]);

        $response->assertRedirect(route('register', ['role' => 'student']));
        $response->assertSessionHasErrors([
            'student_id' => 'Sorry, this Student ID is already registered. Please check the number or contact the System Admin for help.',
        ]);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame([], Storage::disk('local')->allFiles('cor'));
    }
}
