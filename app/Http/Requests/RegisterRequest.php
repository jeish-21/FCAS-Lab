<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $role = $this->route('role') === 'faculty' ? 'faculty' : 'student';

        return [
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'student_id' => $role === 'student' ? 'required|string|max:255' : 'nullable|string|max:255',
            'email'      => 'required|string|max:255',
            'password'   => 'required|string|min:6|confirmed',
            'cor'        => $role === 'student'
                ? 'required|file|mimes:pdf,jpg,jpeg,png,webp,gif|max:10240'
                : 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,gif|max:10240',
            'proof'      => $role === 'faculty'
                ? 'required|file|mimes:pdf,jpg,jpeg,png,webp,gif|max:10240'
                : 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,gif|max:10240',
        ];
    }
}