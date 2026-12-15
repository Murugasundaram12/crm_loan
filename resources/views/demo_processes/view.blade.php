@extends('layouts.master')

@php
    if (!isset($isSalesTeam)) {
        $currUser = auth()->user();
        $isSalesTeam = $currUser && !$currUser->isSuperAdmin() && (
            $currUser->hasRole('sales team') ||
            $currUser->roles->contains(fn($r) => strtolower($r->name) === 'sales team')
        );
    }
@endphp

@section('title', 'Demo Process Management')

@push('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #d9ade5 !important;
            border-radius: 0.375rem !important;
            min-height: 38px !important;
            padding: 3px 8px !important;
            background-color: #fff !important;
        }
        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: var(--theme-color, #6747c7) !important;
            box-shadow: 0 0 0 0.25rem rgba(103, 71, 199, 0.25) !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: var(--theme-color, #6747c7) !important;
            border: none !important;
            color: #ffffff !important;
            border-radius: 0.25rem !important;
            padding: 2px 8px !important;
            margin-top: 3px !important;
            margin-bottom: 3px !important;
            font-size: 0.8125rem !important;
            display: inline-flex !important;
            align-items: center !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: #ffffff !important;
            margin-right: 6px !important;
            border: none !important;
            background: transparent !important;
            font-weight: bold !important;
            font-size: 1rem !important;
            line-height: 1 !important;
            cursor: pointer !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: #ffd1d1 !important;
            background: transparent !important;
        }
        .select2-dropdown {
            z-index: 1095 !important;
            border-color: #d9ade5 !important;
            box-shadow: 0 0.25rem 1rem rgba(161, 172, 184, 0.45) !important;
            border-radius: 0.375rem !important;
        }
        .select2-results__option--highlighted[aria-selected] {
            background-color: var(--theme-color, #6747c7) !important;
            color: #fff !important;
        }
        .dt-layout-start, div.dt-container div.dt-layout-cell.dt-layout-start {
            display: flex !important;
            align-items: center !important;
            gap: 1rem !important;
            flex-wrap: wrap !important;
        }
        .dt-buttons, div.dt-buttons {
            margin-left: 0.75rem !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 0.25rem !important;
        }

        /* Select2 Validation Styling */
        .select2-container.is-invalid .select2-selection,
        .is-invalid + .select2-container .select2-selection {
            border-color: #ff3e1d !important;
        }
        .is-invalid ~ .invalid-feedback {
            display: block !important;
            color: #ff3e1d !important;
            font-size: 0.8125rem !important;
            margin-top: 0.25rem !important;
        }
    </style>
@endpush

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div id="alert-container"></div>

        <div class="card">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                <h5 class="card-header p-0 m-0"><i class="bx bx-slideshow me-2"></i>Demo Process</h5>
                <div class="d-flex gap-2">
                    {{-- @can('demo-process-settings.view')
                        <a href="{{ route('admin.settings.demo_process') }}" class="btn btn-outline-secondary">
                            <i class="bx bx-cog me-1"></i> Demo Process Setting
                        </a>
                    @endcan --}}
                    @can('demo-processes.create')
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDemoProcessModal">
                            <i class="bx bx-plus me-1"></i> Add Demo Process
                        </button>
                    @endcan
                </div>
            </div>

            <!-- Demo Process Filter Bar -->
            <div class="p-3 bg-light border-bottom">
                <form id="demoProcessFilterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-12">
                            <label class="form-label fw-semibold d-block">Date Period</label>
                            <div class="btn-group btn-group-sm" role="group" id="demoProcessPeriodBtnGroup">
                                <button type="button" class="btn btn-outline-primary btn-demo-period active" data-period="all">All Time</button>
                                <button type="button" class="btn btn-outline-primary btn-demo-period" data-period="daily">Daily</button>
                                <button type="button" class="btn btn-outline-primary btn-demo-period" data-period="weekly">Weekly</button>
                                <button type="button" class="btn btn-outline-primary btn-demo-period" data-period="monthly">Monthly</button>
                                <button type="button" class="btn btn-outline-primary btn-demo-period" data-period="custom">Custom</button>
                            </div>
                            <input type="hidden" name="filter_type" id="demo_filter_period" value="all">
                        </div>

                        <div class="col-md-3 demo-filter-date-group d-none" id="demo_group_daily">
                            <label class="form-label fw-semibold">Date</label>
                            <input type="date" name="date" id="demo_filter_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3 demo-filter-date-group d-none" id="demo_group_monthly">
                            <label class="form-label fw-semibold">Month</label>
                            <input type="month" name="month" id="demo_filter_month" class="form-control form-control-sm" value="{{ date('Y-m') }}">
                        </div>

                        <div class="col-md-3 demo-filter-date-group d-none" id="demo_group_custom_start">
                            <label class="form-label fw-semibold">From Date</label>
                            <input type="date" name="start_date" id="demo_filter_start_date" class="form-control form-control-sm" value="{{ date('Y-m-01') }}">
                        </div>

                        <div class="col-md-3 demo-filter-date-group d-none" id="demo_group_custom_end">
                            <label class="form-label fw-semibold">To Date</label>
                            <input type="date" name="end_date" id="demo_filter_end_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" id="demo_filter_status" class="form-select form-select-sm">
                                <option value="">-- All Statuses --</option>
                                <option value="Pending">Pending</option>
                                <option value="Finished">Finished</option>
                            </select>
                        </div>

                        @if(Auth::user() && (Auth::user()->isAdmin() || Auth::user()->isSuperAdmin()))
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Created By</label>
                            <select name="created_by" id="demo_filter_created_by" class="form-select form-select-sm">
                                <option value="">-- All Staff --</option>
                                @if(isset($staffList) && count($staffList) > 0)
                                    @foreach ($staffList as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->email }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        @endif

                        <div class="col-md-3">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="bx bx-filter-alt me-1"></i> Apply Filter
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="resetDemoFilterBtn" title="Reset Filters">
                                    <i class="bx bx-refresh me-1"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="table-responsive text-nowrap p-3">
                <table id="demo-processes-table" class="table table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">#</th>
                            @if (!empty($visibleColumns) && count($visibleColumns) > 0)
                                @foreach ($visibleColumns as $col)
                                    <th class="{{ in_array($col['key'], ['demo_date', 'demo_time', 'status', 'created_at']) ? 'text-center' : '' }}">
                                        {{ $col['label'] }}
                                    </th>
                                @endforeach
                            @else
                                <th>Customer Name</th>
                                <th>Phone Number</th>
                                <th>Lead Requirement</th>
                                <th>Demo Date</th>
                                <th>Demo Timing</th>
                                <th>Customer Type</th>
                                <th>Created By (Sales)</th>
                                <th>Assigned By (PM)</th>
                                <th>Sub Assigned By (Support)</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <th>Created Date</th>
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

    <!-- Add Demo Process Modal -->
    <div class="modal fade" id="addDemoProcessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-plus me-1"></i> Add Demo Process</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addDemoProcessForm" novalidate>
                    @csrf
                    <div class="modal-body p-4">
                        <div class="modal-alert-container"></div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                                <select name="customer_name" id="add_customer_name" class="form-select select2-search" required>
                                    <option value="">-- Select Customer --</option>
                                    @if(isset($customers) && count($customers) > 0)
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->name }}" data-phone="{{ $customer->mobile }}" data-type="{{ $customer->customer_type }}" data-requirement-id="{{ $customer->latestLead?->lead_requirement_id }}">
                                                {{ $customer->name }} ({{ $customer->mobile }})
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Customer Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" name="customer_phone" id="add_customer_phone" class="form-control" placeholder="e.g. 9876543210" required>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Product Name <span class="text-muted">(Lead Requirement)</span></label>
                                <select name="lead_requirement_id" id="add_lead_requirement_id" class="form-select">
                                    <option value="">-- Select Product Name --</option>
                                    @if(isset($leadRequirements) && count($leadRequirements) > 0)
                                        @foreach ($leadRequirements as $lr)
                                            <option value="{{ $lr->lead_requirements_id }}">{{ $lr->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Demo Date <span class="text-danger">*</span></label>
                                <input type="date" name="demo_date" id="add_demo_date" class="form-control" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Demo Timing <span class="text-danger">*</span></label>
                                <input type="time" name="demo_time" id="add_demo_time" class="form-control" value="{{ date('H:i') }}" min="{{ date('H:i') }}" required>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Customer Type</label>
                                <input type="text" name="customer_type" id="add_customer_type" class="form-control" placeholder="Autofilled from customer selection">
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Assigned By <span class="text-muted">(Product Manager)</span></label>
                                <select name="assigned_by" class="form-select">
                                    <option value="">-- Select Product Manager --</option>
                                    @foreach ($productManagers as $pm)
                                        <option value="{{ $pm->id }}">{{ $pm->name }} ({{ $pm->email }})</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Sub Assigned By <span class="text-muted">(Support Team)</span></label>
                                <select name="sub_assigned_by" class="form-select" {{ !empty($isSalesTeam) ? 'readonly style=pointer-events:none;background-color:#e9ecef;cursor:not-allowed; tabindex=-1 aria-disabled=true' : '' }}>
                                    <option value="">-- Select Support Team --</option>
                                    @foreach ($supportTeam as $st)
                                        <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->email }})</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Remarks / Comments</label>
                                <textarea name="remarks" class="form-control" rows="2" placeholder="Add optional demo notes or customer requirements..."></textarea>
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
                                                    <label class="form-label fw-semibold">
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
                                                    <div class="form-check pt-2">
                                                        <input class="form-check-input" type="checkbox" name="{{ $inputName }}" value="1" id="cf_add_{{ $field->field_name }}">
                                                        <label class="form-check-label fw-medium" for="cf_add_{{ $field->field_name }}">{{ $field->field_label }} @if ($isReq) <span class="text-danger">*</span> @endif</label>
                                                        <div class="invalid-feedback"></div>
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
                        <button type="submit" class="btn btn-primary" id="addDemoProcessSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Save Demo Process
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Demo Process Modal -->
    <div class="modal fade" id="editDemoProcessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-edit-alt me-1"></i> Edit Demo Process</h5>
                    <button type="button" class="btn-close " data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editDemoProcessForm" novalidate>
                    @csrf
                    <input type="hidden" id="edit_demo_process_id">
                    <div class="modal-body p-4">
                        <div class="modal-alert-container"></div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                                <select name="customer_name" id="edit_customer_name" class="form-select select2-search" required>
                                    <option value="">-- Select Customer --</option>
                                    @if(isset($customers) && count($customers) > 0)
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->name }}" data-phone="{{ $customer->mobile }}" data-type="{{ $customer->customer_type }}" data-requirement-id="{{ $customer->latestLead?->lead_requirement_id }}">
                                                {{ $customer->name }} ({{ $customer->mobile }})
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Customer Phone Number <span class="text-danger">*</span></label>
                                <input type="tel" name="customer_phone" id="edit_customer_phone" class="form-control" required>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Product Name <span class="text-muted">(Lead Requirement)</span></label>
                                <select name="lead_requirement_id" id="edit_lead_requirement_id" class="form-select">
                                    <option value="">-- Select Product Name --</option>
                                    @if(isset($leadRequirements) && count($leadRequirements) > 0)
                                        @foreach ($leadRequirements as $lr)
                                            <option value="{{ $lr->lead_requirements_id }}">{{ $lr->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Demo Date <span class="text-danger">*</span></label>
                                <input type="date" name="demo_date" id="edit_demo_date" class="form-control" required>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Demo Timing <span class="text-danger">*</span></label>
                                <input type="time" name="demo_time" id="edit_demo_time" class="form-control" required>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Customer Type</label>
                                <input type="text" name="customer_type" id="edit_customer_type" class="form-control" placeholder="Customer type">
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                                <select name="status" id="edit_status" class="form-select" required>
                                    <option value="Pending">Pending </option>
                                    <option value="Finished">Finished </option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Assigned By <span class="text-muted">(PM)</span></label>
                                <select name="assigned_by" id="edit_assigned_by" class="form-select">
                                    <option value="">-- Select Product Manager --</option>
                                    @foreach ($productManagers as $pm)
                                        <option value="{{ $pm->id }}">{{ $pm->name }} ({{ $pm->email }})</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Sub Assigned By <span class="text-muted">(Support)</span></label>
                                <select name="sub_assigned_by" id="edit_sub_assigned_by" class="form-select" {{ !empty($isSalesTeam) ? 'readonly style=pointer-events:none;background-color:#e9ecef;cursor:not-allowed; tabindex=-1 aria-disabled=true' : '' }}>
                                    <option value="">-- Select Support Team --</option>
                                    @foreach ($supportTeam as $st)
                                        <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->email }})</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Remarks / Comments</label>
                                <textarea name="remarks" id="edit_remarks" class="form-control" rows="2"></textarea>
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
                                                    <label class="form-label fw-semibold">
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
                                                    <div class="form-check pt-2">
                                                        <input class="form-check-input" type="checkbox" name="{{ $inputName }}" value="1" id="cf_edit_{{ $field->field_name }}">
                                                        <label class="form-check-label fw-medium" for="cf_edit_{{ $field->field_name }}">{{ $field->field_label }} @if ($isReq) <span class="text-danger">*</span> @endif</label>
                                                        <div class="invalid-feedback"></div>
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
                        <button type="submit" class="btn btn-primary" id="editDemoProcessSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Update Demo Process
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteDemoProcessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title text-white"><i class="bx bx-trash me-1"></i> Delete Demo Process</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p>Are you sure you want to delete this Demo Process record for <strong id="delete_customer_name"></strong>?</p>
                </div>
                <div class="modal-footer gap-2 border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteDemoProcessBtn">Delete Record</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.customDemoProcessFields = @json($customFields ?? []);
        window.visibleDemoProcessColumns = @json($visibleColumns ?? []);
    </script>
    @include('layouts.partials.module_static_fields_js', ['module' => 'demo_process'])
@endsection

