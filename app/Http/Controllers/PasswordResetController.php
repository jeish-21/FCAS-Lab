<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetMail;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PasswordResetController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    public function showRequestForm()
    {
        return view('auth.forgot-password');
    }

    public function submitRequest(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'max:255'],
        ]);

        $email = $this->authService->normalizeEmail(trim($request->input('email')));
        $action = $request->input('action', 'submit');
        $resetRequest = null;
        $user = null;

        DB::transaction(function () use ($email, $action, &$resetRequest, &$user) {
            $user = User::where('email', $email)->lockForUpdate()->first();
            if (! $user) {
                return;
            }

            $existing = PasswordResetRequest::where('user_id', $user->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (! $existing) {
                $existing = PasswordResetRequest::where('user_id', $user->id)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                $canSubmit = $action !== 'check_status'
                    && (! $existing
                        || $existing->status === 'rejected'
                        || ($existing->status === 'approved' && ! $existing->isApprovedAndValid()));

                if ($canSubmit) {
                    $resetRequest = PasswordResetRequest::create([
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'name' => $user->name,
                        'role' => $user->role,
                        'status' => 'pending',
                    ]);
                }
            }
        });

        if ($user && $action === 'submit' && $resetRequest) {
            $this->mailAdminRequestNotification($resetRequest);
        }

        if ($user && $action === 'submit') {
            $latestRequest = PasswordResetRequest::where('user_id', $user->id)->orderByDesc('id')->first();
            if ($latestRequest && $latestRequest->status === 'rejected') {
                return back()->with(
                    'info',
                    'Your previous password reset request was not approved. Please contact the SNSU department administrator.'
                );
            }
            if ($latestRequest && $latestRequest->status === 'approved' && $latestRequest->isApprovedAndValid()) {
                return back()->with(
                    'success',
                    'Your password reset request was approved. Use Check if Approved to receive a secure reset link.'
                );
            }
            if ($latestRequest && $latestRequest->status === 'pending') {
                return back()->with(
                    'success',
                    'Your password reset request is still pending administrator approval.'
                );
            }
            return back()->with(
                'success',
                'If this email belongs to a registered account, your password reset request has been submitted. Please wait for administrator approval.'
            );
        }

        if ($user && $action === 'check_status') {
            $latestRequest = PasswordResetRequest::where('user_id', $user->id)->orderByDesc('id')->first();

            if ($latestRequest && $latestRequest->status === 'rejected') {
                return back()->with(
                    'info',
                    'Your password reset request was not approved. Please contact the SNSU department administrator.'
                );
            }

            if ($latestRequest && $latestRequest->status === 'pending') {
                return back()->with(
                    'info',
                    'Your password reset request is still pending administrator approval.'
                );
            }

            if ($latestRequest && $latestRequest->status === 'approved' && $latestRequest->isApprovedAndValid()) {
                $token = $this->issueFreshResetToken($latestRequest);
                $resetUrl = route('password.reset', ['token' => $token, 'email' => $latestRequest->email]);

                $this->mailResetNotice(
                    $latestRequest,
                    'Password Reset Authorization',
                    'Your approved password reset authorization is ready. Open this secure, single-use link within '
                        . (int) config('password-reset.approval_ttl_minutes', 60)
                        . ' minutes:' . "\n\n" . $resetUrl
                );

                return redirect()->route('password.reset', [
                    'token' => $token,
                    'email' => $latestRequest->email,
                ]);
            }

            return back()->with(
                'info',
                'There is no active approved password reset request for this email.'
            );
        }

        return back()->with(
            'success',
            'If this email belongs to a registered account, your password reset request has been submitted. Please wait for administrator approval.'
        );
    }

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $requests = PasswordResetRequest::with(['user', 'reviewer'])
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.password-reset-requests', compact('requests', 'status'));
    }

    public function approve(Request $request, PasswordResetRequest $passwordResetRequest)
    {
        $approvedRequest = null;
        $token = null;

        DB::transaction(function () use ($request, $passwordResetRequest, &$approvedRequest, &$token) {
            $locked = PasswordResetRequest::whereKey($passwordResetRequest->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'request' => 'This password reset request has already been processed.',
                ]);
            }

            $token = Str::random(64);
            $expiresAt = now()->addMinutes((int) config('password-reset.approval_ttl_minutes', 60));

            $locked->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'reset_token_hash' => hash('sha256', $token),
                'approved_at' => now(),
                'expires_at' => $expiresAt,
                'used_at' => null,
            ]);

            $approvedRequest = $locked;
        });

        $resetUrl = route('password.reset', ['token' => $token, 'email' => $approvedRequest->email]);
        $this->mailResetNotice(
            $approvedRequest,
            'Password Reset Request Approved',
            'Your password reset request has been approved. You may reset your password using this secure, single-use link within '
                . (int) config('password-reset.approval_ttl_minutes', 60)
                . ' minutes:' . "\n\n" . $resetUrl
        );

        return back()->with('success', 'Password reset request approved and the user has been notified.');
    }

    public function reject(Request $request, PasswordResetRequest $passwordResetRequest)
    {
        DB::transaction(function () use ($request, $passwordResetRequest) {
            $locked = PasswordResetRequest::whereKey($passwordResetRequest->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'request' => 'This password reset request has already been processed.',
                ]);
            }

            $locked->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'reset_token_hash' => null,
                'approved_at' => null,
                'expires_at' => null,
                'used_at' => null,
            ]);
        });

        $this->mailResetNotice(
            $passwordResetRequest->fresh(),
            'Password Reset Request Not Approved',
            'Your password reset request was not approved. Please contact the SNSU Faculty Consultation & Appointment System department administrator for assistance.'
        );

        return back()->with('success', 'Password reset request rejected and the user has been notified.');
    }

    public function showResetForm(Request $request, string $token)
    {
        $resetRequest = $this->findValidResetRequest($token);
        if ($request->filled('email') && strcasecmp(trim((string) $request->query('email')), $resetRequest->email) !== 0) {
            abort(410, 'This password reset authorization is invalid or expired.');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $resetRequest->email,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $tokenHash = hash('sha256', $request->input('token'));

        DB::transaction(function () use ($request, $tokenHash) {
            $resetRequest = PasswordResetRequest::where('reset_token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if (! $resetRequest || ! $resetRequest->isApprovedAndValid()) {
                throw ValidationException::withMessages([
                    'token' => 'This password reset authorization is invalid, expired, or already used.',
                ]);
            }

            $user = User::whereKey($resetRequest->user_id)->lockForUpdate()->first();
            if (! $user || $user->email !== $resetRequest->email) {
                throw ValidationException::withMessages([
                    'token' => 'This password reset authorization is no longer valid.',
                ]);
            }

            $user->forceFill([
                'password' => Hash::make($request->input('password')),
                'remember_token' => Str::random(60),
            ])->save();

            $resetRequest->update([
                'used_at' => now(),
                'reset_token_hash' => null,
            ]);
        });

        return redirect()->route('welcome')
            ->with('password_reset_success', 'Your password has been reset successfully. You can now log in with your new password.');
    }

    protected function issueFreshResetToken(PasswordResetRequest $resetRequest): string
    {
        $token = Str::random(64);

        DB::transaction(function () use ($resetRequest, $token) {
            $locked = PasswordResetRequest::whereKey($resetRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isApprovedAndValid()) {
                throw ValidationException::withMessages([
                    'email' => 'There is no active approved password reset request.',
                ]);
            }

            $locked->update([
                'reset_token_hash' => hash('sha256', $token),
            ]);
        });

        return $token;
    }

    protected function findValidResetRequest(string $token): PasswordResetRequest
    {
        $tokenHash = hash('sha256', $token);
        $resetRequest = PasswordResetRequest::where('reset_token_hash', $tokenHash)->first();

        if (! $resetRequest || ! $resetRequest->isApprovedAndValid()) {
            abort(410, 'This password reset authorization is invalid, expired, or already used.');
        }

        return $resetRequest;
    }

    protected function mailAdminRequestNotification(PasswordResetRequest $resetRequest): void
    {
        $recipients = array_filter(array_map('trim', explode(',', (string) config('password-reset.admin_emails', ''))));

        if ($recipients === []) {
            $recipients = User::whereIn('role', ['admin', 'superadmin'])
                ->pluck('email')
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        if ($recipients === []) {
            return;
        }

        $body = 'A password reset request was submitted.'
            . "\n\nRequester: " . ($resetRequest->name ?: 'Registered User')
            . "\nEmail: " . $resetRequest->email
            . "\nRole: " . ucfirst((string) $resetRequest->role)
            . "\nSubmitted: " . $resetRequest->created_at->format('M d, Y h:i A')
            . "\n\nReview request: " . route('admin.password-reset-requests');

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient)->send(new PasswordResetMail(
                    'New Password Reset Request',
                    $body
                ));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    protected function mailResetNotice(PasswordResetRequest $resetRequest, string $subject, string $body): void
    {
        if (! $resetRequest->email) {
            return;
        }

        try {
            Mail::to($resetRequest->email)->send(new PasswordResetMail($subject, $body));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
