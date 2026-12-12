<?php

namespace Tests\Feature;

use App\Mail\StudentNoticeMail;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\StudentStatusNotification;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class AnnouncementEmailTest extends TestCase
{
    use DatabaseMigrations;

    public function test_publishing_an_announcement_emails_approved_students_only(): void
    {
        Mail::fake();

        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $pendingStudent = User::factory()->create(['role' => 'student', 'status' => 'pending']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);

        $this->actingAs($faculty)
            ->post(route('faculty.announcements.store'), [
                'title' => 'Schedule update',
                'target_audience' => 'All Students & Advisees',
                'content' => 'Consultation begins at 10 AM.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'title' => 'Schedule update',
            'target_audience' => 'All Students & Advisees',
        ]);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'type' => StudentStatusNotification::class,
        ]);

        Mail::assertSentCount(1);
        Mail::assertSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($student): bool {
            return $mail->to[0]['address'] === $student->email
                && $mail->subjectLine === 'New Faculty Announcement'
                && str_contains($mail->body, 'Schedule update')
                && str_contains($mail->body, 'Audience: All Students & Advisees')
                && str_contains($mail->body, 'Consultation begins at 10 AM.');
        });
        Mail::assertNotSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($pendingStudent): bool {
            return $mail->to[0]['address'] === $pendingStudent->email;
        });
        Mail::assertNotSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($admin): bool {
            return $mail->to[0]['address'] === $admin->email;
        });
    }

    public function test_quick_announcement_emails_only_approved_students(): void
    {
        Mail::fake();

        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $pendingStudent = User::factory()->create(['role' => 'student', 'status' => 'pending']);

        $this->actingAs($faculty)
            ->post(route('faculty.announcements.quick-post'), [
                'message' => 'The office is closed today.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('notifications', 2);
        Mail::assertSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($student): bool {
            return $mail->to[0]['address'] === $student->email
                && str_contains($mail->body, 'The office is closed today.');
        });
        Mail::assertNotSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($pendingStudent): bool {
            return $mail->to[0]['address'] === $pendingStudent->email;
        });
    }

    public function test_advisee_audience_emails_only_approved_students_with_an_active_appointment_to_the_faculty(): void
    {
        Mail::fake();

        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        $otherFaculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        $advisee = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $pendingAdvisee = User::factory()->create(['role' => 'student', 'status' => 'pending']);
        $nonAdvisee = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $otherFacultyStudent = User::factory()->create(['role' => 'student', 'status' => 'approved']);

        foreach ([
            [$advisee, $faculty, 'accepted'],
            [$pendingAdvisee, $faculty, 'pending'],
            [$nonAdvisee, $faculty, 'rejected'],
            [$otherFacultyStudent, $otherFaculty, 'approved'],
        ] as [$student, $assignedFaculty, $status]) {
            Appointment::create([
                'student_id' => $student->id,
                'faculty_id' => $assignedFaculty->id,
                'reason' => 'Consultation',
                'consultation_type' => 'In-Person',
                'appointment_date' => now()->toDateString(),
                'time_slot' => '10:00 AM - 11:00 AM',
                'status' => $status,
            ]);
        }

        $this->actingAs($faculty)
            ->post(route('faculty.announcements.store'), [
                'title' => 'Advisee update',
                'target_audience' => 'Advisees Only',
                'content' => 'Please review the update.',
            ])
            ->assertRedirect();

        Mail::assertSentCount(1);
        Mail::assertSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($advisee): bool {
            return $mail->to[0]['address'] === $advisee->email
                && str_contains($mail->body, 'Audience: Advisees Only');
        });
        Mail::assertNotSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($pendingAdvisee, $nonAdvisee, $otherFacultyStudent): bool {
            return \in_array($mail->to[0]['address'], [
                $pendingAdvisee->email,
                $nonAdvisee->email,
                $otherFacultyStudent->email,
            ], true);
        });
    }

    public function test_section_audience_publishes_without_email_when_section_data_is_unavailable(): void
    {
        Mail::fake();

        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        User::factory()->create(['role' => 'student', 'status' => 'approved', 'course' => 'BSIT']);

        $this->actingAs($faculty)
            ->post(route('faculty.announcements.store'), [
                'title' => 'Section update',
                'target_audience' => 'BSIT - 3A',
                'content' => 'An update for one section.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'title' => 'Section update',
            'target_audience' => 'BSIT - 3A',
        ]);
        Mail::assertSentCount(0);
    }

    public function test_invalid_audience_is_rejected_before_an_announcement_is_saved(): void
    {
        Mail::fake();

        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);

        $this->actingAs($faculty)
            ->from(route('faculty.announcements'))
            ->post(route('faculty.announcements.store'), [
                'title' => 'Invalid audience',
                'target_audience' => 'Everyone',
                'content' => 'This should not be published.',
            ])
            ->assertRedirect(route('faculty.announcements'))
            ->assertSessionHasErrors('target_audience');

        $this->assertDatabaseMissing('announcements', ['title' => 'Invalid audience']);
        Mail::assertSentCount(0);
    }

    public function test_announcement_remains_saved_when_email_delivery_fails(): void
    {
        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);

        Mail::shouldReceive('to')
            ->once()
            ->with($student->email)
            ->andThrow(new RuntimeException('Mail transport unavailable'));
        Log::shouldReceive('warning')->once();

        $this->actingAs($faculty)
            ->post(route('faculty.announcements.store'), [
                'title' => 'Persist despite mail error',
                'target_audience' => 'All Students & Advisees',
                'content' => 'This announcement must remain saved.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('announcements', [
            'title' => 'Persist despite mail error',
            'user_id' => $faculty->id,
        ]);
    }
}
