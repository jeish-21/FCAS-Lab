<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacultyAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'target_audience' => [
                'required',
                'string',
                Rule::in([
                    'All Students & Advisees',
                    'BSIT - 3A',
                    'BSIT - 3B',
                    'Advisees Only',
                ]),
            ],
            'content' => 'required|string',
        ];
    }
}
