@extends('layouts.master')
@section('title', 'AI Quality Call Reports - Loan CRM')
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="bx bx-bot me-2 text-primary"></i>AI Quality Calls &amp; Follow-up Report</h4>
            <p class="text-muted mb-0 small">Automated quality call filtration from uploaded recordings for next-day follow-up.</p>
        </div>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('admin.ai-quality-reports.analyze') }}">
                @csrf
                <input type="hidden" name="from_date" value="{{ $fromDate ?? $date }}">
                <input type="hidden" name="to_date" value="{{ $toDate ?? $date }}">
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="bx bx-play-circle me-1"></i> Analyze Pending Calls
                </button>
            </form>
            <a href="{{ route('admin.ai-quality-reports.pdf', ['from_date' => $fromDate ?? $date, 'to_date' => $toDate ?? $date, 'employee_id' => $employeeId, 'call_for' => $callFor ?? 'all']) }}" class="btn btn-danger btn-sm">
                <i class="bx bxs-file-pdf me-1"></i> Download Daily Follow-up PDF
            </a>
        </div>
    </div>

    <!-- Call Category Tabs (All / Customer / Dealer) & Verdict Tabs (All / Quality / Medium / Failed) -->
    @php
        $activeCallFor = $callFor ?? 'all';
        $tabBaseParams = [
            'from_date'   => $fromDate ?? $date,
            'to_date'     => $toDate ?? $date,
            'employee_id' => $employeeId,
        ];
    @endphp
    <div class="card mb-3">
        <div class="card-body p-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <ul class="nav nav-pills flex-wrap gap-2 mb-0" role="tablist">
                <li class="nav-item">
                    <a href="{{ route('admin.ai-quality-reports.index', array_merge($tabBaseParams, ['quality' => $qualityFilter, 'call_for' => 'all'])) }}"
                       class="nav-link {{ $activeCallFor === 'all' ? 'active' : 'border' }}">
                        <i class="bx bx-layer me-1"></i> All Calls
                        <span class="badge rounded-pill {{ $activeCallFor === 'all' ? 'bg-white text-primary' : 'bg-label-secondary' }} ms-1">{{ $categoryCounts['all'] ?? $totalRecordings }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.ai-quality-reports.index', array_merge($tabBaseParams, ['quality' => $qualityFilter, 'call_for' => 'customer'])) }}"
                       class="nav-link {{ $activeCallFor === 'customer' ? 'active' : 'border' }}">
                        <i class="bx bx-user me-1"></i> Customer Calls
                        <span class="badge rounded-pill {{ $activeCallFor === 'customer' ? 'bg-white text-primary' : 'bg-label-secondary' }} ms-1">{{ $categoryCounts['customer'] ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.ai-quality-reports.index', array_merge($tabBaseParams, ['quality' => $qualityFilter, 'call_for' => 'dealer'])) }}"
                       class="nav-link {{ $activeCallFor === 'dealer' ? 'active' : 'border' }}">
                        <i class="bx bx-store me-1"></i> Dealer Calls
                        <span class="badge rounded-pill {{ $activeCallFor === 'dealer' ? 'bg-white text-primary' : 'bg-label-secondary' }} ms-1">{{ $categoryCounts['dealer'] ?? 0 }}</span>
                    </a>
                </li>
            </ul>

            <ul class="nav nav-pills flex-wrap gap-2 mb-0" role="tablist">
                <li class="nav-item">
                    <a href="{{ route('admin.ai-quality-reports.index', array_merge($tabBaseParams, ['call_for' => $activeCallFor, 'quality' => 'all'])) }}"
                       class="nav-link {{ $qualityFilter === 'all' ? 'active' : 'border' }}">
                        All Verdicts <span class="badge rounded-pill {{ $qualityFilter === 'all' ? 'bg-white text-primary' : 'bg-label-secondary' }} ms-1">{{ $tierCounts['all'] ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.ai-quality-reports.index', array_merge($tabBaseParams, ['call_for' => $activeCallFor, 'quality' => 'quality'])) }}"
                       class="nav-link {{ in_array($qualityFilter, ['1', 'quality'], true) ? 'active bg-success' : 'border text-success' }}">
                        Quality Calls <span class="badge rounded-pill {{ in_array($qualityFilter, ['1', 'quality'], true) ? 'bg-white text-success' : 'bg-label-success' }} ms-1">{{ $tierCounts['quality'] ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.ai-quality-reports.index', array_merge($tabBaseParams, ['call_for' => $activeCallFor, 'quality' => 'medium'])) }}"
                       class="nav-link {{ $qualityFilter === 'medium' ? 'active bg-warning text-dark' : 'border text-warning' }}">
                        Medium Calls <span class="badge rounded-pill {{ $qualityFilter === 'medium' ? 'bg-white text-dark' : 'bg-label-warning' }} ms-1">{{ $tierCounts['medium'] ?? 0 }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.ai-quality-reports.index', array_merge($tabBaseParams, ['call_for' => $activeCallFor, 'quality' => 'failed'])) }}"
                       class="nav-link {{ in_array($qualityFilter, ['0', 'failed'], true) ? 'active bg-danger' : 'border text-danger' }}">
                        Failed Calls <span class="badge rounded-pill {{ in_array($qualityFilter, ['0', 'failed'], true) ? 'bg-white text-danger' : 'bg-label-danger' }} ms-1">{{ $tierCounts['failed'] ?? 0 }}</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-start border-primary border-3 shadow-sm">
                <div class="card-body p-3">
                    <small class="text-muted fw-semibold d-block">Uploaded Recordings</small>
                    <h4 class="fw-bold mb-0 text-primary mt-1">{{ $totalRecordings }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-start border-success border-3 shadow-sm">
                <div class="card-body p-3">
                    <small class="text-muted fw-semibold d-block">AI Quality Calls</small>
                    <h4 class="fw-bold mb-0 text-success mt-1">{{ $totalQualityCalls }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-start border-warning border-3 shadow-sm">
                <div class="card-body p-3">
                    <small class="text-muted fw-semibold d-block">Pending Analysis</small>
                    <h4 class="fw-bold mb-0 text-warning mt-1">{{ $totalPending }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-start border-info border-3 shadow-sm">
                <div class="card-body p-3">
                    <small class="text-muted fw-semibold d-block">AI Engine Status</small>
                    <h6 class="fw-bold mb-0 mt-2">
                        @if($aiEnabled)
                            <span class="badge bg-label-success">Active</span>
                        @else
                            <span class="badge bg-label-secondary">Disabled (Settings)</span>
                        @endif
                    </h6>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.ai-quality-reports.index') }}" class="row g-3 align-items-end">
                <input type="hidden" name="call_for" value="{{ $callFor ?? 'all' }}">
                <input type="hidden" name="quality" value="{{ $qualityFilter ?? 'all' }}">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">From Date</label>
                    <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate ?? $date }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">To Date</label>
                    <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate ?? $date }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Employee</label>
                    <select name="employee_id" class="form-select form-select-sm">
                        <option value="">-- All Employees --</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ (string) $employeeId === (string) $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bx bx-filter-alt me-1"></i> Apply</button>
                    <a href="{{ route('admin.ai-quality-reports.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Employee-wise Quality Summary -->
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="fw-bold mb-0">Employee-wise Quality Call Summary ({{ $date }})</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee Name</th>
                        <th class="text-center">Total Recordings</th>
                        <th class="text-center">Analyzed</th>
                        <th class="text-center">Quality Calls (Follow-up)</th>
                        <th class="text-center">Medium Calls</th>
                        <th class="text-center">Failed Calls</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employeeSummary as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['employee_name'] }}</td>
                            <td class="text-center">{{ $row['total_calls'] }}</td>
                            <td class="text-center">{{ $row['analyzed_calls'] }}</td>
                            <td class="text-center"><span class="badge bg-success">{{ $row['quality_count'] }}</span></td>
                            <td class="text-center"><span class="badge bg-warning text-dark">{{ $row['medium_count'] ?? 0 }}</span></td>
                            <td class="text-center"><span class="badge bg-danger">{{ $row['failed_count'] ?? 0 }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">No recordings found for {{ $date }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Detailed Recordings & AI Verdict -->
    <div class="card">
        <div class="card-header">
            <h6 class="fw-bold mb-0">Call Quality Details</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Employee</th>
                        <th>Customer / Lead</th>
                        <th>Lead Source / Loan</th>
                        <th>Duration</th>
                        <th>AI Verdict</th>
                        <th>AI Summary &amp; Next Follow-up</th>
                        <th>Audio</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recordings as $idx => $rec)
                        @php $qa = $rec->qualityAnalysis; @endphp
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-semibold">{{ $rec->creator->name ?? 'N/A' }}</td>
                            <td>
                                @if($rec->dealer)
                                    <div>{{ $rec->dealer->name }} <span class="badge bg-label-warning">Dealer</span></div>
                                    <small class="text-muted">{{ $rec->dealer->mobile ?? '' }}</small>
                                @else
                                    <div>{{ $rec->customer->name ?? ($rec->lead->customer_name ?? 'N/A') }}</div>
                                    <small class="text-muted">{{ $rec->customer->mobile ?? ($rec->lead->mobile ?? '') }}</small>
                                @endif
                            </td>
                            <td>
                                @if($rec->dealer)
                                    <span class="badge bg-label-warning">Dealer Call</span>
                                @else
                                    @php
                                        $givenBy = $rec->lead?->dealer?->name ? ('Dealer: ' . $rec->lead->dealer->name) : ($rec->lead?->leadSource?->name ?? 'Direct');
                                        $loanAmt = $rec->lead?->expected_amount ?? $rec->lead?->approved_amount;
                                    @endphp
                                    <div class="small fw-semibold">{{ $givenBy }}</div>
                                    @if($loanAmt && (float)$loanAmt > 0)
                                        <small class="text-primary fw-bold">₹{{ number_format((float) $loanAmt, 0) }}</small>
                                    @else
                                        <small class="text-muted">-</small>
                                    @endif
                                @endif
                            </td>
                            <td><span class="badge bg-label-info">{{ $rec->duration ?? '00:00' }}</span></td>
                            <td>
                                @if(!$qa)
                                    <span class="badge bg-label-secondary">Pending</span>
                                @elseif($qa->status === 'completed' && ($qa->quality_tier === 'quality' || $qa->is_quality_call))
                                    <span class="badge bg-success">Quality ({{ $qa->quality_score }}%)</span>
                                @elseif($qa->status === 'completed' && $qa->quality_tier === 'medium')
                                    <span class="badge bg-warning text-dark">Medium ({{ $qa->quality_score }}%)</span>
                                @elseif($qa->status === 'completed')
                                    <span class="badge bg-danger">Failed ({{ $qa->quality_score }}%)</span>
                                @elseif($qa->status === 'skipped')
                                    <span class="badge bg-label-warning">Skipped</span>
                                @else
                                    <span class="badge bg-label-danger" title="{{ $qa->error_message }}">Failed</span>
                                @endif
                            </td>
                            <td style="max-width: 340px;">
                                @if($qa && $qa->ai_summary)
                                    <div class="small">{{ $qa->ai_summary }}</div>
                                @endif
                                @if($qa && $qa->recommended_action)
                                    <div class="small text-primary fw-semibold mt-1"><i class="bx bx-right-arrow-alt"></i> {{ $qa->recommended_action }}</div>
                                @endif
                                @if($qa && $qa->error_message)
                                    <div class="small text-danger">{{ $qa->error_message }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <audio controls preload="none" style="height: 30px; max-width: 180px;">
                                        <source src="{{ route('admin.call-recordings.play', $rec->call_id) }}">
                                    </audio>
                                    <form method="POST" action="{{ route('admin.ai-quality-reports.reanalyze', $rec->call_id) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="from_date" value="{{ $fromDate ?? $date }}">
                                        <input type="hidden" name="to_date" value="{{ $toDate ?? $date }}">
                                        <input type="hidden" name="call_for" value="{{ $callFor ?? 'all' }}">
                                        <input type="hidden" name="employee_id" value="{{ $employeeId ?? '' }}">
                                        <input type="hidden" name="quality" value="{{ $qualityFilter ?? 'all' }}">
                                        <button type="submit" class="btn btn-xs btn-outline-primary" title="Re-analyze this recording">
                                            <i class="bx bx-refresh"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No call recordings match the selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
