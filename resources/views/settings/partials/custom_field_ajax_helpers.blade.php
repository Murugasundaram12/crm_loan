    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest'
        }
    });

    function escapeSettingsHtml(str) {
        return $('<div>').text(str == null ? '' : String(str)).html();
    }

    function extractSettingsAjaxError(xhr, fallbackMessage) {
        if (!xhr) {
            return fallbackMessage;
        }
        if (xhr.status === 0) {
            return 'Network or protocol error (HTTP 0). Check internet connection or HTTPS/HTTP mismatch.';
        }
        if (xhr.responseJSON && xhr.responseJSON.message) {
            let msg = xhr.responseJSON.message;
            if (xhr.responseJSON.errors) {
                const firstKey = Object.keys(xhr.responseJSON.errors)[0];
                if (firstKey && xhr.responseJSON.errors[firstKey] && xhr.responseJSON.errors[firstKey][0]) {
                    msg = xhr.responseJSON.errors[firstKey][0];
                }
            }
            return msg + ' (HTTP ' + xhr.status + ')';
        }
        if (xhr.status === 419) {
            return 'Session / CSRF token expired (HTTP 419). Please refresh the page and try again.';
        }
        if (xhr.status === 403) {
            return 'Permission denied (HTTP 403): you do not have edit permission.';
        }
        if (xhr.status === 404) {
            return 'Endpoint not found (HTTP 404). Please check route/cache configuration.';
        }
        if (xhr.status === 405) {
            return 'HTTP method mismatch (HTTP 405). Check HTTP/HTTPS proxy redirect or route cache.';
        }
        if (xhr.responseText) {
            const plainText = $('<div>').html(xhr.responseText).text().replace(/\s+/g, ' ').trim();
            if (plainText) {
                return 'HTTP ' + xhr.status + ': ' + plainText.substring(0, 220);
            }
        }
        return fallbackMessage + (xhr.status ? ' (HTTP ' + xhr.status + ')' : '');
    }

    function clearModalBannerError(modalSelector) {
        $(modalSelector).find('.settings-modal-error-banner').remove();
    }

    function showModalBannerError(modalSelector, message) {
        clearModalBannerError(modalSelector);
        const $modalBody = $(modalSelector).find('.modal-body').first();
        if ($modalBody.length) {
            $modalBody.prepend(`
                <div class="alert alert-danger alert-dismissible fade show settings-modal-error-banner mb-3" role="alert">
                    <i class="bx bx-error-circle me-1"></i> ${escapeSettingsHtml(message)}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `);
        }
    }
