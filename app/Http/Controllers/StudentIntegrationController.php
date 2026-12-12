<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StudentIntegrationController extends Controller
{
    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'student_id' => ['required', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:255'],
            'email_address' => ['required', 'email', 'max:255'],
            'year_level' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The student integration payload is invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        return response()->json([
            'student_code' => $validated['student_id'],
            'name' => $validated['full_name'],
            'email' => $validated['email_address'],
            'year' => (int) $validated['year_level'],
        ]);
    }
}
