@php
    $isBankLoanCrm = (bool) config('app.bank_loan_crm', true);
@endphp
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
    <div class="app-brand demo">
        <a href="{{ route('admin.dashboard') }}" class="app-brand-link">
            @if(company_logo())
                <img src="{{ company_logo() }}" alt="logo" height="32" style="object-fit: contain;">
            @else
                <i class="bx bx-dumbbell fs-3 me-1"></i>
            @endif
            <span class="app-brand-text demo menu-text fw-bold ms-2">{{ company_name() }}</span>
        </a>

        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
            <i class="bx bx-chevron-left bx-sm d-flex align-items-center justify-content-center"></i>
        </a>
    </div>

    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">
        <!-- Dashboard -->
        <li class="menu-item {{ request()->is('admin/dashboard') ? 'active' : '' }}">
            <a href="{{ route('admin.dashboard') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-home-smile"></i>
                <div class="text-truncate" data-i18n="Dashboards">Dashboards</div>
            </a>
        </li>

        @canany(['roles.view', 'branches.view', 'teams.view', 'staff.view', 'attendance.view', 'leaves.view','incentives.view'])
            <li
                class="menu-item {{ request()->is('admin/roles_with_filter') || request()->is('admin/add_role') || request()->is('admin/edit_role/*') || request()->is('admin/branches*') || request()->is('admin/teams*') || request()->is('admin/staff*') || request()->is('admin/add_staff') || request()->is('admin/edit_staff/*') || request()->is('admin/attendance*') || request()->is('admin/leaves*') || request()->is('admin/incentives*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-lock-alt"></i>
                    <div class="text-truncate">Access Control</div>
                </a>

                <ul class="menu-sub">
                    @can('roles.view')
                        <li
                            class="menu-item {{ request()->is('admin/roles_with_filter') || request()->is('admin/add_role') || request()->is('admin/edit_role/*') ? 'active' : '' }}">
                            <a href="{{ route('admin.roles.index') }}" class="menu-link">
                                <div class="text-truncate">Role Master</div>
                            </a>
                        </li>
                    @endcan
                    @can('branches.view')
                        <li class="menu-item {{ request()->is('admin/branches*') ? 'active' : '' }}">
                            <a href="{{ route('admin.branches.index') }}" class="menu-link">
                                <div class="text-truncate">Branches</div>
                            </a>
                        </li>
                    @endcan
                    @can('teams.view')
                        <li class="menu-item {{ request()->is('admin/teams*') ? 'active' : '' }}">
                            <a href="{{ route('admin.teams.index') }}" class="menu-link">
                                <div class="text-truncate">Teams</div>
                            </a>
                        </li>
                    @endcan
                    @can('staff.view')
                        <li
                            class="menu-item {{ request()->is('admin/staff*') || request()->is('admin/add_staff') || request()->is('admin/edit_staff/*') ? 'active' : '' }}">
                            <a href="{{ route('admin.staff.index') }}" class="menu-link">
                                <div class="text-truncate">Staff</div>
                            </a>
                        </li>
                    @endcan
                    @can('attendance.view')
                        <li
                            class="menu-item {{ request()->is('admin/attendance') || request()->is('admin/attendance/*') && !request()->is('admin/attendance/report*') ? 'active' : '' }}">
                            <a href="{{ route('admin.attendance.index') }}" class="menu-link">
                                <div class="text-truncate">Attendance</div>
                            </a>
                        </li>
                    @endcan
                    @can('attendance-reports.view')
                        <li
                            class="menu-item {{ request()->is('admin/attendance/report*') ? 'active' : '' }}">
                            <a href="{{ route('admin.attendance.report') }}" class="menu-link">
                                <div class="text-truncate">Attendance Report</div>
                            </a>
                        </li>
                    @endcan
                    @can('leaves.view')
                        <li
                            class="menu-item {{ request()->is('admin/leaves*') ? 'active' : '' }}">
                            <a href="{{ route('admin.leaves.index') }}" class="menu-link">
                                <div class="text-truncate">Leave & Salary</div>
                            </a>
                        </li>
                    @endcan
                    @can('incentives.view')
                        <li
                            class="menu-item {{ request()->is('admin/incentives*') ? 'active' : '' }}">
                            <a href="{{ route('admin.incentives.index') }}" class="menu-link">
                                <div class="text-truncate">Incentives</div>
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcanany

        @can('customers.view')
            <li class="menu-item {{ request()->is('admin/customers*') ? 'active' : '' }}">
                <a href="{{ route('admin.customers.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-user"></i>
                    <div class="text-truncate">Customers</div>
                </a>
            </li>
            <li class="menu-item {{ request()->is('admin/dealers*') ? 'active' : '' }}">
                <a href="{{ route('admin.dealers.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-store"></i>
                    <div class="text-truncate">Dealers</div>
                </a>
            </li>
        @endcan

        @if(!$isBankLoanCrm)
        @can('coordinations.view')
            <li class="menu-item {{ request()->is('admin/coordinations*') ? 'active' : '' }}">
                <a href="{{ route('admin.coordinations.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-git-repo-forked"></i>
                    <div class="text-truncate">Coordination</div>
                </a>
            </li>
        @endcan

        @can('demo-processes.view')
            <li class="menu-item {{ request()->is('admin/demo-processes*') ? 'active' : '' }}">
                <a href="{{ route('admin.demo-processes.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-slideshow"></i>
                    <div class="text-truncate">Demo Process</div>
                </a>
            </li>
        @endcan
        @endif

        @canany(['lead-sources.view', 'lead-stages.view', 'lead-requirements.view', 'lost-reasons.view', 'followups.view', 'leads.view', 'sale-closed.view', 'lead-documents.view', 'call-recordings.view', 'call-logs.view', 'call-log-reports.view', 'loan-reports.view', 'daily-targets.view'])
            <li class="menu-item {{ request()->is('admin/lead-sources*') || request()->is('admin/finance-banks*') || request()->is('admin/lead-stages*') || request()->is('admin/lead-requirements*') || request()->is('admin/lost-reasons*') || request()->is('admin/followups*') || request()->is('admin/leads*') || request()->is('admin/sale-closed*') || request()->is('admin/lead-documents*') || request()->is('admin/call-recordings*') || request()->is('admin/call-logs*') || request()->is('admin/daily-targets*') || request()->is('admin/loan-reports*') || request()->is('admin/ai-quality-reports*') ? 'active open' : '' }}">
                <a href="javascript:void(0);" class="menu-link menu-toggle">
                    <i class="menu-icon tf-icons bx bx-target-lock"></i>
                    <div class="text-truncate">Leads Management</div>
                </a>
                <ul class="menu-sub">
                    @can('leads.view')
                        <li class="menu-item {{ request()->is('admin/leads*') ? 'active' : '' }}">
                            <a href="{{ route('admin.leads.index') }}" class="menu-link">
                                <div class="text-truncate">Leads</div>
                            </a>
                        </li>
                    @endcan
                    @if(!$isBankLoanCrm)
                    @canany(['sale-closed.view', 'leads.view'])
                        <li class="menu-item {{ request()->is('admin/sale-closed*') ? 'active' : '' }}">
                            <a href="{{ route('admin.sale-closed.index') }}" class="menu-link">
                                <div class="text-truncate">Sale Closed</div>
                            </a>
                        </li>
                    @endcanany
                    @endif
                    @can('followups.view')
                        <li class="menu-item {{ request()->is('admin/followups*') ? 'active' : '' }}">
                            <a href="{{ route('admin.followups.index') }}" class="menu-link">
                                <div class="text-truncate">Follow-ups</div>
                            </a>
                        </li>
                    @endcan
                    @can('lead-documents.view')
                        <li class="menu-item {{ request()->is('admin/lead-documents*') ? 'active' : '' }}">
                            <a href="{{ route('admin.lead-documents.index') }}" class="menu-link">
                                <div class="text-truncate">Lead Documents</div>
                            </a>
                        </li>
                    @endcan
                    @can('call-recordings.view')
                        <li class="menu-item {{ request()->is('admin/call-recordings*') ? 'active' : '' }}">
                            <a href="{{ route('admin.call-recordings.index') }}" class="menu-link">
                                <div class="text-truncate">Call Recordings</div>
                            </a>
                        </li>
                    @endcan
                    @can('call-logs.view')
                        <li class="menu-item {{ request()->is('admin/call-logs') ? 'active' : '' }}">
                            <a href="{{ route('admin.call-logs.index') }}" class="menu-link">
                                <div class="text-truncate">Call Logs</div>
                            </a>
                        </li>
                    @endcan
                    @can('call-log-reports.view')
                        <li class="menu-item {{ request()->is('admin/call-logs/report*') ? 'active' : '' }}">
                            <a href="{{ route('admin.call-logs.report') }}" class="menu-link">
                                <div class="text-truncate">Call Log Report</div>
                            </a>
                        </li>
                    @endcan
                    @can('daily-targets.view')
                        <li class="menu-item {{ request()->is('admin/daily-targets*') ? 'active' : '' }}">
                            <a href="{{ route('admin.daily-targets.index') }}" class="menu-link">
                                <div class="text-truncate">Daily Call Targets</div>
                            </a>
                        </li>
                    @endcan
                    @can('loan-reports.view')
                        <li class="menu-item {{ request()->is('admin/loan-reports*') ? 'active' : '' }}">
                            <a href="{{ route('admin.loan-reports.index') }}" class="menu-link">
                                <div class="text-truncate">Loan Reports</div>
                            </a>
                        </li>
                    @endcan
                    @can('call-recordings.view')
                        <li class="menu-item {{ request()->is('admin/ai-quality-reports*') ? 'active' : '' }}">
                            <a href="{{ route('admin.ai-quality-reports.index') }}" class="menu-link">
                                <div class="text-truncate">AI Quality Reports</div>
                            </a>
                        </li>
                    @endcan
                    @can('lead-sources.view')
                        <li class="menu-item {{ request()->is('admin/lead-sources*') ? 'active' : '' }}">
                            <a href="{{ route('admin.lead-sources.index') }}" class="menu-link">
                                <div class="text-truncate">Lead Sources</div>
                            </a>
                        </li>
                        <li class="menu-item {{ request()->is('admin/finance-banks*') ? 'active' : '' }}">
                            <a href="{{ route('admin.finance-banks.index') }}" class="menu-link">
                                <div class="text-truncate">Finance Banks</div>
                            </a>
                        </li>
                    @endcan

                    @can('lead-stages.view')
                        <li class="menu-item {{ request()->is('admin/lead-stages*') ? 'active' : '' }}">
                            <a href="{{ route('admin.lead-stages.index') }}" class="menu-link">
                                <div class="text-truncate">Lead Stages</div>
                            </a>
                        </li>
                    @endcan
                    @can('lead-requirements.view')
                        <li class="menu-item {{ request()->is('admin/lead-requirements*') ? 'active' : '' }}">
                            <a href="{{ route('admin.lead-requirements.index') }}" class="menu-link">
                                <div class="text-truncate">Lead Requirements</div>
                            </a>
                        </li>
                    @endcan
                    @can('lost-reasons.view')
                        <li class="menu-item {{ request()->is('admin/lost-reasons*') ? 'active' : '' }}">
                            <a href="{{ route('admin.lost-reasons.index') }}" class="menu-link">
                                <div class="text-truncate">Lost Reasons</div>
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
        @endcanany

        @if(!$isBankLoanCrm)
        @can('credit-requests.view')
            <li class="menu-item {{ request()->is('admin/credit-requests*') ? 'active' : '' }}">
                <a href="{{ route('admin.credit-requests.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-credit-card"></i>
                    <div class="text-truncate">Credit Requests</div>
                </a>
            </li>
        @endcan

        @can('payments.view')
            <li class="menu-item {{ request()->is('admin/payments*') ? 'active' : '' }}">
                <a href="{{ route('admin.payments.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-receipt"></i>
                    <div class="text-truncate">Payments</div>
                </a>
            </li>
        @endcan

        @can('proposals.view')
            <li class="menu-item {{ request()->is('admin/proposals*') ? 'active' : '' }}">
                <a href="{{ route('admin.proposals.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-file"></i>
                    <div class="text-truncate">Proposals</div>
                </a>
            </li>
        @endcan

        @can('templates.view')
            <li class="menu-item {{ request()->is('admin/templates*') ? 'active' : '' }}">
                <a href="{{ route('admin.templates.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-file-blank"></i>
                    <div class="text-truncate">Templates</div>
                </a>
            </li>
        @endcan

        @can('pending-works.view')
            <li class="menu-item {{ request()->is('admin/pending-works*') ? 'active' : '' }}">
                <a href="{{ route('admin.pending-works.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-task"></i>
                    <div class="text-truncate">Pending Work</div>
                </a>
            </li>
        @endcan
        @endif

        @if(!$isBankLoanCrm)
        @can('daily-learnings.view')
            <li class="menu-item {{ request()->is('admin/daily-learnings*') ? 'active' : '' }}">
                <a href="{{ route('admin.daily-learnings.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-book-open"></i>
                    <div class="text-truncate">Daily Learning</div>
                </a>
            </li>
        @endcan
        @endif

        @if(!$isBankLoanCrm)
        @can('extra-works.view')
            <li class="menu-item {{ request()->is('admin/extra-works*') ? 'active' : '' }}">
                <a href="{{ route('admin.extra-works.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-briefcase"></i>
                    <div class="text-truncate">Extra Work</div>
                </a>
            </li>
        @endcan

        @can('commitments.view')
            <li class="menu-item {{ request()->is('admin/commitments*') ? 'active' : '' }}">
                <a href="{{ route('admin.commitments.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-check-shield"></i>
                    <div class="text-truncate">Commitment</div>
                </a>
            </li>
        @endcan
        @endif

        @canany(['general-settings.view', 'lead-settings.view', 'customer-settings.view', 'followup-settings.view', 'credit-request-settings.view', 'demo-process-settings.view', 'proposal-settings.view', 'payment-settings.view'])
            <li class="menu-item {{ request()->is('admin/settings/*') ? 'active' : '' }}">
                <a href="{{ route('admin.settings.general') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-cog"></i>
                    <div class="text-truncate">Settings</div>
                </a>
            </li>
        @endcanany

        @can('audit-logs.view')
            <li class="menu-item {{ request()->is('admin/audit-logs*') ? 'active' : '' }}">
                <a href="{{ route('admin.audit_logs.index') }}" class="menu-link">
                    <i class="menu-icon tf-icons bx bx-history"></i>
                    <div class="text-truncate">Audit Logs</div>
                </a>
            </li>
        @endcan
    </ul>
</aside>
