@php
    $staticFieldConfig = \App\Models\LeadSetting::getModuleFieldConfig($module);
@endphp
<div class="card shadow-sm mt-4" id="staticFieldsCard_{{ $module }}">
    <div class="card-header d-flex justify-content-between align-items-center border-bottom py-3">
        <div>
            <h5 class="mb-0 fw-bold"><i class="bx bx-sliders me-1 text-primary"></i> Create &amp; Edit Static Fields</h5>
            <small class="text-muted">Show/hide static fields on the Create &amp; Edit forms and control whether they are required.</small>
        </div>
        <button type="button" class="btn btn-primary btn-sm btn-save-static-fields" data-module="{{ $module }}">
            <i class="bx bx-save me-1"></i> Save Field Settings
        </button>
    </div>
    <div class="card-body p-0">
        <div class="mx-3 mt-3 d-none" id="sf_alert_{{ $module }}"></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Field Name</th>
                        <th class="text-center" style="width: 160px;">Show in Create / Edit</th>
                        <th class="text-center" style="width: 160px;">Required</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staticFieldConfig as $fieldKey => $cfg)
                        <tr>
                            <td>
                                <span class="fw-semibold">{{ $cfg['label'] }}</span>
                                <code class="ms-2 small text-muted">{{ $fieldKey }}</code>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block">
                                    <input class="form-check-input sf-visible-toggle" type="checkbox"
                                        data-module="{{ $module }}" data-field="{{ $fieldKey }}"
                                        {{ $cfg['visible'] ? 'checked' : '' }}>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block">
                                    <input class="form-check-input sf-required-toggle" type="checkbox"
                                        data-module="{{ $module }}" data-field="{{ $fieldKey }}"
                                        {{ $cfg['required'] ? 'checked' : '' }} {{ !$cfg['visible'] ? 'disabled' : '' }}>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(function() {
    $(document).on('change', '#staticFieldsCard_{{ $module }} .sf-visible-toggle', function() {
        const $row = $(this).closest('tr');
        const $req = $row.find('.sf-required-toggle');
        if (!$(this).is(':checked')) {
            $req.prop('checked', false).prop('disabled', true);
        } else {
            $req.prop('disabled', false);
        }
    });

    $(document).on('click', '#staticFieldsCard_{{ $module }} .btn-save-static-fields', function() {
        const $btn = $(this);
        const mod = $btn.data('module');
        const fields = {};

        $('#staticFieldsCard_' + mod + ' tbody tr').each(function() {
            const $vis = $(this).find('.sf-visible-toggle');
            const $req = $(this).find('.sf-required-toggle');
            const fKey = $vis.data('field');
            fields[fKey] = {
                visible: $vis.is(':checked') ? 1 : 0,
                required: $req.is(':checked') ? 1 : 0
            };
        });

        $btn.prop('disabled', true);
        $.ajax({
            url: "{{ parse_url(route('admin.settings.static_fields.save'), PHP_URL_PATH) }}",
            type: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                module: mod,
                fields: fields
            },
            success: function(res) {
                $btn.prop('disabled', false);
                const msg = (res && res.message) ? res.message : 'Saved successfully.';
                if ($('#settingsAlertContainer').length) {
                    $('#settingsAlertContainer').html(`
                        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                            <i class="bx bx-check-circle me-1"></i> ${msg}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    `);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    setTimeout(() => $('#settingsAlertContainer .alert').alert('close'), 6000);
                } else {
                    const $al = $('#sf_alert_' + mod);
                    $al.removeClass('d-none alert-danger').addClass('alert alert-success py-2 mb-2').html('<i class="bx bx-check-circle me-1"></i>' + msg);
                    setTimeout(() => $al.addClass('d-none'), 6000);
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                const msg = xhr.responseJSON?.message || 'Failed to save settings.';
                if ($('#settingsAlertContainer').length) {
                    $('#settingsAlertContainer').html(`
                        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                            <i class="bx bx-error-circle me-1"></i> ${msg}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    `);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    const $al = $('#sf_alert_' + mod);
                    $al.removeClass('d-none alert-success').addClass('alert alert-danger py-2 mb-2').html('<i class="bx bx-error-circle me-1"></i>' + msg);
                }
            }
        });
    });
});
</script>
@endpush
