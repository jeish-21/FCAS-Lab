<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacultyProfileUpdateRequest;
use App\Http\Requests\StudentProfileUpdateRequest;
use App\Services\ProfileService;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function __construct(
        protected ProfileService $profileService
    ) {}

    /**
     * ==========================================
     * FACULTY PROFILE METHODS
     * ==========================================
     */

    // 1. I-update ang Profile sa Faculty
    public function facultyUpdate(FacultyProfileUpdateRequest $request)
    {
        $this->profileService->updateFaculty(Auth::user(), $request->validated());

        return back()->with('success', 'Profile updated successfully!');
    }


    /**
     * ==========================================
     * STUDENT PROFILE METHODS
     * ==========================================
     */

    // 2. I-update ang Profile sa Student
    public function studentUpdate(StudentProfileUpdateRequest $request)
    {
        $this->profileService->updateStudent(Auth::user(), $request->validated());

        return back()->with('success', 'Profile updated successfully!');
    }
}