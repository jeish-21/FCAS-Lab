<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FacultySupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject' => 'required|string',
            'message' => 'required|string',
            'category' => 'nullable|string',
        ];
    }
}