<?php

namespace Tests\Feature;

use App\Mail\StudentNoticeMail;
use App\Models\Appointment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AppointmentService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class StudentEmailNotificationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_registration_decisions_keep_in_app_notifications_and_send_status_emails(): void
    {
        Mail::fake();
        Storage::fake('local');
        Storage::disk('local')->put('cor/verified.pdf', 'valid document');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $student = User::factory()->create([
            'role' => 'student',
            'status' => 'pending',
            'cor_path' => 'cor/verified.pdf',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.approve', $student->id))
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('approved', $student->status);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'type' => \App\Notifications\StudentStatusNotification::class,
        ]);
        Mail::assertSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($student): bool {
            return $mail->subjectLine === 'Registration approved'
                && str_contains($mail->body, 'registration has been approved')
                && $mail->to[0]['address'] === $student->email;
        });

        $rejectedStudent = User::factory()->create(['role' => 'student', 'status' => 'pending']);
        $this->actingAs($admin)
            ->post(route('admin.users.reject', $rejectedStudent->id))
            ->assertRedirect();

        Mail::assertSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($rejectedStudent): bool {
            return $mail->subjectLine === 'Registration rejected'
                && str_contains($mail->body, 'registration was rejected')
                && $mail->to[0]['address'] === $rejectedStudent->email;
        });
    }

    public function test_appointment_booking_sends_email_after_commit_with_booking_details(): void
    {
        Mail::fake();
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        $date = now()->addDay()->toDateString();

        $this->actingAs($student)
            ->post(route('student.book-appointment.post'), [
                'faculty_id' => $faculty->id,
                'appointment_date' => $date,
                'time_slot' => '09:00 AM',
                'reason' => 'Project consultation',
                'description' => 'Review the project outline',
                'consultation_type' => 'In-Person Office',
            ])
            ->assertRedirect(route('student.my-appointments'));

        $this->assertDatabaseHas('appointments', [
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'status' => 'pending',
        ]);
        Mail::assertSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($student, $date, $faculty): bool {
            return $mail->subjectLine === 'Appointment request received'
                && str_contains($mail->body, \Carbon\Carbon::parse($date)->format('F j, Y'))
                && str_contains($mail->body, '09:00 AM')
                && str_contains($mail->body, $faculty->name)
                && str_contains($mail->body, 'Review the project outline')
                && str_contains($mail->body, 'Status: PENDING')
                && $mail->to[0]['address'] === $student->email;
        });
    }

    public function test_appointment_status_email_and_bell_notification_are_sent_once_per_change(): void
    {
        Mail::fake();
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        $appointment = Appointment::create([
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'reason' => 'Project consultation',
            'description' => 'Review the project outline',
            'consultation_type' => 'In-Person Office',
            'appointment_date' => now()->addDay()->toDateString(),
            'time_slot' => '09:00 AM',
            'status' => 'pending',
        ]);

        $this->actingAs($faculty)
            ->post(route('faculty.appointments.update-status', $appointment->id), ['status' => 'approved'])
            ->assertRedirect();
        $this->actingAs($faculty)
            ->post(route('faculty.appointments.update-status', $appointment->id), ['status' => 'approved'])
            ->assertRedirect();

        Mail::assertSentCount(1);
        Mail::assertSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($student): bool {
            return str_contains($mail->body, 'Status: APPROVED')
                && str_contains($mail->body, 'Project consultation')
                && $mail->to[0]['address'] === $student->email;
        });
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_appointment_emails_are_not_sent_when_the_outer_transaction_rolls_back(): void
    {
        Mail::fake();
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);

        DB::beginTransaction();
        try {
            app(AppointmentService::class)->book($student, $faculty->id, now()->addDay()->toDateString(), '09:00 AM', [
                'reason' => 'Project consultation',
                'description' => 'Review the project outline',
                'consultation_type' => 'In-Person Office',
            ]);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('appointments', 0);
        Mail::assertNothingSent();
    }

    public function test_appointment_status_email_is_not_sent_when_its_transaction_rolls_back(): void
    {
        Mail::fake();
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);
        $faculty = User::factory()->create(['role' => 'faculty', 'status' => 'approved']);
        $appointment = Appointment::create([
            'student_id' => $student->id,
            'faculty_id' => $faculty->id,
            'reason' => 'Project consultation',
            'consultation_type' => 'In-Person Office',
            'appointment_date' => now()->addDay()->toDateString(),
            'time_slot' => '09:00 AM',
            'status' => 'pending',
        ]);

        DB::beginTransaction();
        try {
            app(AppointmentService::class)->updateStatusByFaculty($faculty->id, $appointment->id, 'approved');
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'pending']);
        Mail::assertNothingSent();
    }

    public function test_student_ticket_creation_and_status_changes_notify_once(): void
    {
        Mail::fake();
        $student = User::factory()->create(['role' => 'student', 'status' => 'approved']);

        $this->actingAs($student)
            ->post(route('student.support.submit'), [
                'subject' => 'Account help',
                'description' => 'I need help with my account.',
            ])
            ->assertRedirect();

        $ticket = SupportTicket::firstOrFail();
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'type' => \App\Notifications\StudentStatusNotification::class,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $this->actingAs($admin)
            ->post(route('admin.support-tickets.update-status', $ticket->id), ['status' => 'in_progress'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->post(route('admin.support-tickets.update-status', $ticket->id), ['status' => 'in_progress'])
            ->assertRedirect();

        Mail::assertSentCount(2);
        Mail::assertSent(StudentNoticeMail::class, function (StudentNoticeMail $mail) use ($student): bool {
            return str_contains($mail->subjectLine, 'Support ticket')
                && str_contains($mail->body, 'IN PROGRESS')
                && $mail->to[0]['address'] === $student->email;
        });
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_email_delivery_failure_does_not_reverse_a_saved_registration_decision(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('cor/verified.pdf', 'valid document');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
        $student = User::factory()->create([
            'role' => 'student',
            'status' => 'pending',
            'cor_path' => 'cor/verified.pdf',
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with($student->email)
            ->andThrow(new RuntimeException('Provider unavailable'));
        Log::shouldReceive('warning')
            ->once()
            ->with('Student email delivery failed.', [
                'event' => 'registration_approved',
                'exception' => RuntimeException::class,
                'error' => 'Provider unavailable',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.users.approve', $student->id))
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $student->id, 'status' => 'approved']);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'type' => \App\Notifications\StudentStatusNotification::class,
        ]);
    }
}
