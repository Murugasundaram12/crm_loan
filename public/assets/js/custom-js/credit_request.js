$(document).ready(function () {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    let standardRenderers = {
        'customer_info': function (data, type, row) {
            let name = row.username || row.customer?.name || 'N/A';
            if (type !== 'display') return name;
            return `<strong>${name}</strong>`;
        },
        'contact_info': function (data, type, row) {
            let phone = row.phone || row.customer?.mobile || 'N/A';
            let email = row.email || row.customer?.email || '';
            if (type !== 'display') return phone + ' ' + email;
            return `<div><i class="bx bx-phone me-1"></i>${phone}</div><small class="text-muted">${email}</small>`;
        },
        'credit_amount': function (val, type, row) {
            let amount = row.credit_amount;
            if (type !== 'display') return amount;
            return `<span class="fw-bold text-success">₹${parseFloat(amount).toFixed(2)}</span>`;
        },
        'is_estimate': function (data, type, row) {
            let isEst = row.is_estimate;
            let text = isEst ? 'Estimate' : 'Standard';
            if (type !== 'display') return text;
            return isEst ? '<span class="badge bg-label-info">Estimate</span>' : '<span class="badge bg-label-primary">Standard</span>';
        },
        'status': function (data, type, row) {
            let status = row.status;
            if (type !== 'display') return status;
            if (status === 'Pending Accountant / HR Approval' || status === 'Pending Admin Approval' || status === 'Pending Accountant / HR') return '<span class="badge bg-warning">Pending Accountant / HR Approval</span>';
            if (status === 'Forwarded to Product Manager' || status === 'Forwarded to Support') return '<span class="badge bg-info">Forwarded to Product Manager</span>';
            if (status === 'Forwarded to Support1') return '<span class="badge bg-primary">Forwarded to Support1</span>';
            if (status === 'Credit Added') return '<span class="badge bg-success">Credit Added</span>';
            return '<span class="badge bg-danger">' + status + '</span>';
        },
        'requested_by': function (data, type, row) {
            return row.requester ? row.requester.name : 'System';
        },
        'lead_source': function (data, type, row) {
            let name = row.lead_source ? row.lead_source.name : 'N/A';
            if (type !== 'display') return name;
            return name !== 'N/A' ? `<span class="badge bg-label-info">${name}</span>` : '<span class="text-muted">N/A</span>';
        },
        'lead_stage': function (data, type, row) {
            let name = (row.lead && row.lead.lead_stage) ? row.lead.lead_stage.name : (row.lead_stage ? row.lead_stage.name : 'N/A');
            if (type !== 'display') return name;
            return name !== 'N/A' ? `<span class="badge bg-label-warning">${name}</span>` : '<span class="text-muted">N/A</span>';
        },
        'lead_requirement': function (data, type, row) {
            let name = row.lead_requirement ? row.lead_requirement.name : ((row.lead && row.lead.lead_requirement) ? row.lead.lead_requirement.name : (row.lead_requirement ? row.lead_requirement.name : 'N/A'));
            if (type !== 'display') return name;
            return name !== 'N/A' ? `<span class="badge bg-label-primary">${name}</span>` : '<span class="text-muted">N/A</span>';
        },
        'lost_reason': function (data, type, row) {
            let reason = (row.lead && row.lead.lost_reason) ? (row.lead.lost_reason.reason || row.lead.lost_reason.name) : (row.lost_reason ? (row.lost_reason.reason || row.lost_reason.name) : '-');
            if (type !== 'display') return reason;
            return reason !== '-' ? `<span class="badge bg-label-danger">${reason}</span>` : '<span class="text-muted">-</span>';
        },
        'created_at': function (data, type, row) {
            let date = row.created_at;
            if (type !== 'display') return date;
            return date ? new Date(date).toLocaleDateString('en-GB') : '-';
        }
    };

    let columnsConfig = [
        {
            data: null,
            render: function (data, type, row, meta) {
                return meta.row + 1;
            }
        }
    ];

    if (window.visibleCreditRequestColumns && window.visibleCreditRequestColumns.length > 0) {
        window.visibleCreditRequestColumns.forEach(function (col) {
            if (col.type === 'standard') {
                let renderer = standardRenderers[col.key];
                if (renderer) {
                    columnsConfig.push({
                        data: null,
                        render: renderer
                    });
                } else {
                    columnsConfig.push({
                        data: col.key,
                        defaultContent: '-'
                    });
                }
            } else if (col.type === 'custom') {
                columnsConfig.push({
                    data: null,
                    render: function (data, type, row) {
                        let cfVal = (row.custom_fields && row.custom_fields[col.key] !== undefined) ? row.custom_fields[col.key] : '-';
                        if (cfVal === '1' && col.field && col.field.field_type === 'Checkbox') cfVal = 'Yes';
                        if (cfVal === '0' && col.field && col.field.field_type === 'Checkbox') cfVal = 'No';
                        return cfVal !== null && cfVal !== '' ? cfVal : '-';
                    }
                });
            }
        });
    } else {
        columnsConfig.push({ data: null, render: standardRenderers['customer_info'] });
        columnsConfig.push({ data: null, render: standardRenderers['contact_info'] });
        columnsConfig.push({ data: null, render: standardRenderers['lead_source'] });
        columnsConfig.push({ data: null, render: standardRenderers['credit_amount'] });
        columnsConfig.push({ data: null, render: standardRenderers['is_estimate'] });
        columnsConfig.push({ data: null, render: standardRenderers['status'] });
        columnsConfig.push({ data: null, render: standardRenderers['requested_by'] });
        columnsConfig.push({ data: null, render: standardRenderers['created_at'] });
    }

    columnsConfig.push({
        data: null,
        orderable: false,
        className: 'text-center',
        render: function (data, type, row) {
            let menuItems = '';

            if (row.status === 'Pending Accountant / HR Approval' || row.status === 'Pending Admin Approval') {
                menuItems += `
                    <a class="dropdown-item admin-approve-btn text-primary" href="javascript:void(0);" data-id="${row.credit_request_id}">
                        <i class="bx bx-check me-1"></i> H/R Approval
                    </a>
                `;
            }

            if (row.status === 'Forwarded to Product Manager' || row.status === 'Forwarded to Support') {
                menuItems += `
                    <a class="dropdown-item support-approve-btn text-success" href="javascript:void(0);" data-id="${row.credit_request_id}">
                        <i class="bx bx-plus me-1"></i> Add Credit
                    </a>
                `;
            }

            if (row.status === 'Forwarded to Support1') {
                menuItems += `
                    <a class="dropdown-item support-approve-btn text-success" href="javascript:void(0);" data-id="${row.credit_request_id}">
                        <i class="bx bx-check-double me-1"></i> Support1 Approval
                    </a>
                `;
            }

            if (row.status === 'Pending Accountant / HR Approval' || row.status === 'Pending Admin Approval' || row.status === 'Forwarded to Product Manager' || row.status === 'Forwarded to Support' || row.status === 'Forwarded to Support1') {
                menuItems += `
                    <a class="dropdown-item btn-edit-credit text-primary" href="javascript:void(0);" data-id="${row.credit_request_id}">
                        <i class="bx bx-edit me-1"></i> Edit
                    </a>
                    <a class="dropdown-item reject-credit-btn text-warning" href="javascript:void(0);" data-id="${row.credit_request_id}">
                        <i class="bx bx-x-circle me-1"></i> Reject
                    </a>
                `;
            }

            menuItems += `
                <a class="dropdown-item text-danger btn-delete-credit" href="javascript:void(0);" data-id="${row.credit_request_id}">
                    <i class="bx bx-trash me-1"></i> Delete
                </a>
            `;

            return `
                <div class="dropdown">
                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                        <i class="bx bx-dots-vertical-rounded"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        ${menuItems}
                    </div>
                </div>
            `;
        }
    });

    let creditTable = $('#credit-requests-table').DataTable({
        ajax: {
            url: APP_URL + '/admin/credit-requests/data',
            dataSrc: 'data',
            data: function (d) {
                d.status = $('#statusFilter').val();
                d.filter_type = $('#credit_filter_period').val();
                d.date = $('#credit_filter_date').val();
                d.week = $('#credit_filter_week').val();
                d.month = $('#credit_filter_month').val();
                d.year = $('#credit_filter_year').val();
                d.start_date = $('#credit_filter_start_date').val();
                d.end_date = $('#credit_filter_end_date').val();
                d.lead_requirement_id = $('#credit_filter_lead_requirement_id').val();
            }
        },
        columns: columnsConfig,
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
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        pageLength: 10,
        responsive: true,
        ordering: false
    });

    // Period Toggle Buttons
    $('.btn-credit-period').on('click', function () {
        $('.btn-credit-period').removeClass('active');
        $(this).addClass('active');

        let period = $(this).data('period');
        $('#credit_filter_period').val(period);
        $('.credit-filter-date-group').addClass('d-none');

        if (period === 'daily') {
            $('#credit_group_daily').removeClass('d-none');
        } else if (period === 'weekly') {
            $('#credit_group_weekly').removeClass('d-none');
        } else if (period === 'monthly') {
            $('#credit_group_monthly').removeClass('d-none');
        } else if (period === 'yearly') {
            $('#credit_group_yearly').removeClass('d-none');
        } else if (period === 'custom') {
            $('#credit_group_custom_start').removeClass('d-none');
            $('#credit_group_custom_end').removeClass('d-none');
        }

        creditTable.ajax.reload();
    });

    // Form submit
    $('#creditFilterForm').on('submit', function (e) {
        e.preventDefault();
        creditTable.ajax.reload();
    });

    // Dropdown / input change triggers
    $('#statusFilter, #credit_filter_lead_requirement_id').on('change', function () {
        creditTable.ajax.reload();
    });

    $('#credit_filter_date, #credit_filter_week, #credit_filter_month, #credit_filter_year, #credit_filter_start_date, #credit_filter_end_date').on('change', function () {
        creditTable.ajax.reload();
    });

    // Reset Filters
    $('#resetCreditFilterBtn').on('click', function () {
        $('#creditFilterForm')[0].reset();
        $('.btn-credit-period').removeClass('active');
        $('.btn-credit-period[data-period="all"]').addClass('active');
        $('#credit_filter_period').val('all');
        $('#credit_filter_lead_requirement_id').val('');
        $('#statusFilter').val('');
        $('.credit-filter-date-group').addClass('d-none');
        creditTable.ajax.reload();
    });

    function showAlert(type, message) {
        let alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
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
            let fieldSelector = field;
            if (field.indexOf('.') !== -1) {
                let parts = field.split('.');
                fieldSelector = parts[0] + '[' + parts.slice(1).join('][') + ']';
            }
            let input = form.find(`[name="${fieldSelector}"]`);
            if (input.length) {
                input.addClass('is-invalid');
                let errorDiv = input.siblings('.invalid-feedback');
                if (!errorDiv.length) {
                    errorDiv = input.parent().find('.invalid-feedback');
                }
                if (!errorDiv.length) {
                    errorDiv = $('<div class="invalid-feedback"></div>');
                    input.after(errorDiv);
                }
                errorDiv.text(messages[0]).css('display', 'block');
            }
        });
    }

    // Initialize Select2 searchable dropdown on customer selects
    $('#addCreditRequestModal').on('shown.bs.modal', function () {
        if ($('#customer_search_select').hasClass('select2-hidden-accessible')) {
            $('#customer_search_select').select2('destroy');
        }
        $('#customer_search_select').select2({
            dropdownParent: $('#addCreditRequestModal'),
            placeholder: '-- Select or Search Customer --',
            allowClear: true,
            width: '100%'
        });
    });

    $('#addCreditRequestModal').on('hidden.bs.modal', function () {
        if ($('#customer_search_select').hasClass('select2-hidden-accessible')) {
            $('#customer_search_select').val('').trigger('change');
        }
    });

    $('#editCreditRequestModal').on('shown.bs.modal', function () {
        if ($('#edit_customer_id').hasClass('select2-hidden-accessible')) {
            $('#edit_customer_id').select2('destroy');
        }
        $('#edit_customer_id').select2({
            dropdownParent: $('#editCreditRequestModal'),
            placeholder: '-- Select Customer --',
            allowClear: true,
            width: '100%'
        });
    });

    $('.modal').on('hidden.bs.modal', function () {
        let form = $(this).find('form');
        if (form.length) {
            clearValidationErrors(form);
        }
    });

    // Add Credit Request Form Submit
    $('#addCreditRequestForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let submitBtn = $('#addCreditSubmitBtn');

        submitBtn.prop('disabled', true);
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/credit-requests/store',
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                if (response.status) {
                    $('#addCreditRequestModal').modal('hide');
                    form[0].reset();
                    creditTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', xhr.responseJSON?.message || 'Error creating credit request.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
            }
        });
    });

    // Admin Approval Modal
    $(document).on('click', '.admin-approve-btn', function () {
        $('#admin_approve_id').val($(this).data('id'));
        $('#adminApproveModal').modal('show');
    });

    $('#adminApproveForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#admin_approve_id').val();

        $.ajax({
            url: APP_URL + '/admin/credit-requests/approve-admin/' + id,
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                if (response.status) {
                    $('#adminApproveModal').modal('hide');
                    creditTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                showAlert('danger', xhr.responseJSON?.message || 'Failed to approve request.');
            }
        });
    });

    // Support Approval Modal
    $(document).on('click', '.support-approve-btn', function () {
        $('#support_approve_id').val($(this).data('id'));
        $('#supportApproveModal').modal('show');
    });

    $('#supportApproveForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#support_approve_id').val();

        $.ajax({
            url: APP_URL + '/admin/credit-requests/approve-support/' + id,
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                if (response.status) {
                    $('#supportApproveModal').modal('hide');
                    creditTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                showAlert('danger', xhr.responseJSON?.message || 'Failed to process credit addition.');
            }
        });
    });

    // Reject Credit Request Modal Open
    $(document).on('click', '.reject-credit-btn', function () {
        let id = $(this).data('id');
        let form = $('#rejectCreditForm');
        clearValidationErrors(form);
        form[0].reset();
        $('#reject_credit_id').val(id);
        $('#rejectCreditModal').modal('show');
    });

    // Reject Credit Request Form Submit
    $('#rejectCreditForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#reject_credit_id').val();
        let submitBtn = form.find('button[type="submit"]');

        submitBtn.prop('disabled', true);
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/credit-requests/reject/' + id,
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                if (response.status) {
                    $('#rejectCreditModal').modal('hide');
                    creditTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', xhr.responseJSON?.message || 'Failed to reject credit request.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
            }
        });
    });

    // Open Edit Credit Request Modal
    $(document).on('click', '.btn-edit-credit', function () {
        let id = $(this).data('id');
        let form = $('#editCreditRequestForm');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/credit-requests/edit/' + id,
            type: 'GET',
            success: function (res) {
                if (res.status && res.data) {
                    let d = res.data;
                    $('#edit_credit_request_id').val(d.credit_request_id || id);
                    if (d.customer_id && $('#edit_customer_id option[value="' + d.customer_id + '"]').length === 0 && d.customer) {
                        let label = d.customer.name + ' | ' + (d.customer.mobile || '') + ' | ' + (d.customer.email || 'No Email');
                        let newOption = new Option(label, d.customer_id, true, true);
                        $('#edit_customer_id').append(newOption);
                    }
                    $('#edit_customer_id').val(d.customer_id).trigger('change');
                    $('#edit_lead_source_id').val(d.lead_source_id || '');
                    $('#edit_lead_requirement_id').val(d.lead_requirement_id || (d.lead ? d.lead.lead_requirement_id : ''));
                    $('#edit_credit_amount').val(d.credit_amount);
                    $('#edit_is_estimate').prop('checked', !!d.is_estimate);

                    // Populate custom fields
                    if (d.custom_fields) {
                        $.each(d.custom_fields, function (key, val) {
                            let el = $(`#edit_cf_${key}`);
                            if (el.length) {
                                if (el.is(':checkbox')) {
                                    el.prop('checked', val === '1' || val === 1 || val === true);
                                } else {
                                    el.val(val);
                                }
                            }
                        });
                    }

                    $('#editCreditRequestModal').modal('show');
                }
            },
            error: function () {
                showAlert('danger', 'Failed to fetch credit request details.');
            }
        });
    });

    // Submit Edit Credit Request Form
    $('#editCreditRequestForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#edit_credit_request_id').val();
        let submitBtn = $('#editCreditSubmitBtn');

        submitBtn.prop('disabled', true);
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/credit-requests/update/' + id,
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                submitBtn.prop('disabled', false);
                if (response.status) {
                    $('#editCreditRequestModal').modal('hide');
                    creditTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                submitBtn.prop('disabled', false);
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', xhr.responseJSON?.message || 'Failed to update credit request.');
                }
            }
        });
    });

    // Delete Credit Request
    $(document).on('click', '.btn-delete-credit', function () {
        if (confirm('Delete this credit request?')) {
            let id = $(this).data('id');
            $.ajax({
                url: APP_URL + '/admin/credit-requests/delete/' + id,
                type: 'DELETE',
                success: function (response) {
                    if (response.status) {
                        creditTable.ajax.reload(null, false);
                        showAlert('success', response.message);
                    }
                },
                error: function () {
                    showAlert('danger', 'Failed to delete credit request.');
                }
            });
        }
    });
});
