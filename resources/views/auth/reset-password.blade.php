@extends('layouts.app')

@section('title', 'Reset Password - SNSU Faculty Consultation & Appointment System')

@section('content')
<div class="main-wrapper">
    <div class="shape shape-top-right"></div>
    <div class="shape shape-bottom-left"></div>

    <div class="header-section">
        <img src="{{ asset('images/snsulogo.png') }}" alt="SNSU Logo" class="logo">
        <h1 class="system-title">SNSU Faculty Consultation<br>& Appointment System</h1>
    </div>

    <div class="glass-card" style="max-width: 620px;">
        <div class="inner-glass-card">
            <h2 class="sub-title">Reset Password</h2>

            @if ($errors->any())
                <div style="background: rgba(220, 53, 69, 0.25); border: 1px solid #dc3545; color: #fff; padding: 12px; border-radius: 8px; margin-bottom: 15px; text-align:left;">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="login-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="input-field-wrapper">
                    <div class="input-box">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" value="{{ $email }}" disabled>
                    </div>
                </div>
                <div class="input-field-wrapper">
                    <div class="input-box">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" name="password" placeholder="New password" required minlength="6" autocomplete="new-password">
                    </div>
                </div>
                <div class="input-field-wrapper">
                    <div class="input-box">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" name="password_confirmation" placeholder="Confirm new password" required minlength="6" autocomplete="new-password">
                    </div>
                </div>
                <button type="submit" class="btn-submit">RESET PASSWORD</button>
            </form>

            <div class="signup-link"><a href="{{ route('welcome') }}">Back to Login</a></div>
        </div>
    </div>
</div>
@endsection
