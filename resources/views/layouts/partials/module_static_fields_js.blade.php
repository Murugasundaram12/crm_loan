@php
    $__sfConfig = \App\Models\LeadSetting::getModuleFieldConfig($module);
@endphp
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sfConfig = @json($__sfConfig);

    function applyStaticFieldSettings(root) {
        if (!sfConfig || typeof sfConfig !== 'object') return;
        Object.keys(sfConfig).forEach(function (fieldKey) {
            const cfg = sfConfig[fieldKey] || {};
            const visible = !!cfg.visible;
            const required = visible && !!cfg.required;

            const selectors = [
                `[name="${fieldKey}"]`,
                `[name="${fieldKey}[]"]`
            ];
            selectors.forEach(function (sel) {
                root.querySelectorAll(sel).forEach(function (el) {
                    if (el.type === 'hidden') return;
                    const col = el.closest('[class*="col-md-"], [class*="col-lg-"], .col-12, .col, .mb-3, .mb-4');
                    const label = col ? col.querySelector('label.form-label, label') : null;

                    if (!visible) {
                        el.removeAttribute('required');
                        if (col) col.classList.add('d-none', 'sf-hidden-field');
                    } else {
                        if (col) col.classList.remove('d-none', 'sf-hidden-field');
                        if (required) {
                            el.setAttribute('required', 'required');
                            if (label && !label.querySelector('.text-danger')) {
                                const star = document.createElement('span');
                                star.className = 'text-danger sf-req-star';
                                star.textContent = ' *';
                                label.appendChild(star);
                            }
                        } else {
                            el.removeAttribute('required');
                            if (label) {
                                label.querySelectorAll('.text-danger').forEach(function (s) {
                                    s.remove();
                                });
                            }
                        }
                    }
                });
            });
        });
    }

    document.querySelectorAll('.modal').forEach(function (modalEl) {
        applyStaticFieldSettings(modalEl);
        modalEl.addEventListener('shown.bs.modal', function () {
            applyStaticFieldSettings(modalEl);
        });
    });
});
</script>
