$(document).ready(function () {
    if (!$('#dealers-table').length) return;
    const isSuperAdmin = String($('#dealers-table').data('is-super-admin')) === '1';

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    let dealerTable = $('#dealers-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: APP_URL + '/admin/dealers/data',
            type: 'GET',
            data: function (d) {
                d.dealer_type = $('#dealer_filter_type').val();
                d.branch_id = $('#dealer_filter_branch').val();
                d.status = $('#dealer_filter_status').val();
                d.is_quality_dealer = $('#dealer_filter_quality_only').val();
            },
            dataSrc: function (json) {
                if (json.total_dealers !== undefined) {
                    $('#kpi_total_dealers').text(json.total_dealers);
                    $('.dealer-tab-count[data-count-key="all"]').text(json.total_dealers);
                }
                if (json.prime_dealers !== undefined) {
                    $('#kpi_prime_dealers').text(json.prime_dealers);
                    $('.dealer-tab-count[data-count-key="prime"]').text(json.prime_dealers);
                }
                if (json.regular_dealers !== undefined) {
                    $('#kpi_regular_dealers').text(json.regular_dealers);
                    $('.dealer-tab-count[data-count-key="regular"]').text(json.regular_dealers);
                }
                if (json.quality_dealers !== undefined) {
                    $('.dealer-tab-count[data-count-key="quality"]').text(json.quality_dealers);
                }
                return json.data || [];
            }
        },
        columns: [
            {
                data: null,
                orderable: false,
                className: 'text-center',
                render: function (data, type, row, meta) {
                    return (meta.settings._iDisplayStart || 0) + meta.row + 1;
                }
            },
            {
                data: 'name',
                render: function (data, type, row) {
                    if (type !== 'display') return data || '';
                    let isQuality = !!row.is_quality_dealer;
                    let qIcon = isQuality ? 'bxs-star text-warning' : 'bx-star text-muted';
                    let qTitle = isQuality ? 'Unmark Quality Dealer' : 'Mark as Quality Dealer';
                    let qBtn = `<button type="button" class="btn btn-sm p-0 border-0 bg-transparent me-1 btn-toggle-quality-dealer" data-id="${row.id}" title="${qTitle}"><i class="bx ${qIcon} fs-5 align-middle"></i></button>`;
                    let primeCrown = row.dealer_type === 'prime_dealer'
                        ? '<i class="bx bxs-crown text-warning me-1" title="Prime Dealer"></i>'
                        : '';
                    return `${qBtn}${primeCrown}<strong>${data || '-'}</strong>`;
                }
            },
            {
                data: 'dealer_type',
                render: function (data, type) {
                    let isPrime = data === 'prime_dealer';
                    if (type !== 'display') return isPrime ? 'Prime Dealer' : 'Dealer';
                    return isPrime
                        ? '<span class="badge bg-label-warning">Prime Dealer</span>'
                        : '<span class="badge bg-label-info">Dealer</span>';
                }
            },
            {
                data: null,
                render: function (data, type, row) {
                    if (type !== 'display') return (row.owner_name || '') + ' ' + (row.mobile || '');
                    let owner = row.owner_name ? `<div>${row.owner_name}</div>` : '';
                    let mob = row.mobile ? `<small class="text-muted"><i class="bx bx-phone me-1"></i>${row.mobile}</small>` : '';
                    return owner + mob || '-';
                }
            },
            { data: 'city', defaultContent: '-' },
            {
                data: 'branch',
                render: function (data) {
                    return data ? data.name : '<span class="text-muted">All</span>';
                }
            },
            {
                data: 'leads_count',
                className: 'text-center',
                render: function (data, type, row) {
                    if (type !== 'display') return data || 0;
                    let html = `<div><span class="badge bg-label-primary">Leads: ${data || 0}</span> <span class="badge bg-label-secondary">Calls: ${row.call_logs_count || 0}</span></div>`;
                    if ((row.today_approved_count || 0) > 0) {
                        html += `<div class="small text-info mt-1">Today Appr: ${row.today_approved_count} (₹${Number(row.today_approved_amount || 0).toLocaleString('en-IN')})</div>`;
                    }
                    if ((row.today_dispatched_count || 0) > 0) {
                        html += `<div class="small text-success mt-1">Today Disp: ${row.today_dispatched_count} (₹${Number(row.today_dispatched_amount || 0).toLocaleString('en-IN')})</div>`;
                    }
                    return html;
                }
            },
            {
                data: 'status',
                className: 'text-center',
                render: function (data) {
                    return Number(data) === 1
                        ? '<span class="badge bg-label-success">Active</span>'
                        : '<span class="badge bg-label-secondary">Inactive</span>';
                }
            },
            {
                data: null,
                orderable: false,
                className: 'text-center',
                render: function (data, type, row) {
                    let isPrime = row.dealer_type === 'prime_dealer';
                    if (!isSuperAdmin && isPrime) {
                        return '<span class="text-muted small">Super Admin Only</span>';
                    }

                    let toggleItem = '';
                    if (isSuperAdmin) {
                        let toggleLabel = isPrime ? 'Change to Normal Dealer' : 'Promote to Prime Dealer';
                        let toggleIcon = isPrime ? 'bx-star text-secondary' : 'bxs-star text-warning';
                        toggleItem = `
                            <a class="dropdown-item btn-toggle-prime" href="javascript:void(0);" data-id="${row.id}">
                                <i class="bx ${toggleIcon} me-1"></i> ${toggleLabel}
                            </a>`;
                    }

                    return `
                        <div class="dropdown">
                            <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                <i class="bx bx-dots-vertical-rounded"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                ${toggleItem}
                                <a class="dropdown-item btn-edit-dealer" href="javascript:void(0);" data-id="${row.id}">
                                    <i class="bx bx-edit-alt me-1 text-primary"></i> Edit
                                </a>
                                <a class="dropdown-item text-danger btn-delete-dealer" href="javascript:void(0);" data-id="${row.id}">
                                    <i class="bx bx-trash me-1"></i> Delete
                                </a>
                            </div>
                        </div>
                    `;
                }
            }
        ],
        layout: {
            topStart: ['pageLength', { buttons: ['copy', 'csv', 'excel', 'pdf', 'print'] }],
            topEnd: 'search',
            bottomStart: 'info',
            bottomEnd: 'paging'
        }
    });

    function syncDealerTabs(dealerType, qualityOnly) {
        const dt = dealerType ? String(dealerType) : '';
        const qOnly = String(qualityOnly || '') === '1';
        $('.dealer-filter-tab').each(function () {
            const btnDt = String($(this).data('dealer-type') ?? '');
            const btnQ = String($(this).data('quality-only') ?? '0') === '1';
            const isActive = qOnly ? btnQ : (!btnQ && btnDt === dt);
            $(this).toggleClass('active', isActive).attr('aria-selected', isActive ? 'true' : 'false');
            const badge = $(this).find('.dealer-tab-count');
            if (isActive) {
                $(this).removeClass('border');
                badge.removeClass('bg-label-secondary bg-label-warning').addClass('bg-white text-primary');
            } else {
                $(this).addClass('border');
                badge.removeClass('bg-white text-primary').addClass(btnQ ? 'bg-label-warning' : 'bg-label-secondary');
            }
        });
    }

    $(document).on('click', '.dealer-filter-tab', function () {
        const dt = String($(this).data('dealer-type') ?? '');
        const qOnly = String($(this).data('quality-only') ?? '0');
        $('#dealer_filter_type').val(dt);
        $('#dealer_filter_quality_only').val(qOnly === '1' ? '1' : '');
        syncDealerTabs(dt, qOnly);
        dealerTable.ajax.reload();
    });

    $(document).on('click', '.btn-toggle-quality-dealer', function () {
        let id = $(this).data('id');
        $.post(APP_URL + '/admin/dealers/toggle-quality/' + id)
            .done(function (res) {
                if (res.status) {
                    dealerTable.ajax.reload(null, false);
                }
            })
            .fail(function (xhr) {
                alert(xhr.responseJSON?.message || 'Failed to update Quality Dealer.');
            });
    });

    $('#applyDealerFilter').on('click', () => {
        syncDealerTabs($('#dealer_filter_type').val(), $('#dealer_filter_quality_only').val());
        dealerTable.ajax.reload();
    });
    $('#resetDealerFilter').on('click', function () {
        $('#dealer_filter_type, #dealer_filter_branch, #dealer_filter_status, #dealer_filter_quality_only').val('');
        syncDealerTabs('', '0');
        dealerTable.ajax.reload();
    });

    $('#kpi_card_all_dealers').on('click', function () {
        $('#dealer_filter_type').val('');
        dealerTable.ajax.reload();
    });
    $('#kpi_card_prime_dealers').on('click', function () {
        $('#dealer_filter_type').val('prime_dealer');
        dealerTable.ajax.reload();
    });
    $('#kpi_card_regular_dealers').on('click', function () {
        $('#dealer_filter_type').val('dealer');
        dealerTable.ajax.reload();
    });

    $('#addDealerForm').on('submit', function (e) {
        e.preventDefault();
        $.post(APP_URL + '/admin/dealers/store', $(this).serialize())
            .done(function (res) {
                if (res.status) {
                    $('#addDealerModal').modal('hide');
                    $('#addDealerForm')[0].reset();
                    dealerTable.ajax.reload();
                }
            })
            .fail(function (xhr) {
                alert(xhr.responseJSON?.message || 'Failed to save dealer.');
            });
    });

    $(document).on('click', '.btn-edit-dealer', function () {
        let id = $(this).data('id');
        $.get(APP_URL + '/admin/dealers/edit/' + id, function (res) {
            if (res.status && res.data) {
                let d = res.data;
                $('#edit_dealer_id').val(d.id);
                $('#edit_dealer_name').val(d.name);
                $('#edit_dealer_type').val(d.dealer_type);
                $('#edit_dealer_owner_name').val(d.owner_name);
                $('#edit_dealer_mobile').val(d.mobile);
                $('#edit_dealer_email').val(d.email);
                $('#edit_dealer_city').val(d.city);
                $('#edit_dealer_branch_id').val(d.branch_id || '');
                $('#edit_dealer_target').val(d.monthly_case_target || 0);
                $('#edit_dealer_status').val(d.status);
                $('#edit_dealer_address').val(d.address);
                $('#editDealerModal').modal('show');
            }
        });
    });

    $('#editDealerForm').on('submit', function (e) {
        e.preventDefault();
        let id = $('#edit_dealer_id').val();
        $.post(APP_URL + '/admin/dealers/update/' + id, $(this).serialize())
            .done(function (res) {
                if (res.status) {
                    $('#editDealerModal').modal('hide');
                    dealerTable.ajax.reload();
                }
            })
            .fail(function (xhr) {
                alert(xhr.responseJSON?.message || 'Failed to update dealer.');
            });
    });

    $(document).on('click', '.btn-toggle-prime', function () {
        let id = $(this).data('id');
        $.post(APP_URL + '/admin/dealers/toggle-prime/' + id, function (res) {
            if (res.status) dealerTable.ajax.reload();
        });
    });

    $(document).on('click', '.btn-delete-dealer', function () {
        if (!confirm('Delete this dealer?')) return;
        let id = $(this).data('id');
        $.ajax({
            url: APP_URL + '/admin/dealers/delete/' + id,
            type: 'DELETE',
            success: function (res) {
                if (res.status) dealerTable.ajax.reload();
            }
        });
    });

    $('#importDealerForm').on('submit', function (e) {
        e.preventDefault();
        let formData = new FormData(this);
        $('#importDealerSubmitBtn').prop('disabled', true).text('Importing...');
        $.ajax({
            url: APP_URL + '/admin/dealers/import',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#importDealerModal').modal('hide');
                $('#importDealerForm')[0].reset();
                alert(res.message || 'Imported successfully.');
                dealerTable.ajax.reload();
            },
            error: function (xhr) {
                alert(xhr.responseJSON?.message || 'Import failed.');
            },
            complete: function () {
                $('#importDealerSubmitBtn').prop('disabled', false).text('Import Now');
            }
        });
    });
});
