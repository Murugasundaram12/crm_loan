$(document).ready(function () {
    const $table = $('#extra-works-table');
    if (!$table.length) return;

    const baseUrl = typeof APP_URL !== 'undefined' ? APP_URL.replace(/\/+$/, '') : '';
    const appUrl = path => baseUrl + (path.startsWith('/') ? path : '/' + path);
    let deleteTargetId = null;
    const canView = $table.data('can-view') === 1;
    const canEdit = $table.data('can-edit') === 1;
    const canDelete = $table.data('can-delete') === 1;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function showAlert(type, message) {
        const icon = type === 'success' ? 'bx-check-circle' : 'bx-error-circle';
        $('#extra-work-alert-container').html(`
            <div class="alert alert-${type} alert-dismissible fade show shadow-sm mb-3" role="alert">
                <i class="bx ${icon} me-2"></i><strong>${escapeHtml(message)}</strong>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `);
    }

    const table = $table.DataTable({
        processing: true,
        serverSide: false,
        ajax: {
            url: appUrl('/admin/extra-works/data'),
            data: function (data) {
                data.filter_type = $('#extra_work_filter_period').val() || 'all';
                const staffId = $('#extra_work_filter_staff').val();
                if (staffId) data.staff_id = staffId;
                const period = data.filter_type;
                if (period === 'daily') data.date = $('#extra_work_filter_date').val();
                if (period === 'monthly') data.month = $('#extra_work_filter_month').val();
                if (period === 'weekly' || period === 'custom') data.start_date = $('#extra_work_start_date').val();
                if (period === 'custom') data.end_date = $('#extra_work_end_date').val();
            },
            dataSrc: json => json.data || [],
            error: function (xhr) {
                showAlert('danger', xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to load extra work records.');
            }
        },
        columns: [
            {
                data: null,
                className: 'text-center',
                orderable: false,
                searchable: false,
                render: (data, type, row, meta) => meta.row + 1
            },
            {
                data: 'user',
                render: function (user, type) {
                    if (!user) return '<span class="text-muted">Unassigned</span>';
                    if (type !== 'display') return user.name || '';
                    return `<div class="fw-bold text-dark">${escapeHtml(user.name || '-')}</div>
                        <div class="text-muted small">${escapeHtml(user.mobile_number || user.email || '')}</div>`;
                }
            },
            {
                data: 'date',
                render: function (data, type) {
                    if (!data) return '-';
                    if (type !== 'display') return data;
                    return `<strong>${new Date(data).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })}</strong>`;
                }
            },
            {
                data: 'extra_work',
                render: function (value, type) {
                    if (type !== 'display') return value || '';
                    return `<div style="white-space:pre-wrap;max-width:550px;">${escapeHtml(value || '')}</div>`;
                }
            },
            
            // {
            //     data: 'created_at',
            //     render: function (value, type) {
            //         if (!value) return '-';
            //         if (type !== 'display') return value;
            //         return escapeHtml(new Date(value).toLocaleString('en-GB', {
            //             day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
            //         }));
            //     }
            // },
            {
                data: 'created_at',
                render: function (data, type) {
                    if (!data) return '-';
                    if (type !== 'display') return data;
                    return `<span class="text-muted fs-tiny">${new Date(data).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })}</span>`;
                }
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function (data, type, row) {
                    if (!canView && !canEdit && !canDelete) return '';
                    return `<div class="d-inline-flex gap-1">
                        ${canView ? `<button type="button" class="btn btn-icon btn-sm btn-outline-info view-extra-work-btn" data-id="${row.extra_id}" title="View"><i class="bx bx-show"></i></button>` : ''}
                        ${canEdit ? `<button type="button" class="btn btn-icon btn-sm btn-outline-primary edit-extra-work-btn" data-id="${row.extra_id}" title="Edit"><i class="bx bx-edit"></i></button>` : ''}
                        ${canDelete ? `<button type="button" class="btn btn-icon btn-sm btn-outline-danger delete-extra-work-btn" data-id="${row.extra_id}" title="Delete"><i class="bx bx-trash"></i></button>` : ''}
                    </div>`;
                }
            }
        ],
        layout: {
            topStart: ['pageLength'],
            topEnd: 'search',
            bottomStart: 'info',
            bottomEnd: 'paging'
        },
        ordering: false
    });

    $(document).on('click', '.view-extra-work-btn', function () {
        const row = table.row($(this).closest('tr')).data();
        if (!row) return;

        const staffName = row.user
            ? [row.user.name, row.user.mobile_number || row.user.email].filter(Boolean).join(' - ')
            : 'Unassigned';
        const workDate = row.date
            ? new Date(row.date + 'T00:00:00').toLocaleDateString('en-GB', {
                day: '2-digit', month: 'short', year: 'numeric'
            })
            : '-';

        $('#view_extra_work_staff').text(staffName);
        $('#view_extra_work_date').text(workDate);
        $('#view_extra_work_text').text(row.extra_work || '-');
        $('#viewExtraWorkModal').modal('show');
    });

    $('.extra-work-period').on('click', function () {
        $('.extra-work-period').removeClass('active');
        $(this).addClass('active');
        const period = $(this).data('period');
        $('#extra_work_filter_period').val(period);
        $('.extra-work-date-group').addClass('d-none');
        if (period === 'daily') $('#extra_work_daily_group').removeClass('d-none');
        if (period === 'weekly') $('#extra_work_start_group').removeClass('d-none');
        if (period === 'monthly') $('#extra_work_monthly_group').removeClass('d-none');
        if (period === 'custom') $('#extra_work_start_group, #extra_work_end_group').removeClass('d-none');
        table.ajax.reload();
    });

    $('#extraWorkFilterForm').on('submit', function (event) {
        event.preventDefault();
        table.ajax.reload();
    });

    $('#extraWorkFilterReset').on('click', function () {
        $('#extraWorkFilterForm')[0].reset();
        $('#extra_work_filter_period').val('all');
        $('#extra_work_filter_staff').val('');
        $('.extra-work-period').removeClass('active').filter('[data-period="all"]').addClass('active');
        $('.extra-work-date-group').addClass('d-none');
        table.ajax.reload();
    });

    $('#openAddExtraWorkBtn').on('click', function () {
        $('#extraWorkForm')[0].reset();
        $('#extra_work_id').val('');
        $('#extra_work_date').val(new Date().toISOString().split('T')[0]);
        $('#extraWorkModalTitle').text('Add Extra Work');
        $('#saveExtraWorkBtn').text('Save Extra Work');
        $('#extraWorkModal').modal('show');
    });

    $('#extraWorkForm').on('submit', function (event) {
        event.preventDefault();
        const id = $('#extra_work_id').val();
        const url = id ? appUrl(`/admin/extra-works/update/${id}`) : appUrl('/admin/extra-works/store');
        const $button = $('#saveExtraWorkBtn').prop('disabled', true).text('Saving...');
        $.ajax({
            url: url,
            type: 'POST',
            data: $(this).serialize(),
            success: function (response) {
                if (response.status) {
                    $('#extraWorkModal').modal('hide');
                    showAlert('success', response.message || 'Extra work saved successfully.');
                    table.ajax.reload();
                } else {
                    showAlert('danger', response.message || 'Unable to save extra work.');
                }
            },
            error: function (xhr) {
                showAlert('danger', xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to save extra work.');
            },
            complete: function () {
                $button.prop('disabled', false).text(id ? 'Update Extra Work' : 'Save Extra Work');
            }
        });
    });

    $(document).on('click', '.edit-extra-work-btn', function () {
        const id = $(this).data('id');
        $.get(appUrl(`/admin/extra-works/edit/${id}`))
            .done(function (response) {
                if (!response.status || !response.data) {
                    showAlert('danger', 'Unable to fetch extra work details.');
                    return;
                }
                $('#extra_work_id').val(response.data.extra_id);
                $('#extra_work_staff').val(response.data.user_id);
                $('#extra_work_date').val(response.data.date ? response.data.date.split('T')[0] : '');
                $('#extra_work_text').val(response.data.extra_work);
                $('#extraWorkModalTitle').text('Edit Extra Work');
                $('#saveExtraWorkBtn').text('Update Extra Work');
                $('#extraWorkModal').modal('show');
            })
            .fail(function (xhr) {
                showAlert('danger', xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to fetch extra work details.');
            });
    });

    $(document).on('click', '.delete-extra-work-btn', function () {
        deleteTargetId = $(this).data('id');
        $('#deleteExtraWorkModal').modal('show');
    });

    $('#confirmDeleteExtraWorkBtn').on('click', function () {
        if (!deleteTargetId) return;
        const $button = $(this).prop('disabled', true).text('Deleting...');
        $.ajax({
            url: appUrl(`/admin/extra-works/delete/${deleteTargetId}`),
            type: 'DELETE'
        }).done(function (response) {
            $('#deleteExtraWorkModal').modal('hide');
            if (response.status) {
                showAlert('success', response.message || 'Extra work deleted successfully.');
                table.ajax.reload();
            } else {
                showAlert('danger', response.message || 'Unable to delete extra work.');
            }
        }).fail(function (xhr) {
            showAlert('danger', xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to delete extra work.');
        }).always(function () {
            $button.prop('disabled', false).text('Delete');
            deleteTargetId = null;
        });
    });
});
