<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Http\Request;

trait NormalizesApiPayload
{
    /**
     * Convert empty / 'null' / 'undefined' / non-positive numeric FK fields to null before validation.
     */
    protected function normalizeNullableFkIds(array &$payload, array $keys): void
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }

            $value = $payload[$key];
            if ($value === null || $value === '' || $value === 0 || $value === '0') {
                $payload[$key] = null;
                continue;
            }

            if (is_string($value)) {
                $trimmed = trim($value);
                $lower = strtolower($trimmed);
                if ($trimmed === '' || $lower === 'null' || $lower === 'undefined') {
                    $payload[$key] = null;
                } elseif (is_numeric($trimmed) && (int) $trimmed <= 0) {
                    $payload[$key] = null;
                } else {
                    $payload[$key] = $trimmed;
                }
            } elseif (is_numeric($value) && (int) $value <= 0) {
                $payload[$key] = null;
            }
        }
    }

    /**
     * Normalize ID array inputs (arrays, JSON arrays, or comma-separated strings) to positive integer arrays.
     *
     * @return array<int>
     */
    protected function normalizeIdArray($raw): array
    {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '' || strtolower($trimmed) === 'null' || strtolower($trimmed) === 'undefined') {
                return [];
            }
            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                $raw = is_array($decoded) ? $decoded : [];
            } else {
                $raw = array_map('trim', explode(',', $trimmed));
            }
        } elseif (!is_array($raw)) {
            $raw = ($raw !== null && $raw !== '') ? [$raw] : [];
        }

        $ids = [];
        foreach ($raw as $item) {
            if (is_numeric($item) && (int) $item > 0) {
                $ids[] = (int) $item;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Normalize array FK keys (e.g. branch_ids, team_ids, joining_staff_ids) in payload in-place.
     */
    protected function normalizeNullableIdArrays(array &$payload, array $keys): void
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }

            $val = $payload[$key];
            if ($val === null || $val === '' || (is_string($val) && in_array(strtolower(trim($val)), ['', 'null', 'undefined'], true))) {
                $payload[$key] = null;
                continue;
            }

            $payload[$key] = $this->normalizeIdArray($val);
        }
    }

    /**
     * Convert empty strings / 'null' / 'undefined' on optional string/scalar fields to null.
     */
    protected function normalizeNullableScalars(array &$payload, array $keys): void
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }

            $value = $payload[$key];
            if ($value === null || $value === '') {
                $payload[$key] = null;
                continue;
            }

            if (is_string($value)) {
                $trimmed = trim($value);
                $lower = strtolower($trimmed);
                $payload[$key] = ($trimmed === '' || $lower === 'null' || $lower === 'undefined') ? null : $trimmed;
            }
        }
    }

    /**
     * Normalize date/datetime fields in payload to MySQL Y-m-d or Y-m-d H:i:s before validation.
     */
    protected function normalizeDateFields(array &$payload, array $keys, bool $withTime = false): void
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }

            $raw = $payload[$key];
            if ($raw === null || $raw === '' || (is_string($raw) && in_array(strtolower(trim($raw)), ['', 'null', 'undefined'], true))) {
                $payload[$key] = null;
                continue;
            }

            $parsed = $withTime ? $this->parseDateTimeYmdHis($raw) : $this->parseDateYmd($raw);
            if ($parsed !== null) {
                $payload[$key] = $parsed;
            }
        }
    }

    /**
     * Parse mobile/web date strings (Y-m-d, ISO-8601, d/m/Y, d-m-Y, Y/m/d) into Y-m-d.
     */
    protected function parseDateYmd($rawDate): ?string
    {
        $dt = $this->parseCarbonFlexible($rawDate);
        return $dt ? $dt->format('Y-m-d') : null;
    }

    /**
     * Parse mobile/web datetime strings into Y-m-d H:i:s in app timezone.
     */
    protected function parseDateTimeYmdHis($rawDateTime): ?string
    {
        $dt = $this->parseCarbonFlexible($rawDateTime);
        return $dt ? $dt->format('Y-m-d H:i:s') : null;
    }

    /**
     * Flexibly parse d/m/Y, d-m-Y, ISO-8601, and standard date strings into a Carbon instance.
     */
    protected function parseCarbonFlexible($raw): ?Carbon
    {
        if ($raw instanceof Carbon) {
            return $raw->copy();
        }
        if ($raw === null || !is_scalar($raw)) {
            return null;
        }

        $trimmed = trim((string) $raw);
        if ($trimmed === '' || in_array(strtolower($trimmed), ['null', 'undefined'], true)) {
            return null;
        }

        $tz = config('app.timezone', 'Asia/Kolkata');

        $explicitFormats = [
            'd/m/Y H:i:s',
            'd/m/Y h:i A',
            'd/m/Y H:i',
            'd/m/Y',
            'd-m-Y H:i:s',
            'd-m-Y h:i A',
            'd-m-Y H:i',
            'd-m-Y',
            'Y/m/d H:i:s',
            'Y/m/d',
        ];
        foreach ($explicitFormats as $fmt) {
            if (preg_match('/^\d{2}[\/\-]\d{2}[\/\-]\d{4}|^\d{4}\/\d{2}\/\d{2}/', $trimmed)) {
                try {
                    return Carbon::createFromFormat($fmt, $trimmed, $tz);
                } catch (\Throwable $e) {
                    // try next
                }
            }
        }

        try {
            $parsed = Carbon::parse($trimmed);
            return $parsed->setTimezone($tz);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Parse month filter inputs (YYYY-MM, MM-YYYY, YYYY/MM, MM/YYYY, or any date) safely.
     *
     * @return array{year:int, month:int, ym:string}|null
     */
    protected function parseMonthFilter($rawMonth): ?array
    {
        if ($rawMonth === null || !is_scalar($rawMonth)) {
            return null;
        }

        $trimmed = trim((string) $rawMonth);
        if ($trimmed === '' || in_array(strtolower($trimmed), ['null', 'undefined'], true)) {
            return null;
        }

        if (preg_match('/^(\d{4})[\/\-](\d{1,2})$/', $trimmed, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            if ($month >= 1 && $month <= 12) {
                return ['year' => $year, 'month' => $month, 'ym' => sprintf('%04d-%02d', $year, $month)];
            }
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{4})$/', $trimmed, $m)) {
            $month = (int) $m[1];
            $year = (int) $m[2];
            if ($month >= 1 && $month <= 12) {
                return ['year' => $year, 'month' => $month, 'ym' => sprintf('%04d-%02d', $year, $month)];
            }
        }

        $dt = $this->parseCarbonFlexible($trimmed);
        if ($dt) {
            return ['year' => (int) $dt->year, 'month' => (int) $dt->month, 'ym' => $dt->format('Y-m')];
        }

        return null;
    }

    /**
     * Map case-insensitive string enum values to canonical allowed values before validation.
     *
     * @param  array<string, mixed>  $canonicalMap  Keys MUST be lowercase strings.
     */
    protected function normalizeCaseInsensitiveEnum(array &$payload, string $key, array $canonicalMap): void
    {
        if (!array_key_exists($key, $payload)) {
            return;
        }

        $val = $payload[$key];
        if ($val === null || !is_scalar($val)) {
            return;
        }

        $lower = strtolower(trim((string) $val));
        if ($lower === '' || $lower === 'null' || $lower === 'undefined') {
            $payload[$key] = null;
            return;
        }

        if (array_key_exists($lower, $canonicalMap)) {
            $payload[$key] = $canonicalMap[$lower];
        }
    }

    /**
     * Normalize 0/1 or active/inactive boolean-like status fields before validation.
     */
    protected function normalizeBooleanStatus(array &$payload, string $key = 'status', ?int $default = null): void
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null || $payload[$key] === '') {
            if ($default !== null) {
                $payload[$key] = $default;
            } elseif (array_key_exists($key, $payload)) {
                $payload[$key] = null;
            }
            return;
        }

        $raw = $payload[$key];
        if (is_bool($raw)) {
            $payload[$key] = $raw ? 1 : 0;
            return;
        }

        if (is_string($raw)) {
            $lower = strtolower(trim($raw));
            if ($lower === '' || $lower === 'null' || $lower === 'undefined') {
                $payload[$key] = $default;
                return;
            }
            if (in_array($lower, ['0', 'false', 'inactive', 'closed', 'no', 'disabled'], true)) {
                $payload[$key] = 0;
                return;
            }
            if (in_array($lower, ['1', 'true', 'active', 'open', 'yes', 'enabled'], true)) {
                $payload[$key] = 1;
                return;
            }
        } elseif (is_numeric($raw)) {
            $payload[$key] = ((int) $raw) ? 1 : 0;
        }
    }

    /**
     * Safely read a positive integer filter from query/body (returns null for 0, '0', '', 'null').
     */
    protected function positiveIntFilter(Request $request, string $key): ?int
    {
        if (!$request->filled($key)) {
            return null;
        }

        $val = $request->input($key);
        if (!is_numeric($val)) {
            return null;
        }

        $intVal = (int) $val;
        return $intVal > 0 ? $intVal : null;
    }

    /**
     * Format date custom field values cleanly if custom_fields has Date-typed values.
     */
    protected function normalizeCustomFieldDateValues(array &$payload, array $dateFieldNames): void
    {
        if (empty($dateFieldNames) || empty($payload['custom_fields']) || !is_array($payload['custom_fields'])) {
            return;
        }

        foreach ($dateFieldNames as $fieldName) {
            if (!array_key_exists($fieldName, $payload['custom_fields'])) {
                continue;
            }
            $val = $payload['custom_fields'][$fieldName];
            if ($val === '' || (is_string($val) && in_array(strtolower(trim($val)), ['', 'null', 'undefined'], true))) {
                $payload['custom_fields'][$fieldName] = null;
                continue;
            }
            $parsed = $this->parseDateYmd($val);
            if ($parsed !== null) {
                $payload['custom_fields'][$fieldName] = $parsed;
            }
        }
    }
}
