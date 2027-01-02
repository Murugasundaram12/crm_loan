@extends('layouts.master')

@section('title', 'General Settings - Settings')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Settings Navigation Tabs -->
        <div class="row mb-4">
            <div class="col-md-12">
                <ul class="nav nav-pills flex-column flex-md-row gap-2">
                    @can('general-settings.view')
                        <li class="nav-item">
                            <a class="nav-link active" href="{{ route('admin.settings.general') }}">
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
                    @if(!config('app.bank_loan_crm', true))
                    @can('customer-settings.view')
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('admin.settings.customer') }}">
                                <i class="bx bx-user me-1"></i> Customer Setting
                            </a>
                        </li>
                    @endcan
                    @endif
                    @can('followup-settings.view')
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('admin.settings.followup') }}">
                                <i class="bx bx-calendar-event me-1"></i> Followup Setting
                            </a>
                        </li>
                    @endcan
                    @if(!config('app.bank_loan_crm', true))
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
                        <a class="nav-link" href="{{ route('admin.settings.proposal') }}">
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
                    @endif
                </ul>
            </div>
        </div>

        <!-- General Settings Form Card -->
        <div class="card mb-4">
            {{-- <h5 class="card-header border-bottom"> Settings</h5> --}}
            <div class="card-body pt-4">
                <form action="{{ route('admin.settings.general.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!--  Logo & Favicon Previews -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <div class="d-flex align-items-start align-items-sm-center gap-4">
                                    <div class="position-relative">
                                        @php
                                            $logoPath = !empty($setting->logo)
                                                ? 'public/' . ltrim(str_replace('public/', '', $setting->logo), '/')
                                                : null;
                                        @endphp
                            
                                        @if(!empty($logoPath) && file_exists(public_path(str_replace('public/', '', $logoPath))))
                                            <img src="{{ asset($logoPath) }}" alt="company-logo"
                                                class="d-block rounded p-2 border" height="90" width="90"
                                                id="uploadedLogo" style="object-fit: contain;" />
                                        @else
                                            <div class="d-flex align-items-center justify-content-center bg-label-primary rounded border"
                                                style="width: 90px; height: 90px;">
                                                <i class="bx bx-dumbbell display-6"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="button-wrapper">
                                            <h6 class="mb-1 fw-bold">Logo</h6>
                                            <p class="text-muted mb-0 small">
                                                Allowed JPG, PNG, WEBP or SVG. Max size 2MB.
                                            </p>
                                    </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex align-items-start align-items-sm-center gap-4">
                                <div class="position-relative">
                                    @php
                                            $faviconPath = !empty($setting->favicon)
                                                ? 'public/' . ltrim(str_replace('public/', '', $setting->favicon), '/')
                                                : null;
                                    @endphp
                                        
                                        @if(!empty($faviconPath) && file_exists(public_path(str_replace('public/', '', $faviconPath))))
                                            <img src="{{ asset($faviconPath) }}" alt="company-favicon"
                                                class="d-block rounded p-2 border" height="90" width="90"
                                                id="uploadedFavicon" style="object-fit: contain;" />
                                        @else
                                            <div class="d-flex align-items-center justify-content-center bg-label-secondary rounded border"
                                                style="width: 90px; height: 90px;">
                                                <img src="{{ asset('public/assets/img/fav_icon.png') }}" alt="default-favicon"
                                                    style="width: 48px; height: 48px; object-fit: contain;" />
                                            </div>
                                        @endif
                                </div>
                                <div class="button-wrapper">
                                    <h6 class="mb-1 fw-bold">Favicon</h6>
                                    <p class="text-muted mb-0 small">Allowed ICO, PNG, JPG, WEBP, SVG. Max size 2MB.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Company Name -->
                        <div class="col-md-12 mb-3">
                            <label for="company_name" class="form-label fw-semibold">Company Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('company_name') is-invalid @enderror"
                                id="company_name" name="company_name"
                                value="{{ old('company_name', $setting->company_name) }}" placeholder="e.g." required />
                            @error('company_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <!-- Upload New Logo -->
                        <div class="col-md-6 mb-3">
                            <label for="logo" class="form-label fw-semibold">Upload New Logo</label>
                            <input type="file" class="form-control @error('logo') is-invalid @enderror" id="logo"
                                name="logo" accept="image/png, image/jpeg, image/webp, image/svg+xml" />
                            @error('logo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Upload New Favicon -->
                        <div class="col-md-6 mb-3">
                            <label for="favicon" class="form-label fw-semibold">Upload New Favicon</label>
                            <input type="file" class="form-control @error('favicon') is-invalid @enderror" id="favicon"
                                name="favicon"
                                accept="image/png, image/jpeg, image/webp, image/svg+xml, image/x-icon, image/vnd.microsoft.icon, .ico" />
                            @error('favicon')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- WhatsApp No -->
                        <div class="col-md-12 mb-3">
                            <label for="whatsapp_no" class="form-label fw-semibold">WhatsApp No</label>
                            <div class="input-group input-group-merge">
                                <span class="input-group-text"><i class="bx bxl-whatsapp text-success"></i></span>
                                <input type="text" class="form-control @error('whatsapp_no') is-invalid @enderror"
                                    id="whatsapp_no" name="whatsapp_no"
                                    value="{{ old('whatsapp_no', $setting->whatsapp_no) }}" placeholder="e.g. 8610747034" />
                            </div>
                            @error('whatsapp_no')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        

                        <!-- InstantAlerts SMS Gateway Config -->
                        <div class="col-12 mt-2 mb-2">
                            <h6 class="fw-bold text-primary border-bottom pb-2"><i class="bx bx-message-square-dots me-1"></i> InstantAlerts SMS Gateway (DLT)</h6>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="instantalerts_api_key" class="form-label fw-semibold">InstantAlerts API Key</label>
                            <input type="text" class="form-control" id="instantalerts_api_key" name="instantalerts_api_key"
                                value="{{ old('instantalerts_api_key', $setting->instantalerts_api_key) }}" placeholder="API Key" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="instantalerts_sender_id" class="form-label fw-semibold">Sender ID</label>
                            <input type="text" class="form-control" id="instantalerts_sender_id" name="instantalerts_sender_id"
                                value="{{ old('instantalerts_sender_id', $setting->instantalerts_sender_id ?? 'ERIXON') }}" placeholder="e.g. ERIXON" />
                        </div>
                        <div class="col-md-12 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="sms_auto_missed_call" name="sms_auto_missed_call" value="1"
                                    {{ old('sms_auto_missed_call', $setting->sms_auto_missed_call ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="sms_auto_missed_call">
                                    Auto-send Missed Call / Unable to Connect SMS (<code>Erixoncrm2</code>) on unanswered calls
                                </label>
                            </div>
                        </div>

                        <!-- Theme Color -->
                        <div class="col-md-12 mb-4">
                            <label for="theme_color" class="form-label fw-semibold">Theme Color</label>
                            <div class="d-flex align-items-center gap-3">
                                <input type="color" class="form-control form-control-color" id="theme_color_picker"
                                    value="{{ old('theme_color', $setting->theme_color ?? '#00b2a9') }}"
                                    title="Choose your color" style="width: 50px; height: 38px; cursor: pointer;" />
                                <input type="text" class="form-control @error('theme_color') is-invalid @enderror"
                                    id="theme_color" name="theme_color"
                                    value="{{ old('theme_color', $setting->theme_color ?? '#00b2a9') }}"
                                    placeholder="#00b2a9" style="max-width: 150px;" required />
                            </div>
                            <div class="form-text mt-2 text-muted">
                                <span class="fw-semibold">Primary admin color:</span> This color is used for the sidebar,
                                buttons, active menu states, and other admin highlights.
                            </div>
                            @error('theme_color')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Salary -->
                        <div class="col-md-12 mb-4">
                            <label class="form-label fw-semibold d-block mb-2">Salary</label>
                            <div class="form-check form-switch d-flex align-items-center gap-2">
                                <input type="hidden" name="salary" value="0">
                                <input class="form-check-input" type="checkbox" id="salary" name="salary" value="1" {{ old('salary', $setting->salary ?? 0) == 1 ? 'checked' : '' }}
                                    style="cursor: pointer; width: 2.5em; height: 1.3em;">
                                <label class="form-check-label fw-semibold ms-1" for="salary" id="salary_status_text">
                                    {{ old('salary', $setting->salary ?? 0) == 1 ? 'On' : 'Off' }}
                                </label>
                            </div>
                            <div class="form-text mt-2 text-muted">
                                Toggle salary feature: On (1) or Off (0).
                            </div>
                            @error('salary')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- AI Call Quality Filtration (OpenAI) -->
                        <div class="col-12 mt-2">
                            <hr class="my-2">
                            <h6 class="fw-bold mb-1"><i class="bx bx-bot me-1 text-primary"></i> AI Call Quality Filtration (OpenAI)</h6>
                            <p class="text-muted small mb-3">Configure OpenAI API key and criteria to automatically filter quality loan calls and generate the daily follow-up PDF report.</p>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold d-block mb-2">Enable AI Call Analysis</label>
                            <div class="form-check form-switch">
                                <input type="hidden" name="ai_quality_enabled" value="0">
                                <input class="form-check-input" type="checkbox" id="ai_quality_enabled" name="ai_quality_enabled" value="1"
                                    {{ old('ai_quality_enabled', $setting->ai_quality_enabled ?? false) ? 'checked' : '' }}
                                    style="cursor: pointer; width: 2.5em; height: 1.3em;">
                                <label class="form-check-label ms-2" for="ai_quality_enabled">Active</label>
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="openai_model" class="form-label fw-semibold">OpenAI Model</label>
                            <select name="openai_model" id="openai_model" class="form-select">
                                <option value="gpt-4o-mini" {{ old('openai_model', $setting->openai_model ?? 'gpt-4o-mini') === 'gpt-4o-mini' ? 'selected' : '' }}>gpt-4o-mini (Fast &amp; Low Cost)</option>
                                <option value="gpt-4o" {{ old('openai_model', $setting->openai_model ?? '') === 'gpt-4o' ? 'selected' : '' }}>gpt-4o</option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-3">
                            <label for="ai_min_call_duration" class="form-label fw-semibold">Min Duration (sec)</label>
                            <input type="number" min="0" max="3600" class="form-control" id="ai_min_call_duration" name="ai_min_call_duration"
                                value="{{ old('ai_min_call_duration', $setting->ai_min_call_duration ?? 15) }}">
                        </div>

                        <div class="col-md-2 mb-3">
                            <label for="ai_daily_report_time" class="form-label fw-semibold">Report Time</label>
                            <input type="time" class="form-control" id="ai_daily_report_time" name="ai_daily_report_time"
                                value="{{ old('ai_daily_report_time', $setting->ai_daily_report_time ?? '18:30') }}">
                        </div>

                        <div class="col-md-12 mb-3">
                            <label for="openai_api_key" class="form-label fw-semibold">
                                OpenAI API Key
                                @if(!empty($setting->openai_api_key))
                                    <span class="badge bg-label-success ms-1">Configured</span>
                                @else
                                    <span class="badge bg-label-warning ms-1">Not Set</span>
                                @endif
                            </label>
                            <input type="password" class="form-control" id="openai_api_key" name="openai_api_key"
                                placeholder="{{ !empty($setting->openai_api_key) ? 'Leave blank to keep existing key' : 'sk-proj-...' }}" autocomplete="off">
                        </div>

                        <div class="col-md-12 mb-3">
                            <label for="ai_quality_prompt" class="form-label fw-semibold">Customer Quality Call Criteria Prompt</label>
                            <textarea class="form-control" id="ai_quality_prompt" name="ai_quality_prompt" rows="4"
                                placeholder="Leave blank to use default Customer Vehicle Loan quality criteria...">{{ old('ai_quality_prompt', $setting->ai_quality_prompt ?? '') }}</textarea>
                        </div>

                        <div class="col-md-12 mb-3">
                            <label for="ai_dealer_quality_prompt" class="form-label fw-semibold">Dealer Quality Call Criteria Prompt</label>
                            <textarea class="form-control" id="ai_dealer_quality_prompt" name="ai_dealer_quality_prompt" rows="4"
                                placeholder="Leave blank to use default Used Car Dealer B2B quality criteria (payout, split settlement, showroom cases, RC/KYC)...">{{ old('ai_dealer_quality_prompt', $setting->ai_dealer_quality_prompt ?? '') }}</textarea>
                            <small class="text-muted">Used automatically when analyzing calls linked to a Car Showroom / Dealer.</small>
                        </div>
                    </div>

                    @can('general-settings.edit')
                        <div class="mt-2">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bx bx-save me-1"></i> Save Settings
                            </button>
                        </div>
                    @endcan
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const picker = document.getElementById('theme_color_picker');
            const textInput = document.getElementById('theme_color');

            if (picker && textInput) {
                picker.addEventListener('input', function () {
                    textInput.value = picker.value;
                });
                textInput.addEventListener('input', function () {
                    if (/^#[0-9A-F]{6}$/i.test(textInput.value)) {
                        picker.value = textInput.value;
                    }
                });
            }

            const salaryCheckbox = document.getElementById('salary');
            const salaryStatusText = document.getElementById('salary_status_text');
            if (salaryCheckbox && salaryStatusText) {
                salaryCheckbox.addEventListener('change', function () {
                    salaryStatusText.textContent = this.checked ? 'On (1)' : 'Off (0)';
                });
            }
        });
    </script>
@endsection