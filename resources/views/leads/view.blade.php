@extends('layouts.master')
@section('title', 'Leads Management - Super Admin')
@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div id="alert-container"></div>

        <!-- Analytics KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card shadow-sm border-start border-primary border-4 kpi-card-clickable" id="kpi_card_total_leads" style="cursor: pointer;" title="Click to reset filters">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Lead Count</small>
                        <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_total_leads">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card shadow-sm border-start border-warning border-4 kpi-card-clickable" id="kpi_card_staff_leads" style="cursor: pointer;" title="Click to view staff created leads">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Staff Created Count</small>
                        <h3 class="mb-0 text-warning fw-bold mt-1" id="kpi_staff_created_leads">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stage Navigation Tabs (Settings-style Nav Pills) -->
        <div class="card mb-3">
            <div class="card-body p-2">
                <ul class="nav nav-pills flex-wrap gap-2 mb-0" id="leadStageTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link lead-stage-tab active" data-stage-id="" data-quality-only="0" role="tab" aria-selected="true">
                            <i class="bx bx-layer me-1"></i> All Stages
                            <span class="badge rounded-pill bg-white text-primary ms-1 lead-tab-count" data-count-key="all">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link lead-stage-tab border" data-stage-id="" data-quality-only="1" role="tab" aria-selected="false">
                            <i class="bx bxs-star text-warning me-1"></i> Quality Leads
                            <span class="badge rounded-pill bg-label-warning ms-1 lead-tab-count" data-count-key="quality_leads">0</span>
                        </button>
                    </li>
                    @if(isset($leadStages) && count($leadStages) > 0)
                        @foreach ($leadStages as $stg)
                            <li class="nav-item" role="presentation">
                                <button type="button" class="nav-link lead-stage-tab border" data-stage-id="{{ $stg->lead_stage_id }}" role="tab" aria-selected="false">
                                    {{ $stg->name }}
                                    <span class="badge rounded-pill bg-label-secondary ms-1 lead-tab-count" data-count-key="{{ $stg->lead_stage_id }}">0</span>
                                </button>
                            </li>
                        @endforeach
                    @endif
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                <h5 class="card-header p-0 m-0"><i class="bx bx-git-pull-request me-2"></i>Leads Management</h5>
                @can('leads.create')
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLeadModal">
                            <i class="bx bx-plus me-1"></i> Add Lead
                        </button>
                        <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#importLeadModal">
                            <i class="bx bx-import me-1"></i> Import
                        </button>
                    </div>
                @endcan
            </div>

            <!-- Leads Filter Bar -->
            <div class="p-3 bg-light border-bottom">
                <form id="leadFilterForm">
                    <div class="row g-3 align-items-end">
                        <div class="col-12">
                            <label class="form-label fw-semibold d-block">Date Period</label>
                            <div class="btn-group btn-group-sm" role="group" id="leadPeriodBtnGroup">
                                <button type="button" class="btn btn-outline-primary btn-lead-period active" data-period="all">All Time</button>
                                <button type="button" class="btn btn-outline-primary btn-lead-period" data-period="daily">Daily</button>
                                <button type="button" class="btn btn-outline-primary btn-lead-period" data-period="weekly">Weekly</button>
                                <button type="button" class="btn btn-outline-primary btn-lead-period" data-period="monthly">Monthly</button>
                                <button type="button" class="btn btn-outline-primary btn-lead-period" data-period="custom">Custom</button>
                            </div>
                            <input type="hidden" name="filter_type" id="lead_filter_period" value="all">
                        <input type="hidden" name="is_quality_lead" id="lead_filter_quality_only" value="">
                        </div>

                        <div class="col-md-3 lead-filter-date-group d-none" id="lead_group_daily">
                            <label class="form-label fw-semibold">Date</label>
                            <input type="date" name="date" id="lead_filter_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3 lead-filter-date-group d-none" id="lead_group_monthly">
                            <label class="form-label fw-semibold">Month</label>
                            <input type="month" name="month" id="lead_filter_month" class="form-control form-control-sm" value="{{ date('Y-m') }}">
                        </div>

                        <div class="col-md-3 lead-filter-date-group d-none" id="lead_group_custom_start">
                            <label class="form-label fw-semibold">Start Date</label>
                            <input type="date" name="start_date" id="lead_filter_start_date" class="form-control form-control-sm" value="{{ date('Y-m-01') }}">
                        </div>

                        <div class="col-md-3 lead-filter-date-group d-none" id="lead_group_custom_end">
                            <label class="form-label fw-semibold">End Date</label>
                            <input type="date" name="end_date" id="lead_filter_end_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Requirement</label>
                            <select name="lead_requirement_id" id="lead_filter_requirement_id" class="form-select form-select-sm">
                                <option value="">-- All Requirements --</option>
                                @if(isset($leadRequirements) && count($leadRequirements) > 0)
                                    @foreach ($leadRequirements as $req)
                                        <option value="{{ $req->lead_requirements_id }}">{{ $req->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Source</label>
                            <select name="lead_source_id" id="lead_filter_source_id" class="form-select form-select-sm">
                                <option value="">-- All Sources --</option>
                                @if(isset($leadSources) && count($leadSources) > 0)
                                    @foreach ($leadSources as $src)
                                        <option value="{{ $src->lead_sources_id }}">{{ $src->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Stage</label>
                            <select name="lead_stage_id" id="lead_filter_stage_id" class="form-select form-select-sm">
                                <option value="">-- All Stages --</option>
                                @if(isset($leadStages) && count($leadStages) > 0)
                                    @foreach ($leadStages as $stg)
                                        <option value="{{ $stg->lead_stage_id }}" {{ isset($defaultLeadStageId) && (int) $defaultLeadStageId === (int) $stg->lead_stage_id ? 'selected' : '' }}>{{ $stg->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Lost Reason</label>
                            <select name="lost_reason_id" id="lead_filter_lost_reason_id" class="form-select form-select-sm">
                                <option value="">-- All Lost Reasons --</option>
                                @if(isset($lostReasons) && count($lostReasons) > 0)
                                    @foreach ($lostReasons as $lr)
                                        <option value="{{ $lr->lost_reason_id }}">{{ $lr->reason }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Created By</label>
                            <select name="created_by" id="lead_filter_created_by" class="form-select form-select-sm">
                                <option value="">-- All Staff --</option>
                                @if(isset($allStaffs) && count($allStaffs) > 0)
                                    @foreach ($allStaffs as $stf)
                                        <option value="{{ $stf->id }}">{{ $stf->name }} ({{ $stf->email }})</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Dealer / Reference</label>
                            <select name="dealer_id" id="lead_filter_dealer_id" class="form-select form-select-sm">
                                <option value="">-- All Dealers --</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" id="lead_filter_status" class="form-select form-select-sm">
                                <option value="">-- All Statuses --</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="bx bx-filter-alt me-1"></i> Apply Filter
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="resetLeadFilterBtn" title="Reset Filters">
                                    <i class="bx bx-refresh me-1"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="table-responsive text-nowrap p-3">
                <table id="leads-table" class="table table-hover align-middle w-100"
                    data-stages='@json(($leadStages ?? collect())->map(fn($s) => ["id" => $s->lead_stage_id, "name" => $s->name])->values())'>
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">#</th>
                            @if (isset($visibleColumns) && count($visibleColumns) > 0)
                                @foreach ($visibleColumns as $col)
                                    <th class="{{ in_array($col['key'], ['created_at', 'created_by', 'status']) ? 'text-center' : '' }}">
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

    <!-- Add Lead Modal -->
    <div class="modal fade" id="addLeadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="addLeadForm" method="POST" novalidate>
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-plus-circle me-1"></i> Add New Lead</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                                <input type="text" name="customer_name" id="add_lead_customer_name" class="form-control" placeholder="Enter customer name" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <input type="hidden" name="customer_type" id="add_lead_customer_type" value="user">
                            <div class="col-md-6">
                                <label class="form-label">Mobile <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" id="add_lead_mobile" class="form-control" placeholder="Enter mobile number" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" id="add_lead_email" class="form-control" placeholder="Enter email address">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lead Title <span class="text-danger">*</span></label>
                                <input type="text" name="lead_title" class="form-control" placeholder="Enter lead title" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lead Source</label>
                                <select name="lead_source_id" class="form-select">
                                    <option value="">-- Select Lead Source --</option>
                                    @foreach ($leadSources as $src)
                                        <option value="{{ $src->lead_sources_id }}">{{ $src->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Dealer / Reference</label>
                                <select name="dealer_id" id="add_lead_dealer_id" class="form-select">
                                    <option value="">-- Direct / Select Dealer --</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Assigned To (Staff)</label>
                                <select name="assigned_to" id="add_lead_assigned_to" class="form-select">
                                    <option value="">-- Unassigned --</option>
                                    @foreach ($staffs as $staff)
                                        @php
                                            $sBranches = $staff->branches->map(fn($b) => ['id' => $b->id, 'name' => $b->name, 'code' => $b->code])->values();
                                            if ($sBranches->isEmpty() && $staff->branch) {
                                                $sBranches = collect([['id' => $staff->branch->id, 'name' => $staff->branch->name, 'code' => $staff->branch->code]]);
                                            }
                                            $sTeams = $staff->teams->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'code' => $t->code, 'branch_id' => $t->branch_id ?? null])->values();
                                            if ($sTeams->isEmpty() && $staff->team) {
                                                $sTeams = collect([['id' => $staff->team->id, 'name' => $staff->team->name, 'code' => $staff->team->code, 'branch_id' => $staff->team->branch_id ?? null]]);
                                            }
                                        @endphp
                                        <option value="{{ $staff->id }}"
                                                data-branches='@json($sBranches)'
                                                data-teams='@json($sTeams)'>{{ $staff->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Branch <span class="text-muted small">(Multiple Select)</span></label>
                                <select name="branch_ids[]" id="add_lead_branch_id" class="form-select select2-multiple" multiple data-placeholder="Select Branch(es)">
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
                                <select name="team_ids[]" id="add_lead_team_id" class="form-select select2-multiple" multiple data-placeholder="Select Team(s)">
                                    @if(isset($teams) && count($teams) > 0)
                                        @foreach ($teams as $tm)
                                            <option value="{{ $tm->id }}" data-branch="{{ $tm->branch_id }}">{{ $tm->name }} ({{ $tm->code }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Priority <span class="text-danger">*</span></label>
                                <select name="priority" class="form-select" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Requested Loan Amount (₹)</label>
                                <input type="number" step="0.01" name="expected_amount" class="form-control" placeholder="0.00">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Approved Amount (₹)</label>
                                <input type="number" step="0.01" name="approved_amount" class="form-control" placeholder="Optional">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Dispatched / Debited Amount (₹)</label>
                                <input type="number" step="0.01" name="debited_amount" class="form-control" placeholder="Optional">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Finance / Bank Name</label>
                                <select name="finance_bank_name" class="form-select">
                                    <option value="">-- Select Finance / Bank --</option>
                                    @foreach(($financeBanks ?? []) as $bank)
                                        <option value="{{ $bank->name }}">{{ $bank->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Login Amount (₹)</label>
                                <input type="number" step="0.01" name="login_amount" class="form-control" placeholder="Optional">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Vehicle Model</label>
                                <input type="text" name="vehicle_model" class="form-control" placeholder="e.g. Swift Dzire / Tata Ace">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Vehicle Number</label>
                                <input type="text" name="vehicle_number" class="form-control" placeholder="e.g. TN01AB1234">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Vehicle Year</label>
                                <input type="number" min="1900" max="2100" name="vehicle_year" class="form-control" placeholder="e.g. 2024">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4" id="add_next_followup_group">
                                <label class="form-label">Next Follow-up Date</label>
                                <input type="date" name="next_followup_date" id="add_next_followup_date" class="form-control">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Description / Requirement</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Enter lead details or requirements"></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4" id="add_lead_stage_group">
                                <label class="form-label">Lead Stage</label>
                                <select name="lead_stage_id" id="add_lead_stage_id" class="form-select">
                                    <option value="">-- Select Stage --</option>
                                    @foreach ($leadStages as $stg)
                                        <option value="{{ $stg->lead_stage_id }}" data-name="{{ strtolower($stg->name) }}">{{ $stg->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4" id="add_lead_requirement_group">
                                <label class="form-label">Lead Requirement</label>
                                <select name="lead_requirement_id" class="form-select">
                                    <option value="">-- Select Requirement --</option>
                                    @foreach ($leadRequirements as $req)
                                        <option value="{{ $req->lead_requirements_id }}">{{ $req->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4" id="add_lost_reason_group">
                                <label class="form-label">Lost Reason</label>
                                <select name="lost_reason_id" id="add_lost_reason_id" class="form-select">
                                    <option value="">-- Select Lost Reason --</option>
                                    @foreach ($lostReasons as $lr)
                                        <option value="{{ $lr->lost_reason_id }}">{{ $lr->reason }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="1">Active / In-Progress</option>
                                    <option value="0">Inactive / Closed</option>
                                </select>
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
                        <button type="submit" class="btn btn-primary" id="addLeadSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Save Lead
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Lead Modal -->
    <div class="modal fade" id="editLeadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="editLeadForm" method="POST" novalidate>
                    @csrf
                    <input type="hidden" name="lead_id" id="edit_lead_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-edit me-1"></i> Edit Lead</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <input type="hidden" name="customer_id" id="edit_lead_customer_id">
                            <div class="col-md-6">
                                <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                                <input type="text" name="customer_name" id="edit_lead_customer_name" class="form-control" placeholder="Enter customer name" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <input type="hidden" name="customer_type" id="edit_lead_customer_type" value="user">
                            <div class="col-md-6">
                                <label class="form-label">Mobile <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" id="edit_lead_mobile" class="form-control" placeholder="Enter mobile number" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" id="edit_lead_email" class="form-control" placeholder="Enter email address">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lead Title <span class="text-danger">*</span></label>
                                <input type="text" name="lead_title" id="edit_lead_title" class="form-control" placeholder="Enter lead title" required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lead Source</label>
                                <select name="lead_source_id" id="edit_lead_source_id" class="form-select">
                                    <option value="">-- Select Lead Source --</option>
                                    @foreach ($leadSources as $src)
                                        <option value="{{ $src->lead_sources_id }}">{{ $src->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Dealer / Reference</label>
                                <select name="dealer_id" id="edit_lead_dealer_id" class="form-select">
                                    <option value="">-- Direct / Select Dealer --</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Assigned To (Staff)</label>
                                <select name="assigned_to" id="edit_lead_assigned_to" class="form-select">
                                    <option value="">-- Unassigned --</option>
                                    @foreach ($staffs as $staff)
                                        @php
                                            $sBranches = $staff->branches->map(fn($b) => ['id' => $b->id, 'name' => $b->name, 'code' => $b->code])->values();
                                            if ($sBranches->isEmpty() && $staff->branch) {
                                                $sBranches = collect([['id' => $staff->branch->id, 'name' => $staff->branch->name, 'code' => $staff->branch->code]]);
                                            }
                                            $sTeams = $staff->teams->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'code' => $t->code, 'branch_id' => $t->branch_id ?? null])->values();
                                            if ($sTeams->isEmpty() && $staff->team) {
                                                $sTeams = collect([['id' => $staff->team->id, 'name' => $staff->team->name, 'code' => $staff->team->code, 'branch_id' => $staff->team->branch_id ?? null]]);
                                            }
                                        @endphp
                                        <option value="{{ $staff->id }}"
                                                data-branches='@json($sBranches)'
                                                data-teams='@json($sTeams)'>{{ $staff->name }} ({{ $staff->email }})</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Branch <span class="text-muted small">(Multiple Select)</span></label>
                                <select name="branch_ids[]" id="edit_lead_branch_id" class="form-select select2-multiple" multiple data-placeholder="Select Branch(es)">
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
                                <select name="team_ids[]" id="edit_lead_team_id" class="form-select select2-multiple" multiple data-placeholder="Select Team(s)">
                                    @if(isset($teams) && count($teams) > 0)
                                        @foreach ($teams as $tm)
                                            <option value="{{ $tm->id }}" data-branch="{{ $tm->branch_id }}">{{ $tm->name }} ({{ $tm->code }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Priority <span class="text-danger">*</span></label>
                                <select name="priority" id="edit_lead_priority" class="form-select" required>
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Requested Loan Amount (₹)</label>
                                <input type="number" step="0.01" name="expected_amount" id="edit_lead_expected_amount" class="form-control" placeholder="0.00">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Approved Amount (₹)</label>
                                <input type="number" step="0.01" name="approved_amount" id="edit_lead_approved_amount" class="form-control" placeholder="Optional">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Dispatched / Debited Amount (₹)</label>
                                <input type="number" step="0.01" name="debited_amount" id="edit_lead_debited_amount" class="form-control" placeholder="Optional">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Finance / Bank Name</label>
                                <select name="finance_bank_name" id="edit_lead_finance_bank_name" class="form-select">
                                    <option value="">-- Select Finance / Bank --</option>
                                    @foreach(($financeBanks ?? []) as $bank)
                                        <option value="{{ $bank->name }}">{{ $bank->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Login Amount (₹)</label>
                                <input type="number" step="0.01" name="login_amount" id="edit_lead_login_amount" class="form-control" placeholder="Optional">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Vehicle Model</label>
                                <input type="text" name="vehicle_model" id="edit_lead_vehicle_model" class="form-control" placeholder="e.g. Swift Dzire / Tata Ace">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Vehicle Number</label>
                                <input type="text" name="vehicle_number" id="edit_lead_vehicle_number" class="form-control" placeholder="e.g. TN01AB1234">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Vehicle Year</label>
                                <input type="number" min="1900" max="2100" name="vehicle_year" id="edit_lead_vehicle_year" class="form-control" placeholder="e.g. 2024">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4" id="edit_next_followup_group">
                                <label class="form-label">Next Follow-up Date</label>
                                <input type="date" name="next_followup_date" id="edit_lead_next_followup_date" class="form-control">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Description / Requirement</label>
                                <textarea name="description" id="edit_lead_description" class="form-control" rows="3" placeholder="Enter lead details"></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4" id="edit_lead_stage_group">
                                <label class="form-label">Lead Stage</label>
                                <select name="lead_stage_id" id="edit_lead_stage_id" class="form-select">
                                    <option value="">-- Select Stage --</option>
                                    @foreach ($leadStages as $stg)
                                        <option value="{{ $stg->lead_stage_id }}" data-name="{{ strtolower($stg->name) }}">{{ $stg->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4" id="edit_lead_requirement_group">
                                <label class="form-label">Lead Requirement</label>
                                <select name="lead_requirement_id" id="edit_lead_requirement_id" class="form-select">
                                    <option value="">-- Select Requirement --</option>
                                    @foreach ($leadRequirements as $req)
                                        <option value="{{ $req->lead_requirements_id }}">{{ $req->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-4" id="edit_lost_reason_group">
                                <label class="form-label">Lost Reason</label>
                                <select name="lost_reason_id" id="edit_lost_reason_id" class="form-select">
                                    <option value="">-- Select Lost Reason --</option>
                                    @foreach ($lostReasons as $lr)
                                        <option value="{{ $lr->lost_reason_id }}">{{ $lr->reason }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status" id="edit_lead_status" class="form-select" required>
                                    <option value="1">Active / In-Progress</option>
                                    <option value="0">Inactive / Closed</option>
                                </select>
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
                                                    <input type="number" step="any" name="{{ $inputName }}" id="edit_cf_{{ $field->field_name }}" class="form-control" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Date')
                                                    <input type="date" name="{{ $inputName }}" id="edit_cf_{{ $field->field_name }}" class="form-control" {{ $isReq ? 'required' : '' }}>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Dropdown')
                                                    <select name="{{ $inputName }}" id="edit_cf_{{ $field->field_name }}" class="form-select" {{ $isReq ? 'required' : '' }}>
                                                        <option value="">-- Select {{ $field->field_label }} --</option>
                                                        @foreach ($options as $opt)
                                                            @if(!empty($opt))
                                                                <option value="{{ $opt }}">{{ $opt }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Textarea')
                                                    <textarea name="{{ $inputName }}" id="edit_cf_{{ $field->field_name }}" class="form-control" rows="2" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}></textarea>
                                                    <div class="invalid-feedback"></div>
                                                @elseif ($field->field_type === 'Checkbox')
                                                    <div class="form-check pt-2">
                                                        <input class="form-check-input" type="checkbox" name="{{ $inputName }}" value="1" id="edit_cf_{{ $field->field_name }}">
                                                        <label class="form-check-label fw-medium" for="edit_cf_{{ $field->field_name }}">{{ $field->field_label }} @if ($isReq) <span class="text-danger">*</span> @endif</label>
                                                        <div class="invalid-feedback"></div>
                                                    </div>
                                                @else
                                                    <input type="text" name="{{ $inputName }}" id="edit_cf_{{ $field->field_name }}" class="form-control" placeholder="Enter {{ strtolower($field->field_label) }}" {{ $isReq ? 'required' : '' }}>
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
                        <button type="submit" class="btn btn-primary" id="editLeadSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span> Update Lead
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Lead Modal -->
    <div class="modal fade" id="deleteLeadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bx bx-trash me-1 text-danger"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete lead <strong id="delete_lead_title"></strong>?</p>
                </div>
                <div class="modal-footer gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteLeadBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Lead Import Modal -->
    @can('leads.create')
    <div class="modal fade" id="importLeadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <form id="importLeadForm" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-import me-1"></i> Import Leads</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info mb-3 py-2 small">
                            <i class="bx bx-info-circle me-1"></i>
                            Upload an Excel file (.xlsx, .xls) or CSV. Required columns: <strong>customer_name, mobile, lead_title</strong>.
                            <a href="{{ route('admin.leads.import-template') }}" class="fw-bold ms-1" target="_blank">
                                <i class="bx bx-download me-1"></i>Download Template
                            </a>
                        </div>
                        <div class="mb-3">
                            <label for="lead_import_file" class="form-label fw-semibold">Select File <span class="text-danger">*</span></label>
                            <input type="file" name="excel_file" id="lead_import_file" class="form-control"
                                accept=".xlsx,.xls,.csv" required />
                            <div class="form-text text-muted">Allowed: .xlsx, .xls, .csv — Max 5 MB</div>
                        </div>
                        <div id="importLeadResult" class="d-none"></div>
                    </div>
                    <div class="modal-footer gap-2">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-success" id="importLeadSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-1" id="importLeadSpinner" role="status"></span>
                            <i class="bx bx-upload me-1"></i> Upload & Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan

    @include('customers.details_modal', ['showCreditRequestsTab' => false])

    @php
        $allLeadBranchesJson = ($branches ?? collect())->map(fn($b) => ['id' => $b->id, 'name' => $b->name, 'code' => $b->code])->values();
        $allLeadTeamsJson = ($teams ?? collect())->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'code' => $t->code, 'branch_id' => $t->branch_id])->values();
    @endphp
    <script>
        window.customLeadFields = @json($customFields ?? []);
        window.configuredLeadColumns = @json($visibleColumns ?? []);
        window.allLeadBranches = @json($allLeadBranchesJson);
        window.allLeadTeams = @json($allLeadTeamsJson);

        // Lead Import
        (function () {
            const form = document.getElementById('importLeadForm');
            if (!form) return;
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const btn     = document.getElementById('importLeadSubmitBtn');
                const spinner = document.getElementById('importLeadSpinner');
                const result  = document.getElementById('importLeadResult');

                btn.disabled = true;
                spinner.classList.remove('d-none');
                result.className = 'd-none';

                const data = new FormData(form);
                fetch('{{ route("admin.leads.import") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    },
                    body: data
                })
                .then(r => r.json())
                .then(res => {
                    btn.disabled = false;
                    spinner.classList.add('d-none');
                    if (res.status) {
                        let html = `<div class="alert alert-success py-2 small mb-0"><i class="bx bx-check-circle me-1"></i>${res.message}</div>`;
                        if (res.errors && res.errors.length) {
                            html += `<ul class="small text-warning mt-2 mb-0">${res.errors.map(e => `<li>${e}</li>`).join('')}</ul>`;
                        }
                        result.innerHTML = html;
                        result.className = '';
                        form.reset();
                        // Reload lead table if function exists
                        if (window.leadTable) window.leadTable.ajax.reload(null, false);
                    } else {
                        result.innerHTML = `<div class="alert alert-danger py-2 small mb-0"><i class="bx bx-error-circle me-1"></i>${res.message || 'Import failed.'}</div>`;
                        result.className = '';
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    spinner.classList.add('d-none');
                    result.innerHTML = `<div class="alert alert-danger py-2 small mb-0">Network error. Please try again.</div>`;
                    result.className = '';
                });
            });
        })();
    </script>
    @include('layouts.partials.module_static_fields_js', ['module' => 'lead'])

    <!-- Quick Reject Reason Modal (when changing stage to Rejected from Leads list) -->
    <div class="modal fade" id="quickRejectLeadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-danger"><i class="bx bx-x-circle me-1"></i>Reject Lead Reason</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="quick_reject_lead_id">
                    <input type="hidden" id="quick_reject_stage_id">
                    <label class="form-label fw-semibold">Select Lost / Reject Reason <span class="text-danger">*</span></label>
                    <select id="quick_reject_lost_reason_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Reason --</option>
                        @if(isset($lostReasons) && count($lostReasons) > 0)
                            @foreach ($lostReasons as $lr)
                                <option value="{{ $lr->lost_reason_id }}">{{ $lr->reason }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="cancelQuickRejectBtn" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm" id="confirmQuickRejectBtn">Confirm Reject</button>
                </div>
            </div>
        </div>
    </div>
@endsection
