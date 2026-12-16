<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentIntegrationController extends Controller
{
    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:255'],
            'email_address' => ['required', 'email', 'max:255'],
            'year_level' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The student integration payload is invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $studentId = trim($validated['student_id']);
        $email = Str::lower(trim($validated['email_address']));
        $name = trim($validated['full_name']);
        $yearLevel = (int) $validated['year_level'];

        $result = DB::transaction(function () use ($studentId, $email, $name, $yearLevel) {
            $byStudentId = User::where('student_id', $studentId)->lockForUpdate()->first();
            $byEmail = User::whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();

            if ($byStudentId && $byStudentId->role !== 'student') {
                throw ValidationException::withMessages([
                    'student_id' => 'This student ID belongs to a non-student account.',
                ]);
            }

            if ($byEmail && $byEmail->role !== 'student') {
                throw ValidationException::withMessages([
                    'email_address' => 'This email belongs to a non-student account.',
                ]);
            }

            $student = $byStudentId ?? $byEmail;

            if ($student) {
                if ($student->student_id !== $studentId
                    && User::where('student_id', $studentId)->whereKeyNot($student->id)->exists()) {
                    throw ValidationException::withMessages([
                        'student_id' => 'This student ID is already assigned to another account.',
                    ]);
                }

                if (Str::lower($student->email) !== $email
                    && User::whereRaw('LOWER(email) = ?', [$email])->whereKeyNot($student->id)->exists()) {
                    throw ValidationException::withMessages([
                        'email_address' => 'This email is already assigned to another account.',
                    ]);
                }

                $student->update([
                    'name' => $name,
                    'student_id' => $studentId,
                    'email' => $email,
                    'role' => 'student',
                    'year_level' => $yearLevel,
                ]);

                return ['student' => $student, 'action' => 'updated'];
            }

            if (User::where('student_id', $studentId)->exists()) {
                throw ValidationException::withMessages([
                    'student_id' => 'This student ID is already registered.',
                ]);
            }

            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages([
                    'email_address' => 'This email is already registered.',
                ]);
            }

            $student = User::create([
                'name' => $name,
                'student_id' => $studentId,
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
                'role' => 'student',
                'status' => 'pending',
                'year_level' => $yearLevel,
            ]);

            return ['student' => $student, 'action' => 'created'];
        });

        return response()->json([
            'student_code' => $result['student']->student_id,
            'name' => $result['student']->name,
            'email' => $result['student']->email,
            'year' => $result['student']->year_level,
            'action' => $result['action'],
        ], $result['action'] === 'created' ? 201 : 200);
    }
}
