<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PartnerWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $secret = (string) config('services.classroom.webhook_secret');
        $signature = $request->header('X-Partner-Signature');

        if ($secret === '' || ! is_string($signature) || $signature === '') {
            return response()->json(['message' => 'Invalid or missing signature.'], 401);
        }

        $prefix = 'sha256=';
        if (! str_starts_with($signature, $prefix)) {
            return response()->json(['message' => 'Invalid or missing signature.'], 401);
        }

        $providedDigest = substr($signature, strlen($prefix));
        $expectedDigest = hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expectedDigest, $providedDigest)) {
            return response()->json(['message' => 'Invalid or missing signature.'], 401);
        }

        $validator = Validator::make($request->json()->all(), [
            'event' => ['required', 'string', 'max:100'],
            'payload' => ['required', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The webhook payload is invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        return response()->json([
            'accepted' => true,
            'event' => $validated['event'],
        ], 202);
    }
}
