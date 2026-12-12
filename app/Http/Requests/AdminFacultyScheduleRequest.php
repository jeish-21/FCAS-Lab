<?php

namespace App\Http\Requests;

use App\Services\AppointmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminFacultyScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'day_of_week' => ['required_without:schedule_date', 'nullable', Rule::in(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])],
            'schedule_date' => ['nullable', 'date_format:Y-m-d'],
            'time_slot' => ['required', 'string', Rule::in(app(AppointmentService::class)->timeSlots())],
            'slot_type' => ['required', Rule::in(['Unavailable', 'Clear'])],
        ];
    }
}
