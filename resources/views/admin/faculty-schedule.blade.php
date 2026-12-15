@extends('layouts.app')

@section('title', 'Manage Faculty Schedule - SNSU Admin')

@section('content')
<div class="main-wrapper">
    <div class="shape shape-top-right"></div>
    <div class="shape shape-bottom-left"></div>

    <div class="app-container">
        <header class="top-navbar">
            <div class="brand-section">
                <a href="{{ route('admin.dashboard') }}" style="display: flex; align-items: center; gap: 12px; text-decoration: none;">
                    <img src="{{ asset('images/snsulogo.png') }}" alt="SNSU Logo" class="brand-logo">
                    <h1 class="brand-title">SNSU Consultation & System Administration</h1>
                </a>
            </div>
            <div class="user-profile-badge">
                <div class="avatar-img"><i class="fa-solid fa-user-shield"></i></div>
                <div class="user-details">
                    <span class="user-greeting">Logged in as:</span>
                    <span class="user-name">{{ Auth::user()->name ?? 'System Administrator' }} <small class="pill-role-badge" style="background: #ef4444; color: white;">Admin</small></span>
                </div>
                <form action="{{ route('logout') }}" method="POST" style="display: inline; margin-left: 8px;">
                    @csrf
                    <button type="submit" title="Logout" style="background: none; border: none; cursor: pointer; color: #1a1a1a; font-size: 1rem;"><i class="fa-solid fa-right-from-bracket"></i></button>
                </form>
            </div>
        </header>

        <div class="dashboard-body">
            <aside class="sidebar">
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link"><i class="fa-solid fa-gauge-high"></i> ADMIN DASHBOARD</a>
                <a href="{{ route('admin.user-management') }}" class="sidebar-link"><i class="fa-solid fa-users-gear"></i> USER MANAGEMENT</a>
                <a href="{{ route('admin.faculty-directory') }}" class="sidebar-link active"><i class="fa-solid fa-user-tie"></i> FACULTY DIRECTORY</a>
                <a href="{{ route('admin.student-roster') }}" class="sidebar-link"><i class="fa-solid fa-graduation-cap"></i> STUDENT ROSTER</a>
                <a href="{{ route('admin.all-appointments') }}" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i> ALL APPOINTMENTS</a>
                <a href="{{ route('admin.support-tickets') }}" class="sidebar-link"><i class="fa-solid fa-headset"></i> SUPPORT TICKETS</a>
                <a href="{{ route('admin.password-reset-requests') }}" class="sidebar-link"><i class="fa-solid fa-key"></i> PASSWORD RESET REQUESTS</a>
            </aside>

            <main class="dashboard-content">
                <a href="{{ route('admin.faculty-directory') }}" style="color: rgba(255,255,255,0.8);">← Back to Faculty Directory</a>
                <h2 class="dash-title" style="margin-top: 16px;">MANAGE FACULTY SCHEDULE</h2>

                <div class="dash-card support-card-glass" style="padding: 20px; margin-bottom: 20px;">
                    <h3 class="card-title-support" style="margin-top: 0;">{{ $faculty->name }}</h3>
                    <p style="color: #ccc; margin-bottom: 0;">{{ $faculty->department ?? 'Department not assigned' }} · {{ $faculty->email }}</p>
                </div>

                @if(session('success'))
                    <div role="status" style="background: rgba(34, 197, 94, 0.25); border: 1px solid #22c55e; color: #4ade80; padding: 12px 16px; border-radius: 12px; font-weight: 700; margin-bottom: 15px;">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div role="alert" style="background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fecaca; padding: 12px 16px; border-radius: 12px; margin-bottom: 15px;">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="dash-card support-card-glass" style="padding: 20px; margin-bottom: 20px;">
                    <h3 class="card-title-support" style="margin-top: 0;">Block a Specific Date and Time</h3>
                    <p style="color: #ccc;">Use this for a one-time conflict. Only the selected faculty member’s schedule will change.</p>
                    <form action="{{ route('admin.faculty-schedule.save', $faculty->id) }}" method="POST" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end;">
                        @csrf
                        <label style="color: white;">Date
                            <input type="date" name="schedule_date" min="{{ date('Y-m-d') }}" value="{{ old('schedule_date', date('Y-m-d')) }}" required>
                        </label>
                        <label style="color: white;">Time slot
                            <select name="time_slot" required>
                                @foreach(app(\App\Services\AppointmentService::class)->timeSlots() as $time)
                                    <option value="{{ $time }}" {{ old('time_slot') === $time ? 'selected' : '' }}>{{ $time }}</option>
                                @endforeach
                            </select>
                        </label>
                        <input type="hidden" name="slot_type" value="Unavailable">
                        <button type="submit" class="btn-green-post" style="background: #ef4444; padding: 10px 14px;">Mark Unavailable</button>
                    </form>
                </div>

                @php
                    $datedUnavailable = $schedules->filter(fn ($slot) => $slot->schedule_date !== null && $slot->slot_type === 'Unavailable');
                    $weeklyUnavailable = $schedules->filter(fn ($slot) => $slot->schedule_date === null && $slot->slot_type === 'Unavailable');
                @endphp

                <div class="dash-card support-card-glass" style="padding: 20px; margin-bottom: 20px;">
                    <h3 class="card-title-support" style="margin-top: 0;">Recurring Weekly Unavailable Slot</h3>
                    <p style="color: #ccc;">This blocks the selected time every week on that day.</p>
                    <form action="{{ route('admin.faculty-schedule.save', $faculty->id) }}" method="POST" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end;">
                        @csrf
                        <label style="color: white;">Day
                            <select name="day_of_week" required>
                                @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day)
                                    <option value="{{ $day }}">{{ $day }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label style="color: white;">Time slot
                            <select name="time_slot" required>
                                @foreach(app(\App\Services\AppointmentService::class)->timeSlots() as $time)
                                    <option value="{{ $time }}">{{ $time }}</option>
                                @endforeach
                            </select>
                        </label>
                        <input type="hidden" name="slot_type" value="Unavailable">
                        <button type="submit" class="btn-green-post" style="background: #ef4444; padding: 10px 14px;">Mark Weekly Unavailable</button>
                    </form>
                </div>

                <div class="dash-card support-card-glass" style="padding: 20px;">
                    <h3 class="card-title-support" style="margin-top: 0;">Unavailable Slots</h3>
                    @if($datedUnavailable->isEmpty() && $weeklyUnavailable->isEmpty())
                        <p style="color: #ccc;">No unavailable slots have been set for this faculty member.</p>
                    @else
                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                            @foreach($datedUnavailable as $slot)
                                <form action="{{ route('admin.faculty-schedule.save', $faculty->id) }}" method="POST" style="display: inline-flex; gap: 8px; align-items: center; background: rgba(239,68,68,0.2); border: 1px solid #ef4444; color: white; padding: 7px 10px; border-radius: 8px;">
                                    @csrf
                                    <span>{{ $slot->schedule_date->format('M j, Y') }} · {{ $slot->time_slot }} (One-time)</span>
                                    <input type="hidden" name="schedule_date" value="{{ $slot->schedule_date->toDateString() }}">
                                    <input type="hidden" name="time_slot" value="{{ $slot->time_slot }}">
                                    <input type="hidden" name="slot_type" value="Clear">
                                    <button type="submit" style="background: transparent; color: white; border: 0; cursor: pointer;" aria-label="Clear dated unavailable slot">×</button>
                                </form>
                            @endforeach
                            @foreach($weeklyUnavailable as $slot)
                                <form action="{{ route('admin.faculty-schedule.save', $faculty->id) }}" method="POST" style="display: inline-flex; gap: 8px; align-items: center; background: rgba(239,68,68,0.2); border: 1px solid #ef4444; color: white; padding: 7px 10px; border-radius: 8px;">
                                    @csrf
                                    <span>{{ $slot->day_of_week }} · {{ $slot->time_slot }} (Weekly)</span>
                                    <input type="hidden" name="day_of_week" value="{{ $slot->day_of_week }}">
                                    <input type="hidden" name="time_slot" value="{{ $slot->time_slot }}">
                                    <input type="hidden" name="slot_type" value="Clear">
                                    <button type="submit" style="background: transparent; color: white; border: 0; cursor: pointer;" aria-label="Clear weekly unavailable slot">×</button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </div>
            </main>
        </div>
    </div>
</div>
@endsection
