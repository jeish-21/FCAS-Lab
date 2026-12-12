<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminAppointmentUpdateRequest;
use App\Services\AppointmentService;
use Illuminate\Http\Request;

class AdminAppointmentController extends Controller
{
    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $appointments = $this->appointmentService->all($search, $status);

        return view('admin.all-appointments', compact('appointments', 'search', 'status'));
    }

    public function edit($id)
    {
        return view('admin.edit-appointment', $this->appointmentService->editAdminAppointmentData((int) $id));
    }

    public function update(AdminAppointmentUpdateRequest $request, $id)
    {
        $this->appointmentService->updateByAdmin((int) $id, $request->validated());

        return redirect()->route('admin.all-appointments')->with('success', 'Appointment record updated successfully.');
    }
}
