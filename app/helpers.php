<?php

use App\Models\GeneralSetting;

if (!function_exists('general_setting')) {
    /**
     * Get general setting instance or a specific attribute value
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function general_setting($key = null, $default = null)
    {
        $setting = GeneralSetting::getSettings();

        if (is_null($key)) {
            return $setting;
        }

        $value = $setting->{$key} ?? $default;

        return $value;
    }
}

if (!function_exists('company_name')) {
    function company_name($default = 'Erixon CRM')
    {
        return general_setting('company_name', $default);
    }
}

if (!function_exists('proposal_company_name')) {
    function proposal_company_name($default = 'Erixon CRM')
    {
        $propName = general_setting('proposal_company_name');
        return !empty($propName) ? $propName : company_name($default);
    }
}

if (!function_exists('module_field_visible')) {
    function module_field_visible(string $module, string $field): bool
    {
        return \App\Models\LeadSetting::isFieldVisible($module, $field);
    }
}

if (!function_exists('module_field_required')) {
    function module_field_required(string $module, string $field): bool
    {
        return \App\Models\LeadSetting::isFieldRequired($module, $field);
    }
}

if (!function_exists('company_logo')) {
    function company_logo($default = null)
    {
        $logo = general_setting('logo');

        if (!empty($logo)) {
            $clean = ltrim(str_replace('public/', '', $logo), '/');
            if (file_exists(public_path($clean))) {
                return get_media_url($clean);
            }
        }

        return $default;
    }
}

if (!function_exists('company_favicon')) {
    function company_favicon($default = null)
    {
        $favicon = general_setting('favicon');

        if (!empty($favicon)) {
            $clean = ltrim(str_replace('public/', '', $favicon), '/');
            if (file_exists(public_path($clean))) {
                return get_media_url($clean);
            }
        }

        return $default ?: get_media_url('assets/img/fav_icon.png');
    }
}

if (!function_exists('proposal_logo')) {
    function proposal_logo($default = null)
    {
        $logo = general_setting('proposal_logo');

        if (!empty($logo)) {
            $clean = ltrim(str_replace('public/', '', $logo), '/');
            if (file_exists(public_path($clean))) {
                return get_media_url($clean);
            }
        }

        return company_logo($default);
    }
}

if (!function_exists('pdf_logo_data_uri')) {
    /**
     * Resolve proposal_logo (falling back to company logo) as an inline base64 data URI
     * so DomPDF renders it reliably on both local and live servers without HTTP loopback issues.
     */
    function pdf_logo_data_uri(?string $overridePath = null): ?string
    {
        $candidates = array_filter([
            $overridePath,
            general_setting('proposal_logo'),
            general_setting('logo'),
        ]);

        foreach ($candidates as $raw) {
            $raw = trim((string) $raw);
            if ($raw === '') {
                continue;
            }

            // If full URL was stored, extract path segment for local file resolution
            if (filter_var($raw, FILTER_VALIDATE_URL)) {
                $urlPath = (string) parse_url($raw, PHP_URL_PATH);
                if ($pos = strpos($urlPath, '/uploads/')) {
                    $raw = substr($urlPath, $pos + 1);
                } elseif ($pos = strpos($urlPath, '/assets/')) {
                    $raw = substr($urlPath, $pos + 1);
                }
            }

            $clean = ltrim(str_replace('\\', '/', $raw), '/');
            if (str_starts_with($clean, 'public/')) {
                $clean = substr($clean, 7);
            }

            $pathsToTry = array_unique([
                public_path($clean),
                base_path('public/' . $clean),
                base_path($clean),
            ]);

            foreach ($pathsToTry as $fullPath) {
                if (is_file($fullPath) && is_readable($fullPath)) {
                    $bytes = @file_get_contents($fullPath);
                    if ($bytes === false || $bytes === '') {
                        continue;
                    }

                    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                    $mime = match ($ext) {
                        'jpg', 'jpeg' => 'image/jpeg',
                        'png' => 'image/png',
                        'gif' => 'image/gif',
                        'webp' => 'image/webp',
                        'svg' => 'image/svg+xml',
                        default => (@mime_content_type($fullPath) ?: 'image/png'),
                    };

                    return 'data:' . $mime . ';base64,' . base64_encode($bytes);
                }
            }
        }

        return proposal_logo() ?: company_logo();
    }
}
if (!function_exists('theme_color')) {
    function theme_color($default = '#00b2a9')
    {
        return general_setting('theme_color', $default);
    }
}

if (!function_exists('whatsapp_no')) {
    function whatsapp_no($default = null)
    {
        return general_setting('whatsapp_no', $default);
    }
}

if (!function_exists('upload_file')) {
    function upload_file(
        \Illuminate\Http\UploadedFile $file,
        string $category = 'documents',
        ?string $oldFilePath = null,
        ?string $customPrefix = null
    ): string {
        return \App\Services\FileUploadService::upload(
            $file,
            $category,
            $oldFilePath,
            $customPrefix
        );
    }
}

if (!function_exists('delete_file')) {
    function delete_file(?string $filePath): bool
    {
        return \App\Services\FileUploadService::delete($filePath);
    }
}


if (!function_exists('get_media_url')) {
    /**
     * Get accessible URL for uploaded media file (handles both local dev and live server subdirectories).
     *
     * @param string|null $filePath
     * @return string|null
     */
    function get_media_url(?string $filePath): ?string
    {
        if (empty($filePath)) {
            return null;
        }

        if (filter_var($filePath, FILTER_VALIDATE_URL)) {
            return $filePath;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $filePath), '/');

        // Always strip any existing leading public/ to get clean relative path
        if (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, 7);
        }

        // Check if environment is live server or base URL has subfolder without /public
        $appUrl = (string) config('app.url', '');
        $requestRoot = '';
        $requestHost = '';
        try {
            if (app()->bound('request') && request()) {
                $requestRoot = (string) request()->root();
                $requestHost = (string) request()->getHost();
            }
        } catch (\Throwable $e) {
            // CLI fallback
        }

        $servedFromProjectRoot = false;
        if (!empty($_SERVER['SCRIPT_FILENAME'])) {
            $scriptDir = realpath(dirname((string) $_SERVER['SCRIPT_FILENAME']));
            $publicDir = realpath(public_path());
            if ($scriptDir && $publicDir && $scriptDir !== $publicDir && basename((string) $_SERVER['SCRIPT_FILENAME']) === 'index.php') {
                $servedFromProjectRoot = true;
            }
        }

        $isLiveOrSubdir = $servedFromProjectRoot
            || str_contains($requestHost, 'erixon.in')
            || str_contains($requestRoot, 'erixon.in')
            || str_contains($appUrl, 'erixon.in')
            || str_contains($requestHost, 'hostingersite.com')
            || (str_contains($requestRoot, '/crm') && !str_ends_with(rtrim($requestRoot, '/'), '/public'))
            || (str_contains($appUrl, '/crm') && !str_ends_with(rtrim($appUrl, '/'), '/public'));

        if ($isLiveOrSubdir) {
            if (!str_starts_with($cleanPath, 'public/')) {
                $cleanPath = 'public/' . $cleanPath;
            }
        }

        return asset($cleanPath);
    }
}
