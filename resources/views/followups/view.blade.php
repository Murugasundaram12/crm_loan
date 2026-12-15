@extends('layouts.master')
@section('title', 'Follow-ups Management - Super Admin')
@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div id="alert-container"></div>

        <!-- Analytics KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card shadow-sm border-start border-primary border-4 kpi-card-clickable" id="kpi_card_total_followups" style="cursor: pointer;" title="Click to reset filters">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Follow-up Count</small>
                        <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_total_followups">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card shadow-sm border-start border-warning border-4 kpi-card-clickable" id="kpi_card_staff_followups" style="cursor: pointer;" title="Click to view staff created followups">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Staff Created Count</small>
                        <h3 class="mb-0 text-warning fw-bold mt-1" id="kpi_staff_created_followups">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                <h5 class="card-header p-0 m-0"><i class="bx bx-phone-call me-2"></i>Follow-ups Management</h5>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-info btn-sm" id="btnOpenFollowupHistoryModal">
                        <i class="bx bx-time me-1"></i> Follow-up History
                    </button>
                    @can('followups.reassign')
                        <button class="btn btn-outline-secondary btn-sm btn-view-reassignment-history">
                            <i class="bx bx-history me-1"></i> Audit History
                        </button>
                    @endcan
                    @can('followups.create')
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFollowupModal">
                            <i class="bx bx-plus me-1"></i> Add Follow-up
                        </button>
                    @endcan
                </div>
            </div>

            <!-- Follow-up Filter Bar & Nav Tabs -->
            <div class="p-3 bg-light border-bottom">
                <form id="followupFilterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-12 border-bottom pb-3 mb-2">
                            <ul class="nav nav-pills" id="followupFilterTabs">
                                <li class="nav-item">
                                    <button type="button" class="nav-link active btn-filter-tab" data-filter="all">
                                        <i class="bx bx-list-ul me-1"></i> All Follow-ups
                                        <span class="badge bg-secondary ms-1" id="badge_count_all">0</span>
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link btn-filter-tab" data-filter="today">
                                        <i class="bx bx-calendar-event me-1"></i> Today's Follow-up
                                        <span class="badge bg-danger ms-1" id="badge_count_today">0</span>
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link btn-filter-tab" data-filter="upcoming">
                                        <i class="bx bx-calendar me-1"></i> Tomorrow / Upcoming
                                        <span class="badge bg-primary ms-1" id="badge_count_upcoming">0</span>
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button type="button" class="nav-link btn-filter-tab" data-filter="overdue">
                                        <i class="bx bx-error-circle me-1"></i> Overdue
                                        <span class="badge bg-warning text-dark ms-1" id="badge_count_overdue">0</span>
                                    </button>
                                </li>
                            </ul>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold d-block">Date Period</label>
                            <div class="btn-group btn-group-sm" role="group" id="followupPeriodBtnGroup">
                                <button type="button" class="btn btn-outline-primary btn-followup-period active" data-period="all">All Time</button>
                                <button type="button" class="btn btn-outline-primary btn-followup-period" data-period="daily">Daily</button>
                                <button type="button" class="btn btn-outline-primary btn-followup-period" data-period="weekly">Weekly</button>
                                <button type="button" class="btn btn-outline-primary btn-followup-period" data-period="monthly">Monthly</button>
                                <button type="button" class="btn btn-outline-primary btn-followup-period" data-period="custom">Custom</button>
                            </div>
                            <input type="hidden" name="filter_type" id="filter_type_input" value="all">
                        </div>

                        <div class="col-md-3 followup-filter-date-group d-none" id="followup_group_daily">
                            <label class="form-label fw-semibold">Date</label>
                            <input type="date" name="date" id="filter_custom_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3 followup-filter-date-group d-none" id="followup_group_monthly">
                            <label class="form-label fw-semibold">Month</label>
                            <input type="month" name="month" id="followup_filter_month" class="form-control form-control-sm" value="{{ date('Y-m') }}">
                        </div>

                        <div class="col-md-3 followup-filter-date-group d-none" id="followup_group_custom_start">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input type="date" name="start_date" id="followup_filter_start_date" class="form-control form-control-sm" value="{{ date('Y-m-01') }}">
                        </div>

                        <div class="col-md-3 followup-filter-date-group d-none" id="followup_group_custom_end">
                            <label class="form-label fw-semibold">End Date</label>
                            <input type="date" name="end_date" id="followup_filter_end_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Lead Title</label>
                            <select name="lead_id" id="followup_filter_lead_id" class="form-select form-select-sm">
                                <option value="">-- All Leads --</option>
                                @if(isset($leads) && count($leads) > 0)
                                    @foreach ($leads as $ld)
                                        <option value="{{ $ld->lead_id }}">{{ $ld->lead_title }} ({{ $ld->customer->name ?? 'N/A' }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        {{-- <div class="col-md-3">
                            <label class="form-label fw-semibold">Customer</label>
                            <select name="customer_id" id="followup_filter_customer_id" class="form-select form-select-sm">
                                <option value="">-- All Customers --</option>
                                @if(isset($customers) && count($customers) > 0)
                                    @foreach ($customers as $cust)
                                        <option value="{{ $cust->customer_id }}">{{ $cust->name }} ({{ $cust->mobile }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div> --}}

                        {{-- <div class="col-md-3">
                            <label class="form-label fw-semibold">Source</label>
                            <select name="lead_source_id" id="followup_filter_source_id" class="form-select form-select-sm">
                                <option value="">-- All Sources --</option>
                                @if(isset($leadSources) && count($leadSources) > 0)
                                    @foreach ($leadSources as $src)
                                        <option value="{{ $src->lead_sources_id }}">{{ $src->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div> --}}

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Created By / Staff</label>
                            <select name="created_by" id="filter_staff_id" class="form-select form-select-sm">
                                <option value="">-- All Staff --</option>
                                @if(isset($allStaffs) && count($allStaffs) > 0)
                                    @foreach ($allStaffs as $stf)
                                        <option value="{{ $stf->id }}">{{ $stf->name }} ({{ $stf->email }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" id="followup_filter_status" class="form-select form-select-sm">
                                <option value="">-- All Statuses --</option>
                                <option value="Pending">Pending</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="bx bx-filter-alt me-1"></i> Apply Filter
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="resetFollowupFiltersBtn" title="Reset Filters">
                                    <i class="bx bx-refresh me-1"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="table-responsive text-nowrap p-3">
                <table id="followups-table" class="table table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">#</th>
                            @if (isset($visibleColumns) && count($visibleColumns) > 0)
                                @foreach ($visibleColumns as $col)
                                    <th class="{{ in_array($col['key'], ['duration', 'status']) ? 'text-center' : '' }}">
                                        {{ $col['label'] }}
                                    </th>
                                @endforeach
                            @else
                                <th>Lead Info</th>
                                <th>Type</th>
                                <th class="text-center">Duration</th>
                                <th>Next Follow-up Date</th>
                                <th class="text-center">Status</th>
                                <th>Forward To</th>
                                <th>Created By</th>
                                <th>Created At</th>
                                <th>Remarks</th>
                            @endif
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

    <!-- Add Follow-up Modal -->
    <div class="modal fade" id="addFollowupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="addFollowupForm" method="POST" novalidate>
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-plus-circle me-1"></i> Add New Follow-up</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Select Lead <span class="text-danger">*</span></label>
                                <select name="lead_id" class="form-select" required>
                                    <option value="">-- Select Lead --</option>
                                    @foreach ($leads as $lead)
                                        <option value="{{ $lead->lead_id }}">
                                            {{ $lead->lead_title }} ({{ $lead->customer->name ?? 'N/A' }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Follow-up Type <span class="text-danger">*</span></label>
                                <select name="followup_type" id="add_followup_type" class="form-select" required>
                                    <option value="Call">Call</option>
                                    <option value="Meeting">Meeting</option>
                                    <option value="Email">Email</option>
                                    <option value="WhatsApp">WhatsApp</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <!-- Dynamic Duration Field for Call -->
                            <div class="col-md-6" id="add_duration_container">
                                <label class="form-label">Duration <span class="text-danger">*</span></label>
                                <select name="duration" id="add_duration" class="form-select">
                                    <option value="">-- Select Duration --</option>
                                    <option value="5 minutes">5 minutes</option>
                                    <option value="10 minutes">10 minutes</option>
                                    <option value="15 minutes">15 minutes</option>
                                    <option value="30 minutes">30 minutes</option>
                                    <option value="45 minutes">45 minutes</option>
                                    <option value="1 hour">1 hour</option>
                                    <option value="1.5 hours">1.5 hours</option>
                                    <option value="2 hours">2 hours</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Next Follow-up Date</label>
                                <input type="datetime-local" name="next_followup_date" class="form-control">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="followup_status" class="form-select" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Forward To (Staff)</label>
                                <select name="forward_to" class="form-select">
                                    <option value="">-- None --</option>
                                    @foreach ($staffs as $staff)
                                        <option value="{{ $staff->id }}" {{ $staff->is_on_leave ? 'disabled' : '' }}>
                                            {{ $staff->name }} {{ $staff->is_on_leave ? '(On Leave)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Remarks / Discussion Details</label>
                                <textarea name="remarks" class="form-control" rows="3" placeholder="Enter follow-up remarks or notes..."></textarea>
                                <div class="invalid-feedback"></div>
                            </div>

                            @if (isset($customFields) && count($customFields) > 0)
                                <div class="col-12 border-top pt-3 mt-3">
                                    <h6 class="fw-bold mb-3 text-primary"><i class="bx bx-list-plus me-1"></i> Additional Fields</h6>
                                    <div class="row g-3">
                                        @foreach ($customFields as $field)
                                            @php
                                                $isReq = $field->is_required === 'Yes';
                                                $inputName = "custom_fields[{$field->field_name}]";
                                                $options = array_map('trim', explode(',', $field->field_options ?? ''));
                                            @endphp
                                            <div class="col-md-6">
                                                @if ($field->field_type !== 'Checkbox')
                                                    <label class="form-label">
                                                        {{ $field->field_label }}
                                                        @if ($isReq) <span class="text-danger">*</span> @endif
                                                    </label>
                                                @endif

                                                @if ($field->field_type === 'Number')
                                                    <input type="number" step="any" name="{{ $inputName }}" class="form-control" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Date')
                                                    <input type="date" name="{{ $inputName }}" class="form-control" {{ $isReq ? 'required' : '' }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Dropdown')
                                                    <select name="{{ $inputName }}" class="form-select" {{ $isReq ? 'required' : '' }}>
                                                        <option value="">-- Select {{ $field->field_label }} --</option>
                                                        @foreach ($options as $opt)
                                                            @if(!empty($opt))
                                                                <option value="{{ $opt }}">{{ $opt }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Textarea')
                                                    <textarea name="{{ $inputName }}" class="form-control" rows="2" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}></textarea>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Checkbox')
                                                    <div class="form-check pt-4">
                                                        <input class="form-check-input" type="checkbox" name="{{ $inputName }}" value="1" id="add_cf_{{ $field->field_name }}">
                                                        <label class="form-check-label fw-semibold" for="add_cf_{{ $field->field_name }}">
                                                            {{ $field->field_label }}
                                                            @if ($isReq) <span class="text-danger">*</span> @endif
                                                        </label>
                                                    </div>
                                                @else
                                                    <input type="text" name="{{ $inputName }}" class="form-control" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}>
                                                    <div class="invalid-feedback"></div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="addFollowupSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Save Follow-up
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Follow-up Modal -->
    <div class="modal fade" id="editFollowupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="editFollowupForm" method="POST" novalidate>
                    @csrf
                    <input type="hidden" name="followups_id" id="edit_followups_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-edit me-1"></i> Edit Follow-up</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="customer_id" id="edit_followup_customer_id">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Select Lead</label>
                                <select name="lead_id" id="edit_followup_lead_id" class="form-select">
                                    <option value="">-- Customer Follow-up / Direct --</option>
                                    @foreach ($leads as $lead)
                                        <option value="{{ $lead->lead_id }}">
                                            {{ $lead->lead_title }} ({{ $lead->customer->name ?? 'N/A' }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Follow-up Type <span class="text-danger">*</span></label>
                                <select name="followup_type" id="edit_followup_type" class="form-select" required>
                                    <option value="Call">Call</option>
                                    <option value="Meeting">Meeting</option>
                                    <option value="Email">Email</option>
                                    <option value="WhatsApp">WhatsApp</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <!-- Dynamic Duration Field for Edit -->
                            <div class="col-md-6" id="edit_duration_container">
                                <label class="form-label">Duration <span class="text-danger">*</span></label>
                                <select name="duration" id="edit_duration" class="form-select">
                                    <option value="">-- Select Duration --</option>
                                    <option value="5 minutes">5 minutes</option>
                                    <option value="10 minutes">10 minutes</option>
                                    <option value="15 minutes">15 minutes</option>
                                    <option value="30 minutes">30 minutes</option>
                                    <option value="45 minutes">45 minutes</option>
                                    <option value="1 hour">1 hour</option>
                                    <option value="1.5 hours">1.5 hours</option>
                                    <option value="2 hours">2 hours</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Next Follow-up Date</label>
                                <input type="datetime-local" name="next_followup_date" id="edit_followup_next_date" class="form-control">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="followup_status" id="edit_followup_status" class="form-select" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Forward To (Staff)</label>
                                <select name="forward_to" id="edit_followup_forward_to" class="form-select">
                                    <option value="">-- None --</option>
                                    @foreach ($staffs as $staff)
                                        <option value="{{ $staff->id }}" {{ $staff->is_on_leave ? 'disabled' : '' }}>
                                            {{ $staff->name }} {{ $staff->is_on_leave ? '(On Leave)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Remarks / Discussion Details</label>
                                <textarea name="remarks" id="edit_followup_remarks" class="form-control" rows="3" placeholder="Enter follow-up remarks or notes..."></textarea>
                                <div class="invalid-feedback"></div>
                            </div>

                            @if (isset($customFields) && count($customFields) > 0)
                                <div class="col-12 border-top pt-3 mt-3">
                                    <h6 class="fw-bold mb-3 text-primary"><i class="bx bx-list-plus me-1"></i> Additional Fields</h6>
                                    <div class="row g-3">
                                        @foreach ($customFields as $field)
                                            @php
                                                $isReq = $field->is_required === 'Yes';
                                                $inputName = "custom_fields[{$field->field_name}]";
                                                $inputId = "edit_cf_{$field->field_name}";
                                                $options = array_map('trim', explode(',', $field->field_options ?? ''));
                                            @endphp
                                            <div class="col-md-6">
                                                @if ($field->field_type !== 'Checkbox')
                                                    <label class="form-label">
                                                        {{ $field->field_label }}
                                                        @if ($isReq) <span class="text-danger">*</span> @endif
                                                    </label>
                                                @endif

                                                @if ($field->field_type === 'Number')
                                                    <input type="number" step="any" name="{{ $inputName }}" id="{{ $inputId }}" class="form-control" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Date')
                                                    <input type="date" name="{{ $inputName }}" id="{{ $inputId }}" class="form-control" {{ $isReq ? 'required' : '' }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Dropdown')
                                                    <select name="{{ $inputName }}" id="{{ $inputId }}" class="form-select" {{ $isReq ? 'required' : '' }}>
                                                        <option value="">-- Select {{ $field->field_label }} --</option>
                                                        @foreach ($options as $opt)
                                                            @if(!empty($opt))
                                                                <option value="{{ $opt }}">{{ $opt }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Textarea')
                                                    <textarea name="{{ $inputName }}" id="{{ $inputId }}" class="form-control" rows="2" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}></textarea>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Checkbox')
                                                    <div class="form-check pt-4">
                                                        <input class="form-check-input" type="checkbox" name="{{ $inputName }}" value="1" id="{{ $inputId }}">
                                                        <label class="form-check-label fw-semibold" for="{{ $inputId }}">
                                                            {{ $field->field_label }}
                                                            @if ($isReq) <span class="text-danger">*</span> @endif
                                                        </label>
                                                    </div>
                                                @else
                                                    <input type="text" name="{{ $inputName }}" id="{{ $inputId }}" class="form-control" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}>
                                                    <div class="invalid-feedback"></div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="editFollowupSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Update Follow-up
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reassign Follow-up Modal -->
    <div class="modal fade" id="reassignFollowupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="reassignFollowupForm" method="POST">
                    @csrf
                    <input type="hidden" name="reassign_followup_id" id="reassign_followup_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-user-voice me-1 text-primary"></i> Reassign Staff</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Current Assigned Staff:</label>
                            <span id="reassign_current_staff" class="badge bg-label-secondary">N/A</span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Select New Staff <span class="text-danger">*</span></label>
                            <select name="new_staff_id" id="reassign_new_staff_id" class="form-select" required>
                                <option value="">-- Select Available Staff --</option>
                                @foreach ($availableStaffs as $staff)
                                    <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Reassignment Notes (Optional)</label>
                            <textarea name="notes" id="reassign_notes" class="form-control" rows="2" placeholder="Reason for reassignment..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="confirmReassignBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Reassign Staff
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reassignment Audit History Modal -->
    <div class="modal fade" id="reassignmentHistoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-history me-1"></i> Reassignment Audit Trail</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Client / Lead</th>
                                    <th>Previous Staff</th>
                                    <th>New Staff</th>
                                    <th>Reassigned By</th>
                                    <th>Reassigned Date/Time</th>
                                </tr>
                            </thead>
                            <tbody id="reassignmentHistoryTbody">
                                <!-- Loaded via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer gap-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Previous Follow-up History Modal -->
    <div class="modal fade" id="followupHistoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-time me-1"></i> Previous Follow-up History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <select id="history_customer_filter" class="form-select form-select-sm">
                                <option value="">All Customers</option>
                                @foreach($customers ?? [] as $c)
                                    <option value="{{ $c->customer_id }}">{{ $c->name }} ({{ $c->mobile }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <select id="history_lead_filter" class="form-select form-select-sm">
                                <option value="">All Leads</option>
                                @foreach($leads ?? [] as $l)
                                    <option value="{{ $l->lead_id }}">{{ $l->lead_title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="button" id="btnLoadFollowupHistory" class="btn btn-sm btn-primary w-100">Load</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Date / Time</th>
                                    <th>Type</th>
                                    <th>Staff</th>
                                    <th>Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody id="followupHistoryTbody">
                                <tr><td colspan="5" class="text-center text-muted py-3">Select a filter or click Load.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const openBtn = document.getElementById('btnOpenFollowupHistoryModal');
            const loadBtn = document.getElementById('btnLoadFollowupHistory');
            const tbody   = document.getElementById('followupHistoryTbody');
            if (!openBtn || !loadBtn || !tbody) return;

            function loadHistory() {
                const cid = document.getElementById('history_customer_filter')?.value || '';
                const lid = document.getElementById('history_lead_filter')?.value || '';
                const params = new URLSearchParams();
                if (cid) params.set('customer_id', cid);
                if (lid) params.set('lead_id', lid);

                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Loading...</td></tr>';
                fetch('{{ route("admin.followups.history") }}?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(res => {
                    if (!res.status || !Array.isArray(res.data) || res.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">No follow-up history found.</td></tr>';
                        return;
                    }
                    tbody.innerHTML = res.data.map(item => {
                        const dt = item.next_followup_date || item.created_at || '-';
                        const staff = item.forward_to_user?.name || item.creator?.name || '-';
                        const remarks = item.remarks ? String(item.remarks).replace(/</g, '&lt;') : '-';
                        return `<tr>
                            <td>${dt}</td>
                            <td>${item.followup_type || '-'}</td>
                            <td>${staff}</td>
                            <td><span class="badge bg-label-info">${item.followup_status || '-'}</span></td>
                            <td>${remarks}</td>
                        </tr>`;
                    }).join('');
                })
                .catch(() => {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger py-3">Failed to load history.</td></tr>';
                });
            }

            openBtn.addEventListener('click', function () {
                const modal = new bootstrap.Modal(document.getElementById('followupHistoryModal'));
                modal.show();
                loadHistory();
            });
            loadBtn.addEventListener('click', loadHistory);
        });
    </script>

    <!-- Delete Follow-up Modal -->
    <div class="modal fade" id="deleteFollowupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-trash me-1 text-danger"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this follow-up record?</p>
                </div>
                <div class="modal-footer gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteFollowupBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        window.visibleFollowupColumns = @json($visibleColumns ?? []);
    </script>
    @include('layouts.partials.module_static_fields_js', ['module' => 'followup'])
@endsection
