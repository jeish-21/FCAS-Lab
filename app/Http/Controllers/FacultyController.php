<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacultyScheduleRequest;
use App\Services\FacultyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FacultyController extends Controller
{
    public function __construct(
        protected FacultyService $facultyService
    ) {}

    /**
     * ==========================================
     * FACULTY DASHBOARD & PROFILE METHODS
     * ==========================================
     */

    // 1. Ipakita ang Faculty Dashboard
    public function dashboard()
    {
        return view('faculty.dashboard');
    }

    // 2. Ipakita ang Faculty Profile Settings Page
    public function profileSettings()
    {
        return view('faculty.profile-settings');
    }


    /**
     * ==========================================
     * FACULTY SCHEDULE MANAGEMENT METHODS
     * ==========================================
     */

    // 3. Ipakita ang Master Schedules ug Active Student Appointments
    public function mySchedule()
    {
        $data = $this->facultyService->scheduleOverview(Auth::id());

        return view('faculty.my-schedule', $data);
    }

    // 4. I-save, I-update, o I-clear ang Schedule Slot
    public function saveSchedule(FacultyScheduleRequest $request)
    {
        $message = $this->facultyService->saveSchedule(Auth::id(), $request->validated());

        return back()->with('success', $message);
    }


    /**
     * ==========================================
     * FACULTY STUDENT MANAGEMENT METHODS
     * ==========================================
     */

    // 5. Ipakita ang Student Management list uban ang search ug total consultations
    public function studentManagement(Request $request)
    {
        $search = $request->input('search');

        $students = $this->facultyService->studentManagement($search, Auth::id());

        return view('faculty.student-management', compact('students', 'search'));
    }
}