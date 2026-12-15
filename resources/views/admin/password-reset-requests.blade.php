@extends('layouts.app')

@section('title', 'Password Reset Requests - SNSU Admin')

@section('content')
<div class="main-wrapper">
    <div class="shape shape-top-right"></div>
    <div class="shape shape-bottom-left"></div>

    <div class="app-container">
        <header class="top-navbar">
            <div class="brand-section">
                <a href="{{ route('admin.dashboard') }}" style="display:flex;align-items:center;gap:12px;text-decoration:none;">
                    <img src="{{ asset('images/snsulogo.png') }}" alt="SNSU Logo" class="brand-logo">
                    <h1 class="brand-title">SNSU Consultation & System Administration</h1>
                </a>
            </div>
            <div class="user-profile-badge">
                <div class="avatar-img"><i class="fa-solid fa-user-shield"></i></div>
                <div class="user-details">
                    <span class="user-greeting">Logged in as:</span>
                    <span class="user-name">{{ Auth::user()->name ?? 'System Administrator' }}</span>
                </div>
                <form action="{{ route('logout') }}" method="POST" style="display:inline;margin-left:8px;">
                    @csrf
                    <button type="submit" style="background:none;border:none;cursor:pointer;color:#1a1a1a;"><i class="fa-solid fa-right-from-bracket"></i></button>
                </form>
            </div>
        </header>

        <div class="dashboard-body">
            <aside class="sidebar">
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link"><i class="fa-solid fa-gauge-high"></i> ADMIN DASHBOARD</a>
                <a href="{{ route('admin.user-management') }}" class="sidebar-link"><i class="fa-solid fa-users-gear"></i> USER MANAGEMENT</a>
                <a href="{{ route('admin.faculty-directory') }}" class="sidebar-link"><i class="fa-solid fa-user-tie"></i> FACULTY DIRECTORY</a>
                <a href="{{ route('admin.student-roster') }}" class="sidebar-link"><i class="fa-solid fa-graduation-cap"></i> STUDENT ROSTER</a>
                <a href="{{ route('admin.all-appointments') }}" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i> ALL APPOINTMENTS</a>
                <a href="{{ route('admin.support-tickets') }}" class="sidebar-link"><i class="fa-solid fa-headset"></i> SUPPORT TICKETS</a>
                <a href="{{ route('admin.password-reset-requests') }}" class="sidebar-link active" data-active="true"><i class="fa-solid fa-key"></i> PASSWORD RESET REQUESTS</a>
            </aside>

            <main class="dashboard-content">
                <h2 class="dash-title">PASSWORD RESET REQUESTS</h2>

                @if(session('success'))
                    <div style="background:rgba(34,197,94,.2);border:1px solid #22c55e;color:#4ade80;padding:12px 16px;border-radius:12px;margin-bottom:20px;font-weight:600;">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div style="background:rgba(239,68,68,.2);border:1px solid #ef4444;color:#fecaca;padding:12px 16px;border-radius:12px;margin-bottom:20px;">
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif

                <div class="dash-card support-card-glass faculty-card-box" style="margin-bottom:20px;">
                    <form action="{{ route('admin.password-reset-requests') }}" method="GET" style="display:flex;gap:15px;align-items:center;flex-wrap:wrap;">
                        <select name="status" class="support-dark-select" style="width:220px;">
                            <option value="">All Statuses</option>
                            @foreach(['pending','approved','rejected'] as $option)
                                <option value="{{ $option }}" {{ $status === $option ? 'selected' : '' }}>{{ ucfirst($option) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-green-post" style="padding:10px 20px;">Filter</button>
                        @if($status)<a href="{{ route('admin.password-reset-requests') }}" style="color:#ddd;text-decoration:underline;">Clear</a>@endif
                    </form>
                </div>

                <div class="dash-card support-card-glass faculty-card-box">
                    <div style="overflow-x:auto;">
                        <table style="width:100%;border-collapse:collapse;text-align:left;color:white;">
                            <thead>
                                <tr style="background:rgba(0,0,0,.3);border-bottom:2px solid rgba(255,255,255,.1);font-size:.85rem;text-transform:uppercase;">
                                    <th style="padding:12px 15px;">User</th>
                                    <th style="padding:12px 15px;">Email</th>
                                    <th style="padding:12px 15px;">Role</th>
                                    <th style="padding:12px 15px;">Submitted</th>
                                    <th style="padding:12px 15px;text-align:center;">Status</th>
                                    <th style="padding:12px 15px;text-align:center;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($requests as $resetRequest)
                                <tr style="border-bottom:1px solid rgba(255,255,255,.08);">
                                    <td style="padding:14px 15px;font-weight:600;">{{ $resetRequest->name ?: 'Registered User' }}</td>
                                    <td style="padding:14px 15px;">{{ $resetRequest->email }}</td>
                                    <td style="padding:14px 15px;">{{ ucfirst((string) $resetRequest->role) ?: 'N/A' }}</td>
                                    <td style="padding:14px 15px;">{{ $resetRequest->created_at->format('M d, Y h:i A') }}</td>
                                    <td style="padding:14px 15px;text-align:center;">
                                        @if($resetRequest->status === 'approved')
                                            <span style="background:rgba(34,197,94,.2);color:#4ade80;border:1px solid #22c55e;padding:3px 10px;border-radius:12px;font-size:.75rem;font-weight:700;">Approved</span>
                                        @elseif($resetRequest->status === 'rejected')
                                            <span style="background:rgba(239,68,68,.2);color:#f87171;border:1px solid #ef4444;padding:3px 10px;border-radius:12px;font-size:.75rem;font-weight:700;">Rejected</span>
                                        @else
                                            <span style="background:rgba(234,179,8,.2);color:#facc15;border:1px solid #eab308;padding:3px 10px;border-radius:12px;font-size:.75rem;font-weight:700;">Pending</span>
                                        @endif
                                    </td>
                                    <td style="padding:14px 15px;text-align:center;">
                                        @if($resetRequest->status === 'pending')
                                            <div style="display:flex;gap:8px;justify-content:center;">
                                                <form action="{{ route('admin.password-reset-requests.approve', $resetRequest) }}" method="POST" onsubmit="return confirm('Approve this password reset request?')" style="margin:0;">
                                                    @csrf
                                                    <button type="submit" style="background:#22c55e;border:none;color:white;padding:6px 12px;border-radius:8px;font-weight:700;cursor:pointer;"><i class="fa-solid fa-check"></i> Approve</button>
                                                </form>
                                                <form action="{{ route('admin.password-reset-requests.reject', $resetRequest) }}" method="POST" onsubmit="return confirm('Reject this password reset request?')" style="margin:0;">
                                                    @csrf
                                                    <button type="submit" style="background:#ef4444;border:none;color:white;padding:6px 12px;border-radius:8px;font-weight:700;cursor:pointer;"><i class="fa-solid fa-xmark"></i> Reject</button>
                                                </form>
                                            </div>
                                        @else
                                            <span style="color:rgba(255,255,255,.55);">Processed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" style="padding:25px;text-align:center;color:rgba(255,255,255,.6);">No password reset requests found.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                        <div style="margin-top:15px;">{{ $requests->links() }}</div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</div>
@endsection
