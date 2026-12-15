$(document).ready(function () {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    function calcAddTax() {
        let amt = parseFloat($('#add_amount').val()) || 0;
        let taxPct = parseFloat($('#add_tax_percentage').val()) || 0;
        let taxAmt = (amt * taxPct) / 100;
        let total = amt + taxAmt;
        $('#add_tax_amount').val(taxAmt.toFixed(2));
        $('#add_total_amount').val(total.toFixed(2));
    }

    function calcEditTax() {
        let amt = parseFloat($('#edit_amount').val()) || 0;
        let taxPct = parseFloat($('#edit_tax_percentage').val()) || 0;
        let taxAmt = (amt * taxPct) / 100;
        let total = amt + taxAmt;
        $('#edit_tax_amount').val(taxAmt.toFixed(2));
        $('#edit_total_amount').val(total.toFixed(2));
    }

    $('#add_amount, #add_tax_percentage').on('input change', calcAddTax);
    $('#edit_amount, #edit_tax_percentage').on('input change', calcEditTax);

    let paymentTable = $('#payments-table').DataTable({
        ajax: {
            url: APP_URL + '/admin/payments/data',
            data: function (d) {
                d.filter_type = $('#payment_filter_period').val();
                d.date = $('#payment_filter_date').val();
                d.month = $('#payment_filter_month').val();
                d.start_date = $('#payment_filter_start_date').val();
                d.end_date = $('#payment_filter_end_date').val();
                d.lead_requirement_id = $('#payment_filter_lead_requirement_id').val();
            },
            dataSrc: 'data'
        },
        columns: (function () {
            const cols = [
                {
                    data: null,
                    render: function (data, type, row, meta) {
                        return meta.row + 1;
                    }
                }
            ];

            const standardRenderers = {
                customer: {
                    data: 'customer.name',
                    defaultContent: 'N/A',
                    render: function (data, type) {
                        if (type !== 'display') return data || '';
                        return `<strong>${data || 'N/A'}</strong>`;
                    }
                },
                lead_requirement: {
                    data: null,
                    render: function (data, type, row) {
                        let reqName = (row.lead_requirement && row.lead_requirement.name) ? row.lead_requirement.name : ((row.leadRequirement && row.leadRequirement.name) ? row.leadRequirement.name : ((row.lead_source && row.lead_source.name) ? row.lead_source.name : ((row.leadSource && row.leadSource.name) ? row.leadSource.name : 'N/A')));
                        if (type !== 'display') return reqName;
                        return reqName !== 'N/A' ? `<strong>${reqName}</strong>` : '<span class="text-muted">N/A</span>';
                    }
                },
                amount: {
                    data: 'amount',
                    render: function (val, type) {
                        if (type !== 'display') return val;
                        return '₹' + parseFloat(val || 0).toFixed(2);
                    }
                },
                tax_percentage: {
                    data: 'tax_percentage',
                    render: function (val, type) {
                        if (type !== 'display') return val;
                        return parseFloat(val || 0) + '%';
                    }
                },
                tax_amount: {
                    data: 'tax_amount',
                    render: function (val, type) {
                        if (type !== 'display') return val;
                        return '₹' + parseFloat(val || 0).toFixed(2);
                    }
                },
                total_amount: {
                    data: 'total_amount',
                    render: function (val, type) {
                        if (type !== 'display') return val;
                        return '<strong class="text-success">₹' + parseFloat(val || 0).toFixed(2) + '</strong>';
                    }
                },
                payment_method: { data: 'payment_method' },
                payment_date: {
                    data: 'payment_date',
                    render: function (data, type) {
                        if (!data) return type === 'display' ? '<span class="text-muted">N/A</span>' : '';
                        if (type !== 'display') return data;
                        return formatDate(data);
                    }
                },
                tax_number: {
                    data: 'tax_number',
                    render: function (val) { return val || '-'; }
                },
                created_by: {
                    data: 'creator.name',
                    defaultContent: '-',
                    render: function (val) { return val || '-'; }
                }
            };

            if (Array.isArray(window.visiblePaymentColumns) && window.visiblePaymentColumns.length > 0) {
                window.visiblePaymentColumns.forEach(function (col) {
                    if (col.type === 'standard' && standardRenderers[col.key]) {
                        cols.push(standardRenderers[col.key]);
                    } else if (col.type === 'custom') {
                        cols.push({
                            data: null,
                            render: function (data, type, row) {
                                let val = (row.custom_fields && row.custom_fields[col.key] !== undefined) ? row.custom_fields[col.key] : '-';
                                if (Array.isArray(val)) val = val.join(', ');
                                return (val !== null && val !== '') ? val : '-';
                            }
                        });
                    }
                });
            } else {
                ['customer', 'lead_requirement', 'amount', 'tax_percentage', 'tax_amount', 'total_amount', 'payment_method', 'payment_date'].forEach(k => cols.push(standardRenderers[k]));
            }

            cols.push({
                data: 'payment_screenshot',
                render: function (src, type) {
                    if (!src) return '<span class="text-muted">No Proof</span>';
                    if (type !== 'display') return src;
                    let url = APP_URL + '/' + src;
                    return `<button class="btn btn-sm btn-outline-info preview-btn" data-url="${url}"><i class="bx bx-image me-1"></i> View Proof</button>`;
                }
            });
            cols.push({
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
                                <a class="dropdown-item btn-edit-payment text-primary" href="javascript:void(0);" data-id="${row.payment_id}">
                                    <i class="bx bx-edit-alt me-1"></i> Edit
                                </a>
                                <a class="dropdown-item text-danger btn-delete-payment" href="javascript:void(0);" data-id="${row.payment_id}">
                                    <i class="bx bx-trash me-1"></i> Delete
                                </a>
                            </div>
                        </div>
                    `;
                }
            });
            return cols;
        })(),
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
            let input = form.find(`[name="${field}"]`);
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

    $('#addPaymentModal').on('shown.bs.modal', function () {
        if ($('#add_customer_id').hasClass('select2-hidden-accessible')) {
            $('#add_customer_id').select2('destroy');
        }
        $('#add_customer_id').select2({
            dropdownParent: $('#addPaymentModal'),
            placeholder: '-- Select Customer --',
            allowClear: true,
            width: '100%'
        });
    });

    $('#addPaymentModal').on('hidden.bs.modal', function () {
        if ($('#add_customer_id').hasClass('select2-hidden-accessible')) {
            $('#add_customer_id').val('').trigger('change');
        }
    });

    $('#editPaymentModal').on('shown.bs.modal', function () {
        if ($('#edit_customer_id').hasClass('select2-hidden-accessible')) {
            $('#edit_customer_id').select2('destroy');
        }
        $('#edit_customer_id').select2({
            dropdownParent: $('#editPaymentModal'),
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

    // Add Payment Form Submit
    $('#addPaymentForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let formData = new FormData(this);
        let submitBtn = form.find('button[type="submit"]');

        submitBtn.prop('disabled', true);
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/payments/store',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (response) {
                if (response.status) {
                    $('#addPaymentModal').modal('hide');
                    form[0].reset();
                    paymentTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', xhr.responseJSON?.message || 'Error saving payment record.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
            }
        });
    });

    // Open Edit Payment Modal
    $(document).on('click', '.btn-edit-payment', function () {
        let id = $(this).data('id');
        let form = $('#editPaymentForm');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/payments/edit/' + id,
            type: 'GET',
            success: function (response) {
                if (response.status) {
                    let payment = response.data;
                    $('#edit_payment_id').val(payment.payment_id);
                    if (payment.customer_id && $('#edit_customer_id option[value="' + payment.customer_id + '"]').length === 0 && payment.customer) {
                        let label = payment.customer.name + (payment.customer.mobile ? ' (' + payment.customer.mobile + ')' : '');
                        $('#edit_customer_id').append(new Option(label, payment.customer_id, true, true));
                    }
                    $('#edit_customer_id').val(payment.customer_id).trigger('change');
                    $('#edit_lead_requirement_id').val(payment.lead_requirement_id || '');
                    $('#edit_amount').val(payment.amount);
                    $('#edit_tax_percentage').val(payment.tax_percentage);
                    $('#edit_tax_amount').val(payment.tax_amount);
                    $('#edit_total_amount').val(payment.total_amount);
                    $('#edit_payment_method').val(payment.payment_method);
                    if (payment.payment_date) {
                        let pDate = payment.payment_date.split('T')[0];
                        $('#edit_payment_date').val(pDate);
                    }
                    $('#edit_tax_number').val(payment.tax_number || '');
                    $('#editPaymentForm .cf-input').each(function () {
                        const $el = $(this);
                        const k = $el.data('cf-name');
                        const cf = (payment.custom_fields && typeof payment.custom_fields === 'object') ? payment.custom_fields : {};
                        if ($el.is(':checkbox')) {
                            const arr = Array.isArray(cf[k]) ? cf[k] : (cf[k] ? [cf[k]] : []);
                            $el.prop('checked', arr.includes($el.val()));
                        } else if ($el.is(':radio')) {
                            $el.prop('checked', cf[k] == $el.val());
                        } else {
                            $el.val(cf[k] ?? '');
                        }
                    });

                    $('#editPaymentModal').modal('show');
                }
            },
            error: function (xhr) {
                showAlert('danger', xhr.responseJSON?.message || 'Failed to fetch payment details.');
            }
        });
    });

    // Update Payment Form Submit
    $('#editPaymentForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#edit_payment_id').val();
        let formData = new FormData(this);
        let submitBtn = $('#editPaymentSubmitBtn');

        submitBtn.prop('disabled', true);
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/payments/update/' + id,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (response) {
                if (response.status) {
                    $('#editPaymentModal').modal('hide');
                    paymentTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', xhr.responseJSON?.message || 'Error updating payment record.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
            }
        });
    });

    $(document).on('click', '.preview-btn', function () {
        $('#previewImage').attr('src', $(this).data('url'));
        $('#previewModal').modal('show');
    });

    $(document).on('click', '.btn-delete-payment', function () {
        if (confirm('Delete this payment record?')) {
            let id = $(this).data('id');
            $.ajax({
                url: APP_URL + '/admin/payments/delete/' + id,
                type: 'DELETE',
                success: function (response) {
                    if (response.status) {
                        paymentTable.ajax.reload(null, false);
                        showAlert('success', response.message);
                    }
                },
                error: function () {
                    showAlert('danger', 'Failed to delete payment record.');
                }
            });
        }
    });

    // Period Toggle Buttons
    $('.btn-payment-period').on('click', function () {
        $('.btn-payment-period').removeClass('active');
        $(this).addClass('active');

        let period = $(this).data('period');
        $('#payment_filter_period').val(period);
        $('.payment-filter-date-group').addClass('d-none');

        if (period === 'daily') {
            $('#payment_group_daily').removeClass('d-none');
        } else if (period === 'weekly') {
            $('#payment_group_custom_start').removeClass('d-none');
        } else if (period === 'monthly') {
            $('#payment_group_monthly').removeClass('d-none');
        } else if (period === 'custom') {
            $('#payment_group_custom_start').removeClass('d-none');
            $('#payment_group_custom_end').removeClass('d-none');
        }

        paymentTable.ajax.reload();
    });

    // Payment Filter Form Submit
    $('#paymentFilterForm').on('submit', function (e) {
        e.preventDefault();
        paymentTable.ajax.reload();
    });

    // Trigger table reload when lead requirement dropdown changes
    $('#payment_filter_lead_requirement_id').on('change', function () {
        paymentTable.ajax.reload();
    });

    // Reset Filters
    $('#resetPaymentFilterBtn').on('click', function () {
        $('#paymentFilterForm')[0].reset();
        $('.btn-payment-period').removeClass('active');
        $('.btn-payment-period[data-period="all"]').addClass('active');
        $('#payment_filter_period').val('all');
        $('#payment_filter_lead_requirement_id').val('');
        $('.payment-filter-date-group').addClass('d-none');
        paymentTable.ajax.reload();
    });
});
