$(document).ready(function () {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    let customerTableColumns = [
        {
            data: null,
            className: 'text-center',
            render: function (data, type, row, meta) {
                return meta.row + 1;
            }
        }
    ];

    if (window.configuredCustomerColumns && window.configuredCustomerColumns.length > 0) {
        window.configuredCustomerColumns.forEach(function (col) {
            let key = col.key;
            if (key === 'branch') {
                customerTableColumns.push({
                    data: 'branch',
                    render: function (data, type, row) {
                        if (row.branches && row.branches.length > 0) {
                            if (type !== 'display') return row.branches.map(b => b.name).join(', ');
                            return row.branches.map(b => `<span class="badge bg-label-primary mb-1 me-1"><i class="bx bx-buildings me-1"></i>${b.name}</span>`).join('');
                        }
                        let name = (row.branch && row.branch.name) ? row.branch.name : (row.branch_name || null);
                        if (!name) return type !== 'display' ? '-' : '<span class="text-muted">-</span>';
                        if (type !== 'display') return name;
                        return `<span class="badge bg-label-primary"><i class="bx bx-buildings me-1"></i>${name}</span>`;
                    }
                });
            } else if (key === 'team') {
                customerTableColumns.push({
                    data: 'team',
                    render: function (data, type, row) {
                        if (row.teams && row.teams.length > 0) {
                            if (type !== 'display') return row.teams.map(t => t.name).join(', ');
                            return row.teams.map(t => `<span class="badge bg-label-info mb-1 me-1"><i class="bx bx-group me-1"></i>${t.name}</span>`).join('');
                        }
                        let name = (row.team && row.team.name) ? row.team.name : (row.team_name || null);
                        if (!name) return type !== 'display' ? '-' : '<span class="text-muted">-</span>';
                        if (type !== 'display') return name;
                        return `<span class="badge bg-label-info"><i class="bx bx-group me-1"></i>${name}</span>`;
                    }
                });
            } else if (key === 'customer_type') {
                customerTableColumns.push({
                    data: 'customer_type',
                    render: function (data, type) {
                        if (type !== 'display') return (data || 'user').toUpperCase();
                        let badgeClass = data === 'reseller' ? 'bg-label-info' : 'bg-label-primary';
                        return `<span class="badge ${badgeClass} text-uppercase">${data || 'user'}</span>`;
                    }
                });
            } else if (key === 'name') {
                customerTableColumns.push({
                    data: 'name',
                    render: function (data, type, row) {
                        if (type !== 'display') return data || '';
                        let mobileDisplay = row.mobile ? `<br><small class="text-muted"><i class="bx bx-phone me-1"></i>${row.mobile}</small>` : '';
                        if (row.customer_id) {
                            return `<div><a href="javascript:void(0);" class="fw-bold text-primary view-customer-details-btn text-decoration-underline" data-customer-id="${row.customer_id}" title="Click to view Customer Full Details"><i class="bx bx-user me-1"></i>${data || 'Customer'}</a>${mobileDisplay}</div>`;
                        }
                        return `<strong>${data || ''}</strong>${mobileDisplay}`;
                    }
                });
            } else if (key === 'company_name') {
                customerTableColumns.push({
                    data: 'company_name',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? data : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'mobile') {
                customerTableColumns.push({ data: 'mobile' });
            } else if (key === 'email') {
                customerTableColumns.push({
                    data: 'email',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? data : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'alternate_mobile') {
                customerTableColumns.push({
                    data: 'alternate_mobile',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? data : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'address') {
                customerTableColumns.push({
                    data: 'address',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? data : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'city') {
                customerTableColumns.push({
                    data: 'city',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? data : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'state') {
                customerTableColumns.push({
                    data: 'state',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? data : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'country') {
                customerTableColumns.push({
                    data: 'country',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? data : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'pincode') {
                customerTableColumns.push({
                    data: 'pincode',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? data : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'lead_source') {
                customerTableColumns.push({
                    data: null,
                    render: function (data, type, row) {
                        let name = (row.latest_lead && row.latest_lead.lead_source) ? row.latest_lead.lead_source.name : null;
                        if (!name) return type !== 'display' ? 'N/A' : '<span class="text-muted">N/A</span>';
                        if (type !== 'display') return name;
                        return `<span class="badge bg-label-info">${name}</span>`;
                    }
                });
            } else if (key === 'lead_stage') {
                customerTableColumns.push({
                    data: null,
                    render: function (data, type, row) {
                        let name = (row.lead_stage && row.lead_stage.name)
                            ? row.lead_stage.name
                            : (row.lead_stage_name || ((row.latest_lead && row.latest_lead.lead_stage) ? row.latest_lead.lead_stage.name : null));
                        if (!name) return type !== 'display' ? 'N/A' : '<span class="text-muted">N/A</span>';
                        if (type !== 'display') return name;
                        return `<span class="badge bg-label-warning">${name}</span>`;
                    }
                });
            } else if (key === 'lead_requirement') {
                customerTableColumns.push({
                    data: null,
                    render: function (data, type, row) {
                        let name = (row.lead_requirement && row.lead_requirement.name)
                            ? row.lead_requirement.name
                            : (row.lead_requirement_name || ((row.latest_lead && row.latest_lead.lead_requirement) ? row.latest_lead.lead_requirement.name : null));
                        if (!name) return type !== 'display' ? 'N/A' : '<span class="text-muted">N/A</span>';
                        if (type !== 'display') return name;
                        return `<span class="badge bg-label-primary">${name}</span>`;
                    }
                });
            } else if (key === 'lost_reason') {
                customerTableColumns.push({
                    data: null,
                    render: function (data, type, row) {
                        let reason = (row.latest_lead && row.latest_lead.lost_reason) ? (row.latest_lead.lost_reason.reason || row.latest_lead.lost_reason.name) : null;
                        if (!reason) return type !== 'display' ? '-' : '<span class="text-muted">-</span>';
                        if (type !== 'display') return reason;
                        return `<span class="badge bg-label-danger">${reason}</span>`;
                    }
                });
            } else if (key === 'created_at') {
                customerTableColumns.push({
                    data: 'created_at',
                    render: function (data, type) {
                        if (type !== 'display') return formatDate(data) || 'N/A';
                        return data ? formatDate(data) : '<span class="text-muted">N/A</span>';
                    }
                });
            } else if (key === 'created_by') {
                customerTableColumns.push({
                    data: 'creator',
                    render: function (data, type, row) {
                        let creatorName = data && data.name ? data.name : (row.created_by ? 'User #' + row.created_by : 'N/A');
                        if (type !== 'display') return creatorName;
                        return data && data.name ? `<span>${data.name}</span>` : (row.created_by ? `<span class="text-muted">User #${row.created_by}</span>` : '<span class="text-muted">N/A</span>');
                    }
                });
            } else if (key === 'status') {
                customerTableColumns.push({
                    data: 'status',
                    className: 'text-center',
                    render: function (data, type, row) {
                        let statusText = data == 1 ? 'Active' : 'Inactive';
                        if (type !== 'display') return statusText;
                        let isChecked = data == 1 ? 'checked' : '';
                        let statusLabel = data == 1 ? '<span class="badge bg-label-success">Active</span>' : '<span class="badge bg-label-secondary">Inactive</span>';
                        return `
                            <div class="d-flex align-items-center justify-content-center gap-2">
                                ${statusLabel}
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input btn-toggle-status" type="checkbox" data-id="${row.customer_id}" ${isChecked}>
                                </div>
                            </div>
                        `;
                    }
                });
            } else {
                customerTableColumns.push({
                    data: null,
                    render: function (data, type, row) {
                        let val = (row.custom_fields && row.custom_fields[key] !== undefined && row.custom_fields[key] !== null) ? row.custom_fields[key] : null;
                        if (type !== 'display') return val !== null ? val : '';
                        if (val === null || val === undefined || val === '') return '<span class="text-muted">-</span>';

                        let fieldType = col.field ? col.field.field_type : '';
                        if (fieldType === 'Checkbox') {
                            if (val == 1 || val === true || val === '1' || val === 'Yes') {
                                return '<span class="badge bg-label-success">Yes</span>';
                            } else {
                                return '<span class="badge bg-label-secondary">No</span>';
                            }
                        }
                        if (fieldType === 'Date') {
                            return `<span class="text-nowrap">${formatDate(val)}</span>`;
                        }
                        return val;
                    }
                });
            }
        });
    }

    customerTableColumns.push({
        data: null,
        orderable: false,
        className: 'text-center',
        render: function (data, type, row) {
            return `
                <div class="dropdown">
                    <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                        <i class="bx bx-dots-vertical-rounded"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item btn-edit-customer" href="javascript:void(0);" data-id="${row.customer_id}">
                            <i class="bx bx-edit-alt me-1"></i> Edit
                        </a>
                        <a class="dropdown-item btn-transfer-customer" href="javascript:void(0);" data-id="${row.customer_id}" data-name="${row.name}" data-branch="${row.branch_id || ''}" data-team="${row.team_id || ''}" data-owner="${row.owner_by || ''}">
                            <i class="bx bx-transfer me-1 text-primary"></i> Transfer
                        </a>
                        <a class="dropdown-item text-danger btn-delete-customer" href="javascript:void(0);" data-id="${row.customer_id}" data-name="${row.name}">
                            <i class="bx bx-trash me-1"></i> Delete
                        </a>
                    </div>
                </div>
            `;
        }
    });

    let customerTable = $('#customers-table').DataTable({
        ajax: {
            url: APP_URL + '/admin/customers/data',
            data: function (d) {
                d.filter_type = $('#customer_filter_period').val();
                d.date = $('#customer_filter_date').val();
                d.month = $('#customer_filter_month').val();
                d.start_date = $('#customer_filter_start_date').val();
                d.end_date = $('#customer_filter_end_date').val();
                d.branch_id = $('#customer_filter_branch').val();
                d.team_id = $('#customer_filter_team').val();
                d.created_by = $('#customer_filter_created_by').val();
                d.customer_type = $('#customer_filter_type').val();
                d.status = $('#customer_filter_status').val();
                d.lead_requirement_id = $('#customer_filter_lead_requirement').val();
            },
            dataSrc: function (json) {
                if (json.resellcount !== undefined) {
                    $('#kpi_resellers').text(json.resellcount);
                }
                if (json.user !== undefined) {
                    $('#kpi_users').text(json.user);
                }
                if (json.staffcount !== undefined) {
                    $('#kpi_staffs').text(json.staffcount);
                }
                return json.data || [];
            }
        },
        columns: customerTableColumns,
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
                    {
                        extend: 'copy',
                        className: 'btn btn-secondary btn-sm me-1',
                        exportOptions: {
                            columns: ':visible:not(:last-child)'
                        }
                    },
                    {
                        extend: 'csv',
                        className: 'btn btn-secondary btn-sm me-1',
                        exportOptions: {
                            columns: ':visible:not(:last-child)'
                        }
                    },
                    {
                        extend: 'excel',
                        className: 'btn btn-secondary btn-sm me-1',
                        exportOptions: {
                            columns: ':visible:not(:last-child)'
                        }
                    },
                    {
                        extend: 'pdf',
                        className: 'btn btn-secondary btn-sm me-1',
                        exportOptions: {
                            columns: ':visible:not(:last-child)'
                        }
                    },
                    {
                        extend: 'print',
                        className: 'btn btn-secondary btn-sm',
                        exportOptions: {
                            columns: ':visible:not(:last-child)'
                        }
                    }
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
        // Disable sorting completely
            ordering: false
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
        form.find('.invalid-feedback').text('').hide();
    }

    function showValidationErrors(form, errors) {
        clearValidationErrors(form);

        $.each(errors, function (field, messages) {
            let inputName = field;
            if (field.indexOf('.') !== -1) {
                let parts = field.split('.');
                inputName = parts[0] + '[' + parts.slice(1).join('][') + ']';
            }

            let input = form.find(`[name="${inputName}"]`);
            if (!input.length) {
                input = form.find(`[name="${field}"]`);
            }

            if (!input.length) {
                return;
            }

            input.addClass('is-invalid');

            let errorDiv = input.siblings('.invalid-feedback').first();
            if (!errorDiv.length) {
                errorDiv = input.parent().find('.invalid-feedback').first();
            }
            if (!errorDiv.length) {
                errorDiv = $('<div class="invalid-feedback"></div>');
                input.after(errorDiv);
            }

            errorDiv.text(messages[0]).css('display', 'block');
        });
    }

    // Reset validation errors on modal hide
    $('.modal').on('hidden.bs.modal', function () {
        let form = $(this).find('form');
        if (form.length) {
            clearValidationErrors(form);
        }
    });

    // Add Customer Form Submit
    $('#addCustomerForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let submitBtn = $('#addCustomerSubmitBtn');
        let spinner = submitBtn.find('.spinner-border');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/customers/store',
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                if (response.status) {
                    $('#addCustomerModal').modal('hide');
                    form[0].reset();
                    customerTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', 'An error occurred. Please try again.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
            }
        });
    });

    // Open Edit Customer Modal
    $(document).on('click', '.btn-edit-customer', function () {
        let id = $(this).data('id');
        let form = $('#editCustomerForm');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/customers/edit/' + id,
            type: 'GET',
            success: function (response) {
                if (response.status) {
                    let customer = response.data;
                    $('#edit_customer_id').val(customer.customer_id);
                    $('#edit_customer_type').val(customer.customer_type);
                    $('#edit_name').val(customer.name);
                    $('#edit_company_name').val(customer.company_name);
                    $('#edit_mobile').val(customer.mobile);
                    $('#edit_email').val(customer.email);
                    $('#edit_alternate_mobile').val(customer.alternate_mobile);
                    $('#edit_address').val(customer.address);
                    $('#edit_city').val(customer.city);
                    $('#edit_state').val(customer.state);
                    $('#edit_country').val(customer.country);
                    $('#edit_pincode').val(customer.pincode);
                    $('#edit_remarks').val(customer.remarks || (customer.custom_fields && customer.custom_fields.remarks) || '');
                    $('#edit_owner_by').val(customer.owner_by || '');
                    $('#edit_assign_by').val(customer.assign_by || '');
                    $('#edit_lead_requirement_id').val(customer.lead_requirement_id || '');
                    $('#edit_lead_stage_id').val(customer.lead_stage_id || '');
                    let bIds = customer.branch_ids || (customer.branch_id ? [customer.branch_id] : []);
                    let tIds = customer.team_ids || (customer.team_id ? [customer.team_id] : []);
                    $('#edit_customer_branch_id').val(bIds).trigger('change.select2');
                    loadTeamsForSelect(bIds, $('#edit_customer_team_id'), tIds);
                    $('#edit_status').val(customer.status);

                    if (window.customCustomerFields && window.customCustomerFields.length > 0 && customer.custom_fields) {
                        window.customCustomerFields.forEach(function (cf) {
                            let val = customer.custom_fields[cf.field_name];
                            let el = $('#edit_cf_cust_' + cf.field_name);
                            if (el.length) {
                                if (cf.field_type === 'Checkbox') {
                                    el.prop('checked', val == 1 || val === true || val === '1' || val === 'Yes');
                                } else {
                                    el.val(val !== undefined && val !== null ? val : '');
                                }
                            }
                        });
                    }

                    $('#editCustomerModal').modal('show');
                }
            },
            error: function () {
                showAlert('danger', 'Failed to fetch customer details.');
            }
        });
    });

    // Update Customer Form Submit
    $('#editCustomerForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#edit_customer_id').val();
        let submitBtn = $('#editCustomerSubmitBtn');
        let spinner = submitBtn.find('.spinner-border');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/customers/update/' + id,
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                if (response.status) {
                    $('#editCustomerModal').modal('hide');
                    customerTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', 'An error occurred while updating customer.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
            }
        });
    });

    // Open Delete Confirmation Modal
    let deleteTargetId = null;
    $(document).on('click', '.btn-delete-customer', function () {
        deleteTargetId = $(this).data('id');
        let name = $(this).data('name');
        $('#delete_customer_name').text(name);
        $('#deleteCustomerModal').modal('show');
    });

    // Confirm Delete Customer
    $('#confirmDeleteCustomerBtn').on('click', function () {
        if (!deleteTargetId) return;

        let btn = $(this);
        btn.prop('disabled', true);

        $.ajax({
            url: APP_URL + '/admin/customers/delete/' + deleteTargetId,
            type: 'DELETE',
            success: function (response) {
                if (response.status) {
                    $('#deleteCustomerModal').modal('hide');
                    customerTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function () {
                showAlert('danger', 'Failed to delete customer.');
            },
            complete: function () {
                btn.prop('disabled', false);
                deleteTargetId = null;
            }
        });
    });

    // Toggle Status
    $(document).on('change', '.btn-toggle-status', function () {
        let id = $(this).data('id');
        let checkbox = $(this);

        $.ajax({
            url: APP_URL + '/admin/customers/change-status/' + id,
            type: 'POST',
            success: function (response) {
                if (response.status) {
                    customerTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function () {
                checkbox.prop('checked', !checkbox.is(':checked'));
                showAlert('danger', 'Failed to update status.');
            }
        });
    });

    // Import Customer Form Submit
    $(document).on('submit', '#importCustomerForm', function (e) {
        e.preventDefault();
        let form = $(this);
        let formData = new FormData(this);
        let btn = $('#importCustomerBtn');

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Importing...');

        $.ajax({
            url: APP_URL + '/admin/customers/import',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (res) {
                btn.prop('disabled', false).text('Upload & Import');
                if (res.status) {
                    $('#importCustomerModal').modal('hide');
                    form[0].reset();
                    customerTable.ajax.reload(null, false);
                    showAlert('success', res.message);
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).text('Upload & Import');
                showAlert('danger', xhr.responseJSON?.message || 'CSV Import failed. Please check file format.');
            }
        });
    });

    // Period Toggle Buttons
    $('.btn-customer-period').on('click', function () {
        $('.btn-customer-period').removeClass('active');
        $(this).addClass('active');

        let period = $(this).data('period');
        $('#customer_filter_period').val(period);
        $('.customer-filter-date-group').addClass('d-none');

        if (period === 'daily') {
            $('#customer_group_daily').removeClass('d-none');
        } else if (period === 'weekly') {
            $('#customer_group_custom_start').removeClass('d-none');
        } else if (period === 'monthly') {
            $('#customer_group_monthly').removeClass('d-none');
        } else if (period === 'custom') {
            $('#customer_group_custom_start').removeClass('d-none');
            $('#customer_group_custom_end').removeClass('d-none');
        }

        customerTable.ajax.reload();
    });

    // Customer Filter Form Submit
    $('#customerFilterForm').on('submit', function (e) {
        e.preventDefault();
        customerTable.ajax.reload();
    });

    // Reset Filters
    $('#resetCustomerFilterBtn').on('click', function () {
        $('#customerFilterForm')[0].reset();
        $('.btn-customer-period').removeClass('active');
        $('.btn-customer-period[data-period="all"]').addClass('active');
        $('#customer_filter_period').val('all');
        $('#customer_filter_created_by').val('');
        $('#customer_filter_type').val('');
        $('#customer_filter_status').val('');
        $('#customer_filter_branch').val('');
        $('#customer_filter_team').val('');
        $('#customer_filter_lead_requirement').val('');
        $('.customer-filter-date-group').addClass('d-none');
        customerTable.ajax.reload();
    });

    // Helper to dynamically load teams for a branch select element (supports single ID or array of IDs)
    function loadTeamsForSelect(branchId, targetSelect, selectedTeamIds = []) {
        if (!Array.isArray(selectedTeamIds)) {
            selectedTeamIds = selectedTeamIds ? [selectedTeamIds] : [];
        }
        let selectedTeamStrIds = selectedTeamIds.map(String);

        let branchQuery = '';
        if (Array.isArray(branchId)) {
            branchQuery = branchId.filter(Boolean).join(',');
        } else if (branchId) {
            branchQuery = String(branchId);
        }

        let isMultiple = targetSelect.prop('multiple');

        if (!branchQuery) {
            if (isMultiple) {
                targetSelect.empty().trigger('change');
            } else {
                targetSelect.html('<option value="">-- Select Team --</option>');
            }
            return;
        }

        if (!isMultiple) {
            targetSelect.html('<option value="">Loading teams...</option>');
        }

        $.get(APP_URL + '/admin/teams/by-branch/' + branchQuery, function(res) {
            let options = isMultiple ? '' : '<option value="">-- Select Team --</option>';
            if (res.status && res.data.length > 0) {
                res.data.forEach(t => {
                    let sel = selectedTeamStrIds.includes(String(t.id)) ? 'selected' : '';
                    let branchLabel = t.branch ? ` (${t.branch.name})` : '';
                    options += `<option value="${t.id}" data-branch="${t.branch_id}" ${sel}>${t.name} [${t.code}]${branchLabel}</option>`;
                });
            } else {
                if (!isMultiple) {
                    options = '<option value="">No active teams in selected branch(es)</option>';
                }
            }
            targetSelect.html(options).trigger('change');
        }).fail(function() {
            if (!isMultiple) {
                targetSelect.html('<option value="">Failed to load teams</option>');
            }
        });
    }

    // Initialize Select2 on modal open for add/edit customer multiple dropdowns
    $('#addCustomerModal').on('shown.bs.modal', function () {
        $('#add_customer_branch_id').select2({
            dropdownParent: $('#addCustomerModal'),
            placeholder: 'Select Branch(es)',
            allowClear: true,
            width: '100%'
        });
        $('#add_customer_team_id').select2({
            dropdownParent: $('#addCustomerModal'),
            placeholder: 'Select Team(s)',
            allowClear: true,
            width: '100%'
        });
    });

    $('#editCustomerModal').on('shown.bs.modal', function () {
        $('#edit_customer_branch_id').select2({
            dropdownParent: $('#editCustomerModal'),
            placeholder: 'Select Branch(es)',
            allowClear: true,
            width: '100%'
        });
        $('#edit_customer_team_id').select2({
            dropdownParent: $('#editCustomerModal'),
            placeholder: 'Select Team(s)',
            allowClear: true,
            width: '100%'
        });
    });

    // Filter Branch Change
    $('#customer_filter_branch').on('change', function() {
        let branchId = $(this).val();
        loadTeamsForSelect(branchId, $('#customer_filter_team'));
    });

    // Add Modal Branch Change
    $('#add_customer_branch_id').on('change', function() {
        let val = $(this).val();
        loadTeamsForSelect(val, $('#add_customer_team_id'), $('#add_customer_team_id').val() || []);
    });

    // Edit Modal Branch Change
    $('#edit_customer_branch_id').on('change', function() {
        let val = $(this).val();
        loadTeamsForSelect(val, $('#edit_customer_team_id'), $('#edit_customer_team_id').val() || []);
    });

    // Transfer Modal Branch Change
    $('#transfer_branch_id').on('change', function() {
        loadTeamsForSelect($(this).val(), $('#transfer_team_id'));
    });

    // Open Transfer Modal
    $(document).on('click', '.btn-transfer-customer', function() {
        let id = $(this).data('id');
        let name = $(this).data('name');
        let branchId = $(this).data('branch');
        let teamId = $(this).data('team');
        let ownerId = $(this).data('owner');

        $('#transfer_customer_id').val(id);
        $('#transfer_customer_name').text(name);
        $('#transfer_branch_id').val(branchId);
        $('#transfer_owner_by').val(ownerId);

        if (branchId) {
            loadTeamsForSelect(branchId, $('#transfer_team_id'), teamId);
        } else {
            $('#transfer_team_id').html('<option value="">-- Select Team --</option>');
        }

        $('#transferCustomerModal').modal('show');
    });

    // Transfer Form Submit
    $('#transferCustomerForm').on('submit', function(e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#transfer_customer_id').val();
        let btn = $('#transferCustomerSubmitBtn');
        btn.prop('disabled', true).find('.spinner-border').removeClass('d-none');
        form.find('.is-invalid').removeClass('is-invalid');

        $.ajax({
            url: APP_URL + '/admin/customers/transfer/' + id,
            type: 'POST',
            data: form.serialize(),
            success: function(res) {
                btn.prop('disabled', false).find('.spinner-border').addClass('d-none');
                if (res.status) {
                    $('#transferCustomerModal').modal('hide');
                    customerTable.ajax.reload(null, false);
                    showAlert('success', res.message);
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).find('.spinner-border').addClass('d-none');
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', 'Transfer failed. Please try again.');
                }
            }
        });
    });

    // KPI Card Click Quick-Filters
    $('#kpi_card_resellers').on('click', function () {
        let current = $('#customer_filter_type').val();
        if (current === 'reseller') {
            $('#customer_filter_type').val('');
        } else {
            $('#customer_filter_type').val('reseller');
        }
        customerTable.ajax.reload();
    });

    $('#kpi_card_users').on('click', function () {
        let current = $('#customer_filter_type').val();
        if (current === 'user') {
            $('#customer_filter_type').val('');
        } else {
            $('#customer_filter_type').val('user');
        }
        customerTable.ajax.reload();
    });

    // -------------------------------------------------------------
    // Customer Full Details Modal (Calls, Sale Closed, Demos, Proposals & Profile)
    // -------------------------------------------------------------
    function initCdmDataTable(selector) {
        if ($.fn.DataTable.isDataTable(selector)) {
            $(selector).DataTable().destroy();
        }
        return $(selector).DataTable({
            pageLength: 5,
            lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
            order: [],
            responsive: true,
            autoWidth: false,
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search...",
                lengthMenu: "_MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
                emptyTable: "No records found"
            }
        });
    }

    // Auto-adjust DataTable columns on modal tab switch & modal show
    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
        if ($.fn.dataTable) {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        }
    });

    $('#customerDetailsModal').on('shown.bs.modal', function () {
        if ($.fn.dataTable) {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        }
    });

    // Customer Full Details Modal click handler
    $(document).on('click', '.view-customer-details-btn', function (e) {
        e.preventDefault();
        let customerId = $(this).data('customer-id');
        if (!customerId) return;

        let $modal = $('#customerDetailsModal');
        $modal.modal('show');
        $('#cdm_loading').removeClass('d-none');
        $('#cdm_content').addClass('d-none');
        $('#cdm_sale_closed_banner').addClass('d-none');

        // Reset tables and destroy previous DataTables
        ['#cdm_calls_table', '#cdm_leads_table', '#cdm_demos_table', '#cdm_proposals_table', '#cdm_followups_table', '#cdm_credit_requests_table'].forEach(function(sel) {
            if ($.fn.DataTable.isDataTable(sel)) {
                $(sel).DataTable().clear().destroy();
            }
        });

        // Reset fields
        $('#cdm_name').text('Customer Details');
        $('#cdm_type').text('User');
        $('#cdm_sale_closed_badge').empty();
        $('#cdm_calls_tbody').empty();
        $('#cdm_leads_tbody').empty();
        $('#cdm_demos_tbody').empty();
        $('#cdm_proposals_tbody').empty();
        $('#cdm_followups_tbody').empty();
        $('#cdm_credit_requests_tbody').empty();

        $.ajax({
            url: APP_URL + '/admin/customers/details/' + customerId,
            type: 'GET',
            dataType: 'json',
            success: function (res) {
                if (!res.status || !res.data) {
                    if (typeof showToast === 'function') {
                        showToast('error', res.message || 'Unable to load customer details.');
                    }
                    $modal.modal('hide');
                    return;
                }

                let d = res.data;
                let c = d.customer;
                let sc = d.sale_closed;
                let stats = d.stats || {};

                // Header
                $('#cdm_name').text(c.name || 'Customer');
                $('#cdm_type').text(c.customer_type || 'User');
                if (stats.is_sale_closed) {
                    $('#cdm_sale_closed_badge').html('<span class="badge bg-success"><i class="bx bx-check me-1"></i>Sale Closed</span>');
                } else {
                    $('#cdm_sale_closed_badge').html('<span class="badge bg-label-secondary">Open Lead</span>');
                }

                // KPI Stats Top Row
                $('#cdm_stat_calls').text(stats.total_calls || 0);
                $('#cdm_stat_leads').text(stats.total_leads || 0);
                $('#cdm_stat_closed').html(stats.is_sale_closed ? '<span class="text-success"><i class="bx bx-check me-1"></i>Yes</span>' : '<span class="text-muted">No</span>');
                $('#cdm_stat_demos').text(stats.total_demo_processes || 0);
                $('#cdm_stat_proposals').text(stats.total_proposals || 0);
                $('#cdm_stat_followups').text(stats.total_followups || 0);

                // Tab Badge Counts
                $('#cdm_tab_count_calls').text(stats.total_calls || 0);
                $('#cdm_tab_count_leads').text(stats.total_leads || 0);
                $('#cdm_tab_count_demos').text(stats.total_demo_processes || 0);
                $('#cdm_tab_count_proposals').text(stats.total_proposals || 0);
                $('#cdm_tab_count_followups').text(stats.total_followups || 0);
                $('#cdm_tab_count_credit_requests').text(stats.total_credit_requests || 0);

                // Sale Closed Banner
                if (sc && sc.is_closed) {
                    $('#cdm_sale_closed_banner').removeClass('d-none');
                    $('#cdm_closed_date_badge').text(sc.closed_date);
                    $('#cdm_sale_closed_text').html(`Closed by <strong>${sc.closed_by || 'Staff'}</strong> on <strong>${sc.closed_date}</strong> (${sc.closed_ago}).`);
                    $('#cdm_sale_closed_subtext').html(`Lead: <strong>${sc.lead_title}</strong> | Requirement: <strong>${sc.requirement}</strong> ${sc.expected_amount ? '| Expected Amount: <strong class="text-success">' + sc.expected_amount + '</strong>' : ''}`);
                } else {
                    $('#cdm_sale_closed_banner').addClass('d-none');
                }

                // Customer Info (Profile Tab)
                $('#cdm_p_name').text(c.name || '-');
                $('#cdm_p_type').text(c.customer_type || '-');
                $('#cdm_p_mobile').text(c.mobile || '-');
                if (c.mobile) {
                    $('#cdm_p_mobile_link').attr('href', 'tel:' + c.mobile);
                } else {
                    $('#cdm_p_mobile_link').removeAttr('href');
                }
                $('#cdm_p_email').text(c.email || '-');
                if (c.email && c.email !== '-') {
                    $('#cdm_p_email_link').attr('href', 'mailto:' + c.email);
                } else {
                    $('#cdm_p_email_link').removeAttr('href');
                }
                $('#cdm_p_company').text(c.company_name || '-');
                $('#cdm_p_city').text(c.city || '-');
                $('#cdm_p_address').text(c.address || '-');
                $('#cdm_p_branch').text(c.branch_name || '-');
                $('#cdm_p_team').text(c.team_name || '-');
                $('#cdm_p_owner').text(c.owner_name || c.assigned_by_name || '-');
                $('#cdm_p_creator').text(c.creator_name || '-');
                $('#cdm_p_created_at').text(c.created_at || '-');

                // 1. Call History Tab ("yatha staff yepo call paniruka")
                let calls = d.call_logs || [];
                let callsHtml = '';
                calls.forEach(function (call, idx) {
                    let statusBadge = '<span class="badge bg-label-secondary">' + (call.call_status || '-') + '</span>';
                    let stLower = (call.call_status || '').toLowerCase();
                    if (stLower.includes('answer')) {
                        statusBadge = '<span class="badge bg-label-success">' + call.call_status + '</span>';
                    } else if (stLower.includes('miss') || stLower.includes('no answer')) {
                        statusBadge = '<span class="badge bg-label-danger">' + call.call_status + '</span>';
                    } else if (stLower.includes('busy')) {
                        statusBadge = '<span class="badge bg-label-warning">' + call.call_status + '</span>';
                    }

                    let typeBadge = '<span class="badge bg-label-primary"><i class="bx bx-phone-outgoing me-1"></i>' + (call.call_type || 'Out') + '</span>';
                    if ((call.call_type || '').toLowerCase().includes('in')) {
                        typeBadge = '<span class="badge bg-label-info"><i class="bx bx-phone-incoming me-1"></i>' + call.call_type + '</span>';
                    }

                    let recPlayer = '<span class="text-muted">-</span>';
                    if (call.recording_url) {
                        recPlayer = `
                            <audio controls style="height: 30px; width: 170px;">
                                <source src="${call.recording_url}" type="audio/mpeg">
                                <source src="${call.recording_url}" type="audio/wav">
                                <source src="${call.recording_url}" type="audio/mp3">
                            </audio>
                        `;
                    }

                    callsHtml += `
                        <tr>
                            <td class="text-center">${idx + 1}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-xs bg-label-primary rounded-circle me-2 d-flex align-items-center justify-content-center">
                                        <i class="bx bx-user" style="font-size: 11px;"></i>
                                    </div>
                                    <div>
                                        <strong class="text-dark">${call.staff_name || 'Staff'}</strong>
                                        ${call.staff_email ? `<br><small class="text-muted">${call.staff_email}</small>` : ''}
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong>${call.call_date}</strong>
                                <br><small class="text-muted">${call.time_ago}</small>
                            </td>
                            <td>${typeBadge}</td>
                            <td>${statusBadge}</td>
                            <td><span class="badge bg-light text-dark border"><i class="bx bx-time-five me-1"></i>${call.duration}</span></td>
                            <td><small class="text-muted">${call.lead_title || '-'}</small></td>
                            <td><small class="text-wrap d-inline-block" style="max-width: 220px;">${$('<div>').text(call.notes || call.remarks || '-').html()}</small></td>
                            <td>${recPlayer}</td>
                        </tr>
                    `;
                });
                $('#cdm_calls_tbody').html(callsHtml);
                initCdmDataTable('#cdm_calls_table');

                // 2. Leads Tab ("yepo sale close aagiruch")
                let leads = d.leads || [];
                let leadsHtml = '';
                leads.forEach(function (l, idx) {
                    let stageBadge = `<span class="badge bg-label-warning">${l.stage_name}</span>`;
                    let trClass = '';
                    if (l.is_sale_closed) {
                        stageBadge = `<span class="badge bg-success text-white"><i class="bx bx-check-circle me-1"></i>${l.stage_name}</span>`;
                        trClass = 'table-success';
                    }

                    leadsHtml += `
                        <tr class="${trClass}">
                            <td class="text-center">${idx + 1}</td>
                            <td>
                                <strong class="text-dark">${l.lead_title || 'Lead #' + l.lead_id}</strong>
                                ${l.is_sale_closed ? '<br><span class="badge bg-label-success" style="font-size: 10px;">Sale Closed</span>' : ''}
                            </td>
                            <td>${stageBadge}</td>
                            <td><span class="badge bg-label-info">${l.requirement_name}</span></td>
                            <td><small class="text-muted">${l.source_name}</small></td>
                            <td><i class="bx bx-user me-1 text-muted"></i>${l.assigned_to}</td>
                            <td><small class="text-muted">${l.created_at}</small></td>
                            <td>
                                <strong>${l.updated_at}</strong>
                                ${l.is_sale_closed ? '<br><small class="text-success fw-bold">Closed</small>' : ''}
                            </td>
                        </tr>
                    `;
                });
                $('#cdm_leads_tbody').html(leadsHtml);
                initCdmDataTable('#cdm_leads_table');

                // 3. Demo Process Tab
                let demos = d.demo_processes || [];
                let demosHtml = '';
                demos.forEach(function (dp, idx) {
                    let stBadge = '<span class="badge bg-label-secondary">' + dp.status + '</span>';
                    let stLower = (dp.status || '').toLowerCase();
                    if (stLower.includes('finish') || stLower.includes('complete')) {
                        stBadge = '<span class="badge bg-label-success">' + dp.status + '</span>';
                    } else if (stLower.includes('pend') || stLower.includes('sched')) {
                        stBadge = '<span class="badge bg-label-warning">' + dp.status + '</span>';
                    } else if (stLower.includes('cancel')) {
                        stBadge = '<span class="badge bg-label-danger">' + dp.status + '</span>';
                    }

                    demosHtml += `
                        <tr>
                            <td class="text-center">${idx + 1}</td>
                            <td>
                                <strong class="text-dark"><i class="bx bx-calendar me-1 text-primary"></i>${dp.demo_date}</strong>
                                ${dp.demo_time && dp.demo_time !== '-' ? `<br><small class="text-muted"><i class="bx bx-time-five me-1"></i>${dp.demo_time}</small>` : ''}
                            </td>
                            <td><span class="badge bg-label-info">${dp.requirement_name}</span></td>
                            <td><small class="text-muted">${dp.source_name}</small></td>
                            <td><i class="bx bx-user me-1 text-muted"></i>${dp.assigned_staff}</td>
                            <td>${stBadge}</td>
                            <td><small class="text-wrap">${dp.remarks}</small></td>
                        </tr>
                    `;
                });
                $('#cdm_demos_tbody').html(demosHtml);
                initCdmDataTable('#cdm_demos_table');

                // 4. Proposals Tab
                let proposals = d.proposals || [];
                let proposalsHtml = '';
                proposals.forEach(function (pr, idx) {
                    let stBadge = '<span class="badge bg-label-secondary">' + pr.status + '</span>';
                    let stLower = (pr.status || '').toLowerCase();
                    if (stLower.includes('accept') || stLower.includes('active')) {
                        stBadge = '<span class="badge bg-label-success">' + pr.status + '</span>';
                    } else if (stLower.includes('send') || stLower.includes('sent')) {
                        stBadge = '<span class="badge bg-label-primary">' + pr.status + '</span>';
                    } else if (stLower.includes('decline') || stLower.includes('reject')) {
                        stBadge = '<span class="badge bg-label-danger">' + pr.status + '</span>';
                    }

                    proposalsHtml += `
                        <tr>
                            <td class="text-center">${idx + 1}</td>
                            <td><strong class="text-primary">${pr.proposal_number}</strong></td>
                            <td><small class="text-muted">${pr.proposal_date}</small></td>
                            <td><span class="badge bg-label-info">${pr.requirement_name}</span></td>
                            <td><i class="bx bx-user me-1 text-muted"></i>${pr.sales_manager}</td>
                            <td><span class="badge bg-label-dark">${pr.items_count} item(s)</span></td>
                            <td><strong class="text-success">${pr.total_amount}</strong></td>
                            <td>${stBadge}</td>
                        </tr>
                    `;
                });
                $('#cdm_proposals_tbody').html(proposalsHtml);
                initCdmDataTable('#cdm_proposals_table');

                // 5. Followups Tab
                let followups = d.followups || [];
                let fuHtml = '';
                followups.forEach(function (f, idx) {
                    let stBadge = f.status === 'Completed' ? '<span class="badge bg-label-success">Completed</span>' : '<span class="badge bg-label-warning">' + f.status + '</span>';
                    fuHtml += `
                        <tr>
                            <td class="text-center">${idx + 1}</td>
                            <td><small class="fw-semibold">${f.lead_title}</small></td>
                            <td><i class="bx bx-user me-1 text-muted"></i>${f.staff_name}</td>
                            <td><strong class="text-primary">${f.next_followup_date}</strong></td>
                            <td>${stBadge}</td>
                            <td><small>${f.remarks}</small></td>
                        </tr>
                    `;
                });
                $('#cdm_followups_tbody').html(fuHtml);
                initCdmDataTable('#cdm_followups_table');

                // 6. Credit Requests Tab (only rendered on Customer List modal)
                if ($('#cdm_credit_requests_table').length) {
                    let creditRequests = d.credit_requests || [];
                    let crHtml = '';
                    creditRequests.forEach(function (cr, idx) {
                        let stLower = (cr.status || '').toLowerCase();
                        let stBadge = '<span class="badge bg-label-warning">' + (cr.status || 'Pending') + '</span>';
                        if (stLower.includes('credit added') || stLower.includes('approved')) {
                            stBadge = '<span class="badge bg-label-success">' + cr.status + '</span>';
                        } else if (stLower.includes('reject')) {
                            stBadge = '<span class="badge bg-label-danger">' + cr.status + '</span>';
                        } else if (stLower.includes('forward')) {
                            stBadge = '<span class="badge bg-label-info">' + cr.status + '</span>';
                        }

                        let typeBadge = cr.type_label === 'Estimate Credit'
                            ? '<span class="badge bg-label-info">Estimate Credit</span>'
                            : '<span class="badge bg-label-primary">Direct Credit</span>';

                        crHtml += `
                            <tr>
                                <td class="text-center">${idx + 1}</td>
                                <td><small class="text-muted">${cr.created_at}</small></td>
                                <td>${typeBadge}</td>
                                <td><span class="badge bg-label-info">${cr.requirement_name}</span></td>
                                <td><small class="text-muted">${cr.source_name}</small></td>
                                <td><strong class="text-success">${cr.credit_amount}</strong></td>
                                <td>${stBadge}</td>
                                <td><i class="bx bx-user me-1 text-muted"></i>${cr.requester_name}</td>
                            </tr>
                        `;
                    });
                    $('#cdm_credit_requests_tbody').html(crHtml);
                    initCdmDataTable('#cdm_credit_requests_table');
                }

                $('#cdm_loading').addClass('d-none');
                $('#cdm_content').removeClass('d-none');

                // Adjust DataTable column widths now that content is visible
                setTimeout(function () {
                    if ($.fn.dataTable) {
                        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                    }
                }, 100);
            },
            error: function () {
                $('#cdm_loading').html('<div class="alert alert-danger m-3 py-2"><i class="bx bx-error-circle me-1"></i>Failed to fetch customer details. Please try again.</div>');
            }
        });
    });
});
