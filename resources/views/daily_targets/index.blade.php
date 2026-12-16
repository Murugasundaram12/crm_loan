@extends('layouts.master')
@section('title', 'Daily Call Targets')

@section('content')
@php
    $activePeriod = $filters['filter_type'] ?? 'daily';
@endphp
<div class="container-xxl flex-grow-1 container-p-y">
    <div id="target-alert-container"></div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Analytics KPI Cards (Leads-style) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-start border-primary border-4 kpi-card-clickable" id="kpi_card_total_targets" style="cursor: pointer;" title="Click to reset filters">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block" id="kpi_days_label">Total Target ({{ $filters['days_count'] }}d)</small>
                    <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_total_target">{{ $summary['total_target'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-start border-success border-4 kpi-card-clickable" id="kpi_card_achieved_targets" style="cursor: pointer;" title="Click to filter achieved (>= 100%)">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Completed Calls</small>
                    <h3 class="mb-0 text-success fw-bold mt-1" id="kpi_total_completed">{{ $summary['total_completed'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-start border-warning border-4">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Pending Calls</small>
                    <h3 class="mb-0 text-warning fw-bold mt-1" id="kpi_total_pending">{{ $summary['total_pending'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-start border-info border-4">
                <div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Overall Achievement</small>
                    <h3 class="mb-0 text-info fw-bold mt-1" id="kpi_overall_achievement">{{ $summary['overall_achievement'] }}%</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
            <h5 class="card-header p-0 m-0"><i class="bx bx-bullseye me-2"></i>Daily Call Target Management</h5>
            <span class="badge bg-label-primary" id="kpi_target_count_badge">{{ count($rows) }} {{ count($rows) === 1 ? 'employee' : 'employees' }}</span>
        </div>

        <!-- Leads-style Filter Bar -->
        <div class="p-3 bg-light border-bottom">
            <form id="targetFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-12">
                        <label class="form-label fw-semibold d-block">Date Period</label>
                        <div class="btn-group btn-group-sm" role="group" id="targetPeriodBtnGroup">
                            <button type="button" class="btn btn-outline-primary btn-target-period {{ $activePeriod === 'daily' ? 'active' : '' }}" data-period="daily">Daily</button>
                            <button type="button" class="btn btn-outline-primary btn-target-period {{ $activePeriod === 'weekly' ? 'active' : '' }}" data-period="weekly">Weekly</button>
                            <button type="button" class="btn btn-outline-primary btn-target-period {{ $activePeriod === 'monthly' ? 'active' : '' }}" data-period="monthly">Monthly</button>
                            <button type="button" class="btn btn-outline-primary btn-target-period {{ $activePeriod === 'custom' ? 'active' : '' }}" data-period="custom">Custom</button>
                        </div>
                        <input type="hidden" name="filter_type" id="target_filter_period" value="{{ $activePeriod }}">
                    </div>

                    <div class="col-md-3 target-filter-date-group {{ $activePeriod === 'daily' ? '' : 'd-none' }}" id="target_group_daily">
                        <label class="form-label fw-semibold">Date</label>
                        <input type="date" name="date" id="target_filter_date" class="form-control form-control-sm" value="{{ $filters['date'] ?? date('Y-m-d') }}">
                    </div>

                    <div class="col-md-3 target-filter-date-group {{ $activePeriod === 'monthly' ? '' : 'd-none' }}" id="target_group_monthly">
                        <label class="form-label fw-semibold">Month</label>
                        <input type="month" name="month" id="target_filter_month" class="form-control form-control-sm" value="{{ $filters['month'] ?? date('Y-m') }}">
                    </div>

                    <div class="col-md-3 target-filter-date-group {{ $activePeriod === 'custom' ? '' : 'd-none' }}" id="target_group_custom_start">
                        <label class="form-label fw-semibold">From Date</label>
                        <input type="date" name="from_date" id="target_filter_from_date" class="form-control form-control-sm" value="{{ $filters['from_date'] }}">
                    </div>

                    <div class="col-md-3 target-filter-date-group {{ $activePeriod === 'custom' ? '' : 'd-none' }}" id="target_group_custom_end">
                        <label class="form-label fw-semibold">To Date</label>
                        <input type="date" name="to_date" id="target_filter_to_date" class="form-control form-control-sm" value="{{ $filters['to_date'] }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Branch</label>
                        <select name="branch_id" id="target_filter_branch" class="form-select form-select-sm">
                            <option value="">-- All Branches --</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (int) ($filters['branch_id'] ?? 0) === (int) $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Team</label>
                        <select name="team_id" id="target_filter_team" class="form-select form-select-sm">
                            <option value="">-- All Teams --</option>
                            @foreach($teams as $team)
                                <option value="{{ $team->id }}" {{ (int) ($filters['team_id'] ?? 0) === (int) $team->id ? 'selected' : '' }}>{{ $team->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Employee</label>
                        <select name="employee_id" id="target_filter_employee" class="form-select form-select-sm">
                            <option value="">-- All Employees --</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ (int) ($filters['employee_id'] ?? 0) === (int) $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Achievement Status</label>
                        <select name="achievement_status" id="target_filter_achievement" class="form-select form-select-sm">
                            <option value="">-- All Statuses --</option>
                            <option value="achieved" {{ ($filters['achievement_status'] ?? '') === 'achieved' ? 'selected' : '' }}>Achieved (&ge; 100%)</option>
                            <option value="on_track" {{ ($filters['achievement_status'] ?? '') === 'on_track' ? 'selected' : '' }}>On Track (75% - 99%)</option>
                            <option value="below" {{ ($filters['achievement_status'] ?? '') === 'below' ? 'selected' : '' }}>Below Target (&lt; 75%)</option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bx bx-filter-alt me-1"></i> Apply Filter
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="resetTargetFilterBtn" title="Reset Filters">
                            <i class="bx bx-refresh me-1"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-responsive text-nowrap p-3">
            <table id="daily-targets-table" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th class="text-center">#</th>
                        <th>Employee</th>
                        <th>Branch</th>
                        <th>Team</th>
                        <th class="text-end">Daily Target</th>
                        <th class="text-end">Period Target</th>
                        <th class="text-end">Completed Calls</th>
                        <th class="text-end">Pending Calls</th>
                        <th class="text-end">Achievement</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Loaded via AJAX DataTables -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Daily Target Modal -->
<div class="modal fade" id="editTargetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <form id="editTargetForm" method="POST">
                @csrf
                <input type="hidden" id="edit_target_user_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-edit-alt me-1"></i> Update Daily Target</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2 small text-muted">Employee: <strong id="edit_target_employee_name"></strong></div>
                    <label class="form-label">Daily Call Target <span class="text-danger">*</span></label>
                    <input type="number" name="daily_call_target" id="edit_target_value" min="1" max="1000" class="form-control" required>
                    <div class="invalid-feedback" id="edit_target_error"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="saveTargetBtn">Save Target</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    window.canEditDailyTarget = @json($canEditTarget);
</script>
@endsection
