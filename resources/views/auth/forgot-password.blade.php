@extends('layouts.app')

@section('title', 'Forgot Password - SNSU Faculty Consultation & Appointment System')

@section('content')
<div class="main-wrapper">
    <!-- Abstract Graphic Shapes -->
    <div class="shape shape-top-right"></div>
    <div class="shape shape-bottom-left"></div>

    <!-- Logo & Header (centered above, directly on background) -->
    <div class="header-section">
        <img src="{{ asset('images/snsulogo.png') }}" alt="SNSU Logo" class="logo">
        <h1 class="system-title">SNSU Faculty Consultation<br>& Appointment System</h1>
    </div>

    <!-- Main Glass Card Container -->
    <div class="glass-card">
        <!-- Inner Glass Card -->
        <div class="inner-glass-card">
            <h2 class="sub-title">Forgot Password</h2>

            @if (session('success'))
                <div style="background: rgba(40, 167, 69, 0.25); border: 1px solid #28a745; color: #fff; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('info'))
                <div style="background: rgba(220, 53, 69, 0.25); border: 1px solid #dc3545; color: #fff; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
                    {{ session('info') }}
                </div>
            @endif
            @if ($errors->any())
                <div style="background: rgba(220, 53, 69, 0.25); border: 1px solid #dc3545; color: #fff; padding: 12px; border-radius: 8px; margin-bottom: 15px; text-align:left;">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <div class="fp-message">
                <p>Enter your registered email address to submit or check a password reset request.</p>
                <p>The request requires approval from a department administrator.</p>
            </div>

            <form action="{{ route('password.request.submit') }}" method="POST" class="login-form" style="max-width: 560px; margin: 18px auto 0;">
                @csrf
                <div class="input-field-wrapper">
                    <div class="input-box">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" name="email" placeholder="Registered email address" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
                    </div>
                </div>
                <button type="submit" name="action" value="submit" class="btn-submit">SUBMIT RESET REQUEST</button>
                <button type="submit" name="action" value="check_status" class="signup-link" style="margin-top:12px;border-width:1px;cursor:pointer;">
                    <i class="fa-solid fa-circle-check"></i> CHECK IF APPROVED
                </button>
            </form>

            <!-- Back to Login -->
            <div class="signup-link">
                <a href="{{ route('welcome') }}">Back to Login</a>
            </div>
        </div>
    </div>
</div>
@endsection