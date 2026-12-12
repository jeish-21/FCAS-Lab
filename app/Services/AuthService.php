<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Normalize a raw email input into the canonical @ssct.edu.ph address.
     */
    public function normalizeEmail(string $emailInput): string
    {
        $username = str_replace('@ssct.edu.ph', '', trim($emailInput));

        return $username . '@ssct.edu.ph';
    }

    /**
     * Verify credentials and return the authenticated user, or null on failure.
     */
    public function attempt(string $fullEmail, string $password): ?User
    {
        if (!Auth::attempt(['email' => $fullEmail, 'password' => $password])) {
            return null;
        }

        /** @var \App\Models\User $user */
        return Auth::user();
    }

    /**
     * Evaluate a verified user's login eligibility and destination.
     *
     * @return array{allowed: bool, redirect: ?string, error: ?string}
     */
    public function evaluateLogin(User $user, string $loginRole): array
    {
        // Admin and Superadmin bypass verification check.
        if ($user->role === 'admin' || $user->role === 'superadmin') {
            return ['allowed' => true, 'redirect' => 'admin.dashboard', 'error' => null];
        }

        // Account status check for Student and Faculty.
        if ($user->status === 'pending' || empty($user->status)) {
            return [
                'allowed'  => false,
                'redirect' => null,
                'error'    => 'Your account registration is currently PENDING and needs to be approved by the System Admin before you can log in.',
            ];
        }

        if ($user->status === 'rejected') {
            return [
                'allowed'  => false,
                'redirect' => null,
                'error'    => 'Your account registration request has been REJECTED by the System Admin.',
            ];
        }

        // Status Approved - sync role & redirect access.
        $redirect = ($loginRole === 'faculty' || $user->role === 'faculty')
            ? 'faculty.dashboard'
            : 'student.dashboard';

        return ['allowed' => true, 'redirect' => $redirect, 'error' => null];
    }

    /**
     * Ensure the email and student id are not already registered.
     */
    public function validateRegistration(string $fullEmail, ?string $studentId): void
    {
        if (User::where('email', $fullEmail)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'The email ' . $fullEmail . ' is already registered in the system. Please use a different email address.',
            ]);
        }

        if (!empty($studentId) && User::where('student_id', $studentId)->exists()) {
            throw ValidationException::withMessages([
                'student_id' => 'Sorry, this Student ID is already registered. Please check the number or contact the System Admin for help.',
            ]);
        }
    }

    /**
     * Build the display name from the given first/last name or fallback name.
     */
    public function resolveName(?string $firstName, ?string $lastName, ?string $fallback): string
    {
        $firstName = trim((string) $firstName);
        $lastName = trim((string) $lastName);

        if ($firstName !== '' || $lastName !== '') {
            return trim($firstName . ' ' . $lastName);
        }

        return trim((string) ($fallback ?? 'Registered User'));
    }

    /**
     * Ensure the email and student id are available before any side effects.
     *
     * @param  array<string, mixed>  $input
     */
    public function assertRegistrable(array $input): void
    {
        $fullEmail = $this->normalizeEmail($input['email'] ?? '');
        $studentId = $input['student_id'] ?? $input['id_number'] ?? $input['student_no'] ?? null;

        $this->validateRegistration($fullEmail, $studentId);
    }

    /**
     * Build the pending-user attributes from raw form input.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function makeRegistrationAttributes(array $input, string $role, ?string $corPath): array
    {
        $fullEmail = $this->normalizeEmail($input['email'] ?? '');
        $studentId = $input['student_id'] ?? $input['id_number'] ?? $input['student_no'] ?? null;

        return [
            'name'        => $this->resolveName(
                $input['first_name'] ?? null,
                $input['last_name'] ?? null,
                $input['name'] ?? null
            ),
            'student_id'  => $studentId,
            'course'      => $input['course'] ?? $input['program'] ?? null,
            'department'  => $input['department'] ?? $input['college'] ?? 'College of Computer Studies',
            'designation' => $input['designation'] ?? $input['position'] ?? null,
            'cor_path'    => $corPath,
            'email'       => $fullEmail,
            'password'    => Hash::make($input['password'] ?? ''),
            'role'        => $role,
            'status'      => 'pending',
        ];
    }

    /**
     * Persist a new pending user account.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createUser(array $attributes): User
    {
        return User::create($attributes);
    }
}