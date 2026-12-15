@extends('layouts.master')
@section('title', 'Daily Call Targets')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Daily Call Target Management</h4>
            <div class="text-muted small">Employee-wise daily calling targets, completed calls, pending calls, and date-wise achievement</div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.daily-targets.index') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">From Date</label>
                    <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $filters['from_date'] }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">To Date</label>
                    <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $filters['to_date'] }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Branch</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ $filters['branch_id'] == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Team</label>
                    <select name="team_id" class="form-select form-select-sm">
                        <option value="">All Teams</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" {{ $filters['team_id'] == $team->id ? 'selected' : '' }}>{{ $team->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Employee</label>
                    <select name="employee_id" class="form-select form-select-sm">
                        <option value="">All Employees</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ $filters['employee_id'] == $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                    <a href="{{ route('admin.daily-targets.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Strip -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-muted small">Total Target ({{ $filters['days_count'] }}d)</div>
                <h4 class="fw-bold mb-0">{{ $summary['total_target'] }}</h4>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-muted small">Completed Calls</div>
                <h4 class="fw-bold mb-0 text-success">{{ $summary['total_completed'] }}</h4>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-muted small">Pending Calls</div>
                <h4 class="fw-bold mb-0 text-warning">{{ $summary['total_pending'] }}</h4>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-muted small">Overall Achievement</div>
                <h4 class="fw-bold mb-0 text-primary">{{ $summary['overall_achievement'] }}%</h4>
            </div></div>
        </div>
    </div>

    <!-- Employee-wise Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Branch</th>
                        <th>Team</th>
                        <th class="text-end">Daily Target</th>
                        <th class="text-end">Period Target</th>
                        <th class="text-end">Completed Calls</th>
                        <th class="text-end">Pending Calls</th>
                        <th class="text-end">Achievement</th>
                        @if($canEditTarget)
                            <th class="text-end">Update Target</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php
                            $ach = $row['achievement'];
                            $badge = $ach >= 100 ? 'bg-success' : ($ach >= 75 ? 'bg-primary' : 'bg-warning text-dark');
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $row['name'] }}</td>
                            <td>{{ $row['branch'] }}</td>
                            <td>{{ $row['team'] }}</td>
                            <td class="text-end">{{ $row['daily_target'] }}</td>
                            <td class="text-end">{{ $row['period_target'] }}</td>
                            <td class="text-end fw-bold text-success">{{ $row['completed_calls'] }}</td>
                            <td class="text-end text-warning fw-semibold">{{ $row['pending_calls'] }}</td>
                            <td class="text-end"><span class="badge {{ $badge }}">{{ $ach }}%</span></td>
                            @if($canEditTarget)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.daily-targets.update', $row['user_id']) }}" class="d-inline-flex gap-1 align-items-center">
                                        @csrf
                                        <input type="number" name="daily_call_target" min="1" max="1000" value="{{ $row['daily_target'] }}" class="form-control form-control-sm" style="width: 80px;">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canEditTarget ? 9 : 8 }}" class="text-center text-muted py-4">No employees found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
