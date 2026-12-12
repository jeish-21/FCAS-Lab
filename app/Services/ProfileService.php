<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class ProfileService
{
    /**
     * Apply a faculty profile update.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFaculty(User $user, array $data): void
    {
        $user->name = $data['name'];

        if (!empty($data['department'])) {
            $user->department = $data['department'];
        }

        if (!empty($data['designation'])) {
            $user->designation = $data['designation'];
        }

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
    }

    /**
     * Apply a student profile update.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateStudent(User $user, array $data): void
    {
        $user->name = $data['name'];

        if (!empty($data['student_id'])) {
            $user->student_id = $data['student_id'];
        }

        if (!empty($data['course'])) {
            $user->course = $data['course'];
        }

        if (!empty($data['department'])) {
            $user->department = $data['department'];
        }

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
    }
}