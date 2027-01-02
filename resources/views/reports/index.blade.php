@extends('layouts.master')
@section('title', 'Bank Loan Reports & Analytics')

@section('content')
@php
    $reportTabs = [
        'category'  => ['label' => 'Loan Category Report', 'icon' => 'bx-category'],
        'status'    => ['label' => 'Loan Status Report', 'icon' => 'bx-stats'],
        'documents' => ['label' => 'Document Pending Report', 'icon' => 'bx-file'],
        'approved'  => ['label' => 'Approved / Debited Loan Report', 'icon' => 'bx-rupee'],
        'targets'   => ['label' => 'Target Achievement Report', 'icon' => 'bx-bullseye'],
        'dealers'   => ['label' => 'Dealer Performance Report', 'icon' => 'bx-store'],
    ];

    $activePeriod = $filters['filter_type'] ?? 'all';
    $activeQueryParams = array_filter([
        'filter_type'    => $activePeriod !== 'all' ? $activePeriod : null,
        'date'           => $activePeriod === 'daily' ? ($filters['date'] ?? null) : null,
        'month'          => $activePeriod === 'monthly' ? ($filters['month'] ?? null) : null,
        'from_date'      => $filters['from_date'] ?? null,
        'to_date'        => $filters['to_date'] ?? null,
        'branch_id'      => $filters['branch_id'] ?? null,
        'team_id'        => $filters['team_id'] ?? null,
        'employee_id'    => $filters['employee_id'] ?? null,
        'loan_type_id'   => $filters['loan_type_id'] ?? null,
        'loan_status_id' => $filters['loan_status_id'] ?? null,
    ], fn ($v) => $v !== null && $v !== '');

    $exportParams = array_merge(['report' => $activeReport], $activeQueryParams);
    $summary = $reportData['summary'] ?? [];
    $rows = $reportData['rows'] ?? [];
@endphp

