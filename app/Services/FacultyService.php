<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\FacultySchedule;
use App\Models\User;
use Carbon\Carbon;

class FacultyService
{
    /**
     * The faculty member's schedule overview: master schedules + active appointments.
     *
     * @return array{schedules: \Illuminate\Support\Collection, approvedAppointments: \Illuminate\Support\Collection}
     */
    public function scheduleOverview(int $facultyId): array
    {
        return [
            'schedules'            => $this->schedules($facultyId),
            'approvedAppointments' => $this->activeAppointments($facultyId),
        ];
    }

    /**
     * The faculty member's master schedules.
     */
    public function schedules(int $facultyId)
    {
        return FacultySchedule::where('faculty_id', $facultyId)->get();
    }

    /**
     * Active (non-cancelled/non-rejected) student appointments for the faculty.
     */
    public function activeAppointments(int $facultyId)
    {
        return Appointment::with('student')
            ->where('faculty_id', $facultyId)
            ->whereIn('status', ['pending', 'approved', 'confirmed', 'accepted'])
            ->get();
    }

    /**
     * Create, update or clear a single schedule slot. Returns a status message.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSchedule(int $facultyId, array $data): string
    {
        $slotType     = $data['slot_type'];
        $scheduleDate = $data['schedule_date'] ?? null;
        $timeSlot     = $data['time_slot'];
        $dayOfWeek    = $scheduleDate
            ? Carbon::parse($scheduleDate)->format('D')
            : ($data['day_of_week'] ?? null);

        if ($slotType === 'Empty' || $slotType === 'Clear') {
            $query = FacultySchedule::where('faculty_id', $facultyId)
                ->where('time_slot', $timeSlot);

            if ($scheduleDate) {
                $query->whereDate('schedule_date', $scheduleDate);
            } else {
                $query->whereNull('schedule_date')->where('day_of_week', $dayOfWeek);
            }

            $query->delete();

            return 'Schedule slot cleared and set to Empty!';
        }

        FacultySchedule::updateOrCreate(
            $scheduleDate ? [
                'faculty_id'    => $facultyId,
                'schedule_date' => $scheduleDate,
                'time_slot'     => $timeSlot,
            ] : [
                'faculty_id'    => $facultyId,
                'schedule_date' => null,
                'day_of_week'   => $dayOfWeek,
                'time_slot'     => $timeSlot,
            ],
            [
                'day_of_week'  => $dayOfWeek,
                'slot_type'    => $slotType,
                'title'        => $data['title'] ?? $slotType,
                'is_available' => $slotType === 'Consultation',
            ]
        );

        return 'Schedule slot updated successfully!';
    }

    /**
     * Students with their total consultation count for this faculty member.
     */
    public function studentManagement(?string $search, int $facultyId)
    {
        $query = User::where('role', 'student');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('student_id', 'LIKE', "%{$search}%")
                    ->orWhere('course', 'LIKE', "%{$search}%");
            });
        }

        return $query->orderBy('name', 'asc')
            ->withCount(['studentAppointments as total_consultations' => function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            }])
            ->get();
    }
}