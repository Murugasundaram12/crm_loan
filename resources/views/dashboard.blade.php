@extends('layouts.master')
@section('title', 'Dashboard - Super Admin')

@section('content')
<style>
    .dashboard-card {
        border: none;
        border-radius: 0.75rem;
        box-shadow: 0 2px 6px 0 rgba(67, 89, 113, 0.12);
        transition: all 0.25s ease-in-out;
    }
    .dashboard-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 16px 0 rgba(67, 89, 113, 0.18);
    }
    .stat-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    .bg-label-primary {
        background-color: rgba(105, 108, 255, 0.12) !important;
        color: #696cff !important;
    }
    .bg-label-success {
        background-color: rgba(113, 221, 55, 0.12) !important;
        color: #71dd37 !important;
    }
    .bg-label-warning {
        background-color: rgba(255, 171, 0, 0.12) !important;
        color: #ffab00 !important;
    }
    .bg-label-info {
        background-color: rgba(3, 195, 236, 0.12) !important;
        color: #03c3ec !important;
    }
    .bg-label-danger {
        background-color: rgba(255, 62, 29, 0.12) !important;
        color: #ff3e1d !important;
    }
    .bg-label-dark {
        background-color: rgba(67, 89, 113, 0.12) !important;
        color: #435d78 !important;
    }
    .bg-label-pink {
        background-color: rgba(232, 62, 140, 0.12) !important;
        color: #e83e8c !important;
    }
    .bg-label-purple {
        background-color: rgba(111, 66, 193, 0.12) !important;
        color: #6f42c1 !important;
    }
    .quick-action-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.7rem 0.9rem;
        border-radius: 0.5rem;
        text-decoration: none;
        color: #566a7f;
        transition: all 0.2s ease;
        margin-bottom: 0.5rem;
        background-color: #f8f9fa;
    }
    .quick-action-item:hover {
        background-color: rgba(105, 108, 255, 0.08);
        color: #696cff;
        transform: translateX(4px);
    }
    .recent-table th {
        background-color: #eef1f6 !important;
        color: #566a7f;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 700;
        padding: 0.85rem 1rem;
    }
    .recent-table td {
        padding: 0.85rem 1rem;
        vertical-align: middle;
    }
    .badge-pill-custom {
        font-weight: 600;
        padding: 0.35em 0.75em;
        border-radius: 50rem;
        font-size: 0.75rem;
    }
    .module-progress-bar {
        height: 6px;
        border-radius: 10px;
    }
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    @if(session('warning'))
        <div class="card border-danger border-2 shadow mb-4" style="background: #fff5f5;">
            <div class="card-body p-3 p-md-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                        <i class="bx bx-lock-alt fs-3"></i>
                    </div>
                    <div>
                        <h5 class="mb-1 text-danger fw-bold">Check In Required</h5>
                        <div class="text-dark fw-medium">{{ session('warning') }}</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-success btn-lg px-4 rounded-pill shadow-sm btn-mark-self-attendance fw-bold" data-type="check_in">
                        <i class="bx bx-log-in me-1"></i> Check In Now
                    </button>
                    <button type="button" class="btn-close ms-2" onclick="this.closest('.card').remove()" aria-label="Close"></button>
                </div>
            </div>
        </div>
    @endif
    <!-- Header Section -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Dashboard</h4>
            <div class="text-muted small">Live active count & overview of all project modules</div>
        </div>
        <div class="badge bg-white text-muted shadow-sm px-3 py-2 border rounded-pill d-flex align-items-center gap-1">
            <i class="bx bx-calendar text-primary fs-6"></i>
            <span class="fw-semibold">{{ now()->format('d M Y') }}</span>
        </div>
    </div>


        <!-- Quick Attendance Widget for Logged In Staff -->
        <div class="card mb-4 border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
            <div class="card-body p-3 p-md-4 d-flex justify-content-between align-items-center flex-wrap gap-3 text-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle p-3 d-flex align-items-center justify-content-center text-primary fs-3 shadow-sm" style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.15);">
                        <i class="bx bx-time-five text-info fs-2"></i>
                    </div>
                    <div>
                        <h5 class="mb-1 text-white fw-bold d-flex align-items-center gap-2">
                            Today's Attendance Quick Action
                        </h5>
                        @if(empty($myTodayAttendance) || empty($myTodayAttendance->sessions_list))
                            <small class="text-warning fw-semibold">
                                <i class="bx bx-info-circle me-1"></i>Not checked in yet today — click "Check In Now" to unlock all CRM modules.
                            </small>
                        @endif
                    </div>
                </div>
                @php
                    $sessions = !empty($myTodayAttendance) ? $myTodayAttendance->sessions_list : [];
                    $lastSession = !empty($sessions) ? end($sessions) : null;
                    $isCurrentlyCheckedIn = $lastSession && empty($lastSession['check_out']);
                    $currentSessionNumber = $lastSession ? ($isCurrentlyCheckedIn ? (int)($lastSession['session'] ?? count($sessions)) : (int)($lastSession['session'] ?? count($sessions)) + 1) : 1;
                @endphp

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if(empty($myTodayAttendance) || empty($sessions))
                        <button class="btn btn-success btn-lg px-4 rounded-pill shadow-sm btn-mark-self-attendance fw-bold" data-type="check_in">
                            <i class="bx bx-log-in me-1"></i> Check In Now
                        </button>
                    @else
                        @foreach($sessions as $s)
                            @if(!empty($s['check_in']) && !empty($s['check_out']))
                                <span class="badge px-3 py-2 fs-6 rounded-pill shadow-sm" style="background-color: rgba(3, 195, 236, 0.2); color: #38d3f6; border: 1px solid rgba(3, 195, 236, 0.4);">
                                    <i class="bx bx-check-circle me-1"></i>Session {{ $s['session'] }}: {{ \Carbon\Carbon::parse($s['check_in'])->format('h:i A') }} – {{ \Carbon\Carbon::parse($s['check_out'])->format('h:i A') }}
                                </span>
                            @endif
                        @endforeach

                        @if($isCurrentlyCheckedIn)
                            <span class="badge bg-success text-white px-3 py-2 fs-6 rounded-pill shadow-sm d-inline-flex align-items-center fw-semibold">
                                <i class="bx bx-time-five me-1"></i>Session {{ $currentSessionNumber }}: {{ \Carbon\Carbon::parse($lastSession['check_in'])->format('h:i A') }} <span class="badge bg-white text-success ms-2 px-2 py-0 rounded-pill fw-bold text-uppercase" style="font-size: 0.68rem;">Active</span>
                            </span>
                            <button class="btn btn-danger btn-lg px-4 rounded-pill shadow-sm btn-mark-self-attendance fw-bold" data-type="check_out">
                                <i class="bx bx-log-out me-1"></i> Session {{ $currentSessionNumber }} Check Out
                            </button>
                        @else
                            @if(!empty($myTodayAttendance->working_hours))
                                <span class="badge px-3 py-2 fs-6 rounded-pill shadow-sm" style="background-color: rgba(255, 255, 255, 0.12); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.25);">
                                    <i class="bx bx-briefcase me-1 text-warning"></i>Worked: <strong class="text-warning">{{ $myTodayAttendance->working_hours }}</strong>
                                </span>
                            @endif
                            <button class="btn btn-primary btn-lg px-4 rounded-pill shadow-sm btn-mark-self-attendance fw-bold" data-type="check_in">
                                <i class="bx bx-log-in-circle me-1"></i> Session {{ $currentSessionNumber }} Check In
                            </button>
                        @endif
                    @endif
                </div>
            </div>
        </div>

    @include('dashboard.bank_manager')

    <!-- TOTAL CALLS & ACTIVITY SUMMARY SECTION WITH PERIOD FILTER -->
    <div class="card dashboard-card border-0 mb-4 shadow-sm">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box bg-label-info">
                        <i class="bx bx-phone-call fs-3"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">Calls, Customers, Leads &amp; Follow-ups Analytics</h5>
                        <div class="text-muted small" id="callsPeriodLabel">{{ $callsSummary['period_label'] ?? 'Today' }}</div>
                    </div>
                </div>
                <div class="btn-group btn-group-sm p-1 bg-light rounded-pill" role="group" id="callsPeriodBtnGroup">
                    <button type="button" class="btn btn-sm rounded-pill btn-calls-filter active btn-primary" data-period="day">Day</button>
                    <button type="button" class="btn btn-sm rounded-pill btn-calls-filter btn-light text-muted" data-period="week">Week</button>
                    <button type="button" class="btn btn-sm rounded-pill btn-calls-filter btn-light text-muted" data-period="month">Month</button>
                    <button type="button" class="btn btn-sm rounded-pill btn-calls-filter btn-light text-muted" data-period="year">Year</button>
                    <button type="button" class="btn btn-sm rounded-pill btn-calls-filter btn-light text-muted" data-period="all">All</button>
                </div>
            </div>

            <div class="row g-3 text-center text-sm-start" id="callsStatsContainer">
                <!-- Total Calls -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="p-3 bg-light rounded-3 h-100 border">
                        <div class="text-muted small fw-medium mb-1">Total Calls</div>
                        <div class="h4 fw-bold mb-1 text-dark" id="stat_total_calls">{{ number_format($callsSummary['total_calls'] ?? 0) }}</div>
                        <div class="small text-muted">
                            <span id="stat_incoming_calls">{{ $callsSummary['incoming_calls'] ?? 0 }}</span> In / 
                            <span id="stat_outgoing_calls">{{ $callsSummary['outgoing_calls'] ?? 0 }}</span> Out
                        </div>
                    </div>
                </div>
                <!-- Answered -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="p-3 rounded-3 h-100 border" style="background-color: rgba(113, 221, 55, 0.08);">
                        <div class="text-success small fw-medium mb-1">Answered</div>
                        <div class="h4 fw-bold mb-1 text-success" id="stat_answered_calls">{{ number_format($callsSummary['answered_calls'] ?? 0) }}</div>
                        <div class="small text-success fw-semibold">
                            <span id="stat_answer_rate">{{ $callsSummary['answer_rate'] ?? 0 }}%</span> rate
                        </div>
                    </div>
                </div>
                <!-- Missed / No Answer -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="p-3 rounded-3 h-100 border" style="background-color: rgba(255, 62, 29, 0.08);">
                        <div class="text-danger small fw-medium mb-1">Missed / No Ans</div>
                        <div class="h4 fw-bold mb-1 text-danger" id="stat_missed_calls">{{ number_format($callsSummary['missed_calls'] ?? 0) }}</div>
                        <div class="small text-muted">Unanswered</div>
                    </div>
                </div>
                <!-- Busy -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="p-3 rounded-3 h-100 border" style="background-color: rgba(255, 171, 0, 0.08);">
                        <div class="text-warning small fw-medium mb-1">Busy</div>
                        <div class="h4 fw-bold mb-1 text-warning" id="stat_busy_calls">{{ number_format($callsSummary['busy_calls'] ?? 0) }}</div>
                        <div class="small text-muted">Line busy</div>
                    </div>
                </div>
                <!-- Total Talk Duration -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="p-3 bg-light rounded-3 h-100 border">
                        <div class="text-muted small fw-medium mb-1">Total Duration</div>
                        <div class="h5 fw-bold mb-1 text-primary" id="stat_total_duration">{{ $callsSummary['total_duration_formatted'] ?? '00m 00s' }}</div>
                        <div class="small text-muted">Cumulative</div>
                    </div>
                </div>
                <!-- Avg Duration -->
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="p-3 bg-light rounded-3 h-100 border">
                        <div class="text-muted small fw-medium mb-1">Avg Duration</div>
                        <div class="h5 fw-bold mb-1 text-dark" id="stat_avg_duration">{{ $callsSummary['avg_duration_formatted'] ?? '00m 00s' }}</div>
                        <div class="small text-muted">Per call</div>
                    </div>
                </div>

                <!-- Period Customers -->
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded-3 h-100 border d-flex align-items-center justify-content-between" style="background-color: rgba(105, 108, 255, 0.06);">
                        <div>
                            <div class="text-primary small fw-semibold mb-1"><i class="bx bx-user me-1"></i>Customers (Selected Period)</div>
                            <div class="h4 fw-bold mb-0 text-dark" id="stat_period_customers">{{ number_format($callsSummary['period_customers'] ?? 0) }}</div>
                            <div class="small text-muted mt-1">
                                <span class="text-success fw-semibold" id="stat_period_active_customers">{{ $callsSummary['period_active_customers'] ?? 0 }}</span> Active &bull;
                                All-Time: <strong class="text-dark" id="stat_all_customers">{{ number_format($callsSummary['total_customers'] ?? 0) }}</strong>
                            </div>
                        </div>
                        <div class="stat-icon-box bg-label-primary">
                            <i class="bx bx-user"></i>
                        </div>
                    </div>
                </div>

                <!-- Period Leads -->
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded-3 h-100 border d-flex align-items-center justify-content-between" style="background-color: rgba(113, 221, 55, 0.06);">
                        <div>
                            <div class="text-success small fw-semibold mb-1"><i class="bx bx-target-lock me-1"></i>Leads (Selected Period)</div>
                            <div class="h4 fw-bold mb-0 text-dark" id="stat_period_leads">{{ number_format($callsSummary['period_leads'] ?? 0) }}</div>
                            <div class="small text-muted mt-1">
                                <span class="text-success fw-semibold" id="stat_period_active_leads">{{ $callsSummary['period_active_leads'] ?? 0 }}</span> Active &bull;
                                All-Time: <strong class="text-dark" id="stat_all_leads">{{ number_format($callsSummary['total_leads'] ?? 0) }}</strong>
                            </div>
                        </div>
                        <div class="stat-icon-box bg-label-success">
                            <i class="bx bx-target-lock"></i>
                        </div>
                    </div>
                </div>

                <!-- Period Follow-ups -->
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded-3 h-100 border d-flex align-items-center justify-content-between" style="background-color: rgba(255, 62, 29, 0.06);">
                        <div>
                            <div class="text-danger small fw-semibold mb-1"><i class="bx bx-calendar-event me-1"></i>Follow-ups (Selected Period)</div>
                            <div class="h4 fw-bold mb-0 text-dark" id="stat_period_followups">{{ number_format($callsSummary['period_followups'] ?? 0) }}</div>
                            <div class="small text-muted mt-1">
                                <span class="text-danger fw-semibold" id="stat_period_pending_followups">{{ $callsSummary['period_pending_followups'] ?? 0 }}</span> Pending &bull;
                                All-Time: <strong class="text-dark" id="stat_all_followups">{{ number_format($callsSummary['total_followups'] ?? 0) }}</strong>
                            </div>
                        </div>
                        <div class="stat-icon-box bg-label-danger">
                            <i class="bx bx-calendar-event"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $isBankDashboardUser = auth()->check() && (
            auth()->user()->isSuperAdmin()
            || auth()->user()->isBankManager()
            || auth()->user()->isTeamLeader()
            || auth()->user()->isTelecaller()
            || auth()->user()->isHr()
            || auth()->user()->hasRole('Bank Admin')
        );
    @endphp

    @if(!$isBankDashboardUser)
    <!-- CORE MODULES STAT CARDS (ROW 1) -->
    <div class="row g-3 g-md-4 mb-4">
        <!-- Module 1: Customers -->
        <div class="col-12 col-sm-6 col-xl-3">
            @can('customers.view')
                <a href="{{ route('admin.customers.index') }}" class="text-decoration-none d-block h-100">
            @else
                <a href="javascript:void(0);" class="text-decoration-none d-block h-100">
            @endcan
            <div class="card dashboard-card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-label-primary">
                            <i class="bx bx-user"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-medium">Customers</div>
                            <div class="h3 fw-bold mb-0 text-dark">{{ number_format($totalcustomers ?? 0) }}</div>
                            <div class="text-muted small mt-1">
                                <span class="text-success fw-semibold">{{ $activecustomers ?? 0 }} Active</span> - {{ $inactivecustomers ?? 0 }} Inactive
                            </div>
                        </div>
                    </div>
                    @can('customers.view')
                        <i class="bx bx-chevron-right text-muted fs-4"></i>
                    @endcan
                </div>
            </div>
            </a>
        </div>

        <!-- Module 2: Leads -->
        <div class="col-12 col-sm-6 col-xl-3">
            @can('leads.view')
                <a href="{{ route('admin.leads.index') }}" class="text-decoration-none d-block h-100">
            @else
                <a href="javascript:void(0);" class="text-decoration-none d-block h-100">
            @endcan
            <div class="card dashboard-card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-label-success">
                            <i class="bx bx-target-lock"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-medium">Leads</div>
                            <div class="h3 fw-bold mb-0 text-dark">{{ number_format($totalleads ?? 0) }}</div>
                            <div class="text-muted small mt-1">
                                <span class="text-success fw-semibold">{{ $activeleads ?? 0 }} Active Leads</span>
                            </div>
                        </div>
                    </div>
                    @can('leads.view')
                        <i class="bx bx-chevron-right text-muted fs-4"></i>
                    @endcan
                </div>
            </div>
            </a>
        </div>

        <!-- Module 3: Staff -->
        <div class="col-12 col-sm-6 col-xl-3">
            @can('staff.view')
                <a href="{{ route('admin.staff.index') }}" class="text-decoration-none d-block h-100">
            @else
                <a href="javascript:void(0);" class="text-decoration-none d-block h-100">
            @endcan
            <div class="card dashboard-card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-label-warning">
                            <i class="bx bx-group"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-medium">Staff Members</div>
                            <div class="h3 fw-bold mb-0 text-dark">{{ number_format($totalstaff ?? 0) }}</div>
                            <div class="text-muted small mt-1">Excluding Admins</div>
                        </div>
                    </div>
                    @can('staff.view')
                        <i class="bx bx-chevron-right text-muted fs-4"></i>
                    @endcan
                </div>
            </div>
            </a>
        </div>
        @php
            $user = Auth::user();
        @endphp

        @if($user && $user->hasRole('Super Admin'))
            <!-- Module 4: Roles / Access Control -->
            <div class="col-12 col-sm-6 col-xl-3">
                @can('roles.view')
                    <a href="{{ route('admin.roles.index') }}" class="text-decoration-none d-block h-100">
                @else
                    <a href="javascript:void(0);" class="text-decoration-none d-block h-100">
                @endcan

                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon-box bg-label-info">
                                <i class="bx bx-shield-quarter"></i>
                            </div>

                            <div>
                                <div class="text-muted small fw-medium">Roles & Access</div>
                                <div class="h3 fw-bold mb-0 text-dark">
                                    {{ number_format($totalroles ?? 0) }}
                                </div>
                                <div class="text-muted small mt-1">
                                    Permission Groups
                                </div>
                            </div>
                        </div>

                        @can('roles.view')
                            <i class="bx bx-chevron-right text-muted fs-4"></i>
                        @endcan
                    </div>
                </div>

                </a>
            </div>
        @endif
    </div>

    <!-- MASTER MODULES STAT CARDS (ROW 2) -->
    <div class="row g-3 g-md-4 mb-4">
        <!-- Module 5: Lead Sources -->
        <div class="col-12 col-sm-6 col-xl-3">
            @can('lead-sources.view')
                <a href="{{ route('admin.lead-sources.index') }}" class="text-decoration-none d-block h-100">
            @else
                <a href="javascript:void(0);" class="text-decoration-none d-block h-100">
            @endcan
            <div class="card dashboard-card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-label-purple">
                            <i class="bx bx-git-repo-forked"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-medium">Lead Sources</div>
                            <div class="h3 fw-bold mb-0 text-dark">{{ number_format($totallead_sources ?? 0) }}</div>
                            <div class="text-muted small mt-1">
                                <span class="text-success fw-semibold">{{ $activelead_sources ?? 0 }} Active</span>
                            </div>
                        </div>
                    </div>
                    @can('lead-sources.view')
                        <i class="bx bx-chevron-right text-muted fs-4"></i>
                    @endcan
                </div>
            </div>
            </a>
        </div>

        <!-- Module 6: Lead Stages -->
        <div class="col-12 col-sm-6 col-xl-3">
            @can('lead-stages.view')
                <a href="{{ route('admin.lead-stages.index') }}" class="text-decoration-none d-block h-100">
            @else
                <a href="javascript:void(0);" class="text-decoration-none d-block h-100">
            @endcan
            <div class="card dashboard-card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-label-pink">
                            <i class="bx bx-bar-chart-alt-2"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-medium">Lead Stages</div>
                            <div class="h3 fw-bold mb-0 text-dark">{{ number_format($totallead_stages ?? 0) }}</div>
                            <div class="text-muted small mt-1">
                                <span class="text-success fw-semibold">{{ $activelead_stages ?? 0 }} Active</span>
                            </div>
                        </div>
                    </div>
                    @can('lead-stages.view')
                        <i class="bx bx-chevron-right text-muted fs-4"></i>
                    @endcan
                </div>
            </div>
            </a>
        </div>

        <!-- Module 7: Lead Requirements -->
        <div class="col-12 col-sm-6 col-xl-3">
            @can('lead-requirements.view')
                <a href="{{ route('admin.lead-requirements.index') }}" class="text-decoration-none d-block h-100">
            @else
                <a href="javascript:void(0);" class="text-decoration-none d-block h-100">
            @endcan
            <div class="card dashboard-card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-label-dark">
                            <i class="bx bx-list-check"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-medium">Lead Requirements</div>
                            <div class="h3 fw-bold mb-0 text-dark">{{ number_format($totallead_requirements ?? 0) }}</div>
                            <div class="text-muted small mt-1">
                                <span class="text-success fw-semibold">{{ $activelead_requirements ?? 0 }} Active</span>
                            </div>
                        </div>
                    </div>
                    @can('lead-requirements.view')
                        <i class="bx bx-chevron-right text-muted fs-4"></i>
                    @endcan
                </div>
            </div>
            </a>
        </div>

        <!-- Module 8: Follow-ups -->
        <div class="col-12 col-sm-6 col-xl-3">
            @can('followups.view')
                <a href="{{ route('admin.followups.index') }}" class="text-decoration-none d-block h-100">
            @else
                <a href="javascript:void(0);" class="text-decoration-none d-block h-100">
            @endcan
            <div class="card dashboard-card h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-label-danger">
                            <i class="bx bx-calendar-event"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-medium">Follow-ups</div>
                            <div class="h3 fw-bold mb-0 text-dark">{{ number_format($totalfollowups ?? 0) }}</div>
                            <div class="text-muted small mt-1">
                                <span class="text-danger fw-semibold">{{ $pendingfollowups ?? 0 }} Pending</span>
                            </div>
                        </div>
                    </div>
                    @can('followups.view')
                        <i class="bx bx-chevron-right text-muted fs-4"></i>
                    @endcan
                </div>
            </div>
            </a>
        </div>
    </div>
    @endif

    <!-- MAIN SECTION (2 COLUMNS GRID) -->
    <div class="row g-4">
        <!-- Left Column: Recent Data Tables (~68% width) -->
        <div class="col-12 col-lg-8 d-flex flex-column gap-4">
            @if(!$isBankDashboardUser)
            <!-- Sale Closed Performance Dynamic Chart Card -->
            <div class="card dashboard-card border-0">
                <div class="card-header bg-transparent d-flex flex-wrap align-items-center justify-content-between gap-2 py-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <div class="stat-icon-box bg-label-success" style="width: 40px; height: 40px; font-size: 1.25rem;">
                            <i class="bx bx-check-shield"></i>
                        </div>
                        <div>
                            <h5 class="card-title mb-0 fw-bold text-dark">Sale Closed Performance</h5>
                            <div class="text-muted small" id="chartPeriodLabel">{{ $saleClosedChart['period_label'] ?? 'This Month' }}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="btn-group btn-group-sm p-1 bg-light rounded-pill" role="group" id="chartPeriodBtnGroup">
                            <button type="button" class="btn btn-sm rounded-pill btn-chart-filter btn-light text-muted" data-period="weekly">Weekly</button>
                            <button type="button" class="btn btn-sm rounded-pill btn-chart-filter active btn-success" data-period="monthly">Monthly</button>
                            <button type="button" class="btn btn-sm rounded-pill btn-chart-filter btn-light text-muted" data-period="yearly">Yearly</button>
                        </div>
                        @canany(['sale-closed.view', 'leads.view'])
                            <a href="{{ route('admin.sale-closed.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-medium">View Report</a>
                        @endcanany
                    </div>
                </div>
                <div class="card-body">
                    <!-- Top Summary Stats Row -->
                    <div class="row g-3 mb-3 text-center">
                        <div class="col-4">
                            <div class="p-2 rounded bg-light border">
                                <div class="text-muted small fw-medium">Closed Deals</div>
                                <div class="h4 fw-bold mb-0 text-success" id="chart_closed_count">{{ number_format($saleClosedChart['total_closed_count'] ?? 0) }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-light border">
                                <div class="text-muted small fw-medium">Closed Revenue</div>
                                <div class="h4 fw-bold mb-0 text-primary" id="chart_closed_revenue">{{ $saleClosedChart['total_closed_revenue_formatted'] ?? '₹0.00' }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-light border">
                                <div class="text-muted small fw-medium">Avg Deal Value</div>
                                <div class="h4 fw-bold mb-0 text-dark" id="chart_avg_deal">{{ $saleClosedChart['avg_deal_value_formatted'] ?? '₹0.00' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- ApexChart Container -->
                    <div id="saleClosedApexChart" style="min-height: 310px;"></div>
                </div>
            </div>
            @endif

            <!-- Recent Customers Table Card -->
            <div class="card dashboard-card border-0">
                <div class="card-header bg-transparent d-flex align-items-center justify-content-between py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bx bx-user text-primary fs-4"></i>
                        <h5 class="card-title mb-0 fw-semibold text-dark">Recent Customers</h5>
                    </div>
                    @can('customers.view')
                        <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-medium">View All</a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 recent-table">
                        <thead>
                            <tr>
                                <th>Client ID</th>
                                <th>Name</th>
                                <th>Mobile</th>
                                <th>Email</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentCustomers as $client)
                                <tr>
                                    <td>
                                        <span class="fw-semibold text-primary">{{ $loop->iteration }}</span>
                                    </td>
                                    <td class="fw-medium text-dark">{{ $client->name }}</td>
                                    <td class="text-muted">{{ $client->mobile }}</td>
                                    <td class="text-muted small">{{ $client->email ?? 'N/A' }}</td>
                                    <td>
                                        @if($client->status == 1)
                                            <span class="badge bg-label-success badge-pill-custom">Active</span>
                                        @else
                                            <span class="badge bg-label-danger badge-pill-custom">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No customers registered yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Leads Table Card -->
            <div class="card dashboard-card border-0">
                <div class="card-header bg-transparent d-flex align-items-center justify-content-between py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bx bx-target-lock text-success fs-4"></i>
                        <h5 class="card-title mb-0 fw-semibold text-dark">Recent Leads</h5>
                    </div>
                    @can('leads.view')
                        <a href="{{ route('admin.leads.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-medium">View All</a>
                    @endcan
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 recent-table">
                        <thead>
                            <tr>
                                <th>Lead Title</th>
                                <th>Customer</th>
                                <th>Stage</th>
                                <th>Assigned To</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentLeads as $lead)
                                <tr>
                                    <td class="fw-medium text-dark">{{ $lead->lead_title }}</td>
                                    <td class="text-muted">{{ $lead->customer?->name ?? 'N/A' }}</td>
                                    <td>
                                        <span class="badge bg-label-info badge-pill-custom">{{ $lead->leadStage?->name ?? 'General' }}</span>
                                    </td>
                                    <td class="text-muted small">{{ $lead->assignedUser?->name ?? 'Unassigned' }}</td>
                                    <td>
                                        @if($lead->status == 1)
                                            <span class="badge bg-label-success badge-pill-custom">Active</span>
                                        @else
                                            <span class="badge bg-label-secondary badge-pill-custom">Closed</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No leads recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Module Overview & Quick Actions (~32% width) -->
        <div class="col-12 col-lg-4 d-flex flex-column gap-4">
            <!-- Quick Actions Card -->
            <div class="card dashboard-card border-0">
                <div class="card-body">
                    <h5 class="card-title mb-3 fw-semibold text-dark">Quick Actions</h5>

                    @can('customers.view')
                        <a href="{{ route('admin.customers.index') }}" class="quick-action-item">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon-box bg-label-primary" style="width:36px; height:36px; font-size:1.1rem;">
                                    <i class="bx bx-user-plus"></i>
                                </div>
                                <span class="fw-medium">Manage Customers</span>
                            </div>
                            <i class="bx bx-chevron-right text-muted"></i>
                        </a>
                    @endcan

                    @can('leads.view')
                        <a href="{{ route('admin.leads.index') }}" class="quick-action-item">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon-box bg-label-success" style="width:36px; height:36px; font-size:1.1rem;">
                                    <i class="bx bx-target-lock"></i>
                                </div>
                                <span class="fw-medium">Manage Leads</span>
                            </div>
                            <i class="bx bx-chevron-right text-muted"></i>
                        </a>
                    @endcan

                    @can('staff.view')
                        <a href="{{ route('admin.staff.index') }}" class="quick-action-item">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon-box bg-label-warning" style="width:36px; height:36px; font-size:1.1rem;">
                                    <i class="bx bx-group"></i>
                                </div>
                                <span class="fw-medium">Manage Staff</span>
                            </div>
                            <i class="bx bx-chevron-right text-muted"></i>
                        </a>
                    @endcan

                    @can('followups.view')
                        <a href="{{ route('admin.followups.index') }}" class="quick-action-item">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon-box bg-label-danger" style="width:36px; height:36px; font-size:1.1rem;">
                                    <i class="bx bx-calendar-event"></i>
                                </div>
                                <span class="fw-medium">Follow-ups</span>
                            </div>
                            <i class="bx bx-chevron-right text-muted"></i>
                        </a>
                    @endcan

                    @can('general-settings.view')
                        <a href="{{ route('admin.settings.general') }}" class="quick-action-item">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon-box bg-label-info" style="width:36px; height:36px; font-size:1.1rem;">
                                    <i class="bx bx-cog"></i>
                                </div>
                                <span class="fw-medium">System Settings</span>
                            </div>
                            <i class="bx bx-chevron-right text-muted"></i>
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>

@if (session('success'))
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 9999;">
        <div id="loginToast" class="toast align-items-center text-white bg-success border-0" role="alert"
            aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body text-dark">
                    {{ session('success') }}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                    aria-label="Close"></button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var loginToast = new bootstrap.Toast(document.getElementById('loginToast'));
            loginToast.show();
        });
    </script>
