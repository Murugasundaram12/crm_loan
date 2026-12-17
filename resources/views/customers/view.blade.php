@extends('layouts.master')
@section('title', 'Customers - Super Admin')
@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div id="alert-container"></div>
         <!-- Analytics KPI Cards -->
            <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card shadow-sm border-start border-primary border-4 kpi-card-clickable" id="kpi_card_resellers" style="cursor: pointer;" title="Click to filter Resellers">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Resellers</small>
                        <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_resellers">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card shadow-sm border-start border-warning border-4 kpi-card-clickable" id="kpi_card_users" style="cursor: pointer;" title="Click to filter Users">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Users</small>
                        <h3 class="mb-0 text-warning fw-bold mt-1" id="kpi_users">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card shadow-sm border-start border-warning border-4 kpi-card-clickable" id="kpi_card_staffs" style="cursor: pointer;" title="Click to filter Staff">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Staff created count</small>
                        <h3 class="mb-0 text-warning fw-bold mt-1" id="kpi_staffs">0</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
        <div class="card">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                <h5 class="card-header p-0 m-0"><i class="bx bx-user me-2"></i>Customers Management</h5>
                <div class="d-flex gap-2">
                    @can('customers.create')
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importCustomerModal">
                            <i class="bx bx-upload me-1"></i> Import Customers
                        </button>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
                            <i class="bx bx-plus me-1"></i> Add Customer
                        </button>
                    @endcan
                </div>
            </div>

            <!-- Customer Filter Bar -->
            <div class="p-3 bg-light border-bottom">
                <form id="customerFilterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-12">
                            <label class="form-label fw-semibold d-block">Date Period</label>
                            <div class="btn-group btn-group-sm" role="group" id="periodBtnGroup">
                                <button type="button" class="btn btn-outline-primary btn-customer-period active" data-period="all">All Time</button>
                                <button type="button" class="btn btn-outline-primary btn-customer-period" data-period="daily">Daily</button>
                                <button type="button" class="btn btn-outline-primary btn-customer-period" data-period="weekly">Weekly</button>
                                <button type="button" class="btn btn-outline-primary btn-customer-period" data-period="monthly">Monthly</button>
                                <button type="button" class="btn btn-outline-primary btn-customer-period" data-period="custom">Custom</button>
                            </div>
                            <input type="hidden" name="filter_type" id="customer_filter_period" value="all">
                        </div>

                        <div class="col-md-3 customer-filter-date-group d-none" id="customer_group_daily">
                            <label class="form-label fw-semibold">Date</label>
                            <input type="date" name="date" id="customer_filter_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3 customer-filter-date-group d-none" id="customer_group_monthly">
                            <label class="form-label fw-semibold">Month</label>
                            <input type="month" name="month" id="customer_filter_month" class="form-control form-control-sm" value="{{ date('Y-m') }}">
                        </div>

                        <div class="col-md-3 customer-filter-date-group d-none" id="customer_group_custom_start">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input type="date" name="start_date" id="customer_filter_start_date" class="form-control form-control-sm" value="{{ date('Y-m-01') }}">
                        </div>

                        <div class="col-md-3 customer-filter-date-group d-none" id="customer_group_custom_end">
                            <label class="form-label fw-semibold">End Date</label>
                            <input type="date" name="end_date" id="customer_filter_end_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Branch</label>
                            <select name="branch_id" id="customer_filter_branch" class="form-select form-select-sm">
                                <option value="">-- All Branches --</option>
                                @if(isset($branches) && count($branches) > 0)
                                    @foreach ($branches as $br)
                                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Team</label>
                            <select name="team_id" id="customer_filter_team" class="form-select form-select-sm">
                                <option value="">-- All Teams --</option>
                                @if(isset($teams) && count($teams) > 0)
                                    @foreach ($teams as $tm)
                                        <option value="{{ $tm->id }}">{{ $tm->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Created By</label>
                            <select name="created_by" id="customer_filter_created_by" class="form-select form-select-sm">
                                <option value="">-- All Staff --</option>
                                @if(isset($staffs) && count($staffs) > 0)
                                    @foreach ($staffs as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->email }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Customer Type</label>
                            <select name="customer_type" id="customer_filter_type" class="form-select form-select-sm">
                                <option value="">-- All Types --</option>
                                <option value="user">User</option>
                                <option value="reseller">Reseller</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" id="customer_filter_status" class="form-select form-select-sm">
                                <option value="">-- All Statuses --</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Lead Requirement</label>
                            <select name="lead_requirement_id" id="customer_filter_lead_requirement" class="form-select form-select-sm">
                                <option value="">-- All Requirements --</option>
                                @if(isset($leadRequirements) && count($leadRequirements) > 0)
                                    @foreach ($leadRequirements as $req)
                                        <option value="{{ $req->lead_requirements_id }}">{{ $req->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="bx bx-filter-alt me-1"></i> Apply Filter
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="resetCustomerFilterBtn" title="Reset Filters">
                                    <i class="bx bx-refresh me-1"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="table-responsive text-nowrap p-3">
                <table id="customers-table" class="table table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">#</th>
                            @if (isset($visibleColumns) && count($visibleColumns) > 0)
                                @foreach ($visibleColumns as $col)
                                    <th class="{{ in_array($col['key'], ['status']) ? 'text-center' : '' }}">
                                        {{ $col['label'] }}
                                    </th>
                                @endforeach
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

    <!-- Add Customer Modal -->
    <div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="addCustomerForm" method="POST" novalidate>
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-user-plus me-1"></i> Add New Customer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Customer Type <span class="text-danger">*</span></label>
                                <select name="customer_type" class="form-select" required>
                                    <option value="user">User</option>
                                    <option value="reseller">Reseller</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="Enter full name" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Company Name</label>
                                <input type="text" name="company_name" class="form-control" placeholder="Enter company name">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" class="form-control" placeholder="Enter mobile number" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" placeholder="Enter email address">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alternate Mobile</label>
                                <input type="text" name="alternate_mobile" class="form-control" placeholder="Enter alternate mobile">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2" placeholder="Enter address"></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" placeholder="City">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">State</label>
                                <input type="text" name="state" class="form-control" placeholder="State">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Country</label>
                                <input type="text" name="country" class="form-control" placeholder="Country" value="India">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pincode</label>
                                <input type="text" name="pincode" class="form-control" placeholder="Pincode">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Remarks</label>
                                <textarea name="remarks" class="form-control" rows="2" placeholder="Enter remarks"></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Owner By</label>
                                <select name="owner_by" class="form-select">
                                    <option value="">-- Select Owner --</option>
                                    @if(isset($allUsers) && count($allUsers) > 0)
                                        @foreach ($allUsers as $usr)
                                            <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Assign By</label>
                                <select name="assign_by" class="form-select">
                                    <option value="">-- Select Assign By --</option>
                                    @if(isset($allUsers) && count($allUsers) > 0)
                                        @foreach ($allUsers as $usr)
                                            <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Branch <span class="text-muted small">(Multiple Select)</span></label>
                                <select name="branch_ids[]" id="add_customer_branch_id" class="form-select select2-multiple" multiple data-placeholder="Select Branch(es)">
                                    @if(isset($branches) && count($branches) > 0)
                                        @foreach ($branches as $br)
                                            <option value="{{ $br->id }}">{{ $br->name }} ({{ $br->code }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Team <span class="text-muted small">(Multiple Select)</span></label>
                                <select name="team_ids[]" id="add_customer_team_id" class="form-select select2-multiple" multiple data-placeholder="Select Team(s)">
                                    @if(isset($teams) && count($teams) > 0)
                                        @foreach ($teams as $tm)
                                            <option value="{{ $tm->id }}" data-branch="{{ $tm->branch_id }}">{{ $tm->name }} ({{ $tm->code }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lead Requirement</label>
                                <select name="lead_requirement_id" id="add_lead_requirement_id" class="form-select">
                                    <option value="">-- Select Lead Requirement --</option>
                                    @if(isset($leadRequirements) && count($leadRequirements) > 0)
                                        @foreach ($leadRequirements as $req)
                                            <option value="{{ $req->lead_requirements_id }}">{{ $req->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lead Stage</label>
                                <select name="lead_stage_id" id="add_lead_stage_id" class="form-select">
                                    <option value="">-- Select Lead Stage --</option>
                                    @if(isset($leadStages) && count($leadStages) > 0)
                                        @foreach ($leadStages as $stage)
                                            <option value="{{ $stage->lead_stage_id }}">{{ $stage->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            @if (isset($customFields) && count($customFields) > 0)
                                <div class="col-12 border-top pt-3 mt-3">
                                    <h6 class="fw-bold mb-3 text-primary"><i class="bx bx-list-plus me-1"></i> Additional Fields</h6>
                                    <div class="row g-3">
                                        @foreach ($customFields as $field)
                                            @php
                                                $reqAttr = $field->is_required === 'Yes' ? 'required' : '';
                                                $reqStar = $field->is_required === 'Yes' ? '<span class="text-danger">*</span>' : '';
                                                $inputName = "custom_fields[{$field->field_name}]";
                                            @endphp
                                            <div class="col-md-6">
                                                @if ($field->field_type !== 'Checkbox')
                                                    <label class="form-label">{{ $field->field_label }} {!! $reqStar !!}</label>
                                                @endif

                                                @if ($field->field_type === 'Text')
                                                    <input type="text" class="form-control" name="{{ $inputName }}" placeholder="Enter {{ $field->field_label }}" {{ $reqAttr }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Number')
                                                    <input type="number" class="form-control" name="{{ $inputName }}" placeholder="Enter {{ $field->field_label }}" {{ $reqAttr }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Date')
                                                    <input type="date" class="form-control" name="{{ $inputName }}" {{ $reqAttr }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Textarea')
                                                    <textarea class="form-control" name="{{ $inputName }}" rows="2" placeholder="Enter {{ $field->field_label }}" {{ $reqAttr }}></textarea>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Dropdown')
                                                    @php $opts = array_filter(array_map('trim', explode(',', $field->field_options ?? ''))); @endphp
                                                    <select class="form-select" name="{{ $inputName }}" {{ $reqAttr }}>
                                                        <option value="">-- Select {{ $field->field_label }} --</option>
                                                        @foreach ($opts as $opt)
                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                        @endforeach
                                                    </select>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Checkbox')
                                                    <div class="form-check pt-2">
                                                        <input class="form-check-input" type="checkbox" name="{{ $inputName }}" value="1" id="cf_cust_add_{{ $field->field_name }}">
                                                        <label class="form-check-label fw-medium" for="cf_cust_add_{{ $field->field_name }}">{{ $field->field_label }} {!! $reqStar !!}</label>
                                                        <div class="invalid-feedback"></div>
                                                    </div>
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
                        <button type="submit" class="btn btn-primary" id="addCustomerSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Save Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Customer Modal -->
    <div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="editCustomerForm" method="POST" novalidate>
                    @csrf
                    <input type="hidden" name="customer_id" id="edit_customer_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-edit me-1"></i> Edit Customer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Customer Type <span class="text-danger">*</span></label>
                                <select name="customer_type" id="edit_customer_type" class="form-select" required>
                                    <option value="user">User</option>
                                    <option value="reseller">Reseller</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="edit_name" class="form-control" placeholder="Enter full name" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Company Name</label>
                                <input type="text" name="company_name" id="edit_company_name" class="form-control" placeholder="Enter company name">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" id="edit_mobile" class="form-control" placeholder="Enter mobile number" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" id="edit_email" class="form-control" placeholder="Enter email address">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Alternate Mobile</label>
                                <input type="text" name="alternate_mobile" id="edit_alternate_mobile" class="form-control" placeholder="Enter alternate mobile">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" id="edit_address" class="form-control" rows="2" placeholder="Enter address"></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">City</label>
                                <input type="text" name="city" id="edit_city" class="form-control" placeholder="City">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">State</label>
                                <input type="text" name="state" id="edit_state" class="form-control" placeholder="State">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Country</label>
                                <input type="text" name="country" id="edit_country" class="form-control" placeholder="Country">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pincode</label>
                                <input type="text" name="pincode" id="edit_pincode" class="form-control" placeholder="Pincode">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Remarks</label>
                                <textarea name="remarks" id="edit_remarks" class="form-control" rows="2" placeholder="Enter remarks"></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Owner By</label>
                                <select name="owner_by" id="edit_owner_by" class="form-select">
                                    <option value="">-- Select Owner --</option>
                                    @if(isset($allUsers) && count($allUsers) > 0)
                                        @foreach ($allUsers as $usr)
                                            <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Assign By</label>
                                <select name="assign_by" id="edit_assign_by" class="form-select">
                                    <option value="">-- Select Assign By --</option>
                                    @if(isset($allUsers) && count($allUsers) > 0)
                                        @foreach ($allUsers as $usr)
                                            <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Branch <span class="text-muted small">(Multiple Select)</span></label>
                                <select name="branch_ids[]" id="edit_customer_branch_id" class="form-select select2-multiple" multiple data-placeholder="Select Branch(es)">
                                    @if(isset($branches) && count($branches) > 0)
                                        @foreach ($branches as $br)
                                            <option value="{{ $br->id }}">{{ $br->name }} ({{ $br->code }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Team <span class="text-muted small">(Multiple Select)</span></label>
                                <select name="team_ids[]" id="edit_customer_team_id" class="form-select select2-multiple" multiple data-placeholder="Select Team(s)">
                                    @if(isset($teams) && count($teams) > 0)
                                        @foreach ($teams as $tm)
                                            <option value="{{ $tm->id }}" data-branch="{{ $tm->branch_id }}">{{ $tm->name }} ({{ $tm->code }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status" id="edit_status" class="form-select" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lead Requirement</label>
                                <select name="lead_requirement_id" id="edit_lead_requirement_id" class="form-select">
                                    <option value="">-- Select Lead Requirement --</option>
                                    @if(isset($leadRequirements) && count($leadRequirements) > 0)
                                        @foreach ($leadRequirements as $req)
                                            <option value="{{ $req->lead_requirements_id }}">{{ $req->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lead Stage</label>
                                <select name="lead_stage_id" id="edit_lead_stage_id" class="form-select">
                                    <option value="">-- Select Lead Stage --</option>
                                    @if(isset($leadStages) && count($leadStages) > 0)
                                        @foreach ($leadStages as $stage)
                                            <option value="{{ $stage->lead_stage_id }}">{{ $stage->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>

                            @if (isset($customFields) && count($customFields) > 0)
                                <div class="col-12 border-top pt-3 mt-3">
                                    <h6 class="fw-bold mb-3 text-primary"><i class="bx bx-list-plus me-1"></i> Additional Fields</h6>
                                    <div class="row g-3">
                                        @foreach ($customFields as $field)
                                            @php
                                                $reqAttr = $field->is_required === 'Yes' ? 'required' : '';
                                                $reqStar = $field->is_required === 'Yes' ? '<span class="text-danger">*</span>' : '';
                                                $inputName = "custom_fields[{$field->field_name}]";
                                            @endphp
                                            <div class="col-md-6">
                                                @if ($field->field_type !== 'Checkbox')
                                                    <label class="form-label">{{ $field->field_label }} {!! $reqStar !!}</label>
                                                @endif

                                                @if ($field->field_type === 'Text')
                                                    <input type="text" class="form-control" name="{{ $inputName }}" id="edit_cf_cust_{{ $field->field_name }}" placeholder="Enter {{ $field->field_label }}" {{ $reqAttr }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Number')
                                                    <input type="number" class="form-control" name="{{ $inputName }}" id="edit_cf_cust_{{ $field->field_name }}" placeholder="Enter {{ $field->field_label }}" {{ $reqAttr }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Date')
                                                    <input type="date" class="form-control" name="{{ $inputName }}" id="edit_cf_cust_{{ $field->field_name }}" {{ $reqAttr }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Textarea')
                                                    <textarea class="form-control" name="{{ $inputName }}" id="edit_cf_cust_{{ $field->field_name }}" rows="2" placeholder="Enter {{ $field->field_label }}" {{ $reqAttr }}></textarea>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Dropdown')
                                                    @php $opts = array_filter(array_map('trim', explode(',', $field->field_options ?? ''))); @endphp
                                                    <select class="form-select" name="{{ $inputName }}" id="edit_cf_cust_{{ $field->field_name }}" {{ $reqAttr }}>
                                                        <option value="">-- Select {{ $field->field_label }} --</option>
                                                        @foreach ($opts as $opt)
                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                        @endforeach
                                                    </select>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Checkbox')
                                                    <div class="form-check pt-2">
                                                        <input class="form-check-input" type="checkbox" name="{{ $inputName }}" value="1" id="edit_cf_cust_{{ $field->field_name }}">
                                                        <label class="form-check-label fw-medium" for="edit_cf_cust_{{ $field->field_name }}">{{ $field->field_label }} {!! $reqStar !!}</label>
                                                        <div class="invalid-feedback"></div>
                                                    </div>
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
                        <button type="submit" class="btn btn-primary" id="editCustomerSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Update Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Customer Modal -->
    <div class="modal fade" id="deleteCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-trash me-1 text-danger"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete customer <strong id="delete_customer_name"></strong>?</p>
                </div>
                <div class="modal-footer gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteCustomerBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Transfer Customer Modal -->
    <div class="modal fade" id="transferCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="transferCustomerForm" method="POST" novalidate>
                    @csrf
                    <input type="hidden" name="customer_id" id="transfer_customer_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-transfer me-1 text-primary"></i> Transfer Customer Branch & Team</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info py-2 mb-3">
                            Transferring <strong id="transfer_customer_name"></strong> will move the customer and all associated leads to the selected Branch & Team.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Branch <span class="text-danger">*</span></label>
                            <select name="branch_id" id="transfer_branch_id" class="form-select" required>
                                <option value="">-- Select Branch --</option>
                                @if(isset($branches) && count($branches) > 0)
                                    @foreach ($branches as $br)
                                        <option value="{{ $br->id }}">{{ $br->name }} ({{ $br->code }})</option>
                                    @endforeach
                                @endif
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Team <span class="text-danger">*</span></label>
                            <select name="team_id" id="transfer_team_id" class="form-select" required>
                                <option value="">-- Select Team --</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Assign New Owner (Optional)</label>
                            <select name="owner_by" id="transfer_owner_by" class="form-select">
                                <option value="">-- Keep Current / None --</option>
                                @if(isset($allUsers) && count($allUsers) > 0)
                                    @foreach ($allUsers as $usr)
                                        <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                                    @endforeach
                                @endif
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="modal-footer gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="transferCustomerSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Transfer Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import Customer Modal (Requirement 14) -->
    <div class="modal fade" id="importCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="importCustomerForm" action="{{ route('admin.customers.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-upload me-1"></i> Import Customer Data</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3 text-end">
                            <a href="{{ route('admin.customers.sample-excel') }}" class="btn btn-sm btn-outline-info">
                                <i class="bx bx-download me-1"></i> Download Sample Excel
                            </a>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="import_customer_branch_ids">
                                    <i class="bx bx-buildings me-1 text-primary"></i>Assign Branch(es)
                                </label>
                                <select name="branch_ids[]" id="import_customer_branch_ids" class="form-select select2-multiple" multiple data-placeholder="Select Branch(es)">
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" {{ (string) auth()->user()->branch_id === (string) $branch->id ? 'selected' : '' }}>
                                            {{ $branch->name }} ({{ $branch->code }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text text-muted small">Select one or more branches for imported customers.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="import_customer_team_ids">
                                    <i class="bx bx-group me-1 text-info"></i>Assign Team(s)
                                </label>
                                <select name="team_ids[]" id="import_customer_team_ids" class="form-select select2-multiple" multiple data-placeholder="Select Team(s)">
                                    @if(isset($teams))
                                        @foreach ($teams as $team)
                                            <option value="{{ $team->id }}" data-branch="{{ $team->branch_id }}" {{ (string) auth()->user()->team_id === (string) $team->id ? 'selected' : '' }}>
                                                {{ $team->name }} ({{ $team->code }})
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="form-text text-muted small">Select one or more teams for imported customers.</div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="import_customer_owner_by">
                                <i class="bx bx-user me-1 text-success"></i>Assign Staff / Owner (Optional)
                            </label>
                            <select name="owner_by" id="import_customer_owner_by" class="form-select">
                                <option value="">-- Unassigned (or as specified in Excel) --</option>
                                @foreach ($staffs as $staff)
                                    <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->email }})</option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted small">Imported customers will be owned by this sales staff for follow-ups.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Select Excel / CSV File <span class="text-danger">*</span></label>
                            <input type="file" name="excel_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                            <small class="text-muted">Upload an Excel (.xlsx/.xls) or CSV file with headers: Customer Type, Name, Company Name, Mobile, Email, Alternate Mobile, Address, City, State, Country, Pincode, Lead Stage, Branch Code, Team Code, Staff Email.</small>
                        </div>
                        <div id="import-results" class="d-none mt-2 alert alert-info"></div>
                    </div>
                    <div class="modal-footer gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="importCustomerBtn">Upload & Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('customers.details_modal', ['showCreditRequestsTab' => true])

    @push('scripts')
    <script>
        $(document).ready(function() {
            // Initialize Select2 on Import Modal
            $('#importCustomerModal').on('shown.bs.modal', function() {
                $('#import_customer_branch_ids').select2({
                    dropdownParent: $('#importCustomerModal'),
                    placeholder: 'Select Branch(es)',
                    allowClear: true,
                    width: '100%'
                });
                $('#import_customer_team_ids').select2({
                    dropdownParent: $('#importCustomerModal'),
                    placeholder: 'Select Team(s)',
                    allowClear: true,
                    width: '100%'
                });
            });

            // Dynamic Team loading on Import Modal Branch change
            $('#import_customer_branch_ids').on('change', function() {
                let branchIds = $(this).val();
                let $teamSelect = $('#import_customer_team_ids');
                let prevSelected = $teamSelect.val() || [];

                if (!branchIds || branchIds.length === 0) {
                    $teamSelect.html('').trigger('change');
                    return;
                }

                let branchQuery = Array.isArray(branchIds) ? branchIds.join(',') : branchIds;
                fetch('{{ url("admin/teams/by-branch") }}/' + branchQuery)
                    .then(res => res.json())
                    .then(res => {
                        let options = '';
                        if (res.status && res.data.length > 0) {
                            res.data.forEach(t => {
                                let isSelected = prevSelected.includes(String(t.id)) ? 'selected' : '';
                                let branchLabel = t.branch ? ` (${t.branch.name})` : '';
                                options += `<option value="${t.id}" ${isSelected}>${t.name} [${t.code}]${branchLabel}</option>`;
                            });
                        }
                        $teamSelect.html(options).trigger('change');
                    })
                    .catch(() => {
                        $teamSelect.html('').trigger('change');
                    });
            });
        });
    </script>
    @endpush
    <script>
        window.customCustomerFields = @json($customFields ?? []);
        window.configuredCustomerColumns = @json($visibleColumns ?? []);
    </script>
    @include('layouts.partials.module_static_fields_js', ['module' => 'customer'])
@endsection
