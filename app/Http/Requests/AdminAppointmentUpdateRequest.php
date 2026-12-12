<?php

namespace App\Http\Requests;

use App\Enums\ConsultationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminAppointmentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'faculty_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'faculty')],
            'appointment_date' => 'required|date_format:Y-m-d',
            'time_slot' => 'required|string|max:100',
            'reason' => 'required|string|max:255',
            'description' => 'nullable|string',
            'consultation_type' => ['required', Rule::enum(ConsultationType::class)],
            'status' => 'required|in:pending,approved,confirmed,completed,rejected,cancelled',
        ];
    }
}