@endif

@push('scripts')
<script>
$(document).ready(function() {
    // -------------------------------------------------------------
    // 1. Total Calls Summary Dynamic Filter (day, week, month, year)
    // -------------------------------------------------------------
    $('.btn-calls-filter').on('click', function() {
        let btn = $(this);
        let period = btn.data('period');

        $('#callsPeriodBtnGroup .btn-calls-filter')
            .removeClass('active btn-primary')
            .addClass('btn-light text-muted');
        btn.addClass('active btn-primary').removeClass('btn-light text-muted');

        $('#callsStatsContainer').css('opacity', '0.4');

        $.ajax({
            url: "{{ route('admin.dashboard.calls-summary') }}",
            type: "GET",
            data: { period: period },
            dataType: "json",
            success: function(res) {
                $('#callsStatsContainer').css('opacity', '1');
                if (res.status && res.data) {
                    let d = res.data;
                    $('#callsPeriodLabel').text(d.period_label || '');
                    $('#stat_total_calls').text(Number(d.total_calls || 0).toLocaleString());
                    $('#stat_incoming_calls').text(d.incoming_calls || 0);
                    $('#stat_outgoing_calls').text(d.outgoing_calls || 0);
                    $('#stat_answered_calls').text(Number(d.answered_calls || 0).toLocaleString());
                    $('#stat_answer_rate').text((d.answer_rate || 0) + '%');
                    $('#stat_missed_calls').text(Number(d.missed_calls || 0).toLocaleString());
                    $('#stat_busy_calls').text(Number(d.busy_calls || 0).toLocaleString());
                    $('#stat_total_duration').text(d.total_duration_formatted || '00m 00s');
                    $('#stat_avg_duration').text(d.avg_duration_formatted || '00m 00s');

                    $('#stat_period_customers').text(Number(d.period_customers || 0).toLocaleString());
                    $('#stat_period_active_customers').text(d.period_active_customers || 0);
                    $('#stat_all_customers').text(Number(d.total_customers || 0).toLocaleString());

                    $('#stat_period_leads').text(Number(d.period_leads || 0).toLocaleString());
                    $('#stat_period_active_leads').text(d.period_active_leads || 0);
                    $('#stat_all_leads').text(Number(d.total_leads || 0).toLocaleString());

                    $('#stat_period_followups').text(Number(d.period_followups || 0).toLocaleString());
                    $('#stat_period_pending_followups').text(d.period_pending_followups || 0);
                    $('#stat_all_followups').text(Number(d.total_followups || 0).toLocaleString());
                }
            },
            error: function() {
                $('#callsStatsContainer').css('opacity', '1');
            }
        });
    });

    // -------------------------------------------------------------
    // 2. Sale Closed Dynamic ApexChart (weekly, monthly, yearly)
    // -------------------------------------------------------------
    let initialChartData = @json($saleClosedChart ?? []);
    let chartCategories = initialChartData.categories || [];
    let chartCounts = initialChartData.counts || [];
    let chartRevenues = initialChartData.revenues || [];

    let chartEl = document.querySelector("#saleClosedApexChart");
    let saleClosedChartInstance = null;

    if (chartEl && typeof ApexCharts !== 'undefined') {
        let chartOptions = {
            chart: {
                height: 320,
                type: 'area',
                toolbar: { show: false },
                dropShadow: {
                    enabled: true,
                    top: 8,
                    left: 0,
                    blur: 3,
                    color: '#71dd37',
                    opacity: 0.12
                }
            },
            colors: ['#71dd37', '#696cff'],
            dataLabels: { enabled: false },
            stroke: {
                curve: 'smooth',
                width: [2, 2]
            },
            series: [
                {
                    name: 'Closed Sales',
                    type: 'area',
                    data: chartCounts
                },
                {
                    name: 'Revenue (₹)',
                    type: 'area',
                    data: chartRevenues
                }
            ],
            xaxis: {
                categories: chartCategories,
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: {
                    style: {
                        colors: '#a1acb8',
                        fontSize: '12px'
                    }
                }
            },
            yaxis: [
                {
                    title: {
                        text: 'Closed Sales',
                        style: { color: '#71dd37', fontWeight: 600 }
                    },
                    labels: {
                        formatter: function(val) { return parseInt(val || 0); },
                        style: { colors: '#71dd37' }
                    },
                    min: 0,
                    forceNiceScale: true
                },
                {
                    opposite: true,
                    title: {
                        text: 'Revenue (₹)',
                        style: { color: '#696cff', fontWeight: 600 }
                    },
                    labels: {
                        formatter: function(val) {
                            if (val >= 100000) return '₹' + (val / 100000).toFixed(1) + 'L';
                            if (val >= 1000) return '₹' + (val / 1000).toFixed(1) + 'k';
                            return '₹' + (val || 0);
                        },
                        style: { colors: '#696cff' }
                    },
                    min: 0,
                    forceNiceScale: true
                }
            ],
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 95, 100]
                }
            },
            grid: {
                borderColor: '#e7e7e7',
                padding: { top: -20, bottom: -8, left: 10, right: 10 }
            },
            tooltip: {
                shared: true,
                intersect: false,
                y: {
                    formatter: function(y, { seriesIndex }) {
                        if (typeof y !== "undefined") {
                            return seriesIndex === 1 
                                ? '₹' + Number(y || 0).toLocaleString('en-IN') 
                                : (y || 0) + ' Deals';
                        }
                        return y;
                    }
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                markers: { radius: 12 }
            }
        };

        saleClosedChartInstance = new ApexCharts(chartEl, chartOptions);
        saleClosedChartInstance.render();
    }

    // Chart Filter Handlers (Weekly, Monthly, Yearly)
    $('.btn-chart-filter').on('click', function() {
        let btn = $(this);
        let period = btn.data('period');

        $('#chartPeriodBtnGroup .btn-chart-filter')
            .removeClass('active btn-success')
            .addClass('btn-light text-muted');
        btn.addClass('active btn-success').removeClass('btn-light text-muted');

        $('#saleClosedApexChart').css('opacity', '0.4');

        $.ajax({
            url: "{{ route('admin.dashboard.sale-closed-chart') }}",
            type: "GET",
            data: { period: period },
            dataType: "json",
            success: function(res) {
                $('#saleClosedApexChart').css('opacity', '1');
                if (res.status && res.data) {
                    let d = res.data;
                    $('#chartPeriodLabel').text(d.period_label || '');
                    $('#chart_closed_count').text(Number(d.total_closed_count || 0).toLocaleString());
                    $('#chart_closed_revenue').text(d.total_closed_revenue_formatted || '₹0.00');
                    $('#chart_avg_deal').text(d.avg_deal_value_formatted || '₹0.00');

                    if (saleClosedChartInstance) {
                        saleClosedChartInstance.updateOptions({
                            xaxis: { categories: d.categories || [] }
                        });
                        saleClosedChartInstance.updateSeries([
                            { name: 'Closed Sales', data: d.counts || [] },
                            { name: 'Revenue (₹)', data: d.revenues || [] }
                        ]);
                    }
                }
            },
            error: function() {
                $('#saleClosedApexChart').css('opacity', '1');
            }
        });
    });
});
</script>
@endpush
@endsection
