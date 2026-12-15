<?php

namespace App\Http\Controllers;

use App\Models\CreditRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadRequirement;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\User;
use App\Notifications\CreditRequestApprovedByAdmin;
use App\Notifications\CreditRequestApprovedByProductManager;
use App\Notifications\CreditRequestCreatedNotification;
use App\Traits\SendsPushNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CreditRequestController extends Controller
{
    use SendsPushNotifications;
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        $user = Auth::user();
        $data['leads']            = Lead::forUser($user)->with('customer')->orderBy('lead_id', 'DESC')->get();
        $data['leadSources']      = LeadSource::where('status', 1)->orderBy('lead_sources_id')->get();
        $data['leadRequirements'] = LeadRequirement::where('status', 1)->orderBy('name')->get();
        $leadCustomerIds = Lead::forUser($user)->whereNotNull('customer_id')->pluck('customer_id')->all();
        $customerQuery = Customer::where('status', 1);
        if ($user && !$user->isAdmin() && !$user->isSuperAdmin()) {
            $customerQuery->where(function ($q) use ($user, $leadCustomerIds) {
                $q->forUser($user);
                if (!empty($leadCustomerIds)) {
                    $q->orWhereIn('customer_id', $leadCustomerIds);
                }
            });
        }

        $data['customers'] = $customerQuery->orderBy('name')->get();

        $customFields = \App\Models\CreditRequestCustomField::where('status', 1)->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();

        $standardFields = [
            'customer_info'    => 'Customer / User',
            'contact_info'     => 'Phone / Email',
            'lead_source'      => 'Lead Source',
            'lead_stage'       => 'Lead Stages',
            'lead_requirement' => 'Lead Requirements',
            'lost_reason'      => 'Lost Reason',
            'credit_amount'    => 'Credit Amount',
            'is_estimate'      => 'Type',
            'status'           => 'Status',
            'requested_by'     => 'Requested By',
            'created_at'       => 'Date',
        ];

        $allAvailableFieldsMap = [];
        foreach ($standardFields as $key => $label) {
            $allAvailableFieldsMap[$key] = [
                'key'   => $key,
                'label' => $label,
                'type'  => 'standard',
            ];
        }

        foreach ($customFields as $cf) {
            $allAvailableFieldsMap[$cf->field_name] = [
                'key'   => $cf->field_name,
                'label' => $cf->field_label,
                'type'  => 'custom',
                'field' => $cf,
            ];
        }

        $setting = \App\Models\LeadSetting::getSettings();
        $savedColumns = $setting->credit_request_list_columns;

        if (empty($savedColumns) || !is_array($savedColumns)) {
            $savedColumns = array_keys($allAvailableFieldsMap);
        } else {
            $savedColumns = array_values(array_filter($savedColumns, function ($key) use ($allAvailableFieldsMap) {
                return isset($allAvailableFieldsMap[$key]);
            }));
        }

        $visibleColumns = [];
        foreach ($savedColumns as $colKey) {
            if (isset($allAvailableFieldsMap[$colKey])) {
                $visibleColumns[] = $allAvailableFieldsMap[$colKey];
            }
        }

        $data['customFields']   = $customFields;
        $data['visibleColumns'] = $visibleColumns;

        return view('credit_requests.view', $data);
    }

    public function listData(Request $request)
    {
        $user   = Auth::user();
        $status = $request->input('status');

        $query = CreditRequest::forUser($user)->with([
            'lead:lead_id,lead_title,customer_id,lead_source_id,lead_stage_id,lead_requirement_id,lost_reason_id',
            'lead.customer:customer_id,name,mobile,email',
            'lead.leadStage:lead_stage_id,name',
            'lead.leadRequirement:lead_requirements_id,name',
            'lead.lostReason:lost_reason_id,reason',
            'customer:customer_id,name,mobile,email,credit_balance',
            'leadSource:lead_sources_id,name',
            'leadRequirement:lead_requirements_id,name',
            'adminApprover:id,name',
            'supportApprover:id,name',
            'requester:id,name'
        ]);

        if (!empty($status) && strtolower($status) !== 'all') {
            $query->where('status', $status);
        }

        // Lead Requirement filter
        if ($request->filled('lead_requirement_id')) {
            $reqId = $request->input('lead_requirement_id');
            $query->where(function ($q) use ($reqId) {
                $q->where('lead_requirement_id', $reqId)
                  ->orWhereHas('lead', function ($lq) use ($reqId) {
                      $lq->where('lead_requirement_id', $reqId);
                  });
            });
        }

        // Date Period Filtering: daily, weekly, monthly, yearly, custom
        $filterType = $request->input('filter_type');
        $date       = $request->input('date');
        $week       = $request->input('week');
        $month      = $request->input('month');
        $year       = $request->input('year');
        $startDate  = $request->input('start_date');
        $endDate    = $request->input('end_date');

        if ($filterType === 'daily' && !empty($date)) {
            $query->whereDate('created_at', $date);
        } elseif ($filterType === 'weekly') {
            if (!empty($week) && preg_match('/^(\d{4})-W(\d{2})$/', $week, $matches)) {
                $wYear = (int)$matches[1];
                $wWeek = (int)$matches[2];
                $startOfWeek = \Carbon\Carbon::now()->setISODate($wYear, $wWeek)->startOfWeek();
                $endOfWeek   = \Carbon\Carbon::now()->setISODate($wYear, $wWeek)->endOfWeek();
                $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            } else {
                $refDate = !empty($startDate) ? \Carbon\Carbon::parse($startDate) : (!empty($date) ? \Carbon\Carbon::parse($date) : \Carbon\Carbon::today());
                $query->whereBetween('created_at', [
                    $refDate->copy()->startOfWeek(),
                    $refDate->copy()->endOfWeek(),
                ]);
            }
        } elseif ($filterType === 'monthly' && !empty($month)) {
            [$mYear, $mMonth] = array_pad(explode('-', $month), 2, null);
            $query->whereYear('created_at', $mYear ?: date('Y'))
                  ->whereMonth('created_at', $mMonth ?: date('m'));
        } elseif ($filterType === 'yearly') {
            $targetYear = !empty($year) ? $year : date('Y');
            $query->whereYear('created_at', $targetYear);
        } elseif ($filterType === 'custom') {
            if (!empty($startDate)) {
                $query->whereDate('created_at', '>=', $startDate);
            }
            if (!empty($endDate)) {
                $query->whereDate('created_at', '<=', $endDate);
            }
        }

        $creditRequests = $query->orderBy('credit_request_id', 'DESC')->get();

        return response()->json([
            'status' => true,
            'data'   => $creditRequests
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'customer_id'         => ['required', 'exists:customers,customer_id'],
            'lead_source_id'      => ['nullable', 'exists:lead_sources,lead_sources_id'],
            'lead_requirement_id' => ['nullable', 'exists:lead_requirements,lead_requirements_id'],
            'credit_amount'       => ['required', 'numeric', 'min:0.01'],
            'is_estimate'         => ['nullable', 'boolean'],
            'phone'               => ['nullable', 'string', 'max:30'],
            'email'               => ['nullable', 'email', 'max:255'],
        ];

        [$cfRules, $cfAttributes] = $this->getCustomFieldsRules();
        $rules = \App\Models\LeadSetting::applyStaticFieldRules('credit_request', array_merge($rules, $cfRules));

        $validated = $request->validate($rules, [], $cfAttributes);

        $customer = Customer::find($validated['customer_id']);

        // Block Credit Request if any mandatory Customer Additional Field is empty on this customer
        $requiredCustomerFields = \App\Models\CustomerCustomField::where('status', 1)
            ->where('is_required', 'Yes')
            ->get();
        if ($customer && $requiredCustomerFields->isNotEmpty()) {
            $custCf = is_array($customer->custom_fields) ? $customer->custom_fields : [];
            $missingLabels = [];
            foreach ($requiredCustomerFields as $rf) {
                $val = $custCf[$rf->field_name] ?? null;
                if ($val === null || (is_string($val) && trim($val) === '') || (is_array($val) && empty($val))) {
                    $missingLabels[] = $rf->field_label;
                }
            }
            if (!empty($missingLabels)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Cannot create Credit Request. Mandatory customer field(s) missing: ' . implode(', ', $missingLabels) . '. Please update Customer details first.',
                    'errors'  => [
                        'customer_id' => ['Mandatory customer field(s) missing: ' . implode(', ', $missingLabels)],
                    ],
                ], 422);
            }
        }

        $customFieldsData = $this->processCustomFieldsPayload($request->input('custom_fields', []));

        $creditRequest = CreditRequest::create([
            'customer_id'         => $validated['customer_id'],
            'lead_source_id'      => $validated['lead_source_id'] ?? null,
            'lead_requirement_id' => $validated['lead_requirement_id'] ?? null,
            'credit_amount'       => $validated['credit_amount'] ?? 0,
            'is_estimate'         => !empty($validated['is_estimate']) ? true : false,
            'phone'               => $validated['phone'] ?? $customer->mobile ?? null,
            'email'               => $validated['email'] ?? $customer->email ?? null,
            'status'              => 'Pending Accountant / HR Approval',
            'requested_by'        => Auth::id(),
            'custom_fields'       => $customFieldsData,
        ]);

        $creditRequest->load(['customer:customer_id,name', 'requester:id,name']);

        // Dispatch notification to Requester (Sales Staff) and Super Admins
        try {
            $amount = number_format((float) $creditRequest->credit_amount, 2);
            $customerName = $creditRequest->username ?? ($creditRequest->customer->name ?? 'Customer');
            $requester = Auth::user();
            $requesterName = $requester?->name ?? 'Sales Staff';

            if ($requester) {
                $requester->notify(new CreditRequestCreatedNotification($creditRequest));
                $this->sendPushNotification(
                    $requester,
                    'Credit Request Submitted',
                    "Your credit request of ₹{$amount} for {$customerName} has been submitted (Pending Accountant / HR Approval).",
                    ['credit_request_id' => $creditRequest->credit_request_id, 'id' => $creditRequest->credit_request_id, 'status' => $creditRequest->status, 'type' => 'credit_request']
                );
            }

            // Also notify Super Admins (excluding requester if requester is an admin)
            $superAdmins = User::where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->whereRaw('LOWER(name) IN (?, ?, ?)', ['super admin', 'super-admin', 'admin']);
                })->orWhere('id', 1);
            })
            ->where('id', '!=', Auth::id())
            ->get();

            foreach ($superAdmins as $adminUser) {
                $adminUser->notify(new CreditRequestCreatedNotification($creditRequest));
                $this->sendPushNotification(
                    $adminUser,
                    'New Credit Request Pending Approval',
                    "{$requesterName} submitted a credit request of ₹{$amount} for {$customerName} (Pending Accountant / HR Approval).",
                    ['credit_request_id' => $creditRequest->credit_request_id, 'id' => $creditRequest->credit_request_id, 'status' => $creditRequest->status, 'type' => 'credit_request']
                );
            }
        } catch (\Throwable $e) {
            Log::error('Error dispatching CreditRequestCreatedNotification: ' . $e->getMessage());
        }

        $msgType = !empty($validated['is_estimate']) ? 'Estimate Credit Request' : 'Credit Request';

        return response()->json([
            'status'  => true,
            'message' => "{$msgType} submitted successfully (Pending Accountant / HR Approval).",
            'data'    => $creditRequest
        ]);
    }

    public function edit($id)
    {
        $creditRequest = CreditRequest::forUser(Auth::user())->with(['customer', 'lead', 'requester', 'leadSource', 'leadRequirement'])->find($id);
        if (!$creditRequest) {
            return response()->json([
                'status'  => false,
                'message' => 'Credit request not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $creditRequest
        ]);
    }

    public function update(Request $request, $id)
    {
        $creditRequest = CreditRequest::forUser(Auth::user())->find($id);
        if (!$creditRequest) {
            return response()->json([
                'status'  => false,
                'message' => 'Credit request not found.'
            ], 404);
        }

        $rules = [
            'customer_id'         => ['required', 'exists:customers,customer_id'],
            'lead_source_id'      => ['nullable', 'exists:lead_sources,lead_sources_id'],
            'lead_requirement_id' => ['nullable', 'exists:lead_requirements,lead_requirements_id'],
            'credit_amount'       => ['required', 'numeric', 'min:0.01'],
            'is_estimate'         => ['nullable', 'boolean'],
            'phone'               => ['nullable', 'string', 'max:30'],
            'email'               => ['nullable', 'email', 'max:255'],
        ];

        [$cfRules, $cfAttributes] = $this->getCustomFieldsRules();
        $rules = \App\Models\LeadSetting::applyStaticFieldRules('credit_request', array_merge($rules, $cfRules));

        $validated = $request->validate($rules, [], $cfAttributes);

        $customer = Customer::find($validated['customer_id']);

        // Block Credit Request if any mandatory Customer Additional Field is empty on this customer
        $requiredCustomerFields = \App\Models\CustomerCustomField::where('status', 1)
            ->where('is_required', 'Yes')
            ->get();
        if ($customer && $requiredCustomerFields->isNotEmpty()) {
            $custCf = is_array($customer->custom_fields) ? $customer->custom_fields : [];
            $missingLabels = [];
            foreach ($requiredCustomerFields as $rf) {
                $val = $custCf[$rf->field_name] ?? null;
                if ($val === null || (is_string($val) && trim($val) === '') || (is_array($val) && empty($val))) {
                    $missingLabels[] = $rf->field_label;
                }
            }
            if (!empty($missingLabels)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Cannot create Credit Request. Mandatory customer field(s) missing: ' . implode(', ', $missingLabels) . '. Please update Customer details first.',
                    'errors'  => [
                        'customer_id' => ['Mandatory customer field(s) missing: ' . implode(', ', $missingLabels)],
                    ],
                ], 422);
            }
        }

        $customFieldsData = $this->processCustomFieldsPayload($request->input('custom_fields', []));

        $creditRequest->update([
            'customer_id'         => $validated['customer_id'],
            'lead_source_id'      => $validated['lead_source_id'] ?? null,
            'lead_requirement_id' => $validated['lead_requirement_id'] ?? null,
            'credit_amount'       => $validated['credit_amount'] ?? 0,
            'is_estimate'         => !empty($validated['is_estimate']) ? true : false,
            'phone'               => $validated['phone'] ?? $customer->mobile ?? null,
            'email'               => $validated['email'] ?? $customer->email ?? null,
            'custom_fields'       => $customFieldsData,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Credit request updated successfully.',
            'data'    => $creditRequest
        ]);
    }

    /**
     * Requirement 9 & 11: Admin Approval -> Status: Approved by Admin & Forwarded to Support Team
     */
    public function approveAdmin(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user->hasRole(['Super Admin', 'Admin', 'super admin', 'super-admin']) && !$user->isHr() && !$user->can('credit-requests.approve_admin')) {
            return response()->json(['status' => false, 'message' => 'Unauthorized action. Admin permission required.'], 403);
        }

        $creditRequest = CreditRequest::find($id);
        if (!$creditRequest) {
            return response()->json(['status' => false, 'message' => 'Credit request not found.'], 404);
        }

        $creditRequest->status            = 'Forwarded to Product Manager';
        $creditRequest->admin_approved_by = Auth::id();
        $creditRequest->admin_approved_at = now();
        $creditRequest->admin_remarks     = $request->input('admin_remarks');
        $creditRequest->save();

        // First Notification: Send ONLY to approving Super Admin and Product Manager users
        $recipients = collect();

        if ($user) {
            $recipients->push($user);
        }

        $productManagers = User::whereHas('roles', function ($query) {
            $query->whereRaw('LOWER(name) IN (?, ?, ?)', ['product manager', 'product-manager', 'product_manager']);
        })->get();

        foreach ($productManagers as $pm) {
            $recipients->push($pm);
        }

        // Add Requester (Sales Team Staff)
        if (!empty($creditRequest->requested_by)) {
            $requester = User::find($creditRequest->requested_by);
            if ($requester) {
                $recipients->push($requester);
            }
        }

        $recipients = $recipients->unique('id');

        $amount = number_format((float) $creditRequest->credit_amount, 2);
        $customerName = $creditRequest->username ?? ($creditRequest->customer->name ?? 'Customer');

        foreach ($recipients as $recipient) {
            $recipient->notify(new CreditRequestApprovedByAdmin($creditRequest));

            $isRequester = ($recipient->id == $creditRequest->requested_by);
            $title = 'Credit Request Approved by Admin';
            $body = $isRequester
                ? "Your credit request of ₹{$amount} for {$customerName} has been approved by Super Admin and forwarded to Product Manager."
                : "Super Admin approved credit request of ₹{$amount} for {$customerName}. Next, Product Manager approval is required.";

            $this->sendPushNotification(
                $recipient,
                $title,
                $body,
                ['credit_request_id' => $creditRequest->credit_request_id, 'id' => $creditRequest->credit_request_id, 'status' => $creditRequest->status, 'type' => 'credit_request']
            );
        }

        return response()->json([
            'status'  => true,
            'message' => 'Credit request approved by Admin and forwarded to Product Manager.',
            'data'    => $creditRequest
        ]);
    }

    /**
     * Requirement 9: Support Team Approval -> Credit Added to Customer Balance
     */
    public function approveSupport(Request $request, $id)
    {
        $user = Auth::user();
        $creditRequest = CreditRequest::with('leadRequirement')->find($id);
        if (!$creditRequest) {
            return response()->json(['status' => false, 'message' => 'Credit request not found.'], 404);
        }

        $isSupport1Stage = ($creditRequest->status === 'Forwarded to Support1');
        $hasPerm = $user->hasRole(['Super Admin', 'Admin', 'super admin', 'super-admin'])
            || ($isSupport1Stage && $user->hasRole(['support1', 'Support1', 'Support 1']))
            || (!$isSupport1Stage && $user->can('credit-requests.approve_support'));

        if (!$hasPerm) {
            return response()->json([
                'status'  => false,
                'message' => $isSupport1Stage
                    ? 'Unauthorized action. Support1 role permission required.'
                    : 'Unauthorized action. Product Manager / Support permission required.',
            ], 403);
        }

        if ($creditRequest->status === 'Credit Added') {
            return response()->json(['status' => false, 'message' => 'Credit has already been added for this request.'], 422);
        }

        // If Product Manager approves a DataBase / Web requirement, forward to Support1 first
        if (!$isSupport1Stage && $creditRequest->requiresSupport1Approval()) {
            $creditRequest->status              = 'Forwarded to Support1';
            $creditRequest->support_approved_by = Auth::id();
            $creditRequest->support_approved_at = now();
            $creditRequest->support_remarks     = $request->input('support_remarks');
            $creditRequest->save();

            $support1Users = User::where('status', 1)
                ->whereHas('roles', fn ($q) => $q->whereRaw('LOWER(name) IN (?, ?)', ['support1', 'support 1']))
                ->get();
            $amount = number_format((float) $creditRequest->credit_amount, 2);
            $customerName = $creditRequest->username ?? ($creditRequest->customer->name ?? 'Customer');

            foreach ($support1Users as $s1User) {
                $this->sendPushNotification(
                    $s1User,
                    'Credit Request Forwarded to Support1',
                    "Product Manager approved credit request of ₹{$amount} for {$customerName}. Support1 approval is required.",
                    ['credit_request_id' => $creditRequest->credit_request_id, 'id' => $creditRequest->credit_request_id, 'status' => $creditRequest->status, 'type' => 'credit_request']
                );
            }

            return response()->json([
                'status'  => true,
                'message' => 'Product Manager approved. Forwarded to Support1 for final approval.',
                'data'    => $creditRequest,
            ]);
        }

        if ($isSupport1Stage) {
            $creditRequest->status               = 'Credit Added';
            $creditRequest->support1_approved_by = Auth::id();
            $creditRequest->support1_approved_at = now();
            $creditRequest->support1_remarks     = $request->input('support_remarks');
            $creditRequest->save();
        } else {
            $creditRequest->status              = 'Credit Added';
            $creditRequest->support_approved_by = Auth::id();
            $creditRequest->support_approved_at = now();
            $creditRequest->support_remarks     = $request->input('support_remarks');
            $creditRequest->save();
        }

        // Add credit amount to Customer balance
        $customer = Customer::find($creditRequest->customer_id);
        if ($customer) {
            $customer->credit_balance = floatval($customer->credit_balance ?? 0) + floatval($creditRequest->credit_amount);
            $customer->save();
        }

        // Second Notification: Send ONLY to approving Product Manager and the handling Super Admin
        $recipients = collect();

        if ($user) {
            $recipients->push($user);
        }

        $adminId = $creditRequest->admin_approved_by ?: 1;
        $superAdminUser = User::find($adminId);
        if ($superAdminUser) {
            $recipients->push($superAdminUser);
        }

        // Add Requester (Sales Team Staff)
        if (!empty($creditRequest->requested_by)) {
            $requester = User::find($creditRequest->requested_by);
            if ($requester) {
                $recipients->push($requester);
            }
        }

        $recipients = $recipients->unique('id');

        $amount = number_format((float) $creditRequest->credit_amount, 2);
        $customerName = $creditRequest->username ?? ($creditRequest->customer->name ?? 'Customer');

        foreach ($recipients as $recipient) {
            $recipient->notify(new CreditRequestApprovedByProductManager($creditRequest));

            $isRequester = ($recipient->id == $creditRequest->requested_by);
            $title = $isRequester ? 'Credit Request Completed' : 'Credit Request Approved by Product Manager';
            $body = $isRequester
                ? "Your credit request of ₹{$amount} for {$customerName} has been approved by Product Manager and added to customer credit balance."
                : "Product Manager has approved the credit request of ₹{$amount} for {$customerName}. Credit has been added to customer balance.";

            $this->sendPushNotification(
                $recipient,
                $title,
                $body,
                ['credit_request_id' => $creditRequest->credit_request_id, 'id' => $creditRequest->credit_request_id, 'status' => $creditRequest->status, 'type' => 'credit_request']
            );
        }

        return response()->json([
            'status'  => true,
            'message' => 'Support team approved credit request. Added ₹' . number_format($creditRequest->credit_amount, 2) . ' to customer credit balance.',
            'data'    => $creditRequest
        ]);
    }

    public function reject(Request $request, $id)
    {
        $creditRequest = CreditRequest::find($id);
        if (!$creditRequest) {
            return response()->json(['status' => false, 'message' => 'Credit request not found.'], 404);
        }

        $creditRequest->status        = 'Rejected';
        $creditRequest->admin_remarks = $request->input('remarks', 'Request rejected.');
        $creditRequest->save();

        // Dispatch push notification to requester
        try {
            if (!empty($creditRequest->requested_by)) {
                $requester = User::find($creditRequest->requested_by);
                if ($requester) {
                    $amount = number_format((float) $creditRequest->credit_amount, 2);
                    $customerName = $creditRequest->username ?? ($creditRequest->customer->name ?? 'Customer');
                    $this->sendPushNotification(
                        $requester,
                        'Credit Request Rejected',
                        "Your credit request of ₹{$amount} for {$customerName} has been rejected.",
                        [
                            'credit_request_id' => $creditRequest->credit_request_id,
                            'id'                => $creditRequest->credit_request_id,
                            'status'            => 'Rejected',
                            'type'              => 'credit_request',
                        ]
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::error('Error dispatching CreditRequest reject push notification: ' . $e->getMessage());
        }

        return response()->json([
            'status'  => true,
            'message' => 'Credit request rejected.',
            'data'    => $creditRequest
        ]);
    }

    public function destroy($id)
    {
        $creditRequest = CreditRequest::forUser(Auth::user())->find($id);
        if (!$creditRequest) {
            return response()->json(['status' => false, 'message' => 'Credit request not found.'], 404);
        }

        $creditRequest->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Credit request deleted successfully.'
        ]);
    }

    private function getCustomFieldsRules()
    {
        $customFields = \App\Models\CreditRequestCustomField::where('status', 1)->get();
        $rules = [];
        $attributes = [];

        foreach ($customFields as $field) {
            $ruleKey = 'custom_fields.' . $field->field_name;
            $fieldRules = [];

            if ($field->is_required === 'Yes') {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            switch ($field->field_type) {
                case 'Number':
                    $fieldRules[] = 'numeric';
                    break;
                case 'Date':
                    $fieldRules[] = 'date';
                    break;
                case 'Text':
                case 'Textarea':
                case 'Dropdown':
                default:
                    $fieldRules[] = 'string';
                    break;
            }

            $rules[$ruleKey] = $fieldRules;
            $attributes[$ruleKey] = $field->field_label;
        }

        return [$rules, $attributes];
    }

    private function processCustomFieldsPayload(array $customFieldsData = [])
    {
        $allFields = \App\Models\CreditRequestCustomField::where('status', 1)->get();
        foreach ($allFields as $field) {
            if ($field->field_type === 'Checkbox') {
                if (isset($customFieldsData[$field->field_name]) && ($customFieldsData[$field->field_name] == 1 || $customFieldsData[$field->field_name] === '1' || $customFieldsData[$field->field_name] === 'Yes')) {
                    $customFieldsData[$field->field_name] = '1';
                } else {
                    $customFieldsData[$field->field_name] = '0';
                }
            }
        }
        return $customFieldsData;
    }
}
