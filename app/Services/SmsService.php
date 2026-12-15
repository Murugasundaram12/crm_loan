<?php

namespace App\Services;

use App\Models\CallLog;
use App\Models\GeneralSetting;
use App\Models\SmsLog;
use App\Models\Template;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public const MISSED_CALL_STATUSES = [
        'missed',
        'no answer',
        'rejected',
        'declined',
        'unanswered',
        'busy',
        'line busy',
        'switched off',
        'switch off',
        'switched_off',
        'not reachable',
        'out of reach',
        'unable to connect',
    ];

    /**
     * Render DLT template placeholders ({#alp#} sequentially and {#cbn#} with staff mobile).
     */
    public static function renderTemplate(string $content, array $alpValues = [], ?string $cbn = null): string
    {
        $callbackNo = trim((string) ($cbn ?? ''));
        if ($callbackNo === '') {
            $callbackNo = trim((string) (\Illuminate\Support\Facades\Auth::user()?->mobile_number ?? ''));
        }
        if ($callbackNo === '') {
            $gs = GeneralSetting::getSettings();
            $callbackNo = trim((string) ($gs->whatsapp_no ?? ''));
        }

        $rendered = $content;
        foreach ($alpValues as $val) {
            $pos = strpos($rendered, '{#alp#}');
            if ($pos !== false) {
                $rendered = substr_replace($rendered, (string) $val, $pos, 7);
            }
        }
        $rendered = str_replace('{#alp#}', '', $rendered);
        $rendered = str_replace('{#cbn#}', $callbackNo, $rendered);

        return trim(preg_replace('/\s+/', ' ', $rendered));
    }

    /**
     * Normalize mobile number to 10 digits for InstantAlerts.in SMS gateway.
     */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) >= 10) {
            return substr($digits, -10);
        }
        return $digits;
    }

    /**
     * Send SMS via InstantAlerts Gateway API and log into sms_logs.
     */
    public static function sendByTemplateName(
        string $templateName,
        string $phone,
        array $alpValues = [],
        ?string $cbn = null,
        ?int $callId = null
    ): array {
        $template = Template::where('template_name', $templateName)
            ->where('status', 'Active')
            ->first();

        if (!$template) {
            return ['status' => false, 'message' => "Active template '{$templateName}' not found."];
        }

        $normalizedPhone = self::normalizePhone($phone);
        if (empty($normalizedPhone)) {
            return ['status' => false, 'message' => 'Invalid phone number.'];
        }

        $message = self::renderTemplate($template->content, $alpValues, $cbn);

        $gs = GeneralSetting::getSettings();
        $apiKey   = trim((string) ($gs->instantalerts_api_key ?: config('services.instantalerts.api_key', '')));
        $senderId = trim((string) ($gs->instantalerts_sender_id ?: config('services.instantalerts.sender_id', 'ERIXON')));
        $route    = trim((string) config('services.instantalerts.route', '2'));
        $apiUrl   = trim((string) config('services.instantalerts.url', 'https://instantalerts.in/api/smsapi'));

        if ($apiKey === '') {
            SmsLog::create([
                'template_id'     => $template->template_id,
                'template_name'   => $template->template_name,
                'dlt_template_id' => $template->dlt_template_id,
                'call_id'         => $callId,
                'phone'           => $normalizedPhone,
                'message'         => $message,
                'provider'        => 'instantalerts',
                'status'          => 'skipped',
                'response'        => 'InstantAlerts API key is not configured.',
            ]);

            return ['status' => false, 'message' => 'InstantAlerts API key not configured.'];
        }

        $params = [
            'key'    => $apiKey,
            'route'  => $route,
            'sender' => $senderId,
            'number' => $normalizedPhone,
            'sms'    => $message,
        ];
        if (!empty($template->dlt_template_id)) {
            $params['templateid'] = $template->dlt_template_id;
        }

        try {
            $response = Http::timeout(10)->get($apiUrl, $params);
            $ok = $response->successful();

            SmsLog::create([
                'template_id'     => $template->template_id,
                'template_name'   => $template->template_name,
                'dlt_template_id' => $template->dlt_template_id,
                'call_id'         => $callId,
                'phone'           => $normalizedPhone,
                'message'         => $message,
                'provider'        => 'instantalerts',
                'status'          => $ok ? 'sent' : 'failed',
                'response'        => $response->body(),
            ]);

            return ['status' => $ok, 'message' => $ok ? 'SMS sent.' : 'SMS gateway error.', 'body' => $response->body()];
        } catch (\Throwable $e) {
            Log::error('InstantAlerts SMS error: ' . $e->getMessage());
            SmsLog::create([
                'template_id'     => $template->template_id,
                'template_name'   => $template->template_name,
                'dlt_template_id' => $template->dlt_template_id,
                'call_id'         => $callId,
                'phone'           => $normalizedPhone,
                'message'         => $message,
                'provider'        => 'instantalerts',
                'status'          => 'failed',
                'response'        => $e->getMessage(),
            ]);

            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Auto-send Erixoncrm2 (Missed Call / Unable to Connect) SMS when a call log is missed/unanswered.
     */
    public static function sendMissedCallSms(CallLog $callLog): void
    {
        $gs = GeneralSetting::getSettings();
        if (isset($gs->sms_auto_missed_call) && !$gs->sms_auto_missed_call) {
            return;
        }

        $statusLower = strtolower(trim((string) ($callLog->call_status ?? '')));
        if (!in_array($statusLower, self::MISSED_CALL_STATUSES, true)) {
            return;
        }

        $phone = self::normalizePhone($callLog->phone);
        if (empty($phone)) {
            return;
        }

        // Prevent duplicate SMS to the same phone within the last 1 hour
        $recentExists = SmsLog::where('phone', $phone)
            ->where('template_name', 'Erixoncrm2')
            ->where('created_at', '>=', now()->subHour())
            ->exists();

        if ($recentExists) {
            return;
        }

        $customerName = trim((string) ($callLog->customer_name ?? 'Customer'));
        if ($customerName === '' || $customerName === 'Unknown') {
            $customerName = 'Customer';
        }

        $staffCbn = $callLog->user?->mobile_number;
        self::sendByTemplateName(
            templateName: 'Erixoncrm2',
            phone: $phone,
            alpValues: [$customerName],
            cbn: $staffCbn,
            callId: $callLog->call_id
        );
    }

    public static function sendCallOutcomeSms(CallLog $callLog): void
    {
        if (($callLog->call_category ?? 'customer') === 'staff' || !empty($callLog->to_user_id)) {
            return;
        }

        $statusLower = strtolower(trim((string) ($callLog->call_status ?? '')));
        if (in_array($statusLower, self::MISSED_CALL_STATUSES, true)) {
            self::sendMissedCallSms($callLog);
            return;
        }

        if (in_array($statusLower, ['answered', 'completed'], true)) {
            $phone = self::normalizePhone($callLog->phone);
            if ($phone === '') return;

            $recent = SmsLog::where('phone', $phone)
                ->where('template_name', 'Erixoncrm8')
                ->where('created_at', '>=', now()->subDay())
                ->exists();
            if ($recent) return;

            $customerName = trim((string) ($callLog->customer_name ?? 'Customer'));
            if ($customerName === '' || $customerName === 'Unknown') $customerName = 'Customer';
            self::sendByTemplateName('Erixoncrm8', $phone, [$customerName], $callLog->user?->mobile_number, $callLog->call_id);
        }
    }

    public static function sendForLeadCreated(\App\Models\Lead $lead): void
    {
        $cust = $lead->customer;
        $phone = $cust?->mobile ?? null;
        if (empty($phone)) return;
        $name = $cust?->name ?? 'Customer';
        $req = $lead->leadRequirement?->name ?? 'our services';
        $cbn = $lead->assignedUser?->mobile_number ?? $lead->creator?->mobile_number;
        self::sendByTemplateName('Erixoncrm1', $phone, [$name, $req], $cbn);
    }

    public static function sendForLeadUpdated(\App\Models\Lead $lead): void
    {
        if (!$lead->wasChanged('lead_stage_id') || empty($lead->lead_stage_id)) return;
        $stageName = strtolower(trim((string) ($lead->leadStage?->name ?? '')));
        if (str_contains($stageName, 'sale closed')) return;
        if (str_contains($stageName, 'lost') || str_contains($stageName, 'closed') || str_contains($stageName, 'not interested')) {
            $cust = $lead->customer;
            if (!empty($cust?->mobile)) {
                $cbn = $lead->assignedUser?->mobile_number ?? $lead->creator?->mobile_number;
                self::sendByTemplateName('Erixoncrm6', $cust->mobile, [$cust->name ?? 'Customer'], $cbn);
            }
        }
    }

    public static function sendForProposalCreated(\App\Models\Proposal $proposal): void
    {
        if (empty($proposal->customer_mobile)) return;
        $cbn = $proposal->sales_manager_mobile ?: $proposal->salesManager?->mobile_number ?: $proposal->creator?->mobile_number;
        self::sendByTemplateName('Erixoncrm3', $proposal->customer_mobile, [$proposal->customer_name ?? 'Customer'], $cbn);
    }

    public static function sendForDemoCreated(\App\Models\DemoProcess $dp): void
    {
        if (empty($dp->customer_phone)) return;
        $dateStr = $dp->demo_date ? \Carbon\Carbon::parse($dp->demo_date)->format('d-m-Y') : '';
        $cbn = $dp->subAssignedUser?->mobile_number ?? $dp->assignedUser?->mobile_number ?? $dp->creator?->mobile_number;
        self::sendByTemplateName('Erixoncrm10', $dp->customer_phone, [
            $dp->customer_name ?? 'Customer',
            $dateStr,
            (string) ($dp->demo_time ?? ''),
        ], $cbn);
    }

    public static function sendForFollowupCreated(\App\Models\Followup $fu): void
    {
        $cust = $fu->customer ?? $fu->lead?->customer;
        $phone = $cust?->mobile ?? null;
        if (empty($phone)) return;
        $name = $cust?->name ?? 'Customer';
        $cbn = $fu->forwardedTo?->mobile_number ?? $fu->creator?->mobile_number;
        if (!empty($fu->next_followup_date)) {
            $dt = \Carbon\Carbon::parse($fu->next_followup_date)->format('d-m-Y');
            self::sendByTemplateName('Erixoncrm12', $phone, [$name, $dt], $cbn);
        } else {
            self::sendByTemplateName('Erixoncrm7', $phone, [$name], $cbn);
        }
    }

    public static function sendForPaymentCreated(\App\Models\Payment $payment): void
    {
        $cust = $payment->customer ?? $payment->lead?->customer;
        $phone = $cust?->mobile ?? null;
        if (empty($phone)) return;
        $amt = 'Rs. ' . number_format((float) $payment->total_amount, 2);
        $cbn = $payment->creator?->mobile_number;
        self::sendByTemplateName('Erixoncrm17', $phone, [$cust?->name ?? 'Customer', $amt], $cbn);
    }

    public static function sendForCreditRequestUpdated(\App\Models\CreditRequest $cr): void
    {
        if ($cr->wasChanged('status') && trim((string) $cr->status) === 'Credit Added') {
            $cust = $cr->customer;
            $phone = $cr->phone ?: $cust?->mobile;
            if (empty($phone)) return;
            $cbn = $cr->requester?->mobile_number;
            self::sendByTemplateName('Erixoncrm18', $phone, [
                $cust?->name ?? 'Customer',
                'Credit Request',
                'Credit Added',
            ], $cbn);
        }
    }
}
