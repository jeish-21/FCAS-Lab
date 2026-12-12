<?php

namespace App\Http\Controllers;

use App\Services\StudentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentController extends Controller
{
    public function __construct(
        protected StudentService $studentService
    ) {}

    /**
     * ==========================================
     * STUDENT DASHBOARD METHOD
     * ==========================================
     */

    // 1. Ipakita ang Student Dashboard
    public function dashboard()
    {
        $data = $this->studentService->dashboardData(Auth::id());

        return view('student.dashboard', $data);
    }

    public function markNotificationRead($id)
    {
        $this->studentService->markNotificationRead(Auth::id(), $id);

        return back();
    }


    /**
     * ==========================================
     * FACULTY AVAILABILITY METHOD (STUDENT SIDE)
     * ==========================================
     */

    // 2. Ipakita ang Faculty Availability para sa mga Estudyante
    public function facultyAvailability(Request $request)
    {
        $selectedDate = $request->input('date', now()->format('Y-m-d'));

        $faculties = $this->studentService->facultyAvailability($selectedDate);

        return view('student.faculty-availability', compact('faculties', 'selectedDate'));
    }
}