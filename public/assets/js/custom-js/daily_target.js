$(document).ready(function () {
    if (!$('#daily-targets-table').length) {
        return;
    }

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    if ($.fn.select2) {
        $('#target_filter_branch').select2({ placeholder: '-- All Branches --', allowClear: true, width: '100%' });
        $('#target_filter_team').select2({ placeholder: '-- All Teams --', allowClear: true, width: '100%' });
        $('#target_filter_employee').select2({ placeholder: '-- All Employees --', allowClear: true, width: '100%' });
    }

    let canEditTarget = Boolean(window.canEditDailyTarget);

    let targetColumns = [
        {
            data: null,
            className: 'text-center',
            render: function (data, type, row, meta) {
                return meta.row + 1;
            }
        },
        {
            data: 'name',
            render: function (data, type) {
                if (type !== 'display') return data || '';
                return `<strong>${$('<div>').text(data || '').html()}</strong>`;
            }
        },
        {
            data: 'branch',
            render: function (data, type) {
                if (!data || data === 'N/A') return type !== 'display' ? '-' : '<span class="text-muted">-</span>';
                if (type !== 'display') return data;
                return `<span class="badge bg-label-primary"><i class="bx bx-buildings me-1"></i>${$('<div>').text(data).html()}</span>`;
            }
        },
        {
            data: 'team',
            render: function (data, type) {
                if (!data || data === 'N/A') return type !== 'display' ? '-' : '<span class="text-muted">-</span>';
                if (type !== 'display') return data;
                return `<span class="badge bg-label-info"><i class="bx bx-group me-1"></i>${$('<div>').text(data).html()}</span>`;
            }
        },
        {
            data: 'daily_target',
            className: 'text-end',
            render: function (data, type) {
                return type !== 'display' ? data : `<span class="fw-semibold">${data}</span>`;
            }
        },
        {
            data: 'period_target',
            className: 'text-end'
        },
        {
            data: 'completed_calls',
            className: 'text-end',
            render: function (data, type) {
                return type !== 'display' ? data : `<span class="fw-bold text-success">${data}</span>`;
            }
        },
        {
            data: 'pending_calls',
            className: 'text-end',
            render: function (data, type) {
                return type !== 'display' ? data : `<span class="fw-semibold text-warning">${data}</span>`;
            }
        },
        {
            data: 'achievement',
            className: 'text-end',
            render: function (data, type) {
                let ach = parseFloat(data || 0);
                if (type !== 'display') return ach;
                let badge = ach >= 100 ? 'bg-label-success' : (ach >= 75 ? 'bg-label-primary' : 'bg-label-warning');
                return `<span class="badge ${badge}">${ach}%</span>`;
            }
        },
        {
            data: null,
            orderable: false,
            className: 'text-center',
            render: function (data, type, row) {
                if (!canEditTarget) {
                    return '<span class="text-muted small">View Only</span>';
                }
                return `
                    <div class="dropdown">
                        <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                            <i class="bx bx-dots-vertical-rounded"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a class="dropdown-item btn-edit-daily-target" href="javascript:void(0);"
                               data-id="${row.user_id}"
                               data-name="${$('<div>').text(row.name || '').html()}"
                               data-target="${row.daily_target}">
                                <i class="bx bx-edit-alt me-1"></i> Edit Target
                            </a>
                        </div>
                    </div>
                `;
            }
        }
    ];

    let dailyTargetTable = $('#daily-targets-table').DataTable({
        ajax: {
            url: APP_URL + '/admin/daily-targets/data',
            data: function (d) {
                d.filter_type = $('#target_filter_period').val();
                d.date = $('#target_filter_date').val();
                d.month = $('#target_filter_month').val();
                d.from_date = $('#target_filter_from_date').val();
                d.to_date = $('#target_filter_to_date').val();
                d.branch_id = $('#target_filter_branch').val();
                d.team_id = $('#target_filter_team').val();
                d.employee_id = $('#target_filter_employee').val();
                d.achievement_status = $('#target_filter_achievement').val();
            },
            dataSrc: function (json) {
                if (json.canEditTarget !== undefined) {
                    canEditTarget = Boolean(json.canEditTarget);
                }
                if (json.summary) {
                    $('#kpi_total_target').text(json.summary.total_target ?? 0);
                    $('#kpi_total_completed').text(json.summary.total_completed ?? 0);
                    $('#kpi_total_pending').text(json.summary.total_pending ?? 0);
                    $('#kpi_overall_achievement').text((json.summary.overall_achievement ?? 0) + '%');
                }
                if (json.filters && json.filters.days_count !== undefined) {
                    $('#kpi_days_label').text('Total Target (' + json.filters.days_count + 'd)');
                }
                let rows = json.data || [];
                $('#kpi_target_count_badge').text(rows.length + (rows.length === 1 ? ' employee' : ' employees'));
                return rows;
            }
        },
        columns: targetColumns,
        layout: {
            topStart: [
                'pageLength',
                {
                    buttons: [
                        {
                            extend: 'colvis',
                            text: '<i class="bx bx-columns me-1"></i> Column Visibility',
                            className: 'btn btn-secondary btn-sm me-1',
                            columns: ':not(:first-child):not(:last-child)'
                        },
                        { extend: 'copy', className: 'btn btn-secondary btn-sm me-1', exportOptions: { columns: ':not(:last-child)' } },
                        { extend: 'csv', className: 'btn btn-secondary btn-sm me-1', exportOptions: { columns: ':not(:last-child)' } },
                        { extend: 'excel', className: 'btn btn-secondary btn-sm me-1', exportOptions: { columns: ':not(:last-child)' } },
                        { extend: 'pdf', className: 'btn btn-secondary btn-sm me-1', exportOptions: { columns: ':not(:last-child)' } },
                        { extend: 'print', className: 'btn btn-secondary btn-sm', exportOptions: { columns: ':not(:last-child)' } }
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
            emptyTable: 'No employees found for the selected filters.'
        }
    });

    window.dailyTargetTable = dailyTargetTable;

    function showAlert(type, message) {
        let alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <span>${message}</span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        $('#target-alert-container').html(alertHtml);
        setTimeout(function () {
            $('#target-alert-container .alert').alert('close');
        }, 4000);
    }

    function toggleDateGroups(period) {
        $('.target-filter-date-group').addClass('d-none');
        if (period === 'daily') {
            $('#target_group_daily').removeClass('d-none');
        } else if (period === 'monthly') {
            $('#target_group_monthly').removeClass('d-none');
        } else if (period === 'custom') {
            $('#target_group_custom_start, #target_group_custom_end').removeClass('d-none');
        }
    }

    $('.btn-target-period').on('click', function () {
        $('.btn-target-period').removeClass('active');
        $(this).addClass('active');
        let period = $(this).data('period');
        $('#target_filter_period').val(period);
        toggleDateGroups(period);
        if (period === 'weekly') {
            dailyTargetTable.ajax.reload();
        }
    });

    $('#targetFilterForm').on('submit', function (e) {
        e.preventDefault();
        dailyTargetTable.ajax.reload();
    });

    $('#resetTargetFilterBtn').on('click', function () {
        $('#targetFilterForm')[0].reset();
        $('.btn-target-period').removeClass('active');
        $('.btn-target-period[data-period="daily"]').addClass('active');
        $('#target_filter_period').val('daily');
        toggleDateGroups('daily');
        if ($.fn.select2) {
            $('#target_filter_branch, #target_filter_team, #target_filter_employee').val(null).trigger('change');
        }
        dailyTargetTable.ajax.reload();
    });

    $('#kpi_card_total_targets').on('click', function () {
        $('#resetTargetFilterBtn').trigger('click');
    });

    $('#kpi_card_achieved_targets').on('click', function () {
        $('#target_filter_achievement').val('achieved');
        dailyTargetTable.ajax.reload();
    });

    $(document).on('click', '.btn-edit-daily-target', function () {
        let userId = $(this).data('id');
        let name = $(this).data('name');
        let target = $(this).data('target');

        $('#edit_target_user_id').val(userId);
        $('#edit_target_employee_name').text(name);
        $('#edit_target_value').val(target).removeClass('is-invalid');
        $('#edit_target_error').text('');
        $('#editTargetModal').modal('show');
    });

    $('#editTargetForm').on('submit', function (e) {
        e.preventDefault();
        let userId = $('#edit_target_user_id').val();
        let btn = $('#saveTargetBtn');
        btn.prop('disabled', true);

        $.ajax({
            url: APP_URL + '/admin/daily-targets/' + userId,
            type: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                btn.prop('disabled', false);
                $('#editTargetModal').modal('hide');
                dailyTargetTable.ajax.reload(null, false);
                showAlert('success', res.message || 'Daily call target updated successfully.');
            },
            error: function (xhr) {
                btn.prop('disabled', false);
                let msg = xhr.responseJSON?.errors?.daily_call_target?.[0]
                    || xhr.responseJSON?.message
                    || 'Failed to update daily call target.';
                $('#edit_target_value').addClass('is-invalid');
                $('#edit_target_error').text(msg);
            }
        });
    });
});
