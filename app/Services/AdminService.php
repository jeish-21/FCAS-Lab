<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\StudentStatusNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminService
{
    public function __construct(
        private readonly StudentEmailService $studentEmailService
    ) {
    }

    /**
     * Aggregate the dashboard statistics.
     *
     * @return array<string, int>
     */
    public function dashboardStats(): array
    {
        return [
            'total_users'          => User::count(),
            'faculty_members'      => User::where('role', 'faculty')->count(),
            'active_consultations' => Appointment::whereIn('status', ['pending', 'approved', 'confirmed'])->count(),
            'open_tickets'         => SupportTicket::where('status', 'open')->count(),
        ];
    }

    /**
     * The most recently created users.
     */
    public function recentUsers(int $take = 5)
    {
        return User::orderBy('created_at', 'desc')->take($take)->get();
    }

    /**
     * The full payload required by the admin dashboard view.
     *
     * @return array{stats: array<string, int>, recentUsers: \Illuminate\Support\Collection<int, User>}
     */
    public function dashboardData(): array
    {
        return [
            'stats'       => $this->dashboardStats(),
            'recentUsers' => $this->recentUsers(5),
        ];
    }

    /**
     * Resolve a user by id.
     */
    public function user(int $id): User
    {
        return User::findOrFail($id);
    }

    /**
     * Resolve a student by id.
     */
    public function student(int $id): User
    {
        return User::where('role', 'student')->findOrFail($id);
    }

    /**
     * Resolve a faculty member by id.
     */
    public function faculty(int $id): User
    {
        return User::where('role', 'faculty')->findOrFail($id);
    }

    /**
     * Users awaiting verification.
     */
    public function pendingUsers()
    {
        return User::where('status', 'pending')
            ->orWhereNull('status')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Users that have already been verified (approved or rejected).
     */
    public function verifiedUsers()
    {
        return User::whereIn('status', ['approved', 'rejected'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Approve a user account, notifying students of the status change.
     */
    public function approveUser(int $id): User
    {
        $user = User::findOrFail($id);

        if ($user->role === 'student' && !$this->hasValidCor($user)) {
            throw ValidationException::withMessages([
                'cor' => 'A COR document must be available for review before approving this student.',
            ]);
        }
        if ($user->role === 'faculty' && !$this->hasValidCor($user)) {
            throw ValidationException::withMessages([
                'proof' => 'Proof of faculty status must be available for review before approving this faculty account.',
            ]);
        }

        $user->status = 'approved';
        $user->save();

        $this->notifyStudent($user, 'approved');

        return $user;
    }

    /**
     * Reject a user account, notifying students of the status change.
     */
    public function rejectUser(int $id): User
    {
        $user = User::findOrFail($id);

        $user->status = 'rejected';
        $user->save();

        $this->notifyStudent($user, 'rejected');

        return $user;
    }

    /**
     * Apply an admin edit to a user and notify on a relevant status change.
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateUser(int $id, array $validated): User
    {
        $user = User::findOrFail($id);
        $previousStatus = $user->status;

        $user->update($validated);

        if ($user->role === 'student'
            && $previousStatus !== $user->status
            && in_array($user->status, ['approved', 'rejected'], true)) {
            $this->notifyStudent($user, $user->status);
        }

        return $user;
    }

    /**
     * A student's COR document is required before approval.
     */
    public function hasValidCor(User $user): bool
    {
        return in_array($user->role, ['student', 'faculty'], true)
            && $user->cor_path
            && Storage::disk('local')->exists($user->cor_path);
    }

    /**
     * Resolve the stored COR path for a student, or null when missing.
     */
    public function corPath(User $user): ?string
    {
        if (!$user->cor_path || !Storage::disk('local')->exists($user->cor_path)) {
            return null;
        }

        return $user->cor_path;
    }

    /**
     * Faculty directory with optional search and department filter.
     */
    public function facultyDirectory(?string $search, ?string $department)
    {
        $query = User::where('role', 'faculty');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('designation', 'LIKE', "%{$search}%");
            });
        }

        if (!empty($department)) {
            $query->where('department', $department);
        }

        return $query->orderBy('name', 'asc')->paginate(20);
    }

    /**
     * Student roster with optional search and course filter.
     */
    public function studentRoster(?string $search, ?string $course)
    {
        $query = User::where('role', 'student');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('student_id', 'LIKE', "%{$search}%");
            });
        }

        if (!empty($course)) {
            $query->where('course', $course);
        }

        return $query->orderBy('name', 'asc')->paginate(20);
    }

    private function notifyStudent(User $user, string $status): void
    {
        if ($user->role !== 'student') {
            return;
        }

        $message = $status === 'approved'
            ? 'Your student registration has been approved. You can now book appointments.'
            : 'Your student registration was rejected. Please contact the System Admin for assistance.';

        $user->notify(new StudentStatusNotification($message, $status, 'account'));

        DB::afterCommit(function () use ($user, $status, $message) {
            $this->studentEmailService->send(
                $user,
                'Registration ' . $status,
                "Hello {$user->name},\n\n{$message}",
                'registration_' . $status
            );
        });
    }
}