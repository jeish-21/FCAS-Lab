<?php

namespace App\Http\Requests;

use App\Enums\SlotType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacultyScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'day_of_week' => 'required_without:schedule_date|nullable|in:Mon,Tue,Wed,Thu,Fri,Sat,Sun',
            'schedule_date' => 'nullable|date_format:Y-m-d',
            'time_slot'   => 'required|string',
            'slot_type'   => ['required', Rule::enum(SlotType::class)],
        ];
    }
}