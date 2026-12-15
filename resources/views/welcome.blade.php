@extends('layouts.app') 

@section('title', 'Welcome - SNSU Faculty Consultation & Appointment System') 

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
            <h2 class="sub-title">SELECT YOUR ROLE TO LOG IN</h2> 

            @if (session('password_reset_success'))
                <div style="background: rgba(40, 167, 69, 0.25); border: 1px solid #28a745; color: #ffffff; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; text-align: center; font-weight: 500;">
                    <i class="fa-solid fa-circle-check" style="margin-right: 6px;"></i> {{ session('password_reset_success') }}
                </div>
            @endif

            <!-- Role Options Grid --> 
            <div class="roles-grid"> 
                <!-- Student Role --> 
                <a href="{{ route('login', ['role' => 'student']) }}" class="role-card shiny-role-card"> 
                    <div class="icon-wrapper"> 
                        <svg class="role-svg" viewBox="0 0 24 24" width="34" height="34" aria-hidden="true" focusable="false">
                            <path fill="#FFFFFF" d="M12 3 1.6 8.1 12 13.2 22.4 8.1 12 3Z"/>
                            <path fill="#C8B273" d="M5.2 10.1v4.2c0 1.5 3 2.7 6.8 2.7s6.8-1.2 6.8-2.7v-4.2L12 13.4l-6.8-3.3Z"/>
                            <path fill="#C8B273" d="M21.9 8.4v4.4a1.05 1.05 0 0 0 2.1 0V8.4L21.9 8.4Z"/>
                        </svg> 
                    </div> 
                    <div class="role-info"> 
                        <h3>STUDENT LOG IN</h3> 
                        <p>For SNSU Students</p> 
                    </div> 
                </a> 

                <!-- Faculty Role --> 
                <a href="{{ route('login', ['role' => 'faculty']) }}" class="role-card shiny-role-card"> 
                    <div class="icon-wrapper"> 
                        <svg class="role-svg" viewBox="0 0 24 24" width="34" height="34" aria-hidden="true" focusable="false">
                            <rect x="13.2" y="3" width="8.8" height="11.5" rx="1.6" fill="#C8B273"/>
                            <line x1="17.6" y1="14.5" x2="17.6" y2="21" stroke="#C8B273" stroke-width="1.7" stroke-linecap="round"/>
                            <circle cx="6.4" cy="7.2" r="3" fill="#FFFFFF"/>
                            <path fill="#FFFFFF" d="M6.4 11.2c-3 0-5.2 1.9-5.2 4.4V21h10.4v-5.4c0-2.5-2.2-4.4-5.2-4.4Z"/>
                        </svg> 
                    </div> 
                    <div class="role-info"> 
                        <h3>FACULTY LOG IN</h3> 
                        <p>For SNSU Faculty Members</p> 
                    </div> 
                </a> 

                <!-- Admin/Staff Role --> 
                <a href="{{ route('login', ['role' => 'admin']) }}" class="role-card shiny-role-card"> 
                    <div class="icon-wrapper"> 
                        <svg class="role-svg" viewBox="0 0 24 24" width="34" height="34" aria-hidden="true" focusable="false">
                            <circle cx="9.6" cy="7.4" r="3.2" fill="#FFFFFF"/>
                            <path fill="#FFFFFF" d="M9.6 11.9c-3.3 0-5.9 2-5.9 4.5V21h11.8v-4.6c0-2.5-2.6-4.5-5.9-4.5Z"/>
                            <g transform="translate(12.4 12.4) scale(0.48)" fill="#C8B273" fill-rule="evenodd">
                                <path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58c.18-.14.23-.41.12-.61l-1.92-3.32c-.12-.22-.37-.29-.59-.22l-1.79.72c-.5-.38-1.03-.7-1.62-.94l-.27-1.9c-.03-.24-.24-.42-.49-.42h-3.84c-.25 0-.46.18-.49.42l-.27 1.9c-.59.24-1.13.57-1.62.94l-1.79-.72c-.22-.07-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.07.62-.07.94s.02.64.07.94l-2.03 1.58c-.18.14-.23.41-.12.61l1.92 3.32c.12.22.37.29.59.22l1.79-.72c.5.38 1.03.7 1.62.94l.27 1.9c.03.24.24.42.49.42h3.84c.25 0 .46-.18.49-.42l.27-1.9c.59-.24 1.13-.56 1.62-.94l1.79.72c.22.07.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z"/>
                            </g>
                        </svg> 
                    </div> 
                    <div class="role-info"> 
                        <h3>ADMIN/STAFF LOG IN</h3> 
                        <p>For Department Admins & System Administrators</p> 
                    </div> 
                </a> 
            </div> 

            <!-- Dual Sign Up Links (Student & Faculty) --> 
            <div class="signup-link"> 
                <p>
                    New User? 
                    <a href="{{ route('register', ['role' => 'student']) }}"><u>Sign Up as Student</u></a> | 
                    <a href="{{ route('register', ['role' => 'faculty']) }}"><u>Sign Up as Faculty</u></a>
                </p>
            </div> 
        </div> 
    </div> 
</div> 
@endsection