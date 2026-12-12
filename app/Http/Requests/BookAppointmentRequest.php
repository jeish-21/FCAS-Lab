<?php

namespace App\Http\Requests;

use App\Enums\ConsultationType;
use App\Services\AppointmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'faculty_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'faculty')],
            'appointment_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'time_slot' => ['required', Rule::in(app(AppointmentService::class)->timeSlots())],
            'reason' => 'required|string|max:255',
            'description' => 'nullable|string',
            'consultation_type' => ['required', Rule::enum(ConsultationType::class)],
        ];
    }
}