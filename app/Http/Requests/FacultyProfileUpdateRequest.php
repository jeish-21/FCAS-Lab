<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FacultyProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'             => 'required|string|max:255',
            'department'       => 'nullable|string|max:100',
            'designation'      => 'nullable|string|max:100',
            'password'         => 'nullable|string|min:6',
            'current_password' => 'required_with:password|current_password:web',
        ];
    }
}