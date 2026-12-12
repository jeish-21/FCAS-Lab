<?php

namespace App\Services;

use App\Mail\StudentNoticeMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class StudentEmailService
{
    public function send(User $student, string $subject, string $body, string $event): void
    {
        try {
            Mail::to($student->email)->send(new StudentNoticeMail($subject, $body));
        } catch (Throwable $exception) {
            $error = $exception->getMessage();

            foreach ([
                config('mail.mailers.smtp.password'),
                config('services.resend.key'),
                config('mail.mailers.smtp.username'),
                config('mail.from.address'),
                $student->email,
            ] as $sensitiveValue) {
                if (is_string($sensitiveValue) && $sensitiveValue !== '') {
                    $error = str_replace($sensitiveValue, '[redacted]', $error);
                }
            }

            Log::warning('Student email delivery failed.', [
                'event' => $event,
                'exception' => $exception::class,
                'error' => substr($error, 0, 500),
            ]);
        }
    }
}
