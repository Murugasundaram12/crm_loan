/**
 * Proposal Management JavaScript
 * - DataTable with full Export options (ColVis, Copy, CSV, Excel, PDF, Print) referencing Customer List pattern
 * - Customer Name as a Searchable Select2 Dropdown with auto-fill and custom customer tag support
 * - Dynamic Product Package rows with real-time Paisa + Tax calculation
 * - CRUD operations, View Details, Print preview, and Delete modal
 */

$(document).ready(function () {
    // Only initialize if proposals table exists on the current page
    if ($('#proposals-table').length === 0) {
        return;
    }

    const canView = $('#proposals-table').data('can-view') === 1;
    const canEdit = $('#proposals-table').data('can-edit') === 1;
    const canDelete = $('#proposals-table').data('can-delete') === 1;
    let itemRowIndex = 0;
    let proposalTable = null;

    // CSRF Setup
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Helper to resolve URLs with base application path (supports subdirectories like /crm on live server)
    function appUrl(path) {
        const base = typeof APP_URL !== 'undefined' ? APP_URL.replace(/\/+$/, '') : '';
        const cleanPath = path.startsWith('/') ? path : '/' + path;
        return base + cleanPath;
    }

    // -------------------------------------------------------------
    // Helper: Alert Display
    // -------------------------------------------------------------
    function showAlert(type, message) {
        const icon = type === 'success' ? 'bx-check-circle' : 'bx-error-circle';
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show shadow-sm mb-3" role="alert">
                <i class="bx ${icon} me-2 fs-5 align-middle"></i>
                <span class="align-middle"><strong>${message}</strong></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        $('#alert-container').html(alertHtml);
        $('html, body').animate({ scrollTop: $('#alert-container').offset().top - 80 }, 300);

        setTimeout(() => {
            $('#alert-container .alert').alert('close');
        }, 5000);
    }

    // -------------------------------------------------------------
    // 1. Select2 Dropdowns (Customer, Lead Requirements, Sales Manager)
    // -------------------------------------------------------------
    function initSelect2Dropdowns() {
        if ($.fn.select2) {
            // Customer Name Select2 Searchable Dropdown with tags (allow typing custom name or picking existing)
            if (!$('#customer_select').hasClass('select2-hidden-accessible')) {
                $('#customer_select').select2({
                    dropdownParent: $('#proposalModal'),
                    placeholder: '-- Search & Select Customer or Type Name --',
                    allowClear: true,
                    tags: true,
                    width: '100%'
                });
            }

            // Lead Requirement(s) Multiple Select2 Dropdown
            if (!$('#lead_requirement_id').hasClass('select2-hidden-accessible')) {
                $('#lead_requirement_id').select2({
                    dropdownParent: $('#proposalModal'),
                    placeholder: '-- Select Lead Requirement(s) --',
                    allowClear: true,
                    width: '100%'
                });
            }

            // Sales Manager Select2 Searchable Dropdown
            if (!$('#sales_manager_id').hasClass('select2-hidden-accessible')) {
                $('#sales_manager_id').select2({
                    dropdownParent: $('#proposalModal'),
                    placeholder: '-- Select Sales Manager --',
                    allowClear: true,
                    width: '100%'
                });
            }
        }
    }

    // Store all Lead Requirement options for dynamic filtering by customer_type
    const allLeadRequirementOptions = [];
    $('#lead_requirement_id option').each(function () {
        allLeadRequirementOptions.push({
            id: $(this).val(),
            text: $(this).text().trim(),
            name: $(this).data('name') || $(this).text().trim(),
            customerTypes: String($(this).data('customer-types') || '').toLowerCase().split(',').map(s => s.trim()).filter(Boolean)
        });
    });

    function filterLeadRequirementsByCustomerType(custType) {
        const $lr = $('#lead_requirement_id');
        if (!$lr.length || allLeadRequirementOptions.length === 0) return;

        const targetType = String(custType || $('#customer_type').val() || 'user').toLowerCase().trim();
        const currentSelected = ($lr.val() || []).map(String);
        const validSelected = [];

        $lr.empty();
        allLeadRequirementOptions.forEach(function (opt) {
            let matches = false;
            if (opt.customerTypes.length > 0) {
                matches = opt.customerTypes.includes(targetType) || opt.customerTypes.includes('all');
            } else {
                // Fallback by requirement name if no prices configured yet
                const low = opt.text.toLowerCase();
                if (targetType === 'reseller') {
                    matches = low.includes('reseller') || !low.includes('user');
                } else {
                    matches = low.includes('user') || !low.includes('reseller');
                }
            }

            if (matches) {
                const isSel = currentSelected.includes(String(opt.id));
                if (isSel) validSelected.push(String(opt.id));
                const optionEl = new Option(opt.text, opt.id, isSel, isSel);
                $(optionEl).attr('data-name', opt.name);
                $(optionEl).attr('data-customer-types', opt.customerTypes.join(','));
                $lr.append(optionEl);
            }
        });

        $lr.val(validSelected);
        if ($.fn.select2 && $lr.hasClass('select2-hidden-accessible')) {
            $lr.trigger('change.select2');
        }
    }

    // Initialize or re-align Select2 whenever modal is displayed
    $('#proposalModal').on('shown.bs.modal', function () {
        initSelect2Dropdowns();
    });

    // Handle Customer Searchable Dropdown Selection & Auto-fill
    $('#customer_select').on('change select2:select', function () {
        const $selected = $(this).find('option:selected');
        const selectedVal = $(this).val();

        if (!selectedVal) {
            $('#customer_id').val('');
            $('#customer_name').val('');
            return;
        }

        const custId = $selected.data('id');
        const custName = $selected.data('name') || (typeof selectedVal === 'string' ? selectedVal : '');
        const custType = $selected.data('type') || '';
        const custMobile = $selected.data('mobile') || '';
        const custEmail = $selected.data('email') || '';

        $('#customer_id').val(custId || '');
        $('#customer_name').val(custName);

        if (custType) {
            $('#customer_type').val(custType.toLowerCase()).trigger('change');
        }
        if (custMobile) {
            $('#customer_mobile').val(custMobile);
        }
        if (custEmail) {
            $('#customer_email').val(custEmail);
        }
    });

    // Handle Sales Manager Selection & Auto-populate Mobile
    $('#sales_manager_id').on('change select2:select', function () {
        const $selected = $(this).find('option:selected');
        const name = $selected.data('name') || '';
        const mobile = $selected.data('mobile') || '';

        $('#sales_manager_name').val(name);
        if (mobile) {
            $('#sales_manager_mobile').val(mobile);
        }
    });

    // -------------------------------------------------------------
    // 2. Product Package Row Management & Real-time Calculation
    // -------------------------------------------------------------
    function escapeAttr(val) {
        return String(val === undefined || val === null ? '' : val).replace(/"/g, '&quot;');
    }

    function addProductRow(data = null) {
        const rawQty = data ? (data.package !== undefined && data.package !== null && data.package !== '' ? parseFloat(data.package) : '') : '';
        const rawName = data ? (data.product_package !== undefined && data.product_package !== null && String(data.product_package).trim() !== '' ? String(data.product_package).trim() : (rawQty !== '' ? String(rawQty) : '')) : '';
        const pkgQty = rawQty !== '' ? rawQty : (rawName !== '' ? 1 : '');
        const price = data && data.price !== undefined && data.price !== null && data.price !== '' ? parseFloat(data.price) : '';
        const subtotal = data && data.subtotal !== undefined && data.subtotal !== null && data.subtotal !== '' ? parseFloat(data.subtotal).toFixed(2) : '';
        const taxPct = data && data.tax_percentage !== undefined && data.tax_percentage !== null && data.tax_percentage !== '' ? parseFloat(data.tax_percentage).toFixed(0) : '18';
        const taxAmt = data && data.tax_amount !== undefined && data.tax_amount !== null && data.tax_amount !== '' ? parseFloat(data.tax_amount).toFixed(2) : '';
        const amount = data && data.amount !== undefined && data.amount !== null && data.amount !== '' ? parseFloat(data.amount).toFixed(2) : '';

        const reqId = data && data.lead_requirement_id ? data.lead_requirement_id : '';
        const reqName = data && data.lead_requirement_name ? String(data.lead_requirement_name).trim() : '';

        const rowHtml = `
            <tr class="item-row" data-row-idx="${itemRowIndex}">
                <td>
                    <input type="hidden" name="items[${itemRowIndex}][lead_requirement_id]" value="${escapeAttr(reqId)}">
                    <input type="hidden" name="items[${itemRowIndex}][lead_requirement_name]" value="${escapeAttr(reqName)}">
                    <input type="text" class="form-control form-control-sm item-product-pkg"
                        name="items[${itemRowIndex}][product_package]"
                        value="${escapeAttr(rawName)}"
                        placeholder="e.g. 10K SMS, FB/Insta Plan, Custom Software" required>
                    ${reqName ? `<small class="badge bg-label-primary mt-1">${escapeAttr(reqName)}</small>` : ''}
                </td>
                <td>
                    <input type="number" step="any" min="0" class="form-control form-control-sm item-pkg text-end"
                        name="items[${itemRowIndex}][package]"
                        value="${pkgQty}"
                        placeholder="1" required>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">₹</span>
                        <input type="number" step="0.0001" min="0"
                            class="form-control form-control-sm item-price text-end"
                            name="items[${itemRowIndex}][price]"
                            value="${price}"
                            placeholder="0.50 / 15000" required>
                    </div>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">₹</span>
                        <input type="number" step="0.01" min="0"
                            class="form-control form-control-sm item-subtotal text-end bg-light fw-semibold"
                            name="items[${itemRowIndex}][subtotal]"
                            value="${subtotal}"
                            placeholder="0.00" readonly>
                    </div>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.01" min="0"
                            class="form-control form-control-sm item-tax-pct text-center px-1 fw-semibold"
                            name="items[${itemRowIndex}][tax_percentage]"
                            value="${taxPct}"
                            placeholder="18"
                            style="-moz-appearance: textfield; -webkit-appearance: none; appearance: none;">
                        <span class="input-group-text px-2 bg-light text-muted fw-bold">%</span>
                    </div>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">₹</span>
                        <input type="number" step="0.01" min="0"
                            class="form-control form-control-sm item-tax-amt text-end bg-light"
                            name="items[${itemRowIndex}][tax_amount]"
                            value="${taxAmt}"
                            placeholder="0.00" readonly>
                    </div>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">₹</span>
                        <input type="number" step="0.01" min="0"
                            class="form-control form-control-sm item-amount text-end fw-bold bg-light"
                            name="items[${itemRowIndex}][amount]"
                            value="${amount}"
                            placeholder="0.00" readonly required>
                    </div>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm p-1 remove-item-row-btn" title="Remove Item">
                        <i class="bx bx-trash fs-6"></i>
                    </button>
                </td>
            </tr>
        `;

        $('#proposalItemsTbody').append(rowHtml);
        itemRowIndex++;

        const $lastRow = $('#proposalItemsTbody tr.item-row:last');
        recalculateRow($lastRow);
        updateSummaryTotals();
        return $lastRow;
    }

    function recalculateRow($row) {
        const pkgVal = parseFloat($row.find('.item-pkg').val()) || 0;
        const priceVal = parseFloat($row.find('.item-price').val()) || 0;
        const taxPctVal = parseFloat($row.find('.item-tax-pct').val()) || 0;

        // Base Amount = Qty * Unit Price
        const baseAmt = Math.round((pkgVal * priceVal) * 100) / 100;
        // Tax Amount = (Base Amount * Tax %) / 100
        const taxAmt = Math.round(((baseAmt * taxPctVal) / 100) * 100) / 100;
        // Total Amount = Base Amount + Tax Amount
        const totalAmt = Math.round((baseAmt + taxAmt) * 100) / 100;

        $row.find('.item-subtotal').val(baseAmt > 0 || (pkgVal > 0 && priceVal > 0) ? baseAmt.toFixed(2) : '');
        $row.find('.item-tax-amt').val(taxAmt > 0 || baseAmt > 0 ? taxAmt.toFixed(2) : '');
        $row.find('.item-amount').val(totalAmt > 0 || baseAmt > 0 ? totalAmt.toFixed(2) : '');
    }

    function updateSummaryTotals() {
        let subtotal = 0;
        let totalTax = 0;
        let grandTotal = 0;

        $('#proposalItemsTbody tr.item-row').each(function () {
            const baseAmt = parseFloat($(this).find('.item-subtotal').val()) || 0;
            const taxAmt = parseFloat($(this).find('.item-tax-amt').val()) || 0;
            const amt = parseFloat($(this).find('.item-amount').val()) || 0;

            subtotal += baseAmt;
            totalTax += taxAmt;
            grandTotal += amt;
        });

        $('#summarySubtotal').text('₹' + subtotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#summaryTax').text('₹' + totalTax.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#summaryTotalAmount').text('₹' + grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }

    // "( Add product - button)" handler
    $('#addProductRowBtn').on('click', function () {
        addProductRow();
    });

    // Remove product row handler
    $(document).on('click', '.remove-item-row-btn', function () {
        if ($('#proposalItemsTbody tr.item-row').length <= 1) {
            alert('At least one product package row is required.');
            return;
        }
        $(this).closest('tr.item-row').remove();
        updateSummaryTotals();
    });

    // Real-time calculation on package / price / tax inputs
    $(document).on('input change', '.item-pkg, .item-price, .item-tax-pct', function () {
        const $row = $(this).closest('tr.item-row');
        recalculateRow($row);
        updateSummaryTotals();
    });

    // -------------------------------------------------------------
    // Lead Requirement Pre-configured Slabs Auto-Loader (Supports Multiple Requirements)
    // -------------------------------------------------------------
    function loadRequirementSlabs() {
        let rawVal = $('#lead_requirement_id').val();
        let reqIds = [];
        if (Array.isArray(rawVal)) {
            reqIds = rawVal;
        } else if (rawVal) {
            reqIds = [rawVal];
        }
        reqIds = reqIds.filter(id => id && String(id).trim() !== '');

        let custType = $('#customer_type').val() || 'user';
        let $wrapper = $('#proposalSlabsWrapper');
        let $container = $('#proposalSlabsContainer');
        let $badge = $('#slabCustTypeBadge');

        if (reqIds.length === 0) {
            $wrapper.addClass('d-none');
            $container.empty();
            return;
        }

        $badge.text(custType).removeClass('bg-label-info bg-label-warning')
            .addClass(custType === 'reseller' ? 'bg-label-warning' : 'bg-label-info');

        // Fetch prices & pricing_type for all selected requirements
        let requests = reqIds.map(function (id) {
            let reqName = $(`#lead_requirement_id option[value="${id}"]`).text().trim() || 'Requirement #' + id;
            return $.ajax({
                url: appUrl('/admin/lead-requirements/' + id + '/prices'),
                type: 'GET',
                data: { customer_type: custType }
            }).then(function (res) {
                return {
                    reqId: id,
                    reqName: reqName,
                    pricingType: res.pricing_type || 'slab',
                    data: (res.status && res.data) ? res.data : []
                };
            }).catch(function () {
                return {
                    reqId: id,
                    reqName: reqName,
                    pricingType: 'slab',
                    data: []
                };
            });
        });

        Promise.all(requests).then(function (results) {
            let hasAnyItems = false;
            let groupsHtml = '';

            results.forEach(function (item) {
                let pType = item.pricingType || 'slab';

                if (pType === 'custom' || (!item.data || item.data.length === 0)) {
                    hasAnyItems = true;
                    let modeLabel = pType === 'custom' ? 'Custom Quote' : 'No Fixed Slabs';
                    groupsHtml += `
                        <div class="p-2 border rounded bg-white shadow-sm mb-2">
                            <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-1">
                                <div class="d-flex align-items-center flex-wrap gap-1">
                                    <span class="badge bg-label-primary fw-bold"><i class="bx bx-tag-alt me-1"></i>${item.reqName}</span>
                                    <span class="badge bg-label-dark">${modeLabel}</span>
                                </div>
                                <small class="text-muted">Enter custom price directly in table</small>
                            </div>
                            <div>
                                <button type="button" class="btn btn-xs btn-outline-dark btn-quick-add-slab shadow-none py-1 px-2 d-inline-flex align-items-center"
                                    data-pkg-name="${escapeAttr(item.reqName)}"
                                    data-qty="1"
                                    data-price=""
                                    data-tax-pct="18">
                                    <i class="bx bx-plus me-1"></i> Add <strong>${item.reqName}</strong> Row (Custom Quote)
                                </button>
                            </div>
                        </div>
                    `;
                    return;
                }

                hasAnyItems = true;
                let btnsHtml = '';

                item.data.forEach(function (slab) {
                    let isReseller = slab.customer_type === 'reseller';
                    let isUser = slab.customer_type === 'user';
                    let btnOutlineClass = isReseller ? 'btn-outline-warning text-dark' : 'btn-outline-primary';
                    let typeBadge = isReseller 
                        ? '<span class="badge bg-warning text-white me-1 fs-tiny py-0 px-1">Reseller</span>' 
                        : (isUser ? '<span class="badge bg-primary text-white me-1 fs-tiny py-0 px-1">User</span>' : '<span class="badge bg-secondary text-white me-1 fs-tiny py-0 px-1">All</span>');

                    let qtyForRow = pType === 'fixed' ? (parseFloat(slab.quantity) > 0 ? slab.quantity : 1) : slab.quantity;
                    let pkgLabelForRow = pType === 'fixed'
                        ? `${item.reqName} - ${slab.package_name || 'Plan'}`
                        : (slab.package_name || slab.quantity);
                    let priceDisplay = pType === 'fixed'
                        ? `₹${parseFloat(slab.total_amount).toLocaleString('en-IN')}`
                        : `₹${parseFloat(slab.unit_price_paisa).toFixed(2)} | ₹${parseFloat(slab.total_amount).toLocaleString('en-IN')}`;

                    btnsHtml += `
                        <button type="button" class="btn btn-xs ${btnOutlineClass} btn-quick-add-slab shadow-none py-1 px-2 d-inline-flex align-items-center"
                            data-req-id="${escapeAttr(item.reqId)}"
                            data-req-name="${escapeAttr(item.reqName)}"
                            data-pkg-name="${escapeAttr(pkgLabelForRow)}"
                            data-qty="${qtyForRow}"
                            data-price="${slab.unit_price_paisa}"
                            data-subtotal="${slab.subtotal}"
                            data-tax-pct="${slab.tax_percentage}"
                            data-tax-amt="${slab.tax_amount}"
                            data-total="${slab.total_amount}"
                            title="${item.reqName} - ${slab.package_name || slab.quantity}: Qty ${qtyForRow} @ ₹${slab.unit_price_paisa} + ${slab.tax_percentage}% GST = ₹${slab.total_amount}">
                            <i class="bx bx-plus me-1 text-primary"></i>${typeBadge}<strong>${slab.package_name || slab.quantity}</strong>&nbsp;<span class="text-muted">(${priceDisplay})</span>
                        </button>
                    `;
                });

                // Build summary tags for slabs/plans in this requirement
                let userSlabsCount = item.data.filter(s => s.customer_type === 'user').length;
                let resellerSlabsCount = item.data.filter(s => s.customer_type === 'reseller').length;
                let countLabels = [];
                if (userSlabsCount > 0) countLabels.push(`${userSlabsCount} User`);
                if (resellerSlabsCount > 0) countLabels.push(`${resellerSlabsCount} Reseller`);
                let unitWord = pType === 'fixed' ? 'plan(s)' : 'slab(s)';
                let countText = countLabels.length > 0 ? countLabels.join(', ') + ` ${unitWord}` : `${item.data.length} ${unitWord}`;

                let matchingCount = item.data.filter(s => s.customer_type === custType || s.customer_type === 'all').length;
                let fallbackBadge = (matchingCount === 0 && item.data.length > 0)
                    ? `<span class="badge bg-label-warning ms-2"><i class="bx bx-info-circle me-1"></i>Showing available ${item.data[0].customer_type} ${unitWord}</span>` 
                    : '';
                let typeModeBadge = pType === 'fixed'
                    ? '<span class="badge bg-label-success ms-1">Fixed Plans</span>'
                    : '';

                groupsHtml += `
                    <div class="p-2 border rounded bg-white shadow-sm mb-2">
                        <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-1">
                            <div class="d-flex align-items-center flex-wrap">
                                <span class="badge bg-label-primary fw-bold">
                                    <i class="bx bx-tag-alt me-1"></i>${item.reqName}
                                </span>
                                ${typeModeBadge}
                                ${fallbackBadge}
                            </div>
                            <small class="text-muted fw-semibold">${countText}</small>
                        </div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            ${btnsHtml}
                        </div>
                    </div>
                `;
            });

            if (hasAnyItems) {
                $container.html(groupsHtml);
                $wrapper.removeClass('d-none');
            } else {
                $container.empty();
                $wrapper.addClass('d-none');
            }
        });
    }

    // Refresh available requirements & slabs on Customer Type / Requirement change
    $('#customer_type').on('change', function () {
        filterLeadRequirementsByCustomerType($(this).val());
        loadRequirementSlabs();
    });

    $('#lead_requirement_id').on('change', function () {
        loadRequirementSlabs();
    });

    // Quick-add pre-configured slab / fixed plan / custom row button click
    $(document).on('click', '.btn-quick-add-slab', function () {
        const rawPrice = $(this).data('price');
        const hasPrice = rawPrice !== undefined && rawPrice !== null && String(rawPrice) !== '';

        let slabData = {
            lead_requirement_id: $(this).data('req-id') || '',
            lead_requirement_name: $(this).data('req-name') || '',
            product_package: $(this).data('pkg-name') || '',
            package: $(this).data('qty') || 1,
            price: hasPrice ? rawPrice : '',
            subtotal: hasPrice ? $(this).data('subtotal') : '',
            tax_percentage: $(this).data('tax-pct') !== undefined ? $(this).data('tax-pct') : 18,
            tax_amount: hasPrice ? $(this).data('tax-amt') : '',
            amount: hasPrice ? $(this).data('total') : ''
        };

        // If current items table has only 1 row and it is empty, fill it instead of appending new row
        let $rows = $('#proposalItemsTbody tr.item-row');
        if ($rows.length === 1) {
            let $first = $rows.first();
            let firstPkgName = $.trim($first.find('.item-product-pkg').val());
            let firstPrice = $.trim($first.find('.item-price').val());
            if (!firstPkgName && !firstPrice) {
                $first.find('.item-product-pkg').val(slabData.product_package);
                $first.find('.item-pkg').val(slabData.package);
                $first.find('.item-price').val(slabData.price);
                $first.find('.item-tax-pct').val(slabData.tax_percentage);
                recalculateRow($first);
                updateSummaryTotals();
                if (!hasPrice) {
                    $first.find('.item-price').focus();
                }
                return;
            }
        }

        let $newRow = addProductRow(slabData);
        if (!hasPrice && $newRow) {
            $newRow.find('.item-price').focus();
        }
    });

    // -------------------------------------------------------------
    // 3. DataTable Initialization with Full Export Buttons
    // -------------------------------------------------------------
    function updateKpiMetrics(proposals) {
        let totalVal = 0;
        let totalPkgs = 0;
        const managersSet = new Set();

        proposals.forEach(p => {
            totalVal += parseFloat(p.total_amount || 0);
            if (p.items && p.items.length) {
                totalPkgs += p.items.length;
            }
            if (p.sales_manager_name) {
                managersSet.add(p.sales_manager_name);
            }
        });

        $('#kpi_total_proposals').text(proposals.length);
        $('#kpi_total_amount').text('₹' + totalVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#kpi_total_packages').text(totalPkgs);
        $('#kpi_active_managers').text(managersSet.size);
    }

    proposalTable = $('#proposals-table').DataTable({
        processing: true,
        serverSide: false,
        ajax: {
        url: appUrl('/admin/proposals/data'),
            data: function (d) {
            const period = $('#proposal_filter_period').val();

            // Always send selected period
            d.filter_type = period;

            // Send only the date fields required for this period
            if (period === 'daily') {
                d.date = $('#proposal_filter_date').val();
            } else if (period === 'monthly') {
                d.month = $('#proposal_filter_month').val();
            } else if (period === 'custom') {
                d.start_date = $('#proposal_filter_start_date').val();
                d.end_date = $('#proposal_filter_end_date').val();
            }

            // Other filters
            d.lead_requirement_id =
                $('#proposal_filter_lead_requirement_id').val();

            d.sales_manager_id =
                $('#proposal_filter_sales_manager_id').val();

            d.search = $('#proposal_filter_search').val();
        },

        dataSrc: function (json) {
            const proposals = json.data || [];
            updateKpiMetrics(proposals);
            return proposals;
        },

        error: function (xhr, error, thrown) {
            console.error(
                'Proposals DataTable AJAX error:',
                xhr,
                error,
                thrown
            );
        }
    },
        columns: (function () {
            const cols = [
                {
                    data: null,
                    className: 'text-center',
                    render: function (data, type, row, meta) {
                        return meta.row + 1;
                    }
                }
            ];

            const standardRenderers = {
                proposal_number: {
                    data: 'proposal_number',
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        const createdDate = row.created_at ? new Date(row.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';
                        return `
                            <strong class="text-primary">${data}</strong>
                            <div class="text-muted fs-tiny">${createdDate}</div>
                        `;
                    }
                },
                customer_details: {
                    data: 'customer_name',
                    render: function (data, type, row) {
                        if (type !== 'display') return `${data || ''} ${row.customer_mobile || ''} ${row.customer_email || ''}`;
                        const custType = (row.customer_type || 'user').toLowerCase();
                        const typeBadge = `<span class="badge ${custType === 'reseller' ? 'bg-label-warning' : 'bg-label-info'} ms-1 text-capitalize" style="font-size: 10px;">${custType}</span>`;
                        const emailRow = row.customer_email ? `<div class="text-muted fs-tiny"><i class="bx bx-envelope me-1"></i>${row.customer_email}</div>` : '';
                        return `
                            <div class="fw-bold text-dark d-flex align-items-center">${data || '-'} ${typeBadge}</div>
                            <div class="text-muted small"><i class="bx bx-phone me-1"></i>${row.customer_mobile || '-'}</div>
                            ${emailRow}
                        `;
                    }
                },
                lead_requirement: {
                    data: 'lead_requirement_name',
                    render: function (data, type) {
                        if (type !== 'display') return data || 'N/A';
                        return data ? `<span class="badge bg-label-primary">${data}</span>` : '<span class="text-muted">-</span>';
                    }
                },
                product_packages: {
                    data: 'items',
                    render: function (data, type) {
                        function getPkgLabel(i) {
                            if (i.package !== undefined && i.package !== null && !isNaN(i.package) && Number(i.package) > 0) {
                                return Number(i.package).toLocaleString('en-IN');
                            }
                            return i.product_package || '-';
                        }
                        if (!data || data.length === 0) return type !== 'display' ? '' : '<span class="text-muted">-</span>';
                        if (type !== 'display') return data.map(i => getPkgLabel(i)).join(', ');
                        const count = data.length;
                        const firstName = getPkgLabel(data[0]);
                        return `
                            <div class="fw-semibold text-dark text-truncate" style="max-width: 220px;" title="${firstName}">
                                ${firstName}
                            </div>
                            ${count > 1 ? `<span class="badge bg-label-info fs-tiny mt-1">+${count - 1} more packages</span>` : ''}
                        `;
                    }
                },
                sales_manager: {
                    data: 'sales_manager_name',
                    render: function (data, type, row) {
                        if (type !== 'display') return `${data || 'Unassigned'} ${row.sales_manager_mobile || ''}`;
                        return `
                            <div class="fw-semibold">${data || '<span class="text-muted">Unassigned</span>'}</div>
                            ${row.sales_manager_mobile ? `<div class="text-muted small"><i class="bx bx-mobile me-1"></i>${row.sales_manager_mobile}</div>` : ''}
                        `;
                    }
                },
                status: {
                    data: 'status',
                    className: 'text-center',
                    render: function (data, type) {
                        const st = data || 'Active';
                        if (type !== 'display') return st;
                        return `<span class="badge bg-label-success">${st}</span>`;
                    }
                }
            };

            if (Array.isArray(window.visibleProposalColumns) && window.visibleProposalColumns.length > 0) {
                window.visibleProposalColumns.forEach(function (col) {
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
                Object.keys(standardRenderers).forEach(k => cols.push(standardRenderers[k]));
            }

            cols.push({
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: function (data, type, row) {
                    if (!canView && !canEdit && !canDelete) return '';
                    return `
                        <div class="d-inline-flex gap-1">
                            ${canView ? `<button type="button" class="btn btn-icon btn-sm btn-outline-info view-proposal-btn" data-id="${row.proposal_id}" title="View Details">
                                <i class="bx bx-show"></i>
                            </button>` : ''}
                            ${canView ? `<a href="${appUrl('/admin/proposals/print/' + row.proposal_id)}" target="_blank" class="btn btn-icon btn-sm btn-outline-secondary" title="Print Proposal">
                                <i class="bx bx-printer"></i>
                            </a>` : ''}
                            ${canEdit ? `<button type="button" class="btn btn-icon btn-sm btn-outline-primary edit-proposal-btn" data-id="${row.proposal_id}" title="Edit Proposal">
                                <i class="bx bx-edit"></i>
                            </button>` : ''}
                            ${canDelete ? `<button type="button" class="btn btn-icon btn-sm btn-outline-danger delete-proposal-btn" data-id="${row.proposal_id}" data-number="${row.proposal_number}" title="Delete Proposal">
                                <i class="bx bx-trash"></i>
                            </button>` : ''}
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
                        {
                            extend: 'copy',
                            text: '<i class="bx bx-copy me-1"></i> Copy',
                            className: 'btn btn-secondary btn-sm me-1',
                            exportOptions: {
                                columns: ':visible:not(:last-child)'
                            }
                        },
                        {
                            extend: 'csv',
                            text: '<i class="bx bx-file me-1"></i> CSV',
                            className: 'btn btn-secondary btn-sm me-1',
                            exportOptions: {
                                columns: ':visible:not(:last-child)'
                            }
                        },
                        {
                            extend: 'excel',
                            text: '<i class="bx bx-spreadsheet me-1"></i> Excel',
                            className: 'btn btn-secondary btn-sm me-1',
                            exportOptions: {
                                columns: ':visible:not(:last-child)'
                            }
                        },
                        {
                            extend: 'pdf',
                            text: '<i class="bx bxs-file-pdf me-1"></i> PDF',
                            className: 'btn btn-secondary btn-sm me-1',
                            exportOptions: {
                                columns: ':visible:not(:last-child)'
                            }
                        },
                        {
                            extend: 'print',
                            text: '<i class="bx bx-printer me-1"></i> Print',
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
        ordering: false,
        //pageLength: 10,
        //responsive: true
    });

    // -------------------------------------------------------------
    // 4. Date Period Filter UI Switching & Triggers
    // -------------------------------------------------------------
    $('.btn-proposal-period').on('click', function () {
        $('.btn-proposal-period').removeClass('active');
        $(this).addClass('active');

        const period = $(this).data('period');
        $('#proposal_filter_period').val(period);

        $('.proposal-filter-date-group').addClass('d-none');

        if (period === 'daily') {
            $('#proposal_group_daily').removeClass('d-none');
        } else if (period === 'monthly') {
            $('#proposal_group_monthly').removeClass('d-none');
        } else if (period === 'custom') {
            $('#proposal_group_custom_start').removeClass('d-none');
            $('#proposal_group_custom_end').removeClass('d-none');
        }

        if (proposalTable) {
            proposalTable.ajax.reload();
        }
    });

    // Filter Form Submit
    $('#proposalFilterForm').on('submit', function (e) {
        e.preventDefault();
        if (proposalTable) {
            proposalTable.ajax.reload();
        }
    });

    // Reset Filter Button
    $('#resetProposalFilterBtn').on('click', function () {
        $('#proposalFilterForm')[0].reset();
        $('.btn-proposal-period').removeClass('active');
        $('.btn-proposal-period[data-period="all"]').addClass('active');
        $('#proposal_filter_period').val('all');
        $('.proposal-filter-date-group').addClass('d-none');
        if (proposalTable) {
            proposalTable.ajax.reload();
        }
    });

    // -------------------------------------------------------------
    // 5. Modal Open: Add Mode
    // -------------------------------------------------------------
    $('#openAddProposalModalBtn').on('click', function () {
        $('#proposalForm')[0].reset();
        $('#proposal_id').val('');
        $('#customer_id').val('');
        $('#customer_name').val('');
        $('#customer_type').val('user');
        filterLeadRequirementsByCustomerType('user');
        $('#customer_mobile').val('');
        $('#customer_email').val('');
        $('#sales_manager_name').val('');
        $('#sales_manager_mobile').val('');

        // Reset Select2 Dropdowns
        if ($.fn.select2) {
            $('#customer_select').val('').trigger('change');
            $('#lead_requirement_id').val([]).trigger('change');
            $('#sales_manager_id').val('').trigger('change');
        }

        $('#proposalModalTitle').text('Create New Proposal');
        $('#proposalModalSubtitle').text('Enter proposal details, product packages, and sales manager');
        $('#saveProposalBtnText').text('Save Proposal');
        $('#proposalSlabsWrapper').addClass('d-none');
        $('#proposalSlabsContainer').empty();
        $('#proposalItemsTbody').empty();
        itemRowIndex = 0;

        // Add 1 default empty item row
        addProductRow();
        updateSummaryTotals();
    });

    // -------------------------------------------------------------
    // 6. Save Proposal (Add / Edit)
    // -------------------------------------------------------------
    $('#proposalForm').on('submit', function (e) {
        e.preventDefault();

        // Ensure customer name is filled
        const customerNameVal = $.trim($('#customer_name').val());
        if (!customerNameVal) {
            alert('Please enter a Customer Name.');
            $('#customer_name').focus();
            return;
        }

        // Validate items length
        if ($('#proposalItemsTbody tr.item-row').length === 0) {
            alert('Please add at least one product package.');
            return;
        }

        const proposalId = $('#proposal_id').val();
        const url = proposalId ? appUrl(`/admin/proposals/update/${proposalId}`) : appUrl('/admin/proposals/store');

        const $btn = $('#saveProposalBtn');
        const origText = $('#saveProposalBtnText').text();
        $btn.prop('disabled', true);
        $('#saveProposalBtnText').html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...');

        $.ajax({
            url: url,
            type: 'POST',
            data: $(this).serialize(),
            success: function (res) {
                $btn.prop('disabled', false);
                $('#saveProposalBtnText').text(origText);

                if (res.status) {
                    $('#proposalModal').modal('hide');
                    showAlert('success', res.message || 'Proposal saved successfully.');
                    if (proposalTable) {
                        proposalTable.ajax.reload();
                    }
                } else {
                    showAlert('danger', res.message || 'Failed to save proposal.');
                }
            },
            error: function (xhr) {
                $btn.prop('disabled', false);
                $('#saveProposalBtnText').text(origText);

                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const errs = Object.values(xhr.responseJSON.errors).map(e => e.join('<br>')).join('<br>');
                    showAlert('danger', errs);
                } else {
                    const msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Server error occurred.';
                    showAlert('danger', msg);
                }
            }
        });
    });

    // -------------------------------------------------------------
    // 7. Edit Proposal
    // -------------------------------------------------------------
    $(document).on('click', '.edit-proposal-btn', function () {
        const id = $(this).data('id');

        $.ajax({
            url: appUrl(`/admin/proposals/edit/${id}`),
            type: 'GET',
            success: function (res) {
                if (!res.status || !res.data) {
                    showAlert('danger', 'Unable to fetch proposal details.');
                    return;
                }

                const p = res.data;
                $('#proposalForm')[0].reset();
                $('#proposal_id').val(p.proposal_id);
                $('#customer_id').val(p.customer_id || '');
                $('#customer_name').val(p.customer_name || '');
                $('#customer_type').val(p.customer_type || 'user');
                filterLeadRequirementsByCustomerType(p.customer_type || 'user');
                $('#customer_mobile').val(p.customer_mobile || '');
                $('#customer_email').val(p.customer_email || p.email || '');
                $('#sales_manager_id').val(p.sales_manager_id || '');
                $('#sales_manager_name').val(p.sales_manager_name || '');
                $('#sales_manager_mobile').val(p.sales_manager_mobile || '');
                $('#notes').val(p.notes || '');
                $('#proposalForm .cf-input').each(function () {
                    const $el = $(this);
                    const k = $el.data('cf-name');
                    const cf = (p.custom_fields && typeof p.custom_fields === 'object') ? p.custom_fields : {};
                    if ($el.is(':checkbox')) {
                        const arr = Array.isArray(cf[k]) ? cf[k] : (cf[k] ? [cf[k]] : []);
                        $el.prop('checked', arr.includes($el.val()));
                    } else if ($el.is(':radio')) {
                        $el.prop('checked', cf[k] == $el.val());
                    } else {
                        $el.val(cf[k] ?? '');
                    }
                });

                // Set Customer Select2 value
                if ($.fn.select2) {
                    if (p.customer_id && $(`#customer_select option[value="${p.customer_id}"]`).length > 0) {
                        $('#customer_select').val(p.customer_id).trigger('change');
                    } else if (p.customer_name) {
                        let $matchedOpt = $('#customer_select option').filter(function () {
                            return $(this).text().trim().toLowerCase() === p.customer_name.toLowerCase() || $(this).val() == p.customer_name;
                        });
                        if ($matchedOpt.length > 0) {
                            $('#customer_select').val($matchedOpt.val()).trigger('change');
                        } else {
                            const custLabel = p.customer_name + (p.customer_mobile ? ` (${p.customer_mobile})` : '');
                            const newCustOpt = new Option(custLabel, p.customer_id || p.customer_name, true, true);
                            $(newCustOpt).attr('data-id', p.customer_id || '');
                            $(newCustOpt).attr('data-name', p.customer_name);
                            $(newCustOpt).attr('data-mobile', p.customer_mobile || '');
                            $(newCustOpt).attr('data-email', p.customer_email || p.email || '');
                            $(newCustOpt).attr('data-type', p.customer_type || 'user');
                            $('#customer_select').append(newCustOpt).trigger('change');
                        }
                    } else {
                        $('#customer_select').val('').trigger('change');
                    }

                    // Set Lead Requirements Select2 multiple value
                    let reqIds = p.lead_requirement_ids || [];
                    if (reqIds.length === 0 && p.lead_requirement_id) {
                        reqIds = [String(p.lead_requirement_id)];
                    } else {
                        reqIds = reqIds.map(String);
                    }
                    $('#lead_requirement_id').val(reqIds).trigger('change');
                } else {
                    $('#customer_select').val(p.customer_id || '');
                    $('#lead_requirement_id').val(p.lead_requirement_id || '');
                }

                // Set Sales Manager Select2 value
                if ($.fn.select2) {
                    let targetSmId = p.sales_manager_id ? String(p.sales_manager_id) : '';
                    if (!targetSmId && p.sales_manager_name) {
                        $('#sales_manager_id option').each(function () {
                            const optName = $(this).data('name') || '';
                            const optText = $(this).text().trim();
                            if (
                                (optName && optName.toLowerCase() === p.sales_manager_name.toLowerCase()) ||
                                (optText && optText.toLowerCase().includes(p.sales_manager_name.toLowerCase()))
                            ) {
                                targetSmId = $(this).val();
                                return false;
                            }
                        });
                    }

                    if (targetSmId && $(`#sales_manager_id option[value="${targetSmId}"]`).length > 0) {
                        $('#sales_manager_id').val(targetSmId).trigger('change');
                    } else if (p.sales_manager_name) {
                        const smLabel = p.sales_manager_name + (p.sales_manager_mobile ? ` (${p.sales_manager_mobile})` : '');
                        const optVal = p.sales_manager_id || p.sales_manager_name;
                        const newOption = new Option(smLabel, optVal, true, true);
                        $(newOption).attr('data-id', p.sales_manager_id || '');
                        $(newOption).attr('data-name', p.sales_manager_name);
                        $(newOption).attr('data-mobile', p.sales_manager_mobile || '');
                        $('#sales_manager_id').append(newOption).trigger('change');
                    } else {
                        $('#sales_manager_id').val('').trigger('change');
                    }
                } else {
                    $('#sales_manager_id').val(p.sales_manager_id || '');
                }

                // Explicitly re-affirm customer & sales manager fields
                if (p.customer_name) {
                    $('#customer_name').val(p.customer_name);
                }
                if (p.customer_mobile) {
                    $('#customer_mobile').val(p.customer_mobile);
                }
                if (p.sales_manager_name) {
                    $('#sales_manager_name').val(p.sales_manager_name);
                }
                if (p.sales_manager_mobile) {
                    $('#sales_manager_mobile').val(p.sales_manager_mobile);
                }

                $('#proposalModalTitle').text(`Edit Proposal (${p.proposal_number})`);
                $('#proposalModalSubtitle').text('Update proposal information, product packages, and pricing');
                $('#saveProposalBtnText').text('Update Proposal');

                // Populate product items
                $('#proposalItemsTbody').empty();
                itemRowIndex = 0;
                if (p.items && p.items.length > 0) {
                    p.items.forEach(item => {
                        addProductRow(item);
                    });
                } else {
                    addProductRow();
                }

                updateSummaryTotals();
                loadRequirementSlabs();
                $('#proposalModal').modal('show');
            },
            error: function () {
                showAlert('danger', 'Error retrieving proposal for editing.');
            }
        });
    });

    // -------------------------------------------------------------
    // 8. View Proposal Details Modal
    // -------------------------------------------------------------
    $(document).on('click', '.view-proposal-btn', function () {
        const id = $(this).data('id');

        $.ajax({
            url: appUrl(`/admin/proposals/show/${id}`),
            type: 'GET',
            success: function (res) {
                if (!res.status || !res.data) {
                    showAlert('danger', 'Proposal not found.');
                    return;
                }

                const p = res.data;
                $('#view_proposal_number').text(p.proposal_number);
                $('#view_created_at').text('Created: ' + (p.created_at ? new Date(p.created_at).toLocaleString('en-GB') : '-'));
                $('#printProposalModalBtn').attr('href', appUrl(`/admin/proposals/print/${p.proposal_id}`));

                // Customer info
                $('#view_customer_name').text(p.customer_name || '-');
                $('#view_customer_type').text(p.customer_type || 'user');
                $('#view_customer_mobile').text(p.customer_mobile || '-');
                if (p.customer_email) {
                    $('#view_customer_email').text(p.customer_email);
                    $('#view_customer_email_wrapper').show();
                } else {
                    $('#view_customer_email_wrapper').hide();
                }
                $('#view_lead_requirement').text(p.lead_requirement_name || 'Not specified');

                // Sales manager info
                $('#view_sales_manager_name').text(p.sales_manager_name || 'Unassigned');
                $('#view_sales_manager_mobile').text(p.sales_manager_mobile || 'N/A');
                $('#view_proposal_date').text(p.created_at ? new Date(p.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-');

                // Items grouped by Lead Requirement
                let itemsHtml = '';
                if (p.items && p.items.length > 0) {
                    const grouped = {};
                    const groupOrder = [];
                    p.items.forEach(item => {
                        const gKey = (item.lead_requirement_name && String(item.lead_requirement_name).trim() !== '')
                            ? String(item.lead_requirement_name).trim()
                            : 'Packages';
                        if (!grouped[gKey]) {
                            grouped[gKey] = [];
                            groupOrder.push(gKey);
                        }
                        grouped[gKey].push(item);
                    });

                    const showGroupHeaders = groupOrder.length > 1 || groupOrder[0] !== 'Packages';
                    let rowNum = 0;

                    groupOrder.forEach(gName => {
                        const gItems = grouped[gName];
                        if (showGroupHeaders) {
                            itemsHtml += `
                                <tr class="table-primary bg-opacity-10">
                                    <td colspan="7" class="fw-bold text-primary">
                                        <i class="bx bx-tag-alt me-1"></i>${gName}
                                        <span class="badge bg-primary text-white ms-2">${gItems.length} ${gItems.length === 1 ? 'Package' : 'Packages'}</span>
                                    </td>
                                </tr>
                            `;
                        }

                        gItems.forEach(item => {
                            rowNum++;
                            const qtyVal = item.package !== undefined && item.package !== null && !isNaN(item.package) ? Number(item.package) : 0;
                            const prodPkgName = item.product_package ? String(item.product_package).trim() : '';
                            const hasDescriptiveName = prodPkgName !== '' && (isNaN(prodPkgName) || Number(prodPkgName) !== qtyVal);
                            const pkgDisplay = hasDescriptiveName
                                ? `<strong>${prodPkgName}</strong>` + (qtyVal > 0 ? `<br><small class="text-muted">Qty: ${qtyVal.toLocaleString('en-IN')}</small>` : '')
                                : `<strong>${qtyVal > 0 ? qtyVal.toLocaleString('en-IN') : (prodPkgName || '-')}</strong>`;
                            const price = '₹' + parseFloat(item.price || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
                            const baseAmtVal = item.subtotal !== undefined && item.subtotal !== null && !isNaN(item.subtotal) && Number(item.subtotal) > 0
                                ? parseFloat(item.subtotal)
                                : (qtyVal * parseFloat(item.price || 0));
                            const baseAmt = '₹' + baseAmtVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            const taxAmt = '₹' + parseFloat(item.tax_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            const lineAmt = '₹' + parseFloat(item.amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                            itemsHtml += `
                                <tr>
                                    <td class="text-center">${rowNum}</td>
                                    <td>${pkgDisplay}</td>
                                    <td class="text-end">${price}</td>
                                    <td class="text-end fw-semibold text-dark">${baseAmt}</td>
                                    <td class="text-center">${parseFloat(item.tax_percentage || 0)}%</td>
                                    <td class="text-end text-muted">${taxAmt}</td>
                                    <td class="text-end fw-bold text-primary">${lineAmt}</td>
                                </tr>
                            `;
                        });
                    });
                } else {
                    itemsHtml = `<tr><td colspan="7" class="text-center text-muted py-2">No packages found.</td></tr>`;
                }

                $('#view_items_tbody').html(itemsHtml);

                // Notes
                if (p.notes && p.notes.trim() !== '') {
                    $('#view_notes').text(p.notes);
                    $('#view_notes_container').removeClass('d-none');
                } else {
                    $('#view_notes_container').addClass('d-none');
                }

                $('#viewProposalModal').modal('show');
            },
            error: function () {
                showAlert('danger', 'Error loading proposal details.');
            }
        });
    });

    // -------------------------------------------------------------
    // 9. Delete Proposal
    // -------------------------------------------------------------
    let deleteTargetId = null;

    $(document).on('click', '.delete-proposal-btn', function () {
        deleteTargetId = $(this).data('id');
        const num = $(this).data('number');
        $('#delete_proposal_number').text(num);
        $('#deleteProposalModal').modal('show');
    });

    $('#confirmDeleteProposalBtn').on('click', function () {
        if (!deleteTargetId) return;

        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Deleting...');

        $.ajax({
            url: appUrl(`/admin/proposals/delete/${deleteTargetId}`),
            type: 'DELETE',
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="bx bx-trash me-1"></i> Delete');
                $('#deleteProposalModal').modal('hide');

                if (res.status) {
                    showAlert('success', res.message || 'Proposal deleted successfully.');
                    if (proposalTable) {
                        proposalTable.ajax.reload();
                    }
                } else {
                    showAlert('danger', res.message || 'Failed to delete proposal.');
                }
            },
            error: function () {
                $btn.prop('disabled', false).html('<i class="bx bx-trash me-1"></i> Delete');
                showAlert('danger', 'Error deleting proposal.');
            }
        });
    });
});