<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Report Tabs -->
    <ul class="nav nav-pills flex-wrap gap-2 mb-4">
        @foreach($reportTabs as $key => $tab)
            <li class="nav-item">
                <a href="{{ route('admin.loan-reports.index', array_merge(['report' => $key], $activeQueryParams)) }}"
                   class="nav-link {{ $activeReport === $key ? 'active' : 'bg-white border text-body' }}">
                    <i class="bx {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }}
                </a>
            </li>
        @endforeach
    </ul>

    <!-- Summary KPI Cards (Leads-style) -->
    <div class="row g-3 mb-4">
        @if($activeReport === 'category' || $activeReport === 'status')
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-primary border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Total Leads</small>
                    <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_r_1_val">{{ $summary['total_leads'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-info border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Requested Amount</small>
                    <h4 class="mb-0 text-info fw-bold mt-1" id="kpi_r_2_val">&#8377;{{ number_format((float) ($summary['requested_amount'] ?? 0), 2) }}</h4>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-success border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Approved Amount</small>
                    <h4 class="mb-0 text-success fw-bold mt-1" id="kpi_r_3_val">&#8377;{{ number_format((float) ($summary['approved_amount'] ?? 0), 2) }}</h4>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-warning border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Debited / Pending</small>
                    <h5 class="mb-0 text-warning fw-bold mt-1" id="kpi_r_4_val">&#8377;{{ number_format((float) ($summary['debited_amount'] ?? 0), 2) }}</h5>
                    <small class="text-muted" id="kpi_r_4_sub">Pending: &#8377;{{ number_format((float) ($summary['pending_amount'] ?? 0), 2) }}</small>
                </div></div>
            </div>
        @elseif($activeReport === 'documents')
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-primary border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Checked Leads</small>
                    <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_r_1_val">{{ $summary['total_checked_leads'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-warning border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Pending Document Leads</small>
                    <h3 class="mb-0 text-warning fw-bold mt-1" id="kpi_r_2_val">{{ $summary['pending_leads_count'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-success border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Complete Leads</small>
                    <h3 class="mb-0 text-success fw-bold mt-1" id="kpi_r_3_val">{{ $summary['complete_leads_count'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-danger border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Total Missing Documents</small>
                    <h3 class="mb-0 text-danger fw-bold mt-1" id="kpi_r_4_val">{{ $summary['total_missing_documents'] ?? 0 }}</h3>
                </div></div>
            </div>
        @elseif($activeReport === 'approved')
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-primary border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Approved / Debited Leads</small>
                    <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_r_1_val">{{ $summary['total_leads'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-success border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Total Approved Amount</small>
                    <h4 class="mb-0 text-success fw-bold mt-1" id="kpi_r_2_val">&#8377;{{ number_format((float) ($summary['total_approved'] ?? 0), 2) }}</h4>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-info border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Total Debited Amount</small>
                    <h4 class="mb-0 text-info fw-bold mt-1" id="kpi_r_3_val">&#8377;{{ number_format((float) ($summary['total_debited'] ?? 0), 2) }}</h4>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-warning border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Total Pending Amount</small>
                    <h4 class="mb-0 text-warning fw-bold mt-1" id="kpi_r_4_val">&#8377;{{ number_format((float) ($summary['total_pending'] ?? 0), 2) }}</h4>
                </div></div>
            </div>
        @elseif($activeReport === 'targets')
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-primary border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Total Target ({{ $reportData['filters']['days_count'] ?? 1 }}d)</small>
                    <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_r_1_val">{{ $summary['total_target'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-success border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Completed Calls</small>
                    <h3 class="mb-0 text-success fw-bold mt-1" id="kpi_r_2_val">{{ $summary['total_completed'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-warning border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Pending Calls</small>
                    <h3 class="mb-0 text-warning fw-bold mt-1" id="kpi_r_3_val">{{ $summary['total_pending'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-info border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Overall Achievement</small>
                    <h3 class="mb-0 text-info fw-bold mt-1" id="kpi_r_4_val">{{ $summary['overall_achievement'] ?? 0 }}%</h3>
                </div></div>
            </div>
        @elseif($activeReport === 'dealers')
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-primary border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Dealers With Leads</small>
                    <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_r_1_val">{{ $summary['total_dealers'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-info border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Total Leads Given</small>
                    <h3 class="mb-0 text-info fw-bold mt-1" id="kpi_r_2_val">{{ $summary['total_leads'] ?? 0 }}</h3>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-success border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Approved Loans</small>
                    <h4 class="mb-0 text-success fw-bold mt-1" id="kpi_r_3_val">{{ $summary['total_approved_count'] ?? 0 }}</h4>
                    <small class="text-muted" id="kpi_r_3_sub">&#8377;{{ number_format((float) ($summary['total_approved_amount'] ?? 0), 2) }}</small>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card shadow-sm border-start border-warning border-4"><div class="card-body p-3 text-center">
                    <small class="text-muted text-uppercase fw-semibold d-block">Dispatched (Sales)</small>
                    <h4 class="mb-0 text-warning fw-bold mt-1" id="kpi_r_4_val">{{ $summary['total_dispatched_count'] ?? 0 }}</h4>
                    <small class="text-muted" id="kpi_r_4_sub">&#8377;{{ number_format((float) ($summary['total_debited_amount'] ?? 0), 2) }}</small>
                </div></div>
            </div>
        @endif
    </div>

    <!-- Main Card with Leads-style Filter Bar + DataTable -->
    <div class="card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <h5 class="card-header p-0 m-0"><i class="bx {{ $reportTabs[$activeReport]['icon'] }} me-2"></i>{{ $reportTabs[$activeReport]['label'] }}</h5>
                <span class="badge bg-label-primary" id="kpi_report_count_badge">{{ count($rows) }} {{ count($rows) === 1 ? 'record' : 'records' }}</span>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.loan-reports.export-csv', $exportParams) }}" id="btnExportReportCsv" class="btn btn-sm btn-outline-success">
                    <i class="bx bx-spreadsheet me-1"></i> Export CSV
                </a>
                <a href="{{ route('admin.loan-reports.export-pdf', $exportParams) }}" id="btnExportReportPdf" class="btn btn-sm btn-outline-danger">
                    <i class="bx bxs-file-pdf me-1"></i> Export PDF
                </a>
            </div>
        </div>

        <!-- Leads-style Filter Bar -->
        <div class="p-3 bg-light border-bottom">
            <form id="loanReportFilterForm">
                <input type="hidden" name="report" id="report_active_type" value="{{ $activeReport }}">
                <div class="row g-3 align-items-end">
                    <div class="col-12">
                        <label class="form-label fw-semibold d-block">Date Period</label>
                        <div class="btn-group btn-group-sm" role="group" id="reportPeriodBtnGroup">
                            <button type="button" class="btn btn-outline-primary btn-report-period {{ $activePeriod === 'all' ? 'active' : '' }}" data-period="all">All Time</button>
                            <button type="button" class="btn btn-outline-primary btn-report-period {{ $activePeriod === 'daily' ? 'active' : '' }}" data-period="daily">Daily</button>
                            <button type="button" class="btn btn-outline-primary btn-report-period {{ $activePeriod === 'weekly' ? 'active' : '' }}" data-period="weekly">Weekly</button>
                            <button type="button" class="btn btn-outline-primary btn-report-period {{ $activePeriod === 'monthly' ? 'active' : '' }}" data-period="monthly">Monthly</button>
                            <button type="button" class="btn btn-outline-primary btn-report-period {{ $activePeriod === 'custom' ? 'active' : '' }}" data-period="custom">Custom</button>
                        </div>
                        <input type="hidden" name="filter_type" id="report_filter_period" value="{{ $activePeriod }}">
                    </div>

                    <div class="col-md-3 report-filter-date-group {{ $activePeriod === 'daily' ? '' : 'd-none' }}" id="report_group_daily">
                        <label class="form-label fw-semibold">Date</label>
                        <input type="date" name="date" id="report_filter_date" class="form-control form-control-sm" value="{{ $filters['date'] ?? date('Y-m-d') }}">
                    </div>

                    <div class="col-md-3 report-filter-date-group {{ $activePeriod === 'monthly' ? '' : 'd-none' }}" id="report_group_monthly">
                        <label class="form-label fw-semibold">Month</label>
                        <input type="month" name="month" id="report_filter_month" class="form-control form-control-sm" value="{{ $filters['month'] ?? date('Y-m') }}">
                    </div>

                    <div class="col-md-3 report-filter-date-group {{ $activePeriod === 'custom' ? '' : 'd-none' }}" id="report_group_custom_start">
                        <label class="form-label fw-semibold">From Date</label>
                        <input type="date" name="from_date" id="report_filter_from_date" class="form-control form-control-sm" value="{{ $filters['from_date'] ?? '' }}">
                    </div>

                    <div class="col-md-3 report-filter-date-group {{ $activePeriod === 'custom' ? '' : 'd-none' }}" id="report_group_custom_end">
                        <label class="form-label fw-semibold">To Date</label>
                        <input type="date" name="to_date" id="report_filter_to_date" class="form-control form-control-sm" value="{{ $filters['to_date'] ?? '' }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Branch</label>
                        <select name="branch_id" id="report_filter_branch" class="form-select form-select-sm">
                            <option value="">-- All Branches --</option>
                            @foreach($options['branches'] as $branch)
                                <option value="{{ $branch->id }}" {{ (int) ($filters['branch_id'] ?? 0) === (int) $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Team</label>
                        <select name="team_id" id="report_filter_team" class="form-select form-select-sm">
                            <option value="">-- All Teams --</option>
                            @foreach($options['teams'] as $team)
                                <option value="{{ $team->id }}" {{ (int) ($filters['team_id'] ?? 0) === (int) $team->id ? 'selected' : '' }}>{{ $team->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Employee</label>
                        <select name="employee_id" id="report_filter_employee" class="form-select form-select-sm">
                            <option value="">-- All Employees --</option>
                            @foreach($options['employees'] as $emp)
                                <option value="{{ $emp->id }}" {{ (int) ($filters['employee_id'] ?? 0) === (int) $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Loan Type</label>
                        <select name="loan_type_id" id="report_filter_loan_type" class="form-select form-select-sm">
                            <option value="">-- All Loan Types --</option>
                            @foreach($options['loanTypes'] as $type)
                                <option value="{{ $type->lead_requirements_id }}" {{ (int) ($filters['loan_type_id'] ?? 0) === (int) $type->lead_requirements_id ? 'selected' : '' }}>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Loan Status</label>
                        <select name="loan_status_id" id="report_filter_loan_status" class="form-select form-select-sm">
                            <option value="">-- All Statuses --</option>
                            @foreach($options['loanStatuses'] as $status)
                                <option value="{{ $status->lead_stage_id }}" {{ (int) ($filters['loan_status_id'] ?? 0) === (int) $status->lead_stage_id ? 'selected' : '' }}>{{ $status->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bx bx-filter-alt me-1"></i> Apply Filter
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="resetReportFilterBtn" title="Reset Filters">
                            <i class="bx bx-refresh me-1"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- AJAX DataTable -->
        <div class="table-responsive text-nowrap p-3">
            <table id="loan-reports-table" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    @if($activeReport === 'category')
                        <tr>
                            <th>Category</th>
                            <th>Customers</th>
                            <th class="text-end">Lead Count</th>
                            <th class="text-end">Requested Amount</th>
                            <th class="text-end">Approved Amount</th>
                            <th class="text-end">Debited Amount</th>
                            <th class="text-end">Pending Amount</th>
                        </tr>
                    @elseif($activeReport === 'status')
                        <tr>
                            <th>Loan Status</th>
                            <th>Customers</th>
                            <th class="text-end">Lead Count</th>
                            <th class="text-end">Requested Amount</th>
                            <th class="text-end">Approved Amount</th>
                            <th class="text-end">Debited Amount</th>
                            <th class="text-end">Pending Amount</th>
                        </tr>
                    @elseif($activeReport === 'documents')
                        <tr>
                            <th>Lead Reference</th>
                            <th>Customer</th>
                            <th>Loan Category</th>
                            <th>Employee</th>
                            <th>Missing Documents</th>
                        </tr>
                    @elseif($activeReport === 'approved')
                        <tr>
                            <th>Lead Reference</th>
                            <th>Customer</th>
                            <th>Branch</th>
                            <th>Employee</th>
                            <th class="text-end">Requested Amount</th>
                            <th class="text-end">Approved Amount</th>
                            <th class="text-end">Debited Amount</th>
                            <th class="text-end">Pending Amount</th>
                        </tr>
                    @elseif($activeReport === 'targets')
                        <tr>
                            <th>Employee</th>
                            <th>Branch</th>
                            <th>Team</th>
                            <th class="text-end">Daily Target</th>
                            <th class="text-end">Actual Calls</th>
                            <th class="text-end">Achievement Percentage</th>
                        </tr>
                    @elseif($activeReport === 'dealers')
                        <tr>
                            <th>Dealer</th>
                            <th>City / Branch</th>
                            <th class="text-end">Leads Given</th>
                            <th class="text-end">Login</th>
                            <th class="text-end">Approved</th>
                            <th class="text-end">Dispatched (Sales)</th>
                            <th class="text-end">Approved Amount</th>
                            <th class="text-end">Dispatched Amount</th>
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @if($activeReport === 'approved')
                        @foreach($rows as $row)
                            <tr>
                                <td><strong>#{{ $row['lead_id'] }}</strong></td>
                                <td><div><strong>{{ $row['customer_name'] }}</strong><br><small class="text-muted">{{ $row['loan_category'] }} &middot; {{ $row['loan_status'] }}</small></div></td>
                                <td><span class="badge bg-label-primary">{{ $row['branch'] }}</span></td>
                                <td>{{ $row['employee'] }}</td>
                                <td class="text-end">&#8377;{{ number_format((float) $row['requested_amount'], 2) }}</td>
                                <td class="text-end text-success">&#8377;{{ number_format((float) $row['approved_amount'], 2) }}</td>
                                <td class="text-end text-primary">&#8377;{{ number_format((float) $row['debited_amount'], 2) }}</td>
                                <td class="text-end text-warning fw-semibold">&#8377;{{ number_format((float) $row['pending_amount'], 2) }}</td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Full Customers List Modal -->
<div class="modal fade" id="reportCustomersModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="reportCustomersModalTitle">Customers</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="reportCustomersModalBody"></div>
        </div>
    </div>
</div>
@endsection
