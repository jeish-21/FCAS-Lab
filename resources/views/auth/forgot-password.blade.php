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

            <div class="fp-message">
                <p>Password reset is currently handled by your department administrator.</p>
                <p>Please contact the SNSU Faculty Consultation &amp; Appointment System admin to have your password reset.</p>
            </div>

            <!-- Back to Login -->
            <div class="signup-link">
                <a href="{{ route('welcome') }}">Back to Login</a>
            </div>
        </div>
    </div>
</div>
@endsection