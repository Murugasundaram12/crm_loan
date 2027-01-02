$(document).ready(function () {
    if (!$('#loan-reports-table').length) {
        return;
    }

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    if ($.fn.select2) {
        $('#report_filter_branch').select2({ placeholder: '-- All Branches --', allowClear: true, width: '100%' });
        $('#report_filter_team').select2({ placeholder: '-- All Teams --', allowClear: true, width: '100%' });
        $('#report_filter_employee').select2({ placeholder: '-- All Employees --', allowClear: true, width: '100%' });
        $('#report_filter_loan_type').select2({ placeholder: '-- All Loan Types --', allowClear: true, width: '100%' });
        $('#report_filter_loan_status').select2({ placeholder: '-- All Statuses --', allowClear: true, width: '100%' });
    }

    let activeReport = $('#report_active_type').val() || 'category';

    function esc(val) {
        return $('<div>').text(val == null ? '' : String(val)).html();
    }

    function fmtMoney(val) {
        let num = parseFloat(val || 0);
        return '\u20B9' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function renderCustomersCompact(d, t, row, titleKey) {
        if (t !== 'display') return d || '-';
        if (!d) return '<span class="text-muted">-</span>';
        let names = String(d).split(',').map(s => s.trim()).filter(Boolean);
        if (names.length <= 2) {
            return `<small class="text-dark">${esc(names.join(', '))}</small>`;
        }
        let preview = esc(names.slice(0, 2).join(', '));
        let groupTitle = row[titleKey] || 'Customers';
        return `<small class="text-dark">${preview}</small> <button type="button" class="btn btn-xs bg-label-primary border-0 ms-1 px-2 py-0 btn-view-report-customers" data-title="${esc(groupTitle)}" data-customers="${esc(names.join('||'))}">+ more</button>`;
    }

    function getColumnsForReport(type) {
        if (type === 'status') {
            return [
                { data: 'stage_name', render: (d, t) => t !== 'display' ? d : `<strong>${esc(d)}</strong>` },
                { data: 'customers_display', render: (d, t, row) => renderCustomersCompact(d, t, row, 'stage_name') },
                { data: 'total_leads', className: 'text-end' },
                { data: 'requested_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : fmtMoney(d) },
                { data: 'approved_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-success">${fmtMoney(d)}</span>` },
                { data: 'debited_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-primary">${fmtMoney(d)}</span>` },
                { data: 'pending_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-warning fw-semibold">${fmtMoney(d)}</span>` }
            ];
        }
        if (type === 'documents') {
            return [
                { data: 'lead_id', render: (d, t) => t !== 'display' ? d : `<strong>#${esc(d)}</strong>` },
                {
                    data: 'customer_name',
                    render: (d, t, row) => t !== 'display'
                        ? (d || '')
                        : `<div><strong>${esc(d)}</strong><br><small class="text-muted">${esc(row.mobile || '')}</small></div>`
                },
                { data: 'loan_category', render: (d, t) => t !== 'display' ? d : esc(d) },
                { data: 'employee', render: (d, t) => t !== 'display' ? d : esc(d) },
                {
                    data: 'missing_documents',
                    render: (d, t) => {
                        let list = Array.isArray(d) ? d : [];
                        if (t !== 'display') return list.join(', ');
                        return list.map(doc => `<span class="badge bg-label-danger me-1 mb-1">${esc(doc)}</span>`).join('');
                    }
                }
            ];
        }
        if (type === 'approved') {
            return [
                { data: 'lead_id', render: (d, t) => t !== 'display' ? d : `<strong>#${esc(d)}</strong>` },
                {
                    data: 'customer_name',
                    render: (d, t, row) => t !== 'display'
                        ? (d || '')
                        : `<div><strong>${esc(d)}</strong><br><small class="text-muted">${esc(row.loan_category)} &middot; ${esc(row.loan_status)}</small></div>`
                },
                { data: 'branch', render: (d, t) => t !== 'display' ? d : `<span class="badge bg-label-primary">${esc(d)}</span>` },
                { data: 'employee', render: (d, t) => t !== 'display' ? d : esc(d) },
                { data: 'requested_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : fmtMoney(d) },
                { data: 'approved_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-success">${fmtMoney(d)}</span>` },
                { data: 'debited_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-primary">${fmtMoney(d)}</span>` },
                { data: 'pending_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-warning fw-semibold">${fmtMoney(d)}</span>` }
            ];
        }
        if (type === 'targets') {
            return [
                { data: 'name', render: (d, t) => t !== 'display' ? d : `<strong>${esc(d)}</strong>` },
                { data: 'branch', render: (d, t) => t !== 'display' ? d : `<span class="badge bg-label-primary">${esc(d)}</span>` },
                { data: 'team', render: (d, t) => t !== 'display' ? d : `<span class="badge bg-label-info">${esc(d)}</span>` },
                {
                    data: 'daily_target',
                    className: 'text-end',
                    render: (d, t, row) => t !== 'display' ? d : `${esc(d)} <small class="text-muted">(${esc(row.period_target)} period)</small>`
                },
                { data: 'completed_calls', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="fw-bold text-success">${esc(d)}</span>` },
                {
                    data: 'achievement',
                    className: 'text-end',
                    render: (d, t) => {
                        let ach = parseFloat(d || 0);
                        if (t !== 'display') return ach + '%';
                        let badge = ach >= 100 ? 'bg-label-success' : (ach >= 75 ? 'bg-label-primary' : 'bg-label-warning');
                        return `<span class="badge ${badge}">${ach}%</span>`;
                    }
                }
            ];
        }
        if (type === 'dealers') {
            return [
                {
                    data: 'dealer_name',
                    render: (d, t, row) => {
                        if (t !== 'display') return d || '';
                        let badge = row.dealer_type === 'prime_dealer'
                            ? '<span class="badge bg-label-warning ms-1">Prime</span>'
                            : '<span class="badge bg-label-info ms-1">Dealer</span>';
                        return `<div><strong>${esc(d)}</strong>${badge}<br><small class="text-muted">${esc(row.mobile || '-')}</small></div>`;
                    }
                },
                {
                    data: 'city',
                    render: (d, t, row) => t !== 'display' ? `${d} / ${row.branch}` : `<div>${esc(d)}</div><small class="text-muted">${esc(row.branch)}</small>`
                },
                { data: 'leads_count', className: 'text-end fw-bold' },
                { data: 'login_count', className: 'text-end' },
                { data: 'approved_count', className: 'text-end text-success fw-semibold' },
                { data: 'dispatched_count', className: 'text-end text-primary fw-semibold' },
                { data: 'approved_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-success">${fmtMoney(d)}</span>` },
                { data: 'debited_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-primary fw-semibold">${fmtMoney(d)}</span>` }
            ];
        }
        return [
            { data: 'category_name', render: (d, t) => t !== 'display' ? d : `<strong>${esc(d)}</strong>` },
            { data: 'customers_display', render: (d, t, row) => renderCustomersCompact(d, t, row, 'category_name') },
            { data: 'total_leads', className: 'text-end' },
            { data: 'requested_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : fmtMoney(d) },
            { data: 'approved_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-success">${fmtMoney(d)}</span>` },
            { data: 'debited_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-primary">${fmtMoney(d)}</span>` },
            { data: 'pending_amount', className: 'text-end', render: (d, t) => t !== 'display' ? d : `<span class="text-warning fw-semibold">${fmtMoney(d)}</span>` }
        ];
    }

    function updateSummaryCards(type, summary) {
        if (!summary) return;
        if (type === 'category' || type === 'status') {
            $('#kpi_r_1_val').text(summary.total_leads ?? 0);
            $('#kpi_r_2_val').text(fmtMoney(summary.requested_amount ?? 0));
            $('#kpi_r_3_val').text(fmtMoney(summary.approved_amount ?? 0));
            $('#kpi_r_4_val').text(fmtMoney(summary.debited_amount ?? 0));
            $('#kpi_r_4_sub').text('Pending: ' + fmtMoney(summary.pending_amount ?? 0));
        } else if (type === 'documents') {
            $('#kpi_r_1_val').text(summary.total_checked_leads ?? 0);
            $('#kpi_r_2_val').text(summary.pending_leads_count ?? 0);
            $('#kpi_r_3_val').text(summary.complete_leads_count ?? 0);
            $('#kpi_r_4_val').text(summary.total_missing_documents ?? 0);
        } else if (type === 'approved') {
            $('#kpi_r_1_val').text(summary.total_leads ?? 0);
            $('#kpi_r_2_val').text(fmtMoney(summary.total_approved ?? 0));
            $('#kpi_r_3_val').text(fmtMoney(summary.total_debited ?? 0));
            $('#kpi_r_4_val').text(fmtMoney(summary.total_pending ?? 0));
        } else if (type === 'targets') {
            $('#kpi_r_1_val').text(summary.total_target ?? 0);
            $('#kpi_r_2_val').text(summary.total_completed ?? 0);
            $('#kpi_r_3_val').text(summary.total_pending ?? 0);
            $('#kpi_r_4_val').text((summary.overall_achievement ?? 0) + '%');
        } else if (type === 'dealers') {
            $('#kpi_r_1_val').text(summary.total_dealers ?? 0);
            $('#kpi_r_2_val').text(summary.total_leads ?? 0);
            $('#kpi_r_3_val').text(summary.total_approved_count ?? 0);
            $('#kpi_r_3_sub').text(fmtMoney(summary.total_approved_amount ?? 0));
            $('#kpi_r_4_val').text(summary.total_dispatched_count ?? 0);
            $('#kpi_r_4_sub').text(fmtMoney(summary.total_debited_amount ?? 0));
        }
    }

    function updateExportLinks() {
        let params = new URLSearchParams({
            report: activeReport,
            filter_type: $('#report_filter_period').val() || 'all',
            date: $('#report_filter_date').val() || '',
            month: $('#report_filter_month').val() || '',
            from_date: $('#report_filter_from_date').val() || '',
            to_date: $('#report_filter_to_date').val() || '',
            branch_id: $('#report_filter_branch').val() || '',
            team_id: $('#report_filter_team').val() || '',
            employee_id: $('#report_filter_employee').val() || '',
            loan_type_id: $('#report_filter_loan_type').val() || '',
            loan_status_id: $('#report_filter_loan_status').val() || ''
        });
        for (const [k, v] of [...params.entries()]) {
            if (!v) params.delete(k);
        }
        let qs = params.toString();
        $('#btnExportReportCsv').attr('href', APP_URL + '/admin/loan-reports/export-csv?' + qs);
        $('#btnExportReportPdf').attr('href', APP_URL + '/admin/loan-reports/export-pdf?' + qs);
    }

    let loanReportTable = $('#loan-reports-table').DataTable({
        ajax: {
            url: APP_URL + '/admin/loan-reports/data',
            data: function (d) {
                d.report = activeReport;
                d.filter_type = $('#report_filter_period').val();
                d.date = $('#report_filter_date').val();
                d.month = $('#report_filter_month').val();
                d.from_date = $('#report_filter_from_date').val();
                d.to_date = $('#report_filter_to_date').val();
                d.branch_id = $('#report_filter_branch').val();
                d.team_id = $('#report_filter_team').val();
                d.employee_id = $('#report_filter_employee').val();
                d.loan_type_id = $('#report_filter_loan_type').val();
                d.loan_status_id = $('#report_filter_loan_status').val();
            },
            dataSrc: function (json) {
                updateSummaryCards(activeReport, json.summary);
                updateExportLinks();
                let rows = json.data || [];
                $('#kpi_report_count_badge').text(rows.length + (rows.length === 1 ? ' record' : ' records'));
                return rows;
            }
        },
        columns: getColumnsForReport(activeReport),
        layout: {
            topStart: [
                'pageLength',
                {
                    buttons: [
                        { extend: 'colvis', text: '<i class="bx bx-columns me-1"></i> Column Visibility', className: 'btn btn-secondary btn-sm me-1' },
                        { extend: 'copy', className: 'btn btn-secondary btn-sm me-1' },
                        { extend: 'csv', className: 'btn btn-secondary btn-sm me-1' },
                        { extend: 'excel', className: 'btn btn-secondary btn-sm me-1' },
                        { extend: 'pdf', className: 'btn btn-secondary btn-sm me-1' },
                        { extend: 'print', className: 'btn btn-secondary btn-sm' }
                    ]
                }
            ],
            topEnd: 'search',
            bottomStart: 'info',
            bottomEnd: 'paging'
        },
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        pageLength: 10,
        responsive: true,
        ordering: false,
        language: {
            emptyTable: 'No records found for the selected filters.'
        }
    });

    function toggleDateGroups(period) {
        $('.report-filter-date-group').addClass('d-none');
        if (period === 'daily') {
            $('#report_group_daily').removeClass('d-none');
        } else if (period === 'monthly') {
            $('#report_group_monthly').removeClass('d-none');
        } else if (period === 'custom') {
            $('#report_group_custom_start, #report_group_custom_end').removeClass('d-none');
        }
    }

    $('.btn-report-period').on('click', function () {
        $('.btn-report-period').removeClass('active');
        $(this).addClass('active');
        let period = $(this).data('period');
        $('#report_filter_period').val(period);
        toggleDateGroups(period);
        if (period === 'all' || period === 'weekly') {
            loanReportTable.ajax.reload();
        }
    });

    $('#loanReportFilterForm').on('submit', function (e) {
        e.preventDefault();
        loanReportTable.ajax.reload();
    });

    $('#resetReportFilterBtn').on('click', function () {
        $('#loanReportFilterForm')[0].reset();
        $('.btn-report-period').removeClass('active');
        $('.btn-report-period[data-period="all"]').addClass('active');
        $('#report_filter_period').val('all');
        toggleDateGroups('all');
        if ($.fn.select2) {
            $('#report_filter_branch, #report_filter_team, #report_filter_employee, #report_filter_loan_type, #report_filter_loan_status').val(null).trigger('change');
        }
        loanReportTable.ajax.reload();
    });

    $(document).on('click', '.btn-view-report-customers', function () {
        let title = $(this).attr('data-title') || 'Customers';
        let raw = $(this).attr('data-customers') || '';
        let list = raw ? raw.split('||').filter(Boolean) : [];
        $('#reportCustomersModalTitle').text(`${title} — Customers (${list.length})`);
        let itemsHtml = list.map((name, idx) => `<li class="list-group-item py-2 d-flex align-items-center gap-2"><span class="badge bg-label-secondary">${idx + 1}</span><span>${esc(name)}</span></li>`).join('');
        $('#reportCustomersModalBody').html(`<ul class="list-group list-group-flush">${itemsHtml}</ul>`);
        new bootstrap.Modal(document.getElementById('reportCustomersModal')).show();
    });
});
