$(document).ready(function () {
    if (!$('#call-recordings-table').length) return;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    let recordingTable = $('#call-recordings-table').DataTable({
        ajax: {
            url: APP_URL + '/admin/call-recordings/data',
            type: 'GET',
            data: function (d) {
                d.filter_type = $('#recording_filter_period').val() || 'all';
                d.date = $('#recording_filter_date').val();
                d.week = $('#recording_filter_week').val();
                d.month = $('#recording_filter_month').val();
                d.year = $('#recording_filter_year').val();
                d.start_date = $('#recording_filter_start_date').val();
                d.end_date = $('#recording_filter_end_date').val();
                d.user_id = $('#recording_filter_user_id').val();
                d.lead_id = $('#recording_filter_lead_id').val();
                d.customer_id = $('#recording_filter_customer_id').val();
                d.call_for = $('#recording_filter_call_for').val();
            },
            dataSrc: function (json) {
                if (json.category_counts) {
                    const c = json.category_counts;
                    $('.recording-tab-count[data-count-key="all"]').text(c.all ?? 0);
                    $('.recording-tab-count[data-count-key="lead"]').text(c.lead ?? 0);
                    $('.recording-tab-count[data-count-key="dealer"]').text(c.dealer ?? 0);
                }
                return json.data || [];
            }
        },
        columns: [
            {
                data: null,
                render: function (data, type, row, meta) {
                    return meta.row + 1;
                }
            },
            {
                data: null,
                render: function (data, type, row) {
                    if (row.dealer_id || row.dealer) {
                        let dealerName = row.dealer ? row.dealer.name : 'Dealer';
                        let badgeLabel = (row.dealer && row.dealer.dealer_type === 'prime_dealer') ? 'Prime Dealer' : 'Dealer';
                        let mobile = (row.dealer && row.dealer.mobile) ? row.dealer.mobile : '';
                        if (type !== 'display') return `${badgeLabel}: ${dealerName}`;
                        return `<div><span class="badge bg-label-warning me-1">${badgeLabel}</span><strong>${dealerName}</strong>${mobile ? `<br><small class="text-muted"><i class="bx bx-phone me-1"></i>${mobile}</small>` : ''}</div>`;
                    }
                    let title = row.lead ? row.lead.lead_title : 'N/A';
                    let customerName = (row.lead && row.lead.customer) ? row.lead.customer.name : '';
                    if (type !== 'display') return title + ' (' + customerName + ')';
                    return `<div><strong>${title}</strong><br><small class="text-muted">${customerName ? '<i class="bx bx-user me-1"></i>' + customerName : ''}</small></div>`;
                }
            },
            {
                data: 'duration',
                render: function (data, type) {
                    if (type !== 'display') return data || 'N/A';
                    return data ? `<span class="badge bg-label-info"><i class="bx bx-time-five me-1"></i>${data}</span>` : '<span class="text-muted">-</span>';
                }
            },
            {
                data: 'recording_file',
                render: function (data, type, row) {
                    if (!data) return '<span class="text-muted">No Audio</span>';
                    if (type !== 'display') return data;
                    let fileUrl = row.recording_url || (APP_URL + '/admin/call-recordings/' + row.call_id + '/play');
                    return `
                        <div style="min-width: 220px;">
                            <audio controls preload="none" style="height: 35px; width: 100%; max-width: 260px;">
                                <source src="${fileUrl}">
                                Your browser does not support the audio element.
                            </audio>
                        </div>
                    `;
                }
            },
            {
                data: 'creator',
                render: function (data, type, row) {
                    let name = row.creator ? row.creator.name : 'System';
                    if (type !== 'display') return name;
                    return `<span class="badge bg-label-secondary">${name}</span>`;
                }
            },
            {
                data: 'created_at',
                render: function (data, type) {
                    if (!data) return '-';
                    if (type !== 'display') return data;
                    let formatted = formatDateTime(data);
                    return `<small class="text-muted"><i class="bx bx-calendar me-1"></i>${formatted}</small>`;
                }
            },
            {
                data: null,
                orderable: false,
                render: function (data, type, row) {
                    let downloadUrl = row.recording_url || (row.recording_file ? `${APP_URL}/${row.recording_file}` : null);
                    let downloadBtn = downloadUrl ? `
                        <a class="dropdown-item" href="${downloadUrl}" download>
                            <i class="bx bx-download me-1"></i> Download Audio
                        </a>
                    ` : '';
                    return `
                        <div class="dropdown">
                            <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                <i class="bx bx-dots-vertical-rounded"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                ${downloadBtn}
                                <a class="dropdown-item btn-edit-recording" href="javascript:void(0);" data-id="${row.call_id}">
                                    <i class="bx bx-edit-alt me-1"></i> Edit
                                </a>
                                <a class="dropdown-item text-danger btn-delete-recording" href="javascript:void(0);" data-id="${row.call_id}">
                                    <i class="bx bx-trash me-1"></i> Delete
                                </a>
                            </div>
                        </div>
                    `;
                }
            }
        ],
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
                        { extend: 'copy', className: 'btn btn-secondary btn-sm me-1', exportOptions: { columns: ':visible:not(:last-child)' } },
                        { extend: 'csv', className: 'btn btn-secondary btn-sm me-1', exportOptions: { columns: ':visible:not(:last-child)' } },
                        { extend: 'excel', className: 'btn btn-secondary btn-sm me-1', exportOptions: { columns: ':visible:not(:last-child)' } },
                        { extend: 'pdf', className: 'btn btn-secondary btn-sm me-1', exportOptions: { columns: ':visible:not(:last-child)' } },
                        { extend: 'print', className: 'btn btn-secondary btn-sm', exportOptions: { columns: ':visible:not(:last-child)' } }
                    ]
                }
            ],
            topEnd: 'search',
            bottomStart: 'info',
            bottomEnd: 'paging'
        },
        pageLength: 10,
        ordering: false
    });

    // Initialize Select2 on Customer Dropdown
    if ($('#recording_filter_customer_id').length && $.fn.select2) {
        $('#recording_filter_customer_id').select2({
            placeholder: '-- All Customers --',
            allowClear: true,
            width: '100%'
        });
    }

    // Period filter button clicks
    $('.btn-recording-period').on('click', function () {
        $('.btn-recording-period').removeClass('active');
        $(this).addClass('active');

        let period = $(this).data('period');
        $('#recording_filter_period').val(period);
        $('.recording-filter-date-group').addClass('d-none');

        if (period === 'daily') {
            $('#recording_group_daily').removeClass('d-none');
        } else if (period === 'weekly') {
            $('#recording_group_weekly').removeClass('d-none');
        } else if (period === 'monthly') {
            $('#recording_group_monthly').removeClass('d-none');
        } else if (period === 'yearly') {
            $('#recording_group_yearly').removeClass('d-none');
        } else if (period === 'custom') {
            $('#recording_group_custom_start').removeClass('d-none');
            $('#recording_group_custom_end').removeClass('d-none');
        }

        recordingTable.ajax.reload();
    });

    // Filter change handlers
    $('#recording_filter_user_id, #recording_filter_lead_id, #recording_filter_customer_id').on('change', function () {
        recordingTable.ajax.reload();
    });

    $('#recording_filter_date, #recording_filter_week, #recording_filter_month, #recording_filter_year, #recording_filter_start_date, #recording_filter_end_date').on('change', function () {
        recordingTable.ajax.reload();
    });

    function syncRecordingCategoryTabs(callFor) {
        const target = callFor ? String(callFor) : '';
        $('.recording-category-tab').each(function () {
            const isActive = String($(this).data('call-for') ?? '') === target;
            $(this).toggleClass('active', isActive).attr('aria-selected', isActive ? 'true' : 'false');
            const badge = $(this).find('.recording-tab-count');
            if (isActive) {
                $(this).removeClass('border');
                badge.removeClass('bg-label-secondary').addClass('bg-white text-primary');
            } else {
                $(this).addClass('border');
                badge.removeClass('bg-white text-primary').addClass('bg-label-secondary');
            }
        });
    }

    $(document).on('click', '.recording-category-tab', function () {
        const callFor = String($(this).data('call-for') ?? '');
        $('#recording_filter_call_for').val(callFor);
        syncRecordingCategoryTabs(callFor);
        recordingTable.ajax.reload();
    });

    function toggleRecordingTargetFields(prefix, callFor) {
        const isDealer = callFor === 'dealer';
        $(`#${prefix}_recording_lead_group`).toggleClass('d-none', isDealer);
        $(`#${prefix}_recording_dealer_group`).toggleClass('d-none', !isDealer);
        $(`#${prefix}_recording_lead_id`).prop('required', !isDealer);
        $(`#${prefix}_recording_dealer_id`).prop('required', isDealer);
    }

    $('#add_recording_call_for').on('change', function () {
        toggleRecordingTargetFields('add', $(this).val());
    });
    $('#edit_recording_call_for').on('change', function () {
        toggleRecordingTargetFields('edit', $(this).val());
    });

    // Filter Form submit and reset
    $('#recordingFilterForm').on('submit', function (e) {
        e.preventDefault();
        recordingTable.ajax.reload();
    });

    $('#resetRecordingFilterBtn').on('click', function () {
        $('#recordingFilterForm')[0].reset();
        $('.btn-recording-period').removeClass('active');
        $('.btn-recording-period[data-period="all"]').addClass('active');
        $('#recording_filter_period').val('all');
        $('.recording-filter-date-group').addClass('d-none');
        $('#recording_filter_user_id').val('');
        $('#recording_filter_lead_id').val('');
        $('#recording_filter_call_for').val('');
        syncRecordingCategoryTabs('');
        if ($('#recording_filter_customer_id').data('select2')) {
            $('#recording_filter_customer_id').val('').trigger('change.select2');
        } else {
            $('#recording_filter_customer_id').val('');
        }
        recordingTable.ajax.reload();
    });

    function showAlert(type, message) {
        let alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show mb-3" role="alert">
                <span>${message}</span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        $('#alert-container').html(alertHtml);
        setTimeout(function () {
            $('.alert').alert('close');
        }, 4000);
    }

    function clearValidationErrors(form) {
        form.find('.is-invalid').removeClass('is-invalid');
        form.find('.invalid-feedback').text('').css('display', 'none');
    }

    function showValidationErrors(form, errors) {
        clearValidationErrors(form);
        $.each(errors, function (field, messages) {
            let input = form.find(`[name="${field}"]`);
            if (input.length) {
                input.addClass('is-invalid');
                let errorDiv = input.siblings('.invalid-feedback');
                if (!errorDiv.length) {
                    errorDiv = $('<div class="invalid-feedback"></div>');
                    input.after(errorDiv);
                }
                errorDiv.text(messages[0]).css('display', 'block');
            }
        });
    }

    $('.modal').on('hidden.bs.modal', function () {
        let form = $(this).find('form');
        if (form.length) {
            clearValidationErrors(form);
        }
    });

    // Add Recording submit
    $('#addRecordingForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let formData = new FormData(this);
        let submitBtn = $('#addRecordingSubmitBtn');
        let spinner = submitBtn.find('.spinner-border');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/call-recordings/store',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (response) {
                if (response.status) {
                    $('#addRecordingModal').modal('hide');
                    form[0].reset();
                    toggleRecordingTargetFields('add', 'lead');
                    recordingTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', 'An error occurred during audio upload.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
            }
        });
    });

    // Edit Recording open
    $(document).on('click', '.btn-edit-recording', function () {
        let id = $(this).data('id');
        let form = $('#editRecordingForm');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/call-recordings/edit/' + id,
            type: 'GET',
            success: function (response) {
                if (response.status) {
                    let item = response.data;
                    let callFor = item.dealer_id ? 'dealer' : 'lead';
                    $('#edit_call_id').val(item.call_id);
                    $('#edit_recording_call_for').val(callFor);
                    toggleRecordingTargetFields('edit', callFor);
                    $('#edit_recording_lead_id').val(item.lead_id || '');
                    $('#edit_recording_dealer_id').val(item.dealer_id || '');
                    $('#edit_recording_duration').val(item.duration || '');

                    $('#editRecordingModal').modal('show');
                }
            },
            error: function () {
                showAlert('danger', 'Failed to fetch recording details.');
            }
        });
    });

    // Update Recording submit
    $('#editRecordingForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#edit_call_id').val();
        let formData = new FormData(this);
        let submitBtn = $('#editRecordingSubmitBtn');
        let spinner = submitBtn.find('.spinner-border');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/call-recordings/update/' + id,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (response) {
                if (response.status) {
                    $('#editRecordingModal').modal('hide');
                    recordingTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', 'Failed to update recording.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
            }
        });
    });

    // Delete Recording handler
    let deleteRecordingId = null;
    $(document).on('click', '.btn-delete-recording', function () {
        deleteRecordingId = $(this).data('id');
        $('#deleteRecordingModal').modal('show');
    });

    $('#confirmDeleteRecordingBtn').on('click', function () {
        if (!deleteRecordingId) return;

        let btn = $(this);
        btn.prop('disabled', true);

        $.ajax({
            url: APP_URL + '/admin/call-recordings/delete/' + deleteRecordingId,
            type: 'DELETE',
            success: function (response) {
                if (response.status) {
                    $('#deleteRecordingModal').modal('hide');
                    recordingTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function () {
                showAlert('danger', 'Failed to delete recording.');
            },
            complete: function () {
                btn.prop('disabled', false);
                deleteRecordingId = null;
            }
        });
    });
});
