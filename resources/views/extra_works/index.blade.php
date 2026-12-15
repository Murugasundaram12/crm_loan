@extends('layouts.master')
@section('title', 'Extra Work Management')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div id="extra-work-alert-container"></div>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb breadcrumb-style1 mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Extra Work</li>
                </ol>
            </nav>
            <h4 class="fw-bold mb-0 text-dark"><i class="bx bx-briefcase me-2 text-primary"></i>Extra Work Management</h4>
        </div>
        @can('extra-works.create')
            <button class="btn btn-primary" id="openAddExtraWorkBtn"><i class="bx bx-plus me-1"></i>Add Extra Work</button>
        @endcan
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header border-bottom py-3">
            <h5 class="mb-0 fw-bold text-dark"><i class="bx bx-list-ul me-2"></i>Extra Work List</h5>
        </div>
        <div class="p-3 bg-light border-bottom">
            <form id="extraWorkFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-12">
                        <label class="form-label fw-semibold d-block">Date Period</label>
                        <div class="btn-group btn-group-sm flex-wrap" role="group">
                            <button type="button" class="btn btn-outline-primary extra-work-period active" data-period="all">All Time</button>
                            <button type="button" class="btn btn-outline-primary extra-work-period" data-period="daily">Daily</button>
                            <button type="button" class="btn btn-outline-primary extra-work-period" data-period="weekly">Weekly</button>
                            <button type="button" class="btn btn-outline-primary extra-work-period" data-period="monthly">Monthly</button>
                            <button type="button" class="btn btn-outline-primary extra-work-period" data-period="custom">Custom</button>
                        </div>
                        <input type="hidden" name="filter_type" id="extra_work_filter_period" value="all">
                    </div>
                    <div class="col-md-3 extra-work-date-group d-none" id="extra_work_daily_group">
                        <label class="form-label fw-semibold" for="extra_work_filter_date">Date</label>
                        <input type="date" name="date" id="extra_work_filter_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-3 extra-work-date-group d-none" id="extra_work_monthly_group">
                        <label class="form-label fw-semibold" for="extra_work_filter_month">Month</label>
                        <input type="month" name="month" id="extra_work_filter_month" class="form-control form-control-sm" value="{{ date('Y-m') }}">
                    </div>
                    <div class="col-md-3 extra-work-date-group d-none" id="extra_work_start_group">
                        <label class="form-label fw-semibold" for="extra_work_start_date">Start Date</label>
                        <input type="date" name="start_date" id="extra_work_start_date" class="form-control form-control-sm" value="{{ date('Y-m-01') }}">
                    </div>
                    <div class="col-md-3 extra-work-date-group d-none" id="extra_work_end_group">
                        <label class="form-label fw-semibold" for="extra_work_end_date">End Date</label>
                        <input type="date" name="end_date" id="extra_work_end_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                    </div>
                    @if($canAssignStaff)
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="extra_work_filter_staff">Staff Person</label>
                            <select class="form-select form-select-sm" id="extra_work_filter_staff" name="staff_id">
                                <option value="">-- All Staff --</option>
                                @foreach($staffList as $staff)
                                    <option value="{{ $staff->id }}">{{ $staff->name }}{{ $staff->mobile_number ? ' (' . $staff->mobile_number . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bx bx-filter-alt me-1"></i>Apply Filter</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="extraWorkFilterReset"><i class="bx bx-refresh me-1"></i>Reset</button>
                    </div>
                </div>
            </form>
        </div>
        <div class="card-datatable table-responsive p-3">
            <table id="extra-works-table" class="table table-hover align-middle w-100"
                   data-can-view="{{ auth()->user()->can('extra-works.view') ? '1' : '0' }}"
                   data-can-edit="{{ auth()->user()->can('extra-works.edit') ? '1' : '0' }}"
                   data-can-delete="{{ auth()->user()->can('extra-works.delete') ? '1' : '0' }}">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th style="width: 220px;">Staff Name</th>
                        <th style="width: 140px;">Date</th>
                        <th>Extra Work</th>
                        <th style="width: 170px;">Created At</th>
                        <th style="width: 100px;" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="viewExtraWorkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title fw-bold">Extra Work Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <div class="small text-muted">Staff Person</div>
                    <div class="fw-semibold" id="view_extra_work_staff">-</div>
                </div>
                <div class="mb-3">
                    <div class="small text-muted">Date</div>
                    <div class="fw-semibold" id="view_extra_work_date">-</div>
                </div>
                <div>
                    <div class="small text-muted">Extra Work</div>
                    <div class="text-break" id="view_extra_work_text" style="white-space:pre-wrap;">-</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="extraWorkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="extraWorkForm" class="modal-content border-0 shadow">
            @csrf
            <input type="hidden" id="extra_work_id">
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title fw-bold" id="extraWorkModalTitle">Add Extra Work</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="extra_work_staff">Staff Person <span class="text-danger">*</span></label>
                    @if($canAssignStaff)
                        <select class="form-select" id="extra_work_staff" name="user_id">
                            <option value="">-- Select Staff --</option>
                            @foreach($staffList as $staff)
                                <option value="{{ $staff->id }}" {{ auth()->id() == $staff->id ? 'selected' : '' }}>
                                    {{ $staff->name }}{{ $staff->mobile_number ? ' (' . $staff->mobile_number . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="hidden" name="user_id" value="{{ auth()->id() }}">
                        <input type="text" class="form-control" value="{{ auth()->user()->name }}" disabled>
                    @endif
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="extra_work_date">Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="extra_work_date" name="date" value="{{ date('Y-m-d') }}" required>
                </div>
                <div>
                    <label class="form-label fw-semibold" for="extra_work_text">Extra Work <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="extra_work_text" name="extra_work" rows="5" required></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4" id="saveExtraWorkBtn">Save Extra Work</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="deleteExtraWorkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-body text-center p-4">
                <i class="bx bx-trash fs-1 text-danger mb-2"></i>
                <h5 class="fw-bold mb-1">Delete Extra Work?</h5>
                <p class="text-muted small mb-4">This action cannot be undone.</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteExtraWorkBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
