<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacultyAppointmentStatusRequest;
use App\Services\AppointmentService;
use Illuminate\Support\Facades\Auth;

class FacultyAppointmentController extends Controller
{
    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    public function consultationRequests()
    {
        $requests = $this->appointmentService->requestsForFaculty(Auth::id());

        return view('faculty.consultation-requests', compact('requests'));
    }

    public function update(FacultyAppointmentStatusRequest $request, $id)
    {
        $message = $this->appointmentService->updateStatusByFaculty(
            Auth::id(),
            (int) $id,
            $request->input('status')
        );

        return back()->with('success', $message);
    }
}
