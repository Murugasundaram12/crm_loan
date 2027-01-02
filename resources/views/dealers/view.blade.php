@extends('layouts.master')
@section('title', 'Dealers - Loan CRM')
@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div id="alert-container"></div>

        <!-- Analytics KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4">
                <div class="card shadow-sm border-start border-primary border-4 kpi-card-clickable" id="kpi_card_all_dealers" style="cursor: pointer;" title="Click to show all dealers">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Total Dealers</small>
                        <h3 class="mb-0 text-primary fw-bold mt-1" id="kpi_total_dealers">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card shadow-sm border-start border-warning border-4 kpi-card-clickable" id="kpi_card_prime_dealers" style="cursor: pointer;" title="Click to filter Prime Dealers">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Prime Dealers</small>
                        <h3 class="mb-0 text-warning fw-bold mt-1" id="kpi_prime_dealers">0</h3>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card shadow-sm border-start border-info border-4 kpi-card-clickable" id="kpi_card_regular_dealers" style="cursor: pointer;" title="Click to filter Regular Dealers">
                    <div class="card-body p-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold d-block">Dealers</small>
                        <h3 class="mb-0 text-info fw-bold mt-1" id="kpi_regular_dealers">0</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dealer Tabs -->
        <div class="card mb-3">
            <div class="card-body p-2">
                <ul class="nav nav-pills flex-wrap gap-2 mb-0" id="dealerCategoryTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link dealer-filter-tab active" data-dealer-type="" data-quality-only="0" role="tab" aria-selected="true">
                            <i class="bx bx-layer me-1"></i> All Dealers
                            <span class="badge rounded-pill bg-white text-primary ms-1 dealer-tab-count" data-count-key="all">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link dealer-filter-tab border" data-dealer-type="prime_dealer" data-quality-only="0" role="tab" aria-selected="false">
                            <i class="bx bxs-crown text-warning me-1"></i> Prime Dealers
                            <span class="badge rounded-pill bg-label-secondary ms-1 dealer-tab-count" data-count-key="prime">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link dealer-filter-tab border" data-dealer-type="dealer" data-quality-only="0" role="tab" aria-selected="false">
                            <i class="bx bx-store me-1"></i> Regular Dealers
                            <span class="badge rounded-pill bg-label-secondary ms-1 dealer-tab-count" data-count-key="regular">0</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link dealer-filter-tab border" data-dealer-type="" data-quality-only="1" role="tab" aria-selected="false">
                            <i class="bx bxs-star text-warning me-1"></i> Quality Dealers
                            <span class="badge rounded-pill bg-label-warning ms-1 dealer-tab-count" data-count-key="quality">0</span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="d-flex justify-content-between align-items-center p-3 border-bottom flex-wrap gap-2">
                <h5 class="card-header p-0 m-0"><i class="bx bx-store me-2"></i>Dealers &amp; Prime Dealers</h5>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importDealerModal">
                        <i class="bx bx-upload me-1"></i> Bulk Import (CSV / Excel)
                    </button>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addDealerModal">
                        <i class="bx bx-plus me-1"></i> Add Dealer
                    </button>
                </div>
            </div>

            <!-- Filters -->
            <div class="p-3 bg-light border-bottom">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Dealer Type</label>
                        <select id="dealer_filter_type" class="form-select form-select-sm">
                            <option value="">-- All Types --</option>
                            <option value="prime_dealer">Prime Dealer</option>
                            <option value="dealer">Dealer</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Branch</label>
                        <select id="dealer_filter_branch" class="form-select form-select-sm">
                            <option value="">-- All Branches --</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Status</label>
                        <select id="dealer_filter_status" class="form-select form-select-sm">
                            <option value="">-- All --</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <input type="hidden" id="dealer_filter_quality_only" value="">
                    <div class="col-md-4 d-flex gap-2">
                        <button type="button" id="applyDealerFilter" class="btn btn-primary btn-sm">
                            <i class="bx bx-filter-alt me-1"></i> Apply Filter
                        </button>
                        <button type="button" id="resetDealerFilter" class="btn btn-outline-secondary btn-sm">
                            <i class="bx bx-refresh me-1"></i> Reset
                        </button>
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table id="dealers-table" class="table table-striped table-hover align-middle w-100"
                        data-is-super-admin="{{ (auth()->user()?->isSuperAdmin() || auth()->user()?->isAdmin()) ? '1' : '0' }}">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 45px;">#</th>
                                <th>Dealer / Showroom Name</th>
                                <th>Type</th>
                                <th>Owner / Contact</th>
                                <th>City</th>
                                <th>Branch</th>
                                <th class="text-center">Leads</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Dealer Modal -->
    <div class="modal fade" id="addDealerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="addDealerForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-store me-1"></i> Add Dealer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">Dealer / Showroom Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Abhi Cars" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Owner / Contact Person</label>
                                <input type="text" name="owner_name" class="form-control" placeholder="Contact person name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile</label>
                                <input type="text" name="mobile" class="form-control" placeholder="10-digit mobile">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="dealer@example.com">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" placeholder="e.g. Chennai">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Branch</label>
                                <select name="branch_id" class="form-select">
                                    <option value="">-- All / None --</option>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Monthly Case Target</label>
                                <input type="number" name="monthly_case_target" class="form-control" value="0" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2" placeholder="Showroom address"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Dealer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Dealer Modal -->
    <div class="modal fade" id="editDealerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="editDealerForm">
                    @csrf
                    <input type="hidden" id="edit_dealer_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-edit me-1"></i> Edit Dealer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Dealer / Showroom Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="edit_dealer_name" class="form-control" required>
                            </div>
                            @if(auth()->user()?->isSuperAdmin() || auth()->user()?->isAdmin())
                            <div class="col-md-6">
                                <label class="form-label">Dealer Type <span class="text-danger">*</span></label>
                                <select name="dealer_type" id="edit_dealer_type" class="form-select" required>
                                    <option value="dealer">Dealer</option>
                                    <option value="prime_dealer">Prime Dealer</option>
                                </select>
                            </div>
                            @endif
                            <div class="col-md-6">
                                <label class="form-label">Owner / Contact Person</label>
                                <input type="text" name="owner_name" id="edit_dealer_owner_name" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile</label>
                                <input type="text" name="mobile" id="edit_dealer_mobile" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" id="edit_dealer_email" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">City</label>
                                <input type="text" name="city" id="edit_dealer_city" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Branch</label>
                                <select name="branch_id" id="edit_dealer_branch_id" class="form-select">
                                    <option value="">-- All / None --</option>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Monthly Case Target</label>
                                <input type="number" name="monthly_case_target" id="edit_dealer_target" class="form-control" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status" id="edit_dealer_status" class="form-select" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" id="edit_dealer_address" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Dealer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bulk Import Modal -->
    <div class="modal fade" id="importDealerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="importDealerForm" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bx bx-upload me-1"></i> Bulk Import Dealers</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <a href="{{ route('admin.dealers.sample-excel') }}" class="btn btn-sm btn-outline-info">
                                <i class="bx bx-download me-1"></i> Download Sample Excel
                            </a>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Default Branch (Optional)</label>
                            <select name="branch_id" class="form-select">
                                <option value="">-- None --</option>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Upload CSV / XLSX File <span class="text-danger">*</span></label>
                            <input type="file" name="file" class="form-control" accept=".csv,.xlsx,.xls" required>
                            <small class="text-muted">Columns: <code>name, owner_name, mobile, email, city, dealer_type (dealer / prime_dealer), monthly_case_target, address</code></small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="importDealerSubmitBtn">Import Now</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
