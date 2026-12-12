<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookAppointmentRequest;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StudentAppointmentController extends Controller
{
    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    public function create(Request $request)
    {
        $request->validate([
            'appointment_date' => 'sometimes|date_format:Y-m-d',
            'faculty_id' => 'sometimes|integer',
        ]);

        $data = $this->appointmentService->bookingData([
            'search'           => $request->input('search'),
            'department'       => $request->input('department'),
            'faculty_id'       => $request->input('faculty_id'),
            'appointment_date' => $request->input('appointment_date'),
        ]);

        return view('student.book-appointment', array_merge($data, [
            'search'     => $request->input('search'),
            'department' => $request->input('department'),
            'canBook'    => $this->appointmentService->studentCanBook(Auth::user()),
        ]));
    }

    public function store(BookAppointmentRequest $request)
    {
        /** @var \App\Models\User $student */
        $student = Auth::user();

        $booked = $this->appointmentService->book(
            $student,
            (int) $request->input('faculty_id'),
            $request->input('appointment_date'),
            $request->input('time_slot'),
            $request->only(['reason', 'description', 'consultation_type'])
        );

        if (!$booked) {
            return redirect()->route('student.dashboard')
                ->withErrors(['booking' => 'Your account must be approved before you can book an appointment.']);
        }

        return redirect()->route('student.my-appointments')->with('success', 'Appointment requested successfully!');
    }

    public function availabilitySlots(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'faculty_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'faculty')],
            'appointment_date' => 'required|date_format:Y-m-d',
        ]);

        $slots = $this->appointmentService->availability(
            (int) $validated['faculty_id'],
            $validated['appointment_date']
        );

        return response()->json(['slots' => $slots]);
    }

    public function myAppointments()
    {
        $studentId = Auth::id();

        $upcomingAppointments = $this->appointmentService->upcomingForStudent($studentId);
        $pastAppointments = $this->appointmentService->pastForStudent($studentId);
        $stats = $this->appointmentService->studentStats($studentId, $upcomingAppointments->count());

        return view('student.my-appointments', compact('upcomingAppointments', 'pastAppointments', 'stats'));
    }

    public function consultationLogs()
    {
        $logs = $this->appointmentService->consultationLogs(Auth::id());

        return view('student.consultation-logs', compact('logs'));
    }
}
