<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\AdminFacultyScheduleRequest;
use App\Services\AdminService;
use App\Services\FacultyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function __construct(
        protected AdminService $adminService
    ) {}

    /**
     * ==========================================
     * ADMIN DASHBOARD & USER MANAGEMENT METHODS
     * ==========================================
     */

    // 1. Ipakita ang Admin Dashboard nga adunay mga estadistika ug recent users
    public function dashboard()
    {
        return view('admin.dashboard', $this->adminService->dashboardData());
    }

    // 2. Ipakita ang User Management (Pending ug Verified users)
    public function userManagement()
    {
        $pendingUsers = $this->adminService->pendingUsers();
        $verifiedUsers = $this->adminService->verifiedUsers();

        return view('admin.user-management', compact('pendingUsers', 'verifiedUsers'));
    }

    // 3. I-approve ang Account sa User
    public function approveUser($id)
    {
        $user = $this->adminService->approveUser((int) $id);

        return back()->with('success', "Account for {$user->name} has been APPROVED successfully!");
    }

    // 4. I-reject ang Account sa User
    public function rejectUser($id)
    {
        $user = $this->adminService->rejectUser((int) $id);

        return back()->with('success', "Account for {$user->name} has been REJECTED.");
    }

    public function editUser($id)
    {
        $user = $this->adminService->user((int) $id);

        return view('admin.edit-user', compact('user'));
    }

    public function updateUser(UpdateUserRequest $request, $id)
    {
        $user = $this->adminService->updateUser((int) $id, $request->validated());

        return redirect()->route('admin.user-management')
            ->with('success', "User profile for {$user->name} has been updated.");
    }

    public function downloadCor($id)
    {
        $user = $this->adminService->user((int) $id);
        $path = $this->adminService->corPath($user);
        abort_unless($path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404, 'Verification document not found.');

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        if ($user->role === 'faculty') {
            $filename = 'faculty-proof-' . $user->id . ($extension ? '.' . $extension : '');
        } else {
            $filename = 'student-' . $user->student_id . '-cor' . ($extension ? '.' . $extension : '');
        }

        return $disk->response($path, $filename, [], 'inline');
    }


    /**
     * ==========================================
     * DIRECTORIES & ROSTERS METHODS
     * ==========================================
     */

    // 5. Faculty Directory (Naa'y search ug department filter)
    public function facultyDirectory(Request $request)
    {
        $search = $request->input('search');
        $department = $request->input('department');

        $faculties = $this->adminService->facultyDirectory($search, $department);

        return view('admin.faculty-directory', compact('faculties', 'search', 'department'));
    }

    public function facultySchedule($id, FacultyService $facultyService)
    {
        $faculty = $this->adminService->faculty((int) $id);
        $schedules = $facultyService->schedules($faculty->id);

        return view('admin.faculty-schedule', compact('faculty', 'schedules'));
    }

    public function updateFacultySchedule(
        AdminFacultyScheduleRequest $request,
        $id,
        FacultyService $facultyService
    ) {
        $faculty = $this->adminService->faculty((int) $id);
        $message = $facultyService->saveSchedule($faculty->id, $request->validated());

        return redirect()->route('admin.faculty-schedule', $faculty->id)
            ->with('success', "{$message} Faculty: {$faculty->name}");
    }

    // 6. Student Roster (Naa'y search ug course filter)
    public function studentRoster(Request $request)
    {
        $search = $request->input('search');
        $course = $request->input('course');

        $students = $this->adminService->studentRoster($search, $course);

        return view('admin.student-roster', compact('students', 'search', 'course'));
    }
}