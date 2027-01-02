$(document).ready(function () {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Initialize Select2 Search for Lead Filter Customer Dropdown
    if ($('#lead_filter_customer_id').length && $.fn.select2) {
        $('#lead_filter_customer_id').select2({
            placeholder: '-- All Customers --',
            allowClear: true,
            width: '100%'
        });
    }

    function initDealerSelect2($el, dropdownParentSelector) {
        if (!$el.length || !$.fn.select2) return;
        let opts = {
            placeholder: dropdownParentSelector ? '-- Direct / Search Dealer --' : '-- All Dealers --',
            allowClear: true,
            width: '100%',
            ajax: {
                url: APP_URL + '/admin/dealers/search',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term || '' };
                },
                processResults: function (res) {
                    return { results: res.data || [] };
                }
            }
        };
        if (dropdownParentSelector) {
            opts.dropdownParent = $(dropdownParentSelector);
        }
        $el.select2(opts);
    }
    initDealerSelect2($('#add_lead_dealer_id'), '#addLeadModal');
    initDealerSelect2($('#edit_lead_dealer_id'), '#editLeadModal');
    initDealerSelect2($('#lead_filter_dealer_id'), null);

    let leadTableColumns = [
        {
            data: null,
            className: 'text-center',
            render: function (data, type, row, meta) {
                return meta.row + 1;
            }
        }
    ];

    if (window.configuredLeadColumns && window.configuredLeadColumns.length > 0) {
        window.configuredLeadColumns.forEach(function (col) {
            let key = col.key;
            if (key === 'lead_title') {
                leadTableColumns.push({
                    data: 'lead_title',
                    render: function (data, type, row) {
                        let dealerBadge = '';
                        if (row.dealer && row.dealer.name) {
                            let isPrime = row.dealer.dealer_type === 'prime_dealer';
                            let cls = isPrime ? 'bg-label-warning' : 'bg-label-info';
                            dealerBadge = `<br><span class="badge ${cls} mt-1" style="font-size: 10px;"><i class="bx bx-store me-1"></i>${row.dealer.name}${isPrime ? ' [Prime]' : ''}</span>`;
                        }
                        if (type !== 'display') return (data || '') + (row.dealer ? ' (' + row.dealer.name + ')' : '');
                        let isQualityLead = !!row.is_quality_lead;
                        let starCls = isQualityLead ? 'bxs-star text-warning' : 'bx-star text-muted';
                        let starTitle = isQualityLead ? 'Unmark Quality Lead' : 'Mark as Quality Lead';
                        let starBtn = `<button type="button" class="btn btn-sm p-0 border-0 bg-transparent me-1 btn-toggle-quality-lead" data-id="${row.lead_id}" title="${starTitle}"><i class="bx ${starCls} fs-5 align-middle"></i></button>`;
                        return `${starBtn}<strong>${data}</strong>${dealerBadge}`;
                    }
                });
            } else if (key === 'customer') {
                leadTableColumns.push({
                    data: 'customer',
                    render: function (data, type, row) {
                        let name = row.customer_name || (data ? data.name : null);
                        let mobile = row.mobile || (data ? data.mobile : null);
                        let customerId = row.customer_id || (data ? data.customer_id : null);
                        if (!name && !mobile) return type !== 'display' ? 'N/A' : '<span class="text-muted">N/A</span>';
                        let mobileDisplay = mobile ? `<br><small class="text-muted"><i class="bx bx-phone me-1"></i>${mobile}</small>` : '';
                        let textDisplay = mobile ? `${name} (${mobile})` : (name || 'N/A');
                        if (type !== 'display') return textDisplay;
                        if (customerId) {
                            return `<div><a href="javascript:void(0);" class="fw-bold text-primary view-customer-details-btn text-decoration-underline" data-customer-id="${customerId}" title="Click to view Customer Call & Sale Closed Details"><i class="bx bx-user me-1"></i>${name || 'Customer'}</a>${mobileDisplay}</div>`;
                        }
                        return `<div><strong>${name || 'N/A'}</strong>${mobileDisplay}</div>`;
                    }
                });
            } else if (key === 'branch') {
                leadTableColumns.push({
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
                leadTableColumns.push({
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
            } else if (key === 'lead_source') {
                leadTableColumns.push({
                    data: 'lead_source',
                    render: function (data, type) {
                        if (!data) return type !== 'display' ? 'N/A' : '<span class="text-muted">N/A</span>';
                        if (type !== 'display') return data.name;
                        return `<span class="badge bg-label-info">${data.name}</span>`;
                    }
                });
            } else if (key === 'lead_stage') {
                leadTableColumns.push({
                    data: 'lead_stage',
                    render: function (data, type, row) {
                        if (type !== 'display') return data ? data.name : 'N/A';
                        let stages = $('#leads-table').data('stages') || [];
                        let currentId = row.lead_stage_id ? String(row.lead_stage_id) : '';
                        let optionsHtml = '<option value="">-- Select --</option>';
                        let foundCurrent = false;
                        stages.forEach(function (stg) {
                            let stgId = String(stg.id);
                            let selected = stgId === currentId ? 'selected' : '';
                            if (selected) foundCurrent = true;
                            optionsHtml += `<option value="${stgId}" ${selected}>${$('<div>').text(stg.name).html()}</option>`;
                        });
                        if (currentId && !foundCurrent && data && data.name) {
                            optionsHtml += `<option value="${currentId}" selected>${$('<div>').text(data.name).html()}</option>`;
                        }
                        return `<select class="form-select form-select-sm quick-lead-stage-select" data-id="${row.lead_id}" data-prev="${currentId}" style="min-width: 145px;">${optionsHtml}</select>`;
                    }
                });
            } else if (key === 'stage_date' || key === 'stage_updated_by') {
                const resolveCurrentStageMeta = (row) => {
                    let sName = (row.lead_stage && row.lead_stage.name) ? String(row.lead_stage.name).toLowerCase() : '';
                    let rawDate = null;
                    let byName = null;
                    if (sName.includes('login')) {
                        rawDate = row.login_date;
                        byName = row.login_user ? row.login_user.name : null;
                    } else if (sName.includes('approved')) {
                        rawDate = row.approved_date;
                        byName = row.approved_user ? row.approved_user.name : null;
                    } else if (sName.includes('dispatched') || sName.includes('debited')) {
                        rawDate = row.dispatched_date;
                        byName = row.dispatched_user ? row.dispatched_user.name : null;
                    } else if (sName.includes('reject') || sName.includes('lost')) {
                        rawDate = row.rejected_date;
                        byName = row.rejected_user ? row.rejected_user.name : null;
                    }
                    let fmtDate = '';
                    if (rawDate) {
                        let p = String(rawDate).substring(0, 10).split('-');
                        fmtDate = p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : String(rawDate);
                    }
                    return { fmtDate, byName };
                };

                if (key === 'stage_date') {
                    leadTableColumns.push({
                        data: null,
                        orderable: false,
                        className: 'col-stage-date',
                        render: function (data, type, row) {
                            let { fmtDate } = resolveCurrentStageMeta(row);
                            if (type !== 'display') return fmtDate || '-';
                            return fmtDate
                                ? `<span class="text-nowrap"><i class="bx bx-calendar me-1 text-muted"></i>${fmtDate}</span>`
                                : '<span class="text-muted">-</span>';
                        }
                    });
                } else {
                    leadTableColumns.push({
                        data: null,
                        orderable: false,
                        className: 'col-stage-by',
                        render: function (data, type, row) {
                            let { byName } = resolveCurrentStageMeta(row);
                            if (type !== 'display') return byName || '-';
                            return byName
                                ? `<span class="badge bg-label-secondary">${$('<div>').text(byName).html()}</span>`
                                : '<span class="text-muted">-</span>';
                        }
                    });
                }
            } else if (key === 'lead_requirement') {
                leadTableColumns.push({
                    data: 'lead_requirement',
                    render: function (data, type) {
                        if (!data) return type !== 'display' ? 'N/A' : '<span class="text-muted">N/A</span>';
                        if (type !== 'display') return data.name;
                        return `<span class="badge bg-label-primary">${data.name}</span>`;
                    }
                });
            } else if (key === 'lost_reason') {
                leadTableColumns.push({
                    data: 'lost_reason',
                    render: function (data, type, row) {
                        if (!data) return type !== 'display' ? '-' : '<span class="text-muted">-</span>';
                        let reason = data.reason || data.name || '-';
                        if (type !== 'display') return reason;
                        let byName = row.rejected_user ? row.rejected_user.name : null;
                        let byHtml = byName ? `<div class="small text-muted mt-1" style="font-size: 0.72rem;">by ${$('<div>').text(byName).html()}</div>` : '';
                        return `<span class="badge bg-label-danger">${$('<div>').text(reason).html()}</span>${byHtml}`;
                    }
                });
            } else if (key === 'priority') {
                leadTableColumns.push({
                    data: 'priority',
                    render: function (data, type) {
                        if (type !== 'display') return (data || '').toUpperCase();
                        let badgeClass = 'bg-label-secondary';
                        if (data === 'urgent') badgeClass = 'bg-label-danger';
                        else if (data === 'high') badgeClass = 'bg-label-warning';
                        else if (data === 'medium') badgeClass = 'bg-label-primary';
                        else if (data === 'low') badgeClass = 'bg-label-info';
                        return `<span class="badge ${badgeClass} text-uppercase">${data}</span>`;
                    }
                });
            } else if (key === 'expected_amount') {
                leadTableColumns.push({
                    data: 'expected_amount',
                    render: function (data, type) {
                        let formatted = data ? `₹${parseFloat(data).toLocaleString('en-IN', { minimumFractionDigits: 2 })}` : '-';
                        if (type !== 'display') return data ? parseFloat(data).toFixed(2) : '-';
                        return data ? formatted : '<span class="text-muted">-</span>';
                    }
                });
            } else if (key === 'assigned_to') {
                leadTableColumns.push({
                    data: 'assigned_user',
                    render: function (data, type) {
                        if (!data) return type !== 'display' ? 'Unassigned' : '<span class="badge bg-label-secondary">Unassigned</span>';
                        return data.name;
                    }
                });
            } else if (key === 'next_followup_date') {
                leadTableColumns.push({
                    data: 'next_followup_date',
                    render: function (data, type) {
                        if (type !== 'display') return data || '-';
                        return data ? `<span class="text-nowrap"><i class="bx bx-calendar me-1"></i>${formatDate(data)}</span>` : '<span class="text-muted">-</span>';
                    }
                });
            } else if (key === 'created_at') {
                leadTableColumns.push({
                    data: 'created_at',
                    className: 'text-center',
                    render: function (data, type) {
                        if (type !== 'display') return data || '-';
                        return data ? `<span class="text-nowrap">${formatDate(data)}</span>` : '<span class="text-muted">-</span>';
                    }
                });
            } else if (key === 'created_by') {
                leadTableColumns.push({
                    data: 'creator',
                    className: 'text-center',
                    render: function (data, type, row) {
                        let creatorName = data && data.name ? data.name : (row.created_by ? 'User #' + row.created_by : 'N/A');
                        if (type !== 'display') return creatorName;
                        return data && data.name ? `<span>${data.name}</span>` : (row.created_by ? `<span class="text-muted">User #${row.created_by}</span>` : '<span class="text-muted">N/A</span>');
                    }
                });
            } else if (key === 'status') {
                leadTableColumns.push({
                    data: 'status',
                    className: 'text-center',
                    render: function (data, type, row) {
                        let statusText = data == 1 ? 'Active' : 'Closed';
                        if (type !== 'display') return statusText;
                        let isChecked = data == 1 ? 'checked' : '';
                        let statusLabel = data == 1 ? '<span class="badge bg-label-success">Active</span>' : '<span class="badge bg-label-secondary">Closed</span>';
                        return `
                            <div class="d-flex align-items-center justify-content-center gap-2">
                                ${statusLabel}
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input btn-toggle-lead-status" type="checkbox" data-id="${row.lead_id}" ${isChecked}>
                                </div>
                            </div>
                        `;
                    }
                });
            } else {
                leadTableColumns.push({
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

    leadTableColumns.push({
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
                        <a class="dropdown-item btn-edit-lead" href="javascript:void(0);" data-id="${row.lead_id}">
                            <i class="bx bx-edit-alt me-1"></i> Edit
                        </a>
                        <a class="dropdown-item text-danger btn-delete-lead" href="javascript:void(0);" data-id="${row.lead_id}" data-title="${row.lead_title}">
                            <i class="bx bx-trash me-1"></i> Delete
                        </a>
                    </div>
                </div>
            `;
        }
    });

    let leadTable = $('#leads-table').DataTable({
        ajax: {
            url: APP_URL + '/admin/leads/data',
            data: function (d) {
                d.filter_type = $('#lead_filter_period').val();
                d.date = $('#lead_filter_date').val();
                d.month = $('#lead_filter_month').val();
                d.start_date = $('#lead_filter_start_date').val();
                d.end_date = $('#lead_filter_end_date').val();
                d.lead_requirement_id = $('#lead_filter_requirement_id').val();
                d.lead_source_id = $('#lead_filter_source_id').val();
                d.lead_stage_id = $('#lead_filter_stage_id').val();
                d.is_quality_lead = $('#lead_filter_quality_only').val();
                d.lost_reason_id = $('#lead_filter_lost_reason_id').val();
                d.customer_id = $('#lead_filter_customer_id').val();
                d.dealer_id = $('#lead_filter_dealer_id').val();
                d.created_by = $('#lead_filter_created_by').val();
                d.status = $('#lead_filter_status').val();
            },
            dataSrc: function (json) {
                if (json.total_leads !== undefined) {
                    $('#kpi_total_leads').text(json.total_leads);
                }
                if (json.staff_created_count !== undefined) {
                    $('#kpi_staff_created_leads').text(json.staff_created_count);
                }
                if (json.stage_counts) {
                    const allCnt = json.stage_counts.all ?? 0;
                    const qCnt = json.stage_counts.quality_leads ?? 0;
                    const byStage = json.stage_counts.by_stage || {};
                    $('.lead-tab-count[data-count-key="all"]').text(allCnt);
                    $('.lead-tab-count[data-count-key="quality_leads"]').text(qCnt);
                    $('.lead-tab-count').not('[data-count-key="all"],[data-count-key="quality_leads"]').each(function () {
                        const key = String($(this).data('count-key'));
                        $(this).text(byStage[key] ?? 0);
                    });
                }
                return json.data || [];
            }
        },
        columns: leadTableColumns,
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
            let inputName = field;
            if (field.indexOf('.') !== -1) {
                let parts = field.split('.');
                inputName = parts[0] + '[' + parts.slice(1).join('][') + ']';
            }
            let input = form.find(`[name="${inputName}"]`);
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

    // Dynamic toggle for Lost Reason and Next Follow-up Date based on Lead Stage
    function handleLeadStageChanges(stageSelect, lostReasonGroup, lostReasonSelect, followupGroup, followupInput) {
        let selectedOption = stageSelect.find('option:selected');
        let stageName = (selectedOption.data('name') || selectedOption.text() || '').toLowerCase().trim();

        let isSaleClosed = stageName.indexOf('sale') !== -1 && stageName.indexOf('close') !== -1;
        let isSharedProposal = stageName.indexOf('shared proposal') !== -1;

        // Lost reason dropdown hide if Sale closed or Shared Proposal
        if (isSaleClosed || isSharedProposal) {
            lostReasonGroup.addClass('d-none');
            lostReasonSelect.val('');
        } else {
            lostReasonGroup.removeClass('d-none');
        }

        // Next followup date hide if Sale closed
        if (isSaleClosed) {
            followupGroup.addClass('d-none');
            followupInput.val('');
        } else {
            followupGroup.removeClass('d-none');
        }
    }

    function submitQuickLeadStage($select, leadId, newStageId, prevStageId, lostReasonId = null) {
        $select.prop('disabled', true);
        let payload = { lead_stage_id: newStageId };
        if (lostReasonId) payload.lost_reason_id = lostReasonId;

        $.ajax({
            url: APP_URL + '/admin/leads/update-stage/' + leadId,
            method: 'POST',
            data: payload,
            success: function (res) {
                if (res.status) {
                    $select.data('prev', String(newStageId));
                    showAlert('success', res.message || 'Lead stage updated.');
                    leadTable.ajax.reload(null, false);
                } else {
                    $select.val(prevStageId);
                    showAlert('danger', res.message || 'Failed to update lead stage.');
                }
            },
            error: function (xhr) {
                $select.val(prevStageId);
                showAlert('danger', xhr.responseJSON?.message || 'Error updating lead stage.');
            },
            complete: function () {
                $select.prop('disabled', false);
            }
        });
    }

    let pendingRejectSelect = null;
    let pendingRejectPrevId = '';

    // Quick Stage Change directly from Leads table dropdown
    $(document).on('change', '.quick-lead-stage-select', function () {
        let $select = $(this);
        let leadId = $select.data('id');
        let newStageId = $select.val();
        let prevStageId = String($select.data('prev') || '');
        let selectedText = String($select.find('option:selected').text() || '').toLowerCase();

        if (!newStageId) {
            $select.val(prevStageId);
            return;
        }

        if (selectedText.includes('reject') || selectedText.includes('lost')) {
            pendingRejectSelect = $select;
            pendingRejectPrevId = prevStageId;
            $('#quick_reject_lead_id').val(leadId);
            $('#quick_reject_stage_id').val(newStageId);
            $('#quick_reject_lost_reason_id').val('');
            $('#quickRejectLeadModal').modal('show');
            return;
        }

        submitQuickLeadStage($select, leadId, newStageId, prevStageId);
    });

    $('#confirmQuickRejectBtn').on('click', function () {
        let leadId = $('#quick_reject_lead_id').val();
        let stageId = $('#quick_reject_stage_id').val();
        let reasonId = $('#quick_reject_lost_reason_id').val();
        if (!reasonId) {
            alert('Please select a Reject / Lost Reason.');
            return;
        }
        let $sel = pendingRejectSelect;
        let prev = pendingRejectPrevId;
        pendingRejectSelect = null;
        $('#quickRejectLeadModal').modal('hide');
        if ($sel) {
            submitQuickLeadStage($sel, leadId, stageId, prev, reasonId);
        }
    });

    $('#quickRejectLeadModal').on('hidden.bs.modal', function () {
        if (pendingRejectSelect) {
            pendingRejectSelect.val(pendingRejectPrevId);
            pendingRejectSelect = null;
        }
    });

    // Attach stage change handlers
    $('#add_lead_stage_id').on('change', function () {
        handleLeadStageChanges(
            $(this),
            $('#add_lost_reason_group'),
            $('#add_lost_reason_id'),
            $('#add_next_followup_group'),
            $('#add_next_followup_date')
        );
    });

    $('#edit_lead_stage_id').on('change', function () {
        handleLeadStageChanges(
            $(this),
            $('#edit_lost_reason_group'),
            $('#edit_lost_reason_id'),
            $('#edit_next_followup_group'),
            $('#edit_lead_next_followup_date')
        );
    });

    // Reset validation errors on modal hide
    $('.modal').on('hidden.bs.modal', function () {
        let form = $(this).find('form');
        if (form.length) {
            clearValidationErrors(form);
        }
    });

    $('#addLeadModal').on('show.bs.modal', function () {
        if (!$('#add_lead_stage_id').val()) {
            let $newOpt = $('#add_lead_stage_id option').filter(function () {
                let t = $(this).text().toLowerCase();
                return t.includes('new') || t.includes('follow');
            }).first();
            if ($newOpt.length) {
                $('#add_lead_stage_id').val($newOpt.val());
            }
        }
        handleLeadStageChanges(
            $('#add_lead_stage_id'),
            $('#add_lost_reason_group'),
            $('#add_lost_reason_id'),
            $('#add_next_followup_group'),
            $('#add_next_followup_date')
        );
    });

    // Add Lead Form Submit
    $('#addLeadForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let submitBtn = $('#addLeadSubmitBtn');
        let spinner = submitBtn.find('.spinner-border');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/leads/store',
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                if (response.status) {
                    $('#addLeadModal').modal('hide');
                    form[0].reset();
                    handleLeadStageChanges(
                        $('#add_lead_stage_id'),
                        $('#add_lost_reason_group'),
                        $('#add_lost_reason_id'),
                        $('#add_next_followup_group'),
                        $('#add_next_followup_date')
                    );
                    leadTable.ajax.reload(null, false);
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

    // Open Edit Lead Modal
    $(document).on('click', '.btn-edit-lead', function () {
        let id = $(this).data('id');
        let form = $('#editLeadForm');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/leads/edit/' + id,
            type: 'GET',
            success: function (response) {
                if (response.status) {
                    let lead = response.data;
                    let cust = lead.customer || {};
                    let custName = lead.customer_name || cust.name || '';
                    let custType = lead.customer_type || cust.customer_type || 'user';
                    let custMobile = lead.mobile || cust.mobile || '';
                    let custEmail = lead.email || cust.email || '';

                    $('#edit_lead_id').val(lead.lead_id);
                    $('#edit_lead_customer_id').val(lead.customer_id || '');
                    $('#edit_lead_customer_name').val(custName);
                    $('#edit_lead_customer_type').val(custType);
                    $('#edit_lead_mobile').val(custMobile);
                    $('#edit_lead_email').val(custEmail);

                    $('#edit_lead_title').val(lead.lead_title);
                    if ($('#edit_lead_dealer_id').length) {
                        $('#edit_lead_dealer_id').empty();
                        if (lead.dealer) {
                            let label = lead.dealer.name + (lead.dealer.dealer_type === 'prime_dealer' ? ' [Prime]' : '');
                            let opt = new Option(label, lead.dealer.id, true, true);
                            $('#edit_lead_dealer_id').append(opt).trigger('change');
                        } else {
                            $('#edit_lead_dealer_id').val(null).trigger('change');
                        }
                    }
                    $('#edit_lead_source_id').val(lead.lead_source_id || '');
                    $('#edit_lead_stage_id').val(lead.lead_stage_id || '');
                    $('#edit_lead_requirement_id').val(lead.lead_requirement_id || '');
                    $('#edit_lost_reason_id').val(lead.lost_reason_id || '');
                    $('#edit_lead_assigned_to').val(lead.assigned_to || '');
                    $('#edit_lead_priority').val(lead.priority);
                    $('#edit_lead_expected_amount').val(lead.expected_amount || '');
                    $('#edit_lead_approved_amount').val(lead.approved_amount ?? '');
                    $('#edit_lead_debited_amount').val(lead.debited_amount ?? '');
                    let $editBankSelect = $('#edit_lead_finance_bank_name');
                    let bankVal = (lead.finance_bank_name || '').trim();
                    $editBankSelect.find('option[data-legacy="1"]').remove();
                    if (bankVal && $editBankSelect.find('option').filter(function () { return $(this).val() === bankVal; }).length === 0) {
                        $editBankSelect.append($('<option>', { value: bankVal, text: bankVal, 'data-legacy': '1' }));
                    }
                    $editBankSelect.val(bankVal);
                    $('#edit_lead_login_amount').val(lead.login_amount ?? '');
                    $('#edit_lead_vehicle_model').val(lead.vehicle_model || '');
                    $('#edit_lead_vehicle_number').val(lead.vehicle_number || '');
                    $('#edit_lead_vehicle_year').val(lead.vehicle_year || '');
                    $('#edit_lead_next_followup_date').val(lead.next_followup_date || '');
                    $('#edit_lead_description').val(lead.description || '');
                    $('#edit_lead_status').val(lead.status);

                    let bIds = lead.branch_ids || (lead.branch_id ? [lead.branch_id] : []);
                    let tIds = lead.team_ids || (lead.team_id ? [lead.team_id] : []);
                    syncLeadOrgOptionsForStaff(
                        $('#edit_lead_assigned_to'),
                        $('#edit_lead_branch_id'),
                        $('#edit_lead_team_id'),
                        bIds,
                        tIds,
                        false
                    );

                    // Trigger stage dynamic visibility in Edit modal
                    handleLeadStageChanges(
                        $('#edit_lead_stage_id'),
                        $('#edit_lost_reason_group'),
                        $('#edit_lost_reason_id'),
                        $('#edit_next_followup_group'),
                        $('#edit_lead_next_followup_date')
                    );

                    // Reset and populate custom fields
                    form.find('[name^="custom_fields["]').val('');
                    form.find('input[type="checkbox"][name^="custom_fields["]').prop('checked', false);

                    if (lead.custom_fields && typeof lead.custom_fields === 'object') {
                        $.each(lead.custom_fields, function (cfKey, cfVal) {
                            let cfInput = form.find(`[name="custom_fields[${cfKey}]"]`);
                            if (cfInput.length) {
                                if (cfInput.is(':checkbox')) {
                                    cfInput.prop('checked', cfVal == 1 || cfVal === true || cfVal === '1');
                                } else {
                                    cfInput.val(cfVal);
                                }
                            }
                        });
                    }

                    $('#editLeadModal').modal('show');
                }
            },
            error: function () {
                showAlert('danger', 'Failed to fetch lead details.');
            }
        });
    });


    // Update Lead Form Submit
    $('#editLeadForm').on('submit', function (e) {
        e.preventDefault();
        let form = $(this);
        let id = $('#edit_lead_id').val();
        let submitBtn = $('#editLeadSubmitBtn');
        let spinner = submitBtn.find('.spinner-border');

        submitBtn.prop('disabled', true);
        spinner.removeClass('d-none');
        clearValidationErrors(form);

        $.ajax({
            url: APP_URL + '/admin/leads/update/' + id,
            type: 'POST',
            data: form.serialize(),
            success: function (response) {
                if (response.status) {
                    $('#editLeadModal').modal('hide');
                    leadTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    showValidationErrors(form, xhr.responseJSON.errors);
                } else {
                    showAlert('danger', 'An error occurred while updating lead.');
                }
            },
            complete: function () {
                submitBtn.prop('disabled', false);
                spinner.addClass('d-none');
            }
        });
    });

    // Open Delete Confirmation Modal
    let deleteLeadId = null;
    $(document).on('click', '.btn-delete-lead', function () {
        deleteLeadId = $(this).data('id');
        let title = $(this).data('title');
        $('#delete_lead_title').text(title);
        $('#deleteLeadModal').modal('show');
    });

    // Confirm Delete Lead
    $('#confirmDeleteLeadBtn').on('click', function () {
        if (!deleteLeadId) return;

        let btn = $(this);
        btn.prop('disabled', true);

        $.ajax({
            url: APP_URL + '/admin/leads/delete/' + deleteLeadId,
            type: 'DELETE',
            success: function (response) {
                if (response.status) {
                    $('#deleteLeadModal').modal('hide');
                    leadTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function () {
                showAlert('danger', 'Failed to delete lead.');
            },
            complete: function () {
                btn.prop('disabled', false);
                deleteLeadId = null;
            }
        });
    });

    // Toggle Status
    $(document).on('change', '.btn-toggle-lead-status', function () {
        let id = $(this).data('id');
        let checkbox = $(this);

        $.ajax({
            url: APP_URL + '/admin/leads/change-status/' + id,
            type: 'POST',
            success: function (response) {
                if (response.status) {
                    leadTable.ajax.reload(null, false);
                    showAlert('success', response.message);
                }
            },
            error: function () {
                checkbox.prop('checked', !checkbox.is(':checked'));
                showAlert('danger', 'Failed to update status.');
            }
        });
    });

    // Period Toggle Buttons
    $('.btn-lead-period').on('click', function () {
        $('.btn-lead-period').removeClass('active');
        $(this).addClass('active');

        let period = $(this).data('period');
        $('#lead_filter_period').val(period);
        $('.lead-filter-date-group').addClass('d-none');

        if (period === 'daily') {
            $('#lead_group_daily').removeClass('d-none');
        } else if (period === 'weekly') {
            $('#lead_group_custom_start').removeClass('d-none');
        } else if (period === 'monthly') {
            $('#lead_group_monthly').removeClass('d-none');
        } else if (period === 'custom') {
            $('#lead_group_custom_start').removeClass('d-none');
            $('#lead_group_custom_end').removeClass('d-none');
        }

        leadTable.ajax.reload();
    });

    function syncLeadStageTabs(stageId, qualityOnly = null) {
        const target = stageId !== undefined && stageId !== null ? String(stageId) : '';
        const qOnly = qualityOnly !== null ? String(qualityOnly) : String($('#lead_filter_quality_only').val() || '');
        const isQualityTab = qOnly === '1';
        let activeTabText = '';
        $('.lead-stage-tab').each(function () {
            const btnStage = String($(this).data('stage-id') ?? '');
            const btnQ = String($(this).data('quality-only') ?? '0') === '1';
            const isActive = isQualityTab ? btnQ : (!btnQ && btnStage === target);
            $(this).toggleClass('active', isActive).attr('aria-selected', isActive ? 'true' : 'false');
            const badge = $(this).find('.lead-tab-count');
            if (isActive) {
                $(this).removeClass('border');
                badge.removeClass('bg-label-secondary bg-label-warning').addClass('bg-white text-primary');
                activeTabText = $(this).clone().children().remove().end().text().trim().toLowerCase();
            } else {
                $(this).addClass('border');
                badge.removeClass('bg-white text-primary').addClass(btnQ ? 'bg-label-warning' : 'bg-label-secondary');
            }
        });

        // Update column headers to match the active stage tab
        let dateHdr = 'Stage Date';
        let byHdr = 'Stage Updated By';
        if (activeTabText.includes('login')) {
            dateHdr = 'Login Date';
            byHdr = 'Login By';
        } else if (activeTabText.includes('approved')) {
            dateHdr = 'Approved Date';
            byHdr = 'Approved By';
        } else if (activeTabText.includes('dispatched') || activeTabText.includes('debited')) {
            dateHdr = 'Dispatched Date';
            byHdr = 'Dispatched By';
        } else if (activeTabText.includes('reject') || activeTabText.includes('lost')) {
            dateHdr = 'Rejected Date';
            byHdr = 'Rejected By';
        }
        $('#leads-table thead th.col-stage-date').text(dateHdr);
        $('#leads-table thead th.col-stage-by').text(byHdr);
    }

    // Sync tabs on initial load if ?lead_stage_id= is pre-selected
    syncLeadStageTabs($('#lead_filter_stage_id').val());

    // Top Stage Tabs Click -> sync dropdown & reload DataTable
    $(document).on('click', '.lead-stage-tab', function () {
        const isQuality = String($(this).data('quality-only') ?? '0') === '1';
        const stageId = isQuality ? '' : String($(this).data('stage-id') ?? '');
        $('#lead_filter_quality_only').val(isQuality ? '1' : '');
        $('#lead_filter_stage_id').val(stageId);
        syncLeadStageTabs(stageId, isQuality ? '1' : '');
        leadTable.ajax.reload();
    });

    // Toggle Quality Lead star
    $(document).on('click', '.btn-toggle-quality-lead', function () {
        let id = $(this).data('id');
        $.post(APP_URL + '/admin/leads/toggle-quality/' + id)
            .done(function (res) {
                if (res.status) {
                    showAlert('success', res.message || 'Quality Lead status updated.');
                    leadTable.ajax.reload(null, false);
                }
            })
            .fail(function (xhr) {
                showAlert('danger', xhr.responseJSON?.message || 'Failed to update Quality Lead.');
            });
    });

    // Stage Filter Dropdown Change -> sync top tabs & reload DataTable
    $('#lead_filter_stage_id').on('change', function () {
        $('#lead_filter_quality_only').val('');
        syncLeadStageTabs($(this).val(), '');
        leadTable.ajax.reload();
    });

    // Lead Filter Form Submit
    $('#leadFilterForm').on('submit', function (e) {
        e.preventDefault();
        syncLeadStageTabs($('#lead_filter_stage_id').val());
        leadTable.ajax.reload();
    });

    // Reset Lead Filters
    $('#resetLeadFilterBtn').on('click', function () {
        $('#leadFilterForm')[0].reset();
        $('.btn-lead-period').removeClass('active');
        $('.btn-lead-period[data-period="all"]').addClass('active');
        $('#lead_filter_period').val('all');
        $('#lead_filter_quality_only').val('');
        $('#lead_filter_requirement_id').val('');
        $('#lead_filter_source_id').val('');
        $('#lead_filter_stage_id').val('');
        syncLeadStageTabs('', '');
        $('#lead_filter_lost_reason_id').val('');
        $('#lead_filter_customer_id').val('').trigger('change');
        $('#lead_filter_dealer_id').val(null).trigger('change');
        $('#lead_filter_created_by').val('');
        $('#lead_filter_status').val('');
        $('.lead-filter-date-group').addClass('d-none');
        leadTable.ajax.reload();
    });

    // KPI Card Click Handlers
    $('#kpi_card_total_leads').on('click', function () {
        $('#resetLeadFilterBtn').click();
    });

    // Helper to dynamically load teams for lead branch select element (supports single ID or array of IDs)
    function loadTeamsForLeadSelect(branchId, targetSelect, selectedTeamIds = []) {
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
        });
    }

    // Initialize Select2 on modal open for add/edit lead multiple dropdowns
    $('#addLeadModal').on('shown.bs.modal', function () {
        $('#add_lead_branch_id').select2({
            dropdownParent: $('#addLeadModal'),
            placeholder: 'Select Branch(es)',
            allowClear: true,
            width: '100%'
        });
        $('#add_lead_team_id').select2({
            dropdownParent: $('#addLeadModal'),
            placeholder: 'Select Team(s)',
            allowClear: true,
            width: '100%'
        });
    });

    $('#editLeadModal').on('shown.bs.modal', function () {
        $('#edit_lead_branch_id').select2({
            dropdownParent: $('#editLeadModal'),
            placeholder: 'Select Branch(es)',
            allowClear: true,
            width: '100%'
        });
        $('#edit_lead_team_id').select2({
            dropdownParent: $('#editLeadModal'),
            placeholder: 'Select Team(s)',
            allowClear: true,
            width: '100%'
        });
    });

    function syncLeadOrgOptionsForStaff(staffSelect, branchSelect, teamSelect, selectedBranchIds = [], selectedTeamIds = [], autoSelect = true) {
        let staffId = staffSelect.val();
        let selectedOption = staffSelect.find('option:selected');
        let bStr = (Array.isArray(selectedBranchIds) ? selectedBranchIds : (selectedBranchIds ? [selectedBranchIds] : [])).map(String);
        let tStr = (Array.isArray(selectedTeamIds) ? selectedTeamIds : (selectedTeamIds ? [selectedTeamIds] : [])).map(String);

        if (!staffId) {
            let bOpts = '';
            (window.allLeadBranches || []).forEach(b => {
                let sel = bStr.includes(String(b.id)) ? 'selected' : '';
                bOpts += `<option value="${b.id}" ${sel}>${b.name} (${b.code || ''})</option>`;
            });
            branchSelect.html(bOpts).trigger('change.select2');
            loadTeamsForLeadSelect(branchSelect.val() || [], teamSelect, tStr);
            return;
        }

        let staffBranches = selectedOption.data('branches') || [];
        let staffTeams = selectedOption.data('teams') || [];

        if (typeof staffBranches === 'string') {
            try { staffBranches = JSON.parse(staffBranches); } catch (e) { staffBranches = []; }
        }
        if (typeof staffTeams === 'string') {
            try { staffTeams = JSON.parse(staffTeams); } catch (e) { staffTeams = []; }
        }

        let bOpts = '';
        let autoBranchIds = [];
        staffBranches.forEach(b => {
            autoBranchIds.push(String(b.id));
            let sel = bStr.includes(String(b.id)) ? 'selected' : '';
            bOpts += `<option value="${b.id}" ${sel}>${b.name}${b.code ? ' (' + b.code + ')' : ''}</option>`;
        });
        branchSelect.html(bOpts);
        let finalBranchIds = bStr.length > 0 ? bStr.filter(id => autoBranchIds.includes(id)) : (autoSelect ? autoBranchIds : []);
        branchSelect.val(finalBranchIds).trigger('change.select2');

        let tOpts = '';
        let autoTeamIds = [];
        staffTeams.forEach(t => {
            if (finalBranchIds.length === 0 || !t.branch_id || finalBranchIds.includes(String(t.branch_id))) {
                autoTeamIds.push(String(t.id));
                let sel = tStr.includes(String(t.id)) ? 'selected' : '';
                tOpts += `<option value="${t.id}" data-branch="${t.branch_id || ''}" ${sel}>${t.name}${t.code ? ' (' + t.code + ')' : ''}</option>`;
            }
        });
        teamSelect.html(tOpts);
        let finalTeamIds = tStr.length > 0 ? tStr.filter(id => autoTeamIds.includes(id)) : (autoSelect ? autoTeamIds : []);
        teamSelect.val(finalTeamIds).trigger('change.select2');
    }

    $('#add_lead_assigned_to').on('change', function () {
        syncLeadOrgOptionsForStaff($(this), $('#add_lead_branch_id'), $('#add_lead_team_id'), [], [], true);
    });

    $('#edit_lead_assigned_to').on('change', function () {
        syncLeadOrgOptionsForStaff($(this), $('#edit_lead_branch_id'), $('#edit_lead_team_id'), [], [], true);
    });

    $('#add_lead_branch_id').on('change', function() {
        let val = $(this).val();
        if ($('#add_lead_assigned_to').val()) {
            syncLeadOrgOptionsForStaff($('#add_lead_assigned_to'), $('#add_lead_branch_id'), $('#add_lead_team_id'), val || [], $('#add_lead_team_id').val() || [], false);
            return;
        }
        loadTeamsForLeadSelect(val, $('#add_lead_team_id'), $('#add_lead_team_id').val() || []);
    });

    $('#edit_lead_branch_id').on('change', function() {
        let val = $(this).val();
        if ($('#edit_lead_assigned_to').val()) {
            syncLeadOrgOptionsForStaff($('#edit_lead_assigned_to'), $('#edit_lead_branch_id'), $('#edit_lead_team_id'), val || [], $('#edit_lead_team_id').val() || [], false);
            return;
        }
        loadTeamsForLeadSelect(val, $('#edit_lead_team_id'), $('#edit_lead_team_id').val() || []);
    });
});
