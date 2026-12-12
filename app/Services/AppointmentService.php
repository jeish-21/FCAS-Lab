<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\FacultySchedule;
use App\Models\User;
use App\Notifications\StudentStatusNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function __construct(
        private readonly StudentEmailService $studentEmailService
    ) {
    }

    /**
     * The fixed set of bookable time slots.
     *
     * @return array<int, string>
     */
    public function timeSlots(): array
    {
        return [
            '07:00 AM', '07:30 AM', '08:00 AM', '08:30 AM',
            '09:00 AM', '09:30 AM', '10:00 AM', '10:30 AM',
            '11:00 AM', '11:30 AM', '12:00 PM', '12:30 PM',
            '01:00 PM', '01:30 PM', '02:00 PM', '02:30 PM',
            '03:00 PM', '03:30 PM', '04:00 PM', '04:30 PM',
            '05:00 PM', '05:30 PM', '06:00 PM', '06:30 PM',
            '07:00 PM', '07:30 PM', '08:00 PM', '08:30 PM',
        ];
    }

    /**
     * Resolve the consultation / unavailable slots for a faculty member on a date.
     *
     * @return array{consultationSlots: array<int, string>, unavailableSlots: array<int, string>}
     */
    public function scheduleDataFor(int $facultyId, string $date): array
    {
        $day = Carbon::parse($date)->format('D');

        $schedules = FacultySchedule::where('faculty_id', $facultyId)
            ->where(function ($query) use ($date, $day) {
                $query->whereDate('schedule_date', $date)
                    ->orWhere(function ($weeklyQuery) use ($day) {
                        $weeklyQuery->whereNull('schedule_date')->where('day_of_week', $day);
                    });
            })
            ->get();

        return [
            'consultationSlots' => $schedules->where('slot_type', 'Consultation')->pluck('time_slot')->unique()->values()->all(),
            'unavailableSlots'  => $schedules->where('slot_type', '!=', 'Consultation')->pluck('time_slot')->unique()->values()->all(),
        ];
    }

    /**
     * Time slots already taken for a faculty member on a date.
     *
     * @return array<int, string>
     */
    public function bookedSlots(int $facultyId, string $date): array
    {
        return Appointment::where('faculty_id', $facultyId)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', ['pending', 'approved', 'confirmed', 'accepted'])
            ->pluck('time_slot')
            ->toArray();
    }

    /**
     * Assemble the data required to render the "Book an Appointment" screen.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function bookingData(array $filters): array
    {
        $search = $filters['search'] ?? null;
        $department = $filters['department'] ?? null;
        $facultyId = $filters['faculty_id'] ?? null;
        $selectedDate = $filters['appointment_date'] ?? now()->format('Y-m-d');

        $query = User::where('role', 'faculty');

        if (!empty($search)) {
            $query->where('name', 'LIKE', "%{$search}%");
        }

        if (!empty($department)) {
            $query->where('department', $department);
        }

        $faculties = $query->orderBy('name', 'asc')->get();

        if (!$faculties->contains('id', (int) $facultyId)) {
            $facultyId = $faculties->first()->id ?? null;
        }

        $scheduleData = $facultyId
            ? $this->scheduleDataFor((int) $facultyId, $selectedDate)
            : ['consultationSlots' => [], 'unavailableSlots' => []];

        $bookedSlots = $facultyId
            ? $this->bookedSlots((int) $facultyId, $selectedDate)
            : [];

        return [
            'faculties'          => $faculties,
            'consultationSlots'  => $scheduleData['consultationSlots'],
            'unavailableSlots'   => $scheduleData['unavailableSlots'],
            'bookedSlots'        => $bookedSlots,
            'facultyId'          => $facultyId,
            'selectedDate'       => $selectedDate,
        ];
    }

    /**
     * Book an appointment, guarding against unavailable and double-booked slots.
     *
     * @param  array<string, mixed>  $data
     * @return bool Whether the student's account is eligible to book
     */
    public function book(User $student, int $facultyId, string $appointmentDate, string $timeSlot, array $data): bool
    {
        if (!$this->studentCanBook($student)) {
            return false;
        }

        DB::transaction(function () use ($student, $facultyId, $appointmentDate, $timeSlot, $data) {
            User::where('role', 'faculty')->lockForUpdate()->findOrFail($facultyId);

            $scheduleData = $this->scheduleDataFor($facultyId, $appointmentDate);

            if (in_array($timeSlot, $scheduleData['unavailableSlots'], true)
                || (count($scheduleData['consultationSlots']) > 0
                    && !in_array($timeSlot, $scheduleData['consultationSlots'], true))) {
                throw ValidationException::withMessages([
                    'time_slot' => 'The selected faculty member is not available at that time.',
                ]);
            }

            $isBooked = Appointment::where('faculty_id', $facultyId)
                ->whereDate('appointment_date', $appointmentDate)
                ->where('time_slot', $timeSlot)
                ->whereIn('status', ['pending', 'approved', 'confirmed', 'accepted'])
                ->exists();

            if ($isBooked) {
                throw ValidationException::withMessages([
                    'time_slot' => 'That time slot has already been booked. Please choose another time.',
                ]);
            }

            $appointment = Appointment::create([
                'student_id'        => $student->id,
                'faculty_id'        => $facultyId,
                'reason'            => $data['reason'],
                'description'       => $data['description'] ?? null,
                'consultation_type' => $data['consultation_type'],
                'appointment_date'  => $appointmentDate,
                'time_slot'         => $timeSlot,
                'status'            => 'pending',
            ]);

            DB::afterCommit(function () use ($appointment) {
                $this->sendAppointmentEmail(
                    $appointment,
                    'Your appointment request has been booked.',
                    'appointment_booked'
                );
            });
        });

        return true;
    }

    /**
     * Whether a student account is approved to book appointments.
     */
    public function studentCanBook(User $student): bool
    {
        return $student->status === 'approved';
    }

    /**
     * Build the availability payload consumed by the booking UI.
     *
     * @return array<int, array{time: string, available: bool, reason: string}>
     */
    public function availability(int $facultyId, string $date): array
    {
        $scheduleData = $this->scheduleDataFor($facultyId, $date);
        $bookedSlots  = $this->bookedSlots($facultyId, $date);

        $slots = [];
        foreach ($this->timeSlots() as $time) {
            $isBooked = in_array($time, $bookedSlots, true);
            $isMarkedUnavailable = in_array($time, $scheduleData['unavailableSlots'], true);
            $isOutsideConsultationSchedule = count($scheduleData['consultationSlots']) > 0
                && !in_array($time, $scheduleData['consultationSlots'], true);
            $unavailable = $isBooked || $isMarkedUnavailable || $isOutsideConsultationSchedule;

            $slots[] = [
                'time'      => $time,
                'available' => !$unavailable,
                'reason'    => $isBooked ? 'Booked' : ($unavailable ? 'Unavailable' : 'Available'),
            ];
        }

        return $slots;
    }

    /**
     * A student's upcoming appointments.
     */
    public function upcomingForStudent(int $studentId)
    {
        return Appointment::with('faculty')
            ->where('student_id', $studentId)
            ->whereIn('status', ['pending', 'approved', 'confirmed', 'accepted'])
            ->orderBy('appointment_date', 'asc')
            ->get();
    }

    /**
     * A student's past appointments.
     */
    public function pastForStudent(int $studentId)
    {
        return Appointment::with('faculty')
            ->where('student_id', $studentId)
            ->whereIn('status', ['completed', 'rescheduled', 'rejected', 'cancelled'])
            ->orderBy('appointment_date', 'desc')
            ->get();
    }

    /**
     * Consultation statistics for a student.
     *
     * @return array{total: int, completed: int, upcoming: int}
     */
    public function studentStats(int $studentId, int $upcomingCount): array
    {
        return [
            'total'     => Appointment::where('student_id', $studentId)->count(),
            'completed' => Appointment::where('student_id', $studentId)->where('status', 'completed')->count(),
            'upcoming'  => $upcomingCount,
        ];
    }

    /**
     * All consultation logs for a student.
     */
    public function consultationLogs(int $studentId)
    {
        return Appointment::with('faculty')
            ->where('student_id', $studentId)
            ->orderBy('appointment_date', 'desc')
            ->get();
    }

    /**
     * Consultation requests addressed to a faculty member.
     */
    public function requestsForFaculty(int $facultyId)
    {
        return Appointment::with('student')
            ->where('faculty_id', $facultyId)
            ->orderBy('appointment_date', 'asc')
            ->get();
    }

    /**
     * Apply a faculty status change (or delete) and notify the student.
     */
    public function updateStatusByFaculty(int $facultyId, int $id, string $status): string
    {
        $appointment = Appointment::where('faculty_id', $facultyId)->findOrFail($id);

        if ($status === 'delete') {
            $appointment->delete();

            return "Appointment record #{$id} has been permanently deleted.";
        }

        $statusChanged = $appointment->status !== $status;
        if ($statusChanged) {
            $appointment->status = $status;
            $appointment->save();

            $appointment->student->notify(new StudentStatusNotification(
                "Your appointment with {$appointment->faculty->name} is now " . strtoupper($status) . '.',
                $status,
                'appointment'
            ));

            DB::afterCommit(function () use ($appointment, $status) {
                $this->sendAppointmentEmail(
                    $appointment,
                    "Your appointment status has changed to " . strtoupper($status) . '.',
                    'appointment_status_changed'
                );
            });
        }

        return "Appointment status updated to " . strtoupper($status) . "!";
    }

    /**
     * All appointments for the admin view with optional search and status filter.
     */
    public function all(?string $search, ?string $status)
    {
        $query = Appointment::with(['student', 'faculty']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'LIKE', "%{$search}%")
                    ->orWhere('description', 'LIKE', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('name', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('faculty', function ($fq) use ($search) {
                        $fq->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        return $query->orderBy('appointment_date', 'desc')->paginate(20);
    }

    /**
     * Data required to render the admin edit-appointment screen.
     *
     * @return array{appointment: Appointment, faculties: \Illuminate\Support\Collection<int, User>}
     */
    public function editAdminAppointmentData(int $id): array
    {
        return [
            'appointment' => Appointment::findOrFail($id),
            'faculties'   => User::where('role', 'faculty')->orderBy('name')->get(),
        ];
    }

    /**
     * Apply an admin edit to an appointment, notifying on a status change.
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateByAdmin(int $id, array $validated): Appointment
    {
        $appointment = Appointment::findOrFail($id);
        $statusChanged = $appointment->status !== $validated['status'];

        $appointment->update($validated);

        if ($statusChanged) {
            $appointment->student->notify(new StudentStatusNotification(
                "An administrator updated your appointment status to " . strtoupper($appointment->status) . '.',
                $appointment->status,
                'appointment'
            ));

            DB::afterCommit(function () use ($appointment) {
                $this->sendAppointmentEmail(
                    $appointment,
                    "An administrator updated your appointment status to " . strtoupper($appointment->status) . '.',
                    'appointment_status_changed'
                );
            });
        }

        return $appointment;
    }

    private function sendAppointmentEmail(Appointment $appointment, string $intro, string $event): void
    {
        $appointment->loadMissing(['student', 'faculty']);
        $student = $appointment->student;

        if (!$student) {
            return;
        }

        $facultyName = $appointment->faculty
            ? $appointment->faculty->name
            : 'To be assigned';
        $body = implode("\n", array_filter([
            "Hello {$student->name},",
            '',
            $intro,
            '',
            'Appointment date: ' . Carbon::parse($appointment->appointment_date)->format('F j, Y'),
            'Time: ' . $appointment->time_slot,
            'Faculty: ' . $facultyName,
            'Consultation type: ' . $appointment->consultation_type,
            'Reason: ' . $appointment->reason,
            $appointment->description ? 'Details: ' . $appointment->description : null,
            'Status: ' . strtoupper($appointment->status),
        ], static fn (?string $line): bool => $line !== null));

        $this->studentEmailService->send(
            $student,
            $event === 'appointment_booked'
                ? 'Appointment request received'
                : 'Appointment status updated',
            $body,
            $event
        );
    }
}