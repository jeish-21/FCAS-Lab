<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentService
{
    /**
     * Assemble the data required by the student dashboard.
     *
     * @return array<string, mixed>
     */
    public function dashboardData(int $studentId): array
    {
        $user = User::findOrFail($studentId);

        $upcomingAppointment = Appointment::with('faculty')
            ->where('student_id', $studentId)
            ->whereIn('status', ['approved', 'confirmed', 'pending'])
            ->where('appointment_date', '>=', now()->format('Y-m-d'))
            ->orderBy('appointment_date', 'asc')
            ->first();

        $faculties = User::where('role', 'faculty')
            ->orderBy('name', 'asc')
            ->take(10)
            ->get();

        $pendingCount = Appointment::where('student_id', $studentId)
            ->where('status', 'pending')
            ->count();

        $announcements = collect();
        if (Schema::hasTable('announcements')) {
            $announcements = DB::table('announcements')
                ->orderBy('created_at', 'desc')
                ->take(2)
                ->get();
        }

        return [
            'upcomingAppointment'      => $upcomingAppointment,
            'faculties'                => $faculties,
            'pendingCount'             => $pendingCount,
            'announcements'            => $announcements,
            'notifications'            => $user->notifications()->latest()->take(5)->get(),
            'unreadNotificationCount'  => $user->unreadNotifications()->count(),
        ];
    }

    /**
     * Mark one of the user's notifications as read.
     */
    public function markNotificationRead(int $userId, string $notificationId): void
    {
        User::findOrFail($userId)
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail()
            ->markAsRead();
    }

    /**
     * Faculty list with their per-day appointment load for the given date.
     */
    public function facultyAvailability(string $selectedDate): Collection
    {
        $faculties = User::where('role', 'faculty')
            ->orderBy('name', 'asc')
            ->get();

        $counts = Appointment::whereIn('faculty_id', $faculties->pluck('id'))
            ->whereDate('appointment_date', $selectedDate)
            ->whereIn('status', ['pending', 'approved', 'confirmed', 'completed'])
            ->select('faculty_id', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('faculty_id')
            ->pluck('aggregate', 'faculty_id');

        foreach ($faculties as $faculty) {
            $faculty->today_count = (int) ($counts[$faculty->id] ?? 0);
            $faculty->max_slots = $faculty->max_slots ?? 5;
        }

        return $faculties;
    }
}