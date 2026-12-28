$(document).ready(function () {
    if (!$('#finance-banks-table').length) return;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    let bankTable = $('#finance-banks-table').DataTable({
        ajax: {
            url: APP_URL + '/admin/finance-banks/data',
            dataSrc: 'data'
        },
        columns: [
            {
                data: null,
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
                data: 'status',
                render: function (data, type, row) {
                    let statusText = data == 1 ? 'Active' : 'Inactive';
                    if (type !== 'display') return statusText;
                    let isChecked = data == 1 ? 'checked' : '';
                    let statusLabel = data == 1
                        ? '<span class="badge bg-label-success">Active</span>'
                        : '<span class="badge bg-label-secondary">Inactive</span>';
                    return `
                        <div class="d-flex align-items-center gap-2">
                            ${statusLabel}
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input btn-toggle-finance-bank-status" type="checkbox" data-id="${row.id}" ${isChecked}>
                            </div>
                        </div>
                    `;
                }
            },
            {
                data: null,
                orderable: false,
                render: function (data, type, row) {
                    let safeName = $('<div>').text(row.name || '').html();
                    return `
                        <div class="dropdown">
                            <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                <i class="bx bx-dots-vertical-rounded"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a class="dropdown-item btn-edit-finance-bank" href="javascript:void(0);" data-id="${row.id}">
                                    <i class="bx bx-edit-alt me-1"></i> Edit
                                </a>
                                <a class="dropdown-item text-danger btn-delete-finance-bank" href="javascript:void(0);" data-id="${row.id}" data-name="${safeName}">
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
        ordering: false
    });

    function showBankAlert(type, message) {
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

    function clearBankErrors(formSelector) {
        $(formSelector).find('.is-invalid').removeClass('is-invalid');
        $(formSelector).find('.invalid-feedback').text('');
    }

    $('#addFinanceBankForm').on('submit', function (e) {
        e.preventDefault();
        clearBankErrors('#addFinanceBankForm');
        let $btn = $('#addFinanceBankSubmitBtn');
        $btn.prop('disabled', true).find('.spinner-border').removeClass('d-none');

        $.ajax({
            url: APP_URL + '/admin/finance-banks/store',
            method: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                $('#addFinanceBankModal').modal('hide');
                $('#addFinanceBankForm')[0].reset();
                bankTable.ajax.reload(null, false);
                showBankAlert('success', res.message || 'Finance / Bank added successfully.');
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    $.each(xhr.responseJSON.errors, function (field, msgs) {
                        let $input = $('#addFinanceBankForm [name="' + field + '"]');
                        $input.addClass('is-invalid');
                        $input.siblings('.invalid-feedback').text(msgs[0]);
                    });
                } else {
                    showBankAlert('danger', xhr.responseJSON?.message || 'Failed to add Finance / Bank.');
                }
            },
            complete: function () {
                $btn.prop('disabled', false).find('.spinner-border').addClass('d-none');
            }
        });
    });

    $(document).on('click', '.btn-edit-finance-bank', function () {
        let id = $(this).data('id');
        clearBankErrors('#editFinanceBankForm');
        $.get(APP_URL + '/admin/finance-banks/edit/' + id, function (res) {
            if (res.status && res.data) {
                $('#edit_finance_bank_id').val(res.data.id);
                $('#edit_finance_bank_name').val(res.data.name);
                $('#edit_finance_bank_status').val(res.data.status);
                $('#editFinanceBankModal').modal('show');
            }
        });
    });

    $('#editFinanceBankForm').on('submit', function (e) {
        e.preventDefault();
        clearBankErrors('#editFinanceBankForm');
        let id = $('#edit_finance_bank_id').val();
        let $btn = $('#editFinanceBankSubmitBtn');
        $btn.prop('disabled', true).find('.spinner-border').removeClass('d-none');

        $.ajax({
            url: APP_URL + '/admin/finance-banks/update/' + id,
            method: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                $('#editFinanceBankModal').modal('hide');
                bankTable.ajax.reload(null, false);
                showBankAlert('success', res.message || 'Finance / Bank updated successfully.');
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    $.each(xhr.responseJSON.errors, function (field, msgs) {
                        let $input = $('#editFinanceBankForm [name="' + field + '"]');
                        $input.addClass('is-invalid');
                        $input.siblings('.invalid-feedback').text(msgs[0]);
                    });
                } else {
                    showBankAlert('danger', xhr.responseJSON?.message || 'Failed to update Finance / Bank.');
                }
            },
            complete: function () {
                $btn.prop('disabled', false).find('.spinner-border').addClass('d-none');
            }
        });
    });

    $(document).on('change', '.btn-toggle-finance-bank-status', function () {
        let id = $(this).data('id');
        $.post(APP_URL + '/admin/finance-banks/change-status/' + id, function (res) {
            bankTable.ajax.reload(null, false);
            showBankAlert('success', res.message || 'Status updated.');
        });
    });

    let deleteBankId = null;
    $(document).on('click', '.btn-delete-finance-bank', function () {
        deleteBankId = $(this).data('id');
        $('#delete_finance_bank_name').text($(this).data('name'));
        $('#deleteFinanceBankModal').modal('show');
    });

    $('#confirmDeleteFinanceBankBtn').on('click', function () {
        if (!deleteBankId) return;
        $.ajax({
            url: APP_URL + '/admin/finance-banks/delete/' + deleteBankId,
            method: 'DELETE',
            success: function (res) {
                $('#deleteFinanceBankModal').modal('hide');
                bankTable.ajax.reload(null, false);
                showBankAlert('success', res.message || 'Finance / Bank deleted.');
            },
            error: function (xhr) {
                showBankAlert('danger', xhr.responseJSON?.message || 'Failed to delete Finance / Bank.');
            }
        });
    });
});
