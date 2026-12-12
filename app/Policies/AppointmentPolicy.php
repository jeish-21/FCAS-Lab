<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    /**
     * Whether the user can view any appointment.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Whether the user can view the appointment.
     */
    public function view(User $user, Appointment $appointment): bool
    {
        return $user->id === $appointment->student_id
            || $user->id === $appointment->faculty_id
            || $this->isAdmin($user);
    }

    /**
     * Whether the user can create an appointment.
     */
    public function create(User $user): bool
    {
        return $user->role === 'student';
    }

    /**
     * Whether the user (faculty owner or admin) can update the appointment.
     */
    public function update(User $user, Appointment $appointment): bool
    {
        return $user->id === $appointment->faculty_id || $this->isAdmin($user);
    }

    /**
     * Whether the user (faculty owner or admin) can delete the appointment.
     */
    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->id === $appointment->faculty_id || $this->isAdmin($user);
    }

    /**
     * Whether the user can manage (admin-edit) any appointment.
     */
    public function manage(User $user, Appointment $appointment): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        return in_array($user->role, ['admin', 'superadmin'], true);
    }
}