<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * ==========================================
     * LOGIN METHODS
     * ==========================================
     */

    // 1. Ipakita ang Login Page base sa role (student, faculty, admin)
    public function showLogin($role = 'student')
    {
        if ($role === 'faculty') {
            return view('auth.faculty-login');
        }
        if ($role === 'admin') {
            return view('auth.admin-login');
        }

        return view('auth.student-login');
    }

    // 2. I-handle ang Login POST Request (Auto-appends @ssct.edu.ph & Status Check)
    public function login(LoginRequest $request)
    {
        $fullEmail = $this->authService->normalizeEmail(trim($request->input('email')));
        $loginRole = $request->input('role', 'student');

        $user = $this->authService->attempt($fullEmail, $request->input('password'));

        if ($user === null) {
            return back()->withErrors([
                'email' => "Sorry, we couldn't log you in. Please check your email and password and try again.",
            ])->withInput($request->only('email', 'role'));
        }

        $decision = $this->authService->evaluateLogin($user, $loginRole);

        if (!$decision['allowed']) {
            Auth::logout();
            $request->session()->invalidate();

            return back()->withErrors(['email' => $decision['error']])->withInput();
        }

        $request->session()->regenerate();

        return redirect()->route($decision['redirect']);
    }


    /**
     * ==========================================
     * REGISTRATION METHODS
     * ==========================================
     */

    // 3. Ipakita ang Registration Page base sa role
    public function showRegister($role = 'student')
    {
        if ($role === 'faculty') {
            return view('auth.faculty-register');
        }
        return view('auth.register');
    }

    // 4. I-handle ang Register POST Request (Creation & Pending status)
    public function register(RegisterRequest $request, $role = 'student')
    {
        $postRole = $role === 'faculty' ? 'faculty' : 'student';

        $this->authService->assertRegistrable($request->all());

        $corPath = null;
        if ($postRole === 'student') {
            $corPath = $request->file('cor')->store('cor', 'local');
            if ($corPath === false) {
                throw new \RuntimeException('The COR document could not be stored.');
            }
        }
        if ($postRole === 'faculty') {
            $corPath = $request->file('proof')->store('faculty-proof', 'local');
            if ($corPath === false) {
                throw new \RuntimeException('The faculty proof document could not be stored.');
            }
        }

        $this->authService->createUser(
            $this->authService->makeRegistrationAttributes($request->all(), $postRole, $corPath)
        );

        return redirect()->route('login', ['role' => $postRole])
            ->with('success', 'Registration submitted successfully! Your account is PENDING approval after the System Admin reviews your registration documents.');
    }


    /**
     * ==========================================
     * LOGOUT METHOD
     * ==========================================
     */

    // 5. I-handle ang Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('welcome');
    }
}