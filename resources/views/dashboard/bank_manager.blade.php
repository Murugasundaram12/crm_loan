@if(!empty($bankDashboard))
@php
    $bdFilters = $bankDashboard['filters'] ?? [];
    $bdPeriod  = $bdFilters['period'] ?? 'day';
    $bdOptions = $bankDashboard['filter_options'] ?? [];
    $bdCards   = $bankDashboard['summary_cards'] ?? [];
    $bdPerf    = $bankDashboard['employee_performance'] ?? [];
    $bdLoans   = $bankDashboard['loan_status_overview'] ?? [];
    $bdFollow  = $bankDashboard['followup_overview'] ?? [];
    $bdRecs    = $bankDashboard['recent_recordings'] ?? collect();
@endphp

<!-- Bank Loan Telecalling Dashboard Section -->
<div class="mb-4" id="bank-manager-dashboard">
    <!-- F. Filters (Old CRM Period Pill Bar + Bank Loan Filters) -->
    <div class="card dashboard-card border-0 mb-4 shadow-sm">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('admin.dashboard') }}" id="bankDashboardFilterForm">
                <input type="hidden" name="period" id="bd_filter_period" value="{{ $bdPeriod }}">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-2 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-label-info">
                            <i class="bx bx-bar-chart-alt-2 fs-3"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">Bank Loan Telecalling Overview</h5>
                            <div class="text-muted small">Filter performance, calls, leads &amp; follow-ups</div>
                        </div>
                    </div>
                    <div class="btn-group btn-group-sm p-1 bg-light rounded-pill" role="group">
                        @foreach(['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year', 'all' => 'All'] as $pKey => $pLabel)
                            <button type="button"
                                    class="btn btn-sm rounded-pill btn-bd-period {{ $bdPeriod === $pKey ? 'active btn-primary' : 'btn-light text-muted' }}"
                                    data-period="{{ $pKey }}">{{ $pLabel }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold mb-1">Date</label>
                        <input type="date" name="date" class="form-control form-control-sm" value="{{ $bdFilters['date'] ?? date('Y-m-d') }}">
                    </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Branch</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">All Branches</option>
                        @foreach($bdOptions['branches'] ?? [] as $branch)
                            <option value="{{ $branch->id }}" {{ ($bdFilters['branch_id'] ?? null) == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Team</label>
                    <select name="team_id" class="form-select form-select-sm">
                        <option value="">All Teams</option>
                        @foreach($bdOptions['teams'] ?? [] as $team)
                            <option value="{{ $team->id }}" {{ ($bdFilters['team_id'] ?? null) == $team->id ? 'selected' : '' }}>
                                {{ $team->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Employee</label>
                    <select name="employee_id" class="form-select form-select-sm">
                        <option value="">All Employees</option>
                        @foreach($bdOptions['employees'] ?? [] as $emp)
                            <option value="{{ $emp->id }}" {{ ($bdFilters['employee_id'] ?? null) == $emp->id ? 'selected' : '' }}>
                                {{ $emp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Loan Type</label>
                    <select name="loan_type_id" class="form-select form-select-sm">
                        <option value="">All Loan Types</option>
                        @foreach($bdOptions['loan_types'] ?? [] as $lt)
                            <option value="{{ $lt->lead_requirements_id }}" {{ ($bdFilters['loan_type_id'] ?? null) == $lt->lead_requirements_id ? 'selected' : '' }}>
                                {{ $lt->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Loan Status</label>
                    <select name="loan_status_id" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach($bdOptions['loan_statuses'] ?? [] as $ls)
                            <option value="{{ $ls['id'] }}" {{ ($bdFilters['loan_status_id'] ?? null) == $ls['id'] ? 'selected' : '' }}>
                                {{ $ls['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                    <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="bx bx-filter-alt me-1"></i> Apply Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.btn-bd-period').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var input = document.getElementById('bd_filter_period');
                    var form = document.getElementById('bankDashboardFilterForm');
                    if (input && form) {
                        input.value = this.getAttribute('data-period');
                        form.submit();
                    }
                });
            });
        });
    </script>

    <!-- A. Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.staff.index') }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Total Employees</span>
                            <h4 class="fw-bold mb-0 mt-1">{{ $bdCards['total_employees'] ?? 0 }}</h4>
                        </div>
                        <div class="stat-icon-box bg-label-primary"><i class="bx bx-group"></i></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.call-logs.index') }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Today's Total Calls</span>
                            <h4 class="fw-bold mb-0 mt-1">{{ $bdCards['today_total_calls'] ?? 0 }}</h4>
                        </div>
                        <div class="stat-icon-box bg-label-info"><i class="bx bx-phone-call"></i></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.daily-targets.index') }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Daily Target</span>
                            <h4 class="fw-bold mb-0 mt-1">{{ $bdCards['daily_target'] ?? 0 }}</h4>
                        </div>
                        <div class="stat-icon-box bg-label-dark"><i class="bx bx-target-lock"></i></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.call-logs.index') }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Calls Completed</span>
                            <h4 class="fw-bold mb-0 mt-1 text-success">{{ $bdCards['calls_completed'] ?? 0 }}</h4>
                        </div>
                        <div class="stat-icon-box bg-label-success"><i class="bx bx-check-double"></i></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.followups.index') }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Pending Follow-ups</span>
                            <h4 class="fw-bold mb-0 mt-1 text-warning">{{ $bdCards['pending_followups'] ?? 0 }}</h4>
                        </div>
                        <div class="stat-icon-box bg-label-warning"><i class="bx bx-calendar-exclamation"></i></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.leads.index') }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Total Loan Leads</span>
                            <h4 class="fw-bold mb-0 mt-1">{{ $bdCards['total_loan_leads'] ?? 0 }}</h4>
                        </div>
                        <div class="stat-icon-box bg-label-purple"><i class="bx bx-briefcase"></i></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.loan-reports.index', ['report' => 'approved']) }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Approved Loans</span>
                            <h4 class="fw-bold mb-0 mt-1 text-success">{{ $bdCards['approved_loans'] ?? 0 }}</h4>
                        </div>
                        <div class="stat-icon-box bg-label-success"><i class="bx bx-badge-check"></i></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('admin.loan-reports.index', ['report' => 'documents']) }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card dashboard-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Pending Documents</span>
                            <h4 class="fw-bold mb-0 mt-1 text-danger">{{ $bdCards['pending_documents'] ?? 0 }}</h4>
                        </div>
                        <div class="stat-icon-box bg-label-danger"><i class="bx bx-file-blank"></i></div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- A2. Loan Pipeline Cards (Login -> Approved -> Dispatched -> Rejected) -->
    @php $bdPipe = $bankDashboard['pipeline_overview'] ?? []; @endphp
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.leads.index', array_filter(['lead_stage_id' => $bdPipe['login_stage_id'] ?? null])) }}" class="text-decoration-none d-block h-100">
                <div class="card dashboard-card h-100 border-start border-primary border-3">
                    <div class="card-body">
                        <span class="text-muted small fw-semibold d-block">Stage 1: Login</span>
                        <div class="d-flex justify-content-between align-items-baseline mt-1">
                            <h4 class="fw-bold mb-0 text-primary">{{ $bdPipe['login_count'] ?? 0 }}</h4>
                            <span class="badge bg-label-primary">₹{{ number_format((float) ($bdPipe['login_amount'] ?? 0), 0) }}</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.leads.index', array_filter(['lead_stage_id' => $bdPipe['approved_stage_id'] ?? null])) }}" class="text-decoration-none d-block h-100">
                <div class="card dashboard-card h-100 border-start border-info border-3">
                    <div class="card-body">
                        <span class="text-muted small fw-semibold d-block">Stage 2: Approved</span>
                        <div class="d-flex justify-content-between align-items-baseline mt-1">
                            <h4 class="fw-bold mb-0 text-info">{{ $bdPipe['approved_count'] ?? 0 }}</h4>
                            <span class="badge bg-label-info">₹{{ number_format((float) ($bdPipe['approved_amount'] ?? 0), 0) }}</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.leads.index', array_filter(['lead_stage_id' => $bdPipe['dispatched_stage_id'] ?? null])) }}" class="text-decoration-none d-block h-100">
                <div class="card dashboard-card h-100 border-start border-success border-3">
                    <div class="card-body">
                        <span class="text-muted small fw-semibold d-block">Stage 3: Dispatched</span>
                        <div class="d-flex justify-content-between align-items-baseline mt-1">
                            <h4 class="fw-bold mb-0 text-success">{{ $bdPipe['dispatched_count'] ?? 0 }}</h4>
                            <span class="badge bg-label-success">₹{{ number_format((float) ($bdPipe['dispatched_amount'] ?? 0), 0) }}</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('admin.leads.index', array_filter(['lead_stage_id' => $bdPipe['rejected_stage_id'] ?? null])) }}" class="text-decoration-none d-block h-100">
                <div class="card dashboard-card h-100 border-start border-danger border-3">
                    <div class="card-body">
                        <span class="text-muted small fw-semibold d-block">Rejected</span>
                        <div class="d-flex justify-content-between align-items-baseline mt-1">
                            <h4 class="fw-bold mb-0 text-danger">{{ $bdPipe['rejected_count'] ?? 0 }}</h4>
                            <span class="badge bg-label-danger">Cases</span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- B. Employee Performance Table & C. Loan Status Overview + D. Follow-up Overview -->
    <div class="row g-4 mb-4">
        @can('call-logs.view')
        <div class="col-lg-7">
            <div class="card dashboard-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Employee Performance ({{ $bdFilters['date'] ?? date('Y-m-d') }})</h6>
                    <span class="badge bg-label-primary">{{ count($bdPerf) }} Staff</span>
                </div>
                <div class="table-responsive">
                    <table class="table recent-table mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th class="text-end">Target</th>
                                <th class="text-end">Calls</th>
                                <th class="text-end">Achievement</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bdPerf as $row)
                                @php
                                    $ach = $row['achievement'];
                                    $badgeClass = $ach >= 100 ? 'bg-label-success' : ($ach >= 75 ? 'bg-label-primary' : 'bg-label-warning');
                                    $empFilterUrl = route('admin.dashboard', array_merge(request()->query(), ['employee_id' => $row['id']]));
                                    $isSelectedEmp = ($bdFilters['employee_id'] ?? null) == $row['id'];
                                @endphp
                                <tr class="{{ $isSelectedEmp ? 'table-primary' : '' }}">
                                    <td class="fw-semibold">
                                        <a href="{{ $empFilterUrl }}" class="text-decoration-none fw-semibold {{ $isSelectedEmp ? 'text-primary' : 'text-dark' }}">
                                            {{ $row['name'] }}
                                        </a>
                                    </td>
                                    <td class="text-end">{{ $row['target'] }}</td>
                                    <td class="text-end fw-bold">{{ $row['calls'] }}</td>
                                    <td class="text-end">
                                        <span class="badge {{ $badgeClass }}">{{ $ach }}%</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No employee data available.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endcan

        <div class="col-lg-5">
            @can('leads.view')
            <div class="card dashboard-card mb-4">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Loan Status Overview</h6>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2">
                        @forelse($bdLoans as $stage)
                            <div class="col-6">
                                <div class="p-2 border rounded-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small text-muted">{{ $stage['name'] }}</div>
                                        <div class="fw-bold fs-6">{{ $stage['count'] }}</div>
                                    </div>
                                    <span class="badge bg-label-info">₹{{ number_format($stage['amount'], 0) }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-muted small text-center py-2">No loan stages configured.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            @endcan

            @can('followups.view')
            <div class="card dashboard-card">
                <div class="card-header">
                    <h6 class="fw-bold mb-0">Follow-up Overview</h6>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-2 rounded-3 bg-label-info">
                                <div class="small fw-semibold">Today</div>
                                <div class="fs-5 fw-bold">{{ $bdFollow['today'] ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3 bg-label-primary">
                                <div class="small fw-semibold">Upcoming</div>
                                <div class="fs-5 fw-bold">{{ $bdFollow['upcoming'] ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3 bg-label-danger">
                                <div class="small fw-semibold">Overdue</div>
                                <div class="fs-5 fw-bold">{{ $bdFollow['overdue'] ?? 0 }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endcan
        </div>
    </div>

    <!-- E. Recent Call Recordings -->
    @can('call-recordings.view')
    <div class="card dashboard-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0">Recent Call Recordings</h6>
            <a href="{{ route('admin.call-recordings.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table recent-table mb-0">
                <thead>
                    <tr>
                        <th>Employee Name</th>
                        <th>Customer Name</th>
                        <th>Call Date &amp; Time</th>
                        <th>Duration</th>
                        <th>Recording Playback</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bdRecs as $rec)
                        <tr>
                            <td class="fw-semibold">{{ $rec->creator->name ?? 'N/A' }}</td>
                            <td>{{ $rec->customer->name ?? ($rec->lead->customer_name ?? ($rec->lead->lead_title ?? 'N/A')) }}</td>
                            <td>{{ $rec->created_at ? $rec->created_at->format('d M Y, h:i A') : 'N/A' }}</td>
                            <td>{{ $rec->duration ?? '00:00' }}</td>
                            <td>
                                @if(!empty($rec->recording_file))
                                    <audio controls preload="none" style="height: 32px; max-width: 240px;">
                                        <source src="{{ route('admin.call-recordings.play', $rec->call_id) }}">
                                        Your browser does not support audio playback.
                                    </audio>
                                @else
                                    <span class="text-muted small">No audio file</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">No call recordings found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endcan
</div>
@endif
