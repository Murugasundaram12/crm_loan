<!doctype html>

<html lang="en" class="light-style layout-menu-fixed layout-compact" dir="ltr" data-theme="theme-default"
    data-assets-path="../assets/" data-template="vertical-menu-template-free" data-style="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

    <title>@yield('title', 'Super Admin')</title>

    <meta name="description" content="" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ company_favicon() }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
        rel="stylesheet" />

    <link rel="stylesheet" href="{{ asset('public/assets/vendor/fonts/boxicons.css') }}" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="{{ asset('public/assets/vendor/css/core.css') }}" class="template-customizer-core-css" />
    <link rel="stylesheet" href="{{ asset('public/assets/vendor/css/theme-default.css') }}"
        class="template-customizer-theme-css" />
    <link rel="stylesheet" href="{{ asset('public/assets/css/demo.css') }}" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <!-- Vendors CSS -->
    <link rel="stylesheet" href="{{ asset('public/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/assets/vendor/libs/apex-charts/apex-charts.css') }}" />

    <!-- Helpers -->
    <script src="{{ asset('public/assets/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('public/assets/js/config.js') }}"></script>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>

    <!-- DataTables CSS & JS -->
    <script defer src="https://cdn.datatables.net/2.1.8/js/dataTables.js"></script>
    <script defer src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.js"></script>
    <script defer src="https://cdn.datatables.net/buttons/3.2.0/js/dataTables.buttons.js"></script>
    <script defer src="https://cdn.datatables.net/buttons/3.2.0/js/buttons.bootstrap5.js"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script defer src="https://cdn.datatables.net/buttons/3.2.0/js/buttons.html5.min.js"></script>
    <script defer src="https://cdn.datatables.net/buttons/3.2.0/js/buttons.print.min.js"></script>
    <script defer src="https://cdn.datatables.net/buttons/3.2.0/js/buttons.colVis.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.2.0/css/buttons.bootstrap5.css">

    <script>
        var APP_URL = {!! json_encode(url('/')) !!}
        function formatDate(dateStr) {
            if (!dateStr || dateStr === 'N/A' || dateStr === '-') return '-';
            if (typeof dateStr === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(dateStr.trim())) {
                let parts = dateStr.trim().split('-');
                return parts[2] + '-' + parts[1] + '-' + parts[0];
            }
            let d = new Date(dateStr);
            if (isNaN(d.getTime())) return dateStr;
            let day = String(d.getDate()).padStart(2, '0');
            let month = String(d.getMonth() + 1).padStart(2, '0');
            let year = d.getFullYear();
            return day + '-' + month + '-' + year;
        }

        function formatDateTime(dateStr) {
            if (!dateStr || dateStr === 'N/A' || dateStr === '-') return '-';
            let d = new Date(dateStr);
            if (isNaN(d.getTime())) return dateStr;
            let day = String(d.getDate()).padStart(2, '0');
            let month = String(d.getMonth() + 1).padStart(2, '0');
            let year = d.getFullYear();
            let hours = d.getHours();
            let minutes = String(d.getMinutes()).padStart(2, '0');
            let ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12;
            let hoursStr = String(hours).padStart(2, '0');
            return day + '-' + month + '-' + year + ', ' + hoursStr + ':' + minutes + ' ' + ampm;
        }
    </script>

    @php
        $themeColor = theme_color();
    @endphp
   <style>
        /* Global Dynamic Theme Color Styles */
        :root {
            --bs-primary:
                {{ $themeColor }}
            ;
            --theme-color:
                {{ $themeColor }}
            ;
        }

        /* Sidebar Background & Text */
        .bg-menu-theme {
            background-color:
                {{ $themeColor }}
                !important;
            color: #ffffff !important;
        }
        
        /* Sidebar Scroll White Blur / Inner Shadow Fix */
        .menu-inner-shadow,
        .bg-menu-theme .menu-inner-shadow {
            display: none !important;
        }
        
        .bg-menu-theme .menu-link,
        .bg-menu-theme .menu-header,
        .bg-menu-theme .menu-icon,
        .bg-menu-theme .app-brand-text {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .bg-menu-theme .menu-item.active>.menu-link,
        .bg-menu-theme .menu-sub .menu-item.active>.menu-link {
            background-color: rgba(255, 255, 255, 0.22) !important;
            color: #ffffff !important;
            font-weight: 600 !important;
        }

        .bg-menu-theme .menu-item:not(.active) .menu-link:hover {
            background-color: rgba(255, 255, 255, 0.12) !important;
            color: #ffffff !important;
        }

        .bg-menu-theme .menu-sub .menu-link:before {
            background-color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Primary Buttons & Elements */
        .btn-primary {
            background-color:
                {{ $themeColor }}
                !important;
            border-color:
                {{ $themeColor }}
                !important;
            color: #ffffff !important;
            box-shadow: 0 0.125rem 0.25rem 0
                {{ $themeColor }}
                55 !important;
        }

        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background-color:
                {{ $themeColor }}
                !important;
            border-color:
                {{ $themeColor }}
                !important;
            color: #ffffff !important;
            opacity: 0.9;
        }

        .btn-outline-primary {
            color:
                {{ $themeColor }}
                !important;
            border-color:
                {{ $themeColor }}
                !important;
        }

        .btn-outline-primary:hover {
            background-color:
                {{ $themeColor }}
                !important;
            color: #ffffff !important;
        }
        /* Global Select2 Styling to match Sneat & Theme Color */
        .select2-container--default .select2-selection--single {
            height: calc(1.375em + 0.633rem + 2px) !important;
            padding: 0.25rem 0.6rem !important;
            font-size: 0.8125rem !important;
            border: 1px solid #d9dee3 !important;
            border-radius: 0.375rem !important;
            display: flex !important;
            align-items: center !important;
            background-color: #fff !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: normal !important;
            padding-left: 0 !important;
            padding-right: 1.5rem !important;
            color: #566a7f !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 100% !important;
            top: 0 !important;
            right: 6px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__clear {
            margin-right: 18px !important;
            font-weight: bold !important;
            color: #8592a3 !important;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: {{ $themeColor }} !important;
            box-shadow: 0 0 0 0.25rem {{ $themeColor }}25 !important;
        }
        .select2-dropdown {
            border-color: #d9dee3 !important;
            box-shadow: 0 0.25rem 1rem rgba(161, 172, 184, 0.45) !important;
            border-radius: 0.375rem !important;
            font-size: 0.8125rem !important;
            z-index: 1095 !important;
        }
        .select2-results__option--highlighted[aria-selected] {
            background-color: {{ $themeColor }} !important;
            color: #fff !important;
        }
        /* Nav Pills Active State */
        .nav-pills .nav-link.active,
        .nav-pills .show>.nav-link {
            background-color:
                {{ $themeColor }}
                !important;
            color: #ffffff !important;
            box-shadow: 0 2px 4px 0
                {{ $themeColor }}
                40 !important;
        }

        /* Form Controls Active & Highlights */
        .form-check-input:checked {
            background-color:
                {{ $themeColor }}
                !important;
            border-color:
                {{ $themeColor }}
                !important;
        }

        .form-control:focus,
        .form-select:focus {
            border-color:
                {{ $themeColor }}
                !important;
            box-shadow: 0 0 0 0.25rem
                {{ $themeColor }}
                25 !important;
        }

        /* Text & Badges */
        .text-primary {
            color:
                {{ $themeColor }}
                !important;
        }

        .bg-primary {
            background-color:
                {{ $themeColor }}
                !important;
        }

        .bg-label-primary {
            background-color:
                {{ $themeColor }}
                18 !important;
            color:
                {{ $themeColor }}
                !important;
        }

        .page-item.active .page-link {
            background-color:
                {{ $themeColor }}
                !important;
            border-color:
                {{ $themeColor }}
                !important;
        }

        /* Form Validation Error Styling */
        .invalid-feedback {
            display: none;
            width: 100%;
            margin-top: 0.25rem;
            font-size: 0.85em;
            color: #ff3e1d;
            font-weight: 500;
        }

        .is-invalid~.invalid-feedback {
            display: block !important;
        }

        /* Ensure table-responsive allows clean horizontal scroll without overflowing card container */
        .table-responsive {
            overflow-x: auto !important;
            min-height: 200px;
        }

        .table-responsive .dropdown-menu {
            z-index: 1050 !important;
        }
    </style>
     @stack('css')
</head>

<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->
            @include('layouts.sidebar')
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->
                @include('layouts.header')
                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    @if (session('error') || session('danger'))
                        <div class="container-xxl container-p-y pb-0 pt-3">
                            <div class="alert alert-danger alert-dismissible fade show mb-3 shadow-sm" role="alert">
                                <i class="bx bx-error-circle me-2 fs-5 align-middle"></i>
                                <span class="align-middle"><strong>{{ session('error') ?: session('danger') }}</strong></span>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        </div>
                    @endif
                    <!-- Content -->
                    @yield('content')
                    <!-- / Content -->

                    <!-- Footer -->
                    @include('layouts.footer')
                    <!-- / Footer -->

                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>
    <!-- / Layout wrapper -->

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel1">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete ?</p>
                </div>
                <div class="modal-footer gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        Close
                    </button>
                    <form id="deleteForm" method="POST" action="">
                        @csrf
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Follow-up Reminder Popup Modal for Staff -->
    <div class="modal fade" id="todayFollowupReminderModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white d-flex align-items-center">
                        <i class="bx bx-bell bx-tada me-2 fs-4"></i> Today's Follow-up Reminders
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info d-flex align-items-center mb-3">
                        <i class="bx bx-info-circle me-2 fs-4"></i>
                        <div>You have scheduled client follow-ups for today. Please review and process them.</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border">
                            <thead class="table-light">
                                <tr>
                                    <th>Client Name</th>
                                    <th>Contact No</th>
                                    <th>Date & Time</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="todayFollowupReminderTbody">
                                <!-- Loaded dynamically via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <a href="{{ url('admin/followups') }}" class="btn btn-primary me-2">
                        <i class="bx bx-list-ul me-1"></i> Go to All Follow-ups
                    </a>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS -->
    <script src="{{ asset('public/assets/vendor/libs/popper/popper.js') }}"></script>
    <script src="{{ asset('public/assets/vendor/js/bootstrap.js') }}"></script>
    <script src="{{ asset('public/assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
    <script src="{{ asset('public/assets/vendor/js/menu.js') }}"></script>
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Custom JS -->
    <script src="{{ asset('public/assets/js/custom-js/customer.js') }}?v={{ filemtime(public_path('assets/js/custom-js/customer.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/dealer.js') }}?v={{ filemtime(public_path('assets/js/custom-js/dealer.js')) }}"></script>
    
    <script src="{{ asset('public/assets/js/custom-js/lead_source.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/finance_bank.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/lead_stage.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/lead_requirement.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/lost_reason.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/followup.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/lead.js') }}?v={{ filemtime(public_path('assets/js/custom-js/lead.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/role.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/staff.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/coordination.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/lead_document.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/template.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/call_recording.js') }}?v={{ filemtime(public_path('assets/js/custom-js/call_recording.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/call_log.js') }}?v={{ filemtime(public_path('assets/js/custom-js/call_log.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/daily_target.js') }}?v={{ filemtime(public_path('assets/js/custom-js/daily_target.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/loan_report.js') }}?v={{ filemtime(public_path('assets/js/custom-js/loan_report.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/attendance.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/attendance_report.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/leaves.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/credit_request.js') }}?v={{ filemtime(public_path('assets/js/custom-js/credit_request.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/payment.js') }}?v={{ filemtime(public_path('assets/js/custom-js/payment.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/incentive.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/notification.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/proposal.js') }}?v={{ filemtime(public_path('assets/js/custom-js/proposal.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/demo_process.js') }}?v={{ filemtime(public_path('assets/js/custom-js/demo_process.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/audit_log.js') }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/pending-work.js') }}?v={{ filemtime(public_path('assets/js/custom-js/pending-work.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/daily-learning.js') }}?v={{ filemtime(public_path('assets/js/custom-js/daily-learning.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/extra-work.js') }}?v={{ filemtime(public_path('assets/js/custom-js/extra-work.js')) }}"></script>
    <script src="{{ asset('public/assets/js/custom-js/commitment.js') }}?v={{ filemtime(public_path('assets/js/custom-js/commitment.js')) }}"></script>
    <!-- Vendors JS -->
    <script src="{{ asset('public/assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>

    <!-- Main JS -->
    <script src="{{ asset('public/assets/js/main.js') }}"></script>

    <!-- Page JS -->
    <script src="{{ asset('public/assets/js/dashboards-analytics.js') }}"></script>

    <script async defer src="https://buttons.github.io/buttons.js"></script>
    
    <script>
        $(document).ajaxError(function (event, xhr) {
            if (xhr && xhr.status === 403) {
                $('.modal.show').each(function () {
                    $(this).modal('hide');
                });
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Permission denied: you do not have permission to perform this action.';
                setTimeout(function () {
                    const $container = $('#alert-container, #alertContainer, #settingsAlertContainer, .container-xxl').first();
                    if ($container.length && $('.container-xxl .alert-danger:visible').length === 0) {
                        const alertHtml = `
                            <div class="alert alert-danger alert-dismissible fade show global-403-alert mb-3" role="alert">
                                <i class="bx bx-lock-alt me-1"></i> ${msg}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        `;
                        if ($container.is('#alert-container, #alertContainer, #settingsAlertContainer')) {
                            $container.html(alertHtml);
                        } else {
                            $container.find('.global-403-alert').remove();
                            $container.prepend(alertHtml);
                        }
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                }, 50);
            }
        });
    </script>
    @stack('scripts')
</body>

</html>
