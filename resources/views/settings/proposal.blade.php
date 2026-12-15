@extends('layouts.master')

@section('title', 'Proposal Settings - Settings')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    <div id="settingsAlertContainer">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    </div>

    <!-- Settings Navigation Tabs (Top) -->
    <div class="row mb-4">
        <div class="col-md-12">
            <ul class="nav nav-pills flex-column flex-md-row gap-2 flex-wrap">
                @can('general-settings.view')
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.settings.general') }}">
                            <i class="bx bx-cog me-1"></i> General Settings
                        </a>
                    </li>
                @endcan
                @can('lead-settings.view')
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.settings.lead') }}">
                            <i class="bx bx-target-lock me-1"></i> Lead Setting
                        </a>
                    </li>
                @endcan
                @can('customer-settings.view')
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.settings.customer') }}">
                            <i class="bx bx-user me-1"></i> Customer Setting
                        </a>
                    </li>
                @endcan
                @can('followup-settings.view')
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.settings.followup') }}">
                            <i class="bx bx-calendar-event me-1"></i> Followup Setting
                        </a>
                    </li>
                @endcan
                @can('credit-request-settings.view')
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.settings.credit_request') }}">
                            <i class="bx bx-credit-card me-1"></i> Credit Request Setting
                        </a>
                    </li>
                @endcan
                @can('demo-process-settings.view')
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.settings.demo_process') }}">
                            <i class="bx bx-slideshow me-1"></i> Demo Process Setting
                        </a>
                    </li>
                @endcan
                @can('proposal-settings.view')
                    <li class="nav-item">
                        <a class="nav-link active" href="{{ route('admin.settings.proposal') }}">
                            <i class="bx bx-file me-1"></i> Proposal Setting
                        </a>
                    </li>
                @endcan
                @can('payment-settings.view')
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.settings.payment') }}">
                            <i class="bx bx-rupee me-1"></i> Payment Setting
                        </a>
                    </li>
                @endcan
            </ul>
        </div>
    </div>

    <!-- Proposal Settings Vertical Layout -->
    <div class="row">
        <!-- Left Sidebar Navigation Menu -->
        <div class="col-md-3 mb-4 mb-md-0">
            <div class="card shadow-sm border-0">
                <div class="card-body p-3">
                    <div class="nav flex-column nav-pills custom-lead-nav gap-1" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        <button class="nav-link text-start py-2 px-3 fw-medium active" id="v-pills-additional-fields-tab" data-bs-toggle="pill" data-bs-target="#v-pills-additional-fields" type="button" role="tab">
                            <i class="bx bx-list-plus me-2"></i> Additional Proposal Fields
                        </button>
                        <button class="nav-link text-start py-2 px-3 fw-medium" id="v-pills-list-customization-tab" data-bs-toggle="pill" data-bs-target="#v-pills-list-customization" type="button" role="tab">
                            <i class="bx bx-customize me-2"></i> Proposal List Customization
                        </button>
                        <button class="nav-link text-start py-2 px-3 fw-medium" id="v-pills-static-fields-tab" data-bs-toggle="pill" data-bs-target="#v-pills-static-fields" type="button" role="tab">
                            <i class="bx bx-sliders me-2"></i> Create &amp; Edit Static Fields
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Content Panels -->
        <div class="col-md-9">
            <div class="tab-content p-0 bg-transparent shadow-none border-0" id="v-pills-tabContent">

                <!-- 1. Additional Proposal Fields -->
                <div class="tab-pane fade show active" id="v-pills-additional-fields" role="tabpanel">
                    @include('settings.partials.custom_fields_tab', [
                        'moduleTitle'  => 'Proposal',
                        'customFields' => $customFields,
                        'routePrefix'  => 'admin.settings.proposal.custom_fields',
                    ])
                </div>

                <!-- 2. Create & Edit Static Fields -->
                <div class="tab-pane fade" id="v-pills-static-fields" role="tabpanel">
                    @include('settings.partials.static_fields_card', ['module' => 'proposal'])
                </div>

                <!-- 2. Proposal List Customization -->
                <div class="tab-pane fade" id="v-pills-list-customization" role="tabpanel">
                    <div class="card shadow-sm border-0 rounded-3">
                        <div class="card-header border-bottom bg-white d-flex align-items-center justify-content-between py-3 px-4">
                            <div>
                                <h5 class="card-title mb-0 fw-bold text-dark fs-5">Proposal List Customization</h5>
                                <small class="text-muted">Configure visible table columns and display order for Proposal Management</small>
                            </div>
                            <button type="button" class="btn btn-primary fw-semibold shadow-sm" id="saveProposalColumnsBtn">
                                <span class="spinner-border spinner-border-sm d-none me-1" role="status"></span>
                                Save
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-4">
                                <h6 class="fw-bold text-dark mb-3 fs-6">Selected Fields (Drag)</h6>
                                <div id="selectedFieldsContainer" class="d-flex flex-wrap gap-2 align-items-center p-3 rounded-3 border bg-light min-height-100">
                                    @forelse ($savedColumns as $key)
                                        @if (isset($availableColumns[$key]))
                                            <div class="selected-field-chip d-inline-flex align-items-center rounded-pill px-3 py-2 border bg-green-pill cursor-move shadow-sm" draggable="true" data-key="{{ $key }}">
                                                <span class="fw-medium text-dark small me-2">{{ $availableColumns[$key] }}</span>
                                                <span class="remove-chip-icon text-muted cursor-pointer remove-field-chip-btn" data-key="{{ $key }}" title="Remove">&times;</span>
                                            </div>
                                        @endif
                                    @empty
                                        <div class="text-muted small no-fields-msg py-2">No fields selected. Select fields from Available Fields below.</div>
                                    @endforelse
                                </div>
                            </div>

                            <div>
                                <h6 class="fw-bold text-dark mb-3 fs-6">Available Fields</h6>
                                <div class="row row-cols-1 row-cols-md-2 g-3" id="availableFieldsList">
                                    @foreach ($availableColumns as $key => $label)
                                        @php $isChecked = in_array($key, $savedColumns); @endphp
                                        <div class="col">
                                            <div class="form-check d-flex align-items-center">
                                                <input class="form-check-input available-field-checkbox me-2" type="checkbox" value="{{ $key }}" id="chk_col_{{ $key }}" {{ $isChecked ? 'checked' : '' }} style="width: 1.1rem; height: 1.1rem;">
                                                <label class="form-check-label fw-medium text-dark cursor-pointer select-none" for="chk_col_{{ $key }}">
                                                    {{ $label }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>
.bg-green-pill {
    background-color: #e8f5e9;
    border-color: #c8e6c9 !important;
}
.min-height-100 {
    min-height: 75px;
}
.cursor-move {
    cursor: grab;
}
.cursor-move:active {
    cursor: grabbing;
}
</style>
<script>
$(function () {
    function showAlert(type, message) {
        $('#settingsAlertContainer').html(`
            <div class="alert alert-${type} alert-dismissible fade show mb-4" role="alert">
                <i class="bx bx-${type === 'success' ? 'check-circle' : 'error-circle'} me-1"></i> ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    let dragItem = null;
    $('#selectedFieldsContainer').on('dragstart', '.selected-field-chip', function (e) {
        dragItem = this;
        $(this).css('opacity', '0.5');
        if (e.originalEvent && e.originalEvent.dataTransfer) {
            e.originalEvent.dataTransfer.effectAllowed = 'move';
        }
    });
    $('#selectedFieldsContainer').on('dragend', '.selected-field-chip', function () {
        $(this).css('opacity', '1');
        dragItem = null;
    });
    $('#selectedFieldsContainer').on('dragover', function (e) {
        e.preventDefault();
        let target = e.target.closest('.selected-field-chip');
        if (target && target !== dragItem) {
            let rect = target.getBoundingClientRect();
            let next = (e.clientX - rect.left) / (rect.right - rect.left) > 0.5;
            document.getElementById('selectedFieldsContainer').insertBefore(dragItem, next ? target.nextSibling : target);
        }
    });

    $(document).on('change', '.available-field-checkbox', function () {
        let key = $(this).val();
        if ($(this).is(':checked')) {
            if ($('#selectedFieldsContainer').find(`[data-key="${key}"]`).length === 0) {
                let label = $(this).siblings('label').text().trim();
                $('#selectedFieldsContainer').append(`
                    <div class="selected-field-chip d-inline-flex align-items-center rounded-pill px-3 py-2 border bg-green-pill cursor-move shadow-sm" draggable="true" data-key="${key}">
                        <span class="fw-medium text-dark small me-2">${label}</span>
                        <span class="remove-chip-icon text-muted cursor-pointer remove-field-chip-btn" data-key="${key}" title="Remove">&times;</span>
                    </div>
                `);
                $('.no-fields-msg').remove();
            }
        } else {
            $('#selectedFieldsContainer').find(`[data-key="${key}"]`).remove();
        }
    });

    $(document).on('click', '.remove-field-chip-btn', function () {
        let key = $(this).data('key');
        $(`#chk_col_${key}`).prop('checked', false).trigger('change');
    });

    $('#saveProposalColumnsBtn').on('click', function () {
        let columns = [];
        $('#selectedFieldsContainer .selected-field-chip').each(function () {
            columns.push($(this).data('key'));
        });
        let btn = $(this);
        let spinner = btn.find('.spinner-border');
        btn.prop('disabled', true);
        spinner.removeClass('d-none');
        $.ajax({
            url: "{{ parse_url(route('admin.settings.proposal.save_columns'), PHP_URL_PATH) }}",
            type: "POST",
            data: { _token: "{{ csrf_token() }}", columns: columns },
            success: function (res) {
                showAlert(res && res.status ? 'success' : 'danger', res?.message || 'Saved.');
            },
            error: function (xhr) {
                showAlert('danger', xhr.responseJSON?.message || 'Failed to save Proposal List customization.');
            },
            complete: function () {
                btn.prop('disabled', false);
                spinner.addClass('d-none');
            }
        });
    });
});
</script>
@endpush
