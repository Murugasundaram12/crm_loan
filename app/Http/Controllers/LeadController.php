<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\FinanceBank;
use App\Models\Lead;
use App\Models\Branch;
use App\Models\Team;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\LeadRequirement;
use App\Models\LostReason;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        $data['customers']        = Customer::forUser($user)->where('status', 1)->whereHas('leads')->orderBy('name')->get();
        $data['leadSources']      = LeadSource::where('status', 1)->orderBy('name')->get();
        $data['leadStages']       = LeadStage::where('status', 1)->orderBy('sort_order', 'ASC')->get();
        $data['leadRequirements'] = LeadRequirement::where('status', 1)->orderBy('name')->get();
        $data['lostReasons']      = LostReason::where('status', 1)->orderBy('reason')->get();
        $data['defaultLeadStageId'] = $request->filled('lead_stage_id')
            ? (int) $request->input('lead_stage_id')
            : null;
        $data['financeBanks']     = Schema::hasTable('finance_banks')
            ? FinanceBank::where('status', 1)->orderBy('name')->get()
            : collect();
        $customFields = \App\Models\LeadCustomField::where('status', 1)->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();

        $standardFields = [
            'lead_title'         => 'Lead Title',
            'customer'           => 'Customer',
            'branch'             => 'Branch',
            'team'               => 'Team',
            'lead_source'        => 'Lead Source',
            'lead_stage'         => 'Lead Stages',
            'stage_date'         => 'Stage Date',
            'stage_updated_by'   => 'Stage Updated By',
            'lead_requirement'   => 'Lead Requirements',
            'lost_reason'        => 'Lost Reason',
            'priority'           => 'Priority',
            'expected_amount'    => 'Expected Amount',
            'assigned_to'        => 'Assigned To',
            'next_followup_date' => 'Next Follow-up',
            'created_at'         => 'Created At',
            'created_by'         => 'Created By',
            'status'             => 'Status',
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
        $savedColumns = $setting->lead_list_columns;

        if (empty($savedColumns) || !is_array($savedColumns)) {
            $savedColumns = array_keys($allAvailableFieldsMap);
        } else {
            $savedColumns = array_values(array_filter($savedColumns, function ($key) use ($allAvailableFieldsMap) {
                return isset($allAvailableFieldsMap[$key]);
            }));
            if (!in_array('lead_title', $savedColumns)) {
                $custIndex = array_search('customer', $savedColumns);
                if ($custIndex !== false) {
                    array_splice($savedColumns, $custIndex, 0, 'lead_title');
                } else {
                    array_unshift($savedColumns, 'lead_title');
                }
            }
            foreach (['stage_updated_by', 'stage_date'] as $colKey) {
                if (!in_array($colKey, $savedColumns)) {
                    $stageIdx = array_search('lead_stage', $savedColumns);
                    if ($stageIdx !== false) {
                        array_splice($savedColumns, $stageIdx + 1, 0, $colKey);
                    } else {
                        $savedColumns[] = $colKey;
                    }
                }
            }
        }

        $visibleColumns = [];
        foreach ($savedColumns as $colKey) {
            if (isset($allAvailableFieldsMap[$colKey])) {
                $visibleColumns[] = $allAvailableFieldsMap[$colKey];
            }
        }

        $data['customFields']   = $customFields;
        $data['visibleColumns'] = $visibleColumns;

        $staffWithOrg = ['branches:id,name,code', 'teams:id,name,code', 'branch:id,name,code', 'team:id,name,code'];

        if ($user->isSuperAdmin()) {
            $data['allStaffs'] = User::staffOnly()->with($staffWithOrg)->orderBy('name')->get();
            $data['staffs']    = $data['allStaffs'];
            $data['branches']  = Branch::where('status', 1)->orderBy('name')->get();
            $data['teams']     = Team::where('status', 1)->orderBy('name')->get();
        } elseif ($user->isBranchManager()) {
            $branchIds = $user->accessibleBranchIds() ?? [];
            $data['allStaffs'] = User::staffOnly()->with($staffWithOrg)->whereIn('branch_id', $branchIds)->orderBy('name')->get();
            $data['staffs']    = $data['allStaffs'];
            $data['branches']  = Branch::whereIn('id', $branchIds)->where('status', 1)->orderBy('name')->get();
            $data['teams']     = Team::whereIn('branch_id', $branchIds)->where('status', 1)->orderBy('name')->get();
        } else {
            $data['allStaffs'] = User::with($staffWithOrg)->where('id', $user->id)->get();
            $data['staffs']    = $data['allStaffs'];
            $data['branches']  = !empty($user->branch_id) ? Branch::where('id', $user->branch_id)->get() : collect();
            $teamIds = $user->accessibleTeamIds() ?? [];
            $data['teams']     = Team::whereIn('id', $teamIds)->where('status', 1)->orderBy('name')->get();
        }

        return view('leads.view', $data);
    }

    public function listData(Request $request = null)
    {
        $request = $request ?? request();
        $user    = Auth::user();

        $query = Lead::forUser($user);

        if ($request->filled('branch_id')) {
            $query->where('leads.branch_id', $request->input('branch_id'));
        }

        if ($request->filled('team_id')) {
            $query->where('leads.team_id', $request->input('team_id'));
        }

        if ($request->filled('lead_requirement_id')) {
            $query->where('lead_requirement_id', $request->input('lead_requirement_id'));
        }

        if ($request->filled('lead_source_id')) {
            $query->where('lead_source_id', $request->input('lead_source_id'));
        }

        if ($request->filled('lead_stage_id')) {
            $query->where('lead_stage_id', $request->input('lead_stage_id'));
        }
        if (Schema::hasColumn('leads', 'is_quality_lead') && $request->boolean('is_quality_lead')) {
            $query->where('is_quality_lead', true);
        }

        if ($request->filled('lost_reason_id')) {
            $query->where('lost_reason_id', $request->input('lost_reason_id'));
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        if ($request->filled('dealer_id')) {
            $query->where('dealer_id', $request->input('dealer_id'));
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->input('created_by'));
        }

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        $filterType = $request->input('filter_type');
        $date       = $request->input('date');
        $month      = $request->input('month');
        $startDate  = $request->input('start_date');
        $endDate    = $request->input('end_date');

        if ($filterType === 'daily' && !empty($date)) {
            $query->whereDate('created_at', $date);
        } elseif ($filterType === 'weekly') {
            $refDate = !empty($startDate) ? \Carbon\Carbon::parse($startDate) : \Carbon\Carbon::today();
            $query->whereBetween('created_at', [
                $refDate->copy()->startOfWeek(),
                $refDate->copy()->endOfWeek(),
            ]);
        } elseif ($filterType === 'monthly' && !empty($month)) {
            [$year, $selectedMonth] = array_pad(explode('-', $month), 2, null);
            $query->whereYear('created_at', $year ?: date('Y'))
                ->whereMonth('created_at', $selectedMonth ?: date('m'));
        } elseif ($filterType === 'custom') {
            if (!empty($startDate)) {
                $query->whereDate('created_at', '>=', $startDate);
            }
            if (!empty($endDate)) {
                $query->whereDate('created_at', '<=', $endDate);
            }
        }

        $withRelations = [
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
            'customer:customer_id,customer_type,name,mobile,email',
            'dealer:id,name,dealer_type,mobile,city',
            'leadSource:lead_sources_id,name',
            'leadStage:lead_stage_id,name',
            'leadRequirement:lead_requirements_id,name',
            'lostReason:lost_reason_id,reason',
            'assignedUser:id,name',
            'creator:id,name',
        ];
        if (Schema::hasColumn('leads', 'login_by')) {
            $withRelations[] = 'loginUser:id,name';
            $withRelations[] = 'approvedUser:id,name';
            $withRelations[] = 'dispatchedUser:id,name';
            $withRelations[] = 'rejectedUser:id,name';
        }

        $leads = (clone $query)->with($withRelations)->orderBy('lead_id', 'DESC')->get();

        $baseCountQuery = Lead::forUser($user);

        if ($request->filled('branch_id')) {
            $baseCountQuery->where('leads.branch_id', $request->input('branch_id'));
        }

        if ($request->filled('team_id')) {
            $baseCountQuery->where('leads.team_id', $request->input('team_id'));
        }

        if ($request->filled('lead_requirement_id')) {
            $baseCountQuery->where('lead_requirement_id', $request->input('lead_requirement_id'));
        }
        if ($request->filled('lead_source_id')) {
            $baseCountQuery->where('lead_source_id', $request->input('lead_source_id'));
        }
        if ($request->filled('lost_reason_id')) {
            $baseCountQuery->where('lost_reason_id', $request->input('lost_reason_id'));
        }
        if ($request->filled('customer_id')) {
            $baseCountQuery->where('customer_id', $request->input('customer_id'));
        }
        if ($request->filled('created_by')) {
            $baseCountQuery->where('created_by', $request->input('created_by'));
        }
        if ($request->filled('status') && $request->input('status') !== '') {
            $baseCountQuery->where('status', $request->input('status'));
        }

        if ($filterType === 'daily' && !empty($date)) {
            $baseCountQuery->whereDate('created_at', $date);
        } elseif ($filterType === 'weekly') {
            $refDate = !empty($startDate) ? \Carbon\Carbon::parse($startDate) : \Carbon\Carbon::today();
            $baseCountQuery->whereBetween('created_at', [
                $refDate->copy()->startOfWeek(),
                $refDate->copy()->endOfWeek(),
            ]);
        } elseif ($filterType === 'monthly' && !empty($month)) {
            [$year, $selectedMonth] = array_pad(explode('-', $month), 2, null);
            $baseCountQuery->whereYear('created_at', $year ?: date('Y'))
                ->whereMonth('created_at', $selectedMonth ?: date('m'));
        } elseif ($filterType === 'custom') {
            if (!empty($startDate)) {
                $baseCountQuery->whereDate('created_at', '>=', $startDate);
            }
            if (!empty($endDate)) {
                $baseCountQuery->whereDate('created_at', '<=', $endDate);
            }
        }

        // Compute per-stage tab counts before applying the selected stage filter
        $allStagesCount = (clone $baseCountQuery)->count();
        $qualityLeadsCount = Schema::hasColumn('leads', 'is_quality_lead')
            ? (clone $baseCountQuery)->where('is_quality_lead', true)->count()
            : 0;
        $stageCountsMap = (clone $baseCountQuery)
            ->selectRaw('lead_stage_id, COUNT(*) as total')
            ->groupBy('lead_stage_id')
            ->pluck('total', 'lead_stage_id')
            ->map(fn ($cnt) => (int) $cnt)
            ->toArray();

        if ($request->filled('lead_stage_id')) {
            $baseCountQuery->where('lead_stage_id', $request->input('lead_stage_id'));
        }
        if (Schema::hasColumn('leads', 'is_quality_lead') && $request->boolean('is_quality_lead')) {
            $baseCountQuery->where('is_quality_lead', true);
        }

        $totalLeads        = (clone $baseCountQuery)->count();
        $staffCreatedCount = (clone $baseCountQuery)->whereNotNull('created_by')->count();

        return response()->json([
            'status'              => true,
            'data'                => $leads,
            'total_leads'         => $totalLeads,
            'staff_created_count' => $staffCreatedCount,
            'stage_counts'        => [
                'all'           => $allStagesCount,
                'quality_leads' => $qualityLeadsCount,
                'by_stage'      => $stageCountsMap,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        [$customRules, $customAttributes] = $this->getCustomFieldsRules();

        $baseRules = [
            'customer_name'       => ['required', 'string', 'max:255'],
            'customer_type'       => ['required', 'in:user,reseller'],
            'branch_ids'          => ['nullable', 'array'],
            'branch_ids.*'        => ['integer', 'exists:branches,id'],
            'team_ids'            => ['nullable', 'array'],
            'team_ids.*'          => ['integer', 'exists:teams,id'],
            'branch_id'           => ['nullable', 'exists:branches,id'],
            'team_id'             => ['nullable', 'exists:teams,id'],
            'mobile'              => ['required', 'string', 'max:20'],
            'email'               => ['nullable', 'email', 'max:255'],
            'customer_id'         => ['nullable', 'exists:customers,customer_id'],
            'dealer_id'           => ['nullable', 'exists:dealers,id'],
            'lead_title'          => ['required', 'string', 'max:255'],
            'lead_source_id'      => ['nullable', 'exists:lead_sources,lead_sources_id'],
            'lead_stage_id'       => ['nullable', 'exists:lead_stages,lead_stage_id'],
            'lead_requirement_id' => ['nullable', 'exists:lead_requirements,lead_requirements_id'],
            'assigned_to'         => ['nullable', 'exists:users,id'],
            'priority'            => ['required', 'in:low,medium,high,urgent'],
            'expected_amount'     => ['nullable', 'numeric', 'min:0'],
            'approved_amount'     => ['nullable', 'numeric', 'min:0'],
            'debited_amount'      => ['nullable', 'numeric', 'min:0'],
            'finance_bank_name'   => ['nullable', 'string', 'max:150'],
            'login_amount'        => ['nullable', 'numeric', 'min:0'],
            'login_date'          => ['nullable', 'date'],
            'approved_date'       => ['nullable', 'date'],
            'dispatched_date'     => ['nullable', 'date'],
            'vehicle_model'       => ['nullable', 'string', 'max:150'],
            'vehicle_number'      => ['nullable', 'string', 'max:50'],
            'vehicle_year'        => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'description'         => ['nullable', 'string'],
            'next_followup_date'  => ['nullable', 'date'],
            'status'              => ['required', 'in:0,1'],
            'lost_reason_id'      => ['nullable', 'exists:lost_reasons,lost_reason_id'],
            'dealer_id'           => ['nullable', 'exists:dealers,id'],
            'custom_fields'       => ['nullable', 'array'],
        ];

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('lead', array_merge($baseRules, $customRules));
        $validated = $request->validate($rules, [], $customAttributes);

        if (isset($validated['approved_amount'], $validated['debited_amount'])
            && $validated['approved_amount'] !== null && $validated['debited_amount'] !== null
            && (float) $validated['debited_amount'] > (float) $validated['approved_amount']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'debited_amount' => ['Debited amount cannot exceed approved amount.'],
            ]);
        }

        $validated['custom_fields'] = $this->processCustomFieldsPayload($validated['custom_fields'] ?? []);

        // Stage logic: default to New / Follow-up, auto-stamp pipeline date, nullify lost_reason/followup if applicable
        if (empty($validated['lead_stage_id'])) {
            $validated['lead_stage_id'] = Lead::defaultNewFollowupStageId();
        }
        $isSaleClosed = false;
        if (!empty($validated['lead_stage_id'])) {
            $stage = LeadStage::find($validated['lead_stage_id']);
            if ($stage) {
                $stageName = strtolower(trim($stage->name));
                $isSaleClosed = str_contains($stageName, 'sale') && str_contains($stageName, 'close');
                $isSharedProposal = str_contains($stageName, 'shared proposal');

                if ($isSaleClosed || $isSharedProposal) {
                    $validated['lost_reason_id'] = null;
                }
                if ($isSaleClosed) {
                    $validated['next_followup_date'] = null;
                }
                Lead::applyPipelineDateForStage($stage, $validated);
            }
        }

        // Process multiple branches & teams safely against live DB rows
        $resolvedOrg = User::resolveValidBranchesAndTeams(
            $request->input('branch_ids', $validated['branch_id'] ?? null),
            $request->input('team_ids', $validated['team_id'] ?? null),
            $user
        );
        $branchIds = $resolvedOrg['branch_ids'];
        $teamIds = $resolvedOrg['team_ids'];
        $validated['branch_id'] = $resolvedOrg['primary_branch_id'];
        $primaryBranchId = $resolvedOrg['primary_branch_id'];
        $validated['team_id'] = $resolvedOrg['primary_team_id'];
        $primaryTeamId = $resolvedOrg['primary_team_id'];

        unset($validated['branch_ids'], $validated['team_ids']);

        // Logic: Customer details are stored directly on the lead.
        // Customer is ONLY added to customer table/menu when lead stage is "Sale closed".
        $mobile = trim((string) $validated['mobile']);
        $custName = trim((string) $validated['customer_name']);
        $custType = $validated['customer_type'] ?? 'user';
        $custEmail = !empty($validated['email']) ? trim((string) $validated['email']) : null;
        $customerId = null;

        $customer = null;
        try {
            $existingCustomer = !empty($mobile) ? Customer::withTrashed()->where('mobile', $mobile)->first() : null;
            if ($existingCustomer) {
                if ($existingCustomer->trashed()) {
                    $existingCustomer->restore();
                }
                $existingCustomer->update([
                    'name'          => $custName,
                    'customer_type' => $custType,
                    'email'         => $custEmail,
                    'branch_id'     => $existingCustomer->branch_id ?? $primaryBranchId,
                    'team_id'       => $existingCustomer->team_id ?? $primaryTeamId,
                ]);
                $customer = $existingCustomer;
            } else {
                $customer = Customer::create([
                    'name'          => $custName,
                    'customer_type' => $custType,
                    'mobile'        => $mobile,
                    'email'         => $custEmail,
                    'branch_id'     => $primaryBranchId,
                    'team_id'       => $primaryTeamId,
                    'status'        => 1,
                    'created_by'    => $user->id,
                ]);
            }

            if ($customer) {
                if (!empty($branchIds)) {
                    $cBranchSync = [];
                    foreach ($branchIds as $idx => $bId) {
                        $cBranchSync[$bId] = ['is_primary' => ($idx === 0)];
                    }
                    $customer->branches()->syncWithoutDetaching($cBranchSync);
                }
                if (!empty($teamIds)) {
                    $cTeamSync = [];
                    foreach ($teamIds as $idx => $tId) {
                        $cTeamSync[$tId] = ['is_primary' => ($idx === 0)];
                    }
                    $customer->teams()->syncWithoutDetaching($cTeamSync);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error resolving customer in web lead store: ' . $e->getMessage());
            if (!empty($mobile)) {
                $customer = Customer::withTrashed()->where('mobile', $mobile)->first();
            }
        }
        $customerId = $customer?->customer_id;

        $validated['customer_id']   = $customerId;
        $validated['customer_name'] = $custName;
        $validated['customer_type'] = $custType;
        $validated['mobile']        = $mobile;
        $validated['email']         = $custEmail;

        if (!$isAdmin && empty($validated['assigned_to'])) {
            $validated['assigned_to'] = $user->id;
        }

        $validated['created_by'] = $user->id;

        $lead = Lead::create($validated);

        // Sync multiple branches
        if (!empty($branchIds)) {
            $branchSync = [];
            foreach ($branchIds as $idx => $bId) {
                $branchSync[$bId] = ['is_primary' => ($idx === 0)];
            }
            $lead->branches()->sync($branchSync);
        } else {
            $lead->branches()->detach();
        }

        // Sync multiple teams
        if (!empty($teamIds)) {
            $teamSync = [];
            foreach ($teamIds as $idx => $tId) {
                $teamSync[$tId] = ['is_primary' => ($idx === 0)];
            }
            $lead->teams()->sync($teamSync);
        } else {
            $lead->teams()->detach();
        }

        // Requirement 9: sales closed - credit request trigger
        $this->checkAndCreateSalesClosedCreditRequest($lead);

        return response()->json([
            'status'  => true,
            'message' => 'Lead created successfully.',
            'data'    => $lead
        ]);
    }

    public function edit($id)
    {
        $lead = Lead::forUser(Auth::user())->with([
            'customer',
            'dealer:id,name,dealer_type,mobile,city',
            'leadSource',
            'leadStage',
            'leadRequirement',
            'lostReason',
            'assignedUser',
            'branches:id,name,code',
            'teams:id,name,code'
        ])->find($id);

        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.'
            ], 404);
        }

        $assignedBranchIds = $lead->branches->pluck('id')->values()->all();
        if (empty($assignedBranchIds) && !empty($lead->branch_id)) {
            $assignedBranchIds = [$lead->branch_id];
        }

        $assignedTeamIds = $lead->teams->pluck('id')->values()->all();
        if (empty($assignedTeamIds) && !empty($lead->team_id)) {
            $assignedTeamIds = [$lead->team_id];
        }

        $leadData = $lead->toArray();
        $leadData['branch_ids'] = $assignedBranchIds;
        $leadData['team_ids']   = $assignedTeamIds;
        $leadData['pending_amount'] = $lead->pending_amount;
        $leadData['audit_history'] = $lead->auditLogs()->with('user:id,name')->limit(20)->get();

        $uploadedDocTypes = $lead->documents()->pluck('document_type')->map(fn ($t) => strtolower(trim((string) $t)))->all();
        $leadData['document_checklist'] = collect($lead->getRequiredDocumentTypes())->map(function ($type) use ($uploadedDocTypes) {
            return [
                'type'     => $type,
                'uploaded' => in_array(strtolower(trim($type)), $uploadedDocTypes, true),
            ];
        })->values()->all();

        return response()->json([
            'status' => true,
            'data'   => $leadData
        ]);
    }

    public function update(Request $request, $id)
    {
        $lead = Lead::forUser(Auth::user())->find($id);
        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.'
            ], 404);
        }

        [$customRules, $customAttributes] = $this->getCustomFieldsRules();

        $baseRules = [
            'customer_id'         => ['nullable', 'exists:customers,customer_id'],
            'dealer_id'           => ['nullable', 'exists:dealers,id'],
            'branch_ids'          => ['nullable', 'array'],
            'branch_ids.*'        => ['integer', 'exists:branches,id'],
            'team_ids'            => ['nullable', 'array'],
            'team_ids.*'          => ['integer', 'exists:teams,id'],
            'branch_id'           => ['nullable', 'exists:branches,id'],
            'team_id'             => ['nullable', 'exists:teams,id'],
            'customer_name'       => ['sometimes', 'required', 'string', 'max:255'],
            'customer_type'       => ['sometimes', 'required', 'in:user,reseller'],
            'mobile'              => ['sometimes', 'required', 'string', 'max:20'],
            'email'               => ['nullable', 'email', 'max:255'],
            'lead_title'          => ['required', 'string', 'max:255'],
            'lead_source_id'      => ['nullable', 'exists:lead_sources,lead_sources_id'],
            'lead_stage_id'       => ['nullable', 'exists:lead_stages,lead_stage_id'],
            'lead_requirement_id' => ['nullable', 'exists:lead_requirements,lead_requirements_id'],
            'assigned_to'         => ['nullable', 'exists:users,id'],
            'priority'            => ['required', 'in:low,medium,high,urgent'],
            'expected_amount'     => ['nullable', 'numeric', 'min:0'],
            'approved_amount'     => ['nullable', 'numeric', 'min:0'],
            'debited_amount'      => ['nullable', 'numeric', 'min:0'],
            'finance_bank_name'   => ['nullable', 'string', 'max:150'],
            'login_amount'        => ['nullable', 'numeric', 'min:0'],
            'login_date'          => ['nullable', 'date'],
            'approved_date'       => ['nullable', 'date'],
            'dispatched_date'     => ['nullable', 'date'],
            'vehicle_model'       => ['nullable', 'string', 'max:150'],
            'vehicle_number'      => ['nullable', 'string', 'max:50'],
            'vehicle_year'        => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'description'         => ['nullable', 'string'],
            'next_followup_date'  => ['nullable', 'date'],
            'status'              => ['required', 'in:0,1'],
            'lost_reason_id'      => ['nullable', 'exists:lost_reasons,lost_reason_id'],
            'dealer_id'           => ['nullable', 'exists:dealers,id'],
            'custom_fields'       => ['nullable', 'array'],
        ];

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('lead', array_merge($baseRules, $customRules));
        $validated = $request->validate($rules, [], $customAttributes);

        $effectiveApproved = array_key_exists('approved_amount', $validated) ? $validated['approved_amount'] : $lead->approved_amount;
        $effectiveDebited  = array_key_exists('debited_amount', $validated) ? $validated['debited_amount'] : $lead->debited_amount;
        if ($effectiveApproved !== null && $effectiveDebited !== null && (float) $effectiveDebited > (float) $effectiveApproved) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'debited_amount' => ['Debited amount cannot exceed approved amount.'],
            ]);
        }

        $validated['custom_fields'] = $this->processCustomFieldsPayload($validated['custom_fields'] ?? []);

        // Stage logic: hide/nullify lost_reason_id & next_followup_date + auto-stamp pipeline date
        $isSaleClosed = false;
        if (!empty($validated['lead_stage_id'])) {
            $stage = LeadStage::find($validated['lead_stage_id']);
            if ($stage) {
                $stageName = strtolower(trim($stage->name));
                $isSaleClosed = str_contains($stageName, 'sale') && str_contains($stageName, 'close');
                $isSharedProposal = str_contains($stageName, 'shared proposal');

                if ($isSaleClosed || $isSharedProposal) {
                    $validated['lost_reason_id'] = null;
                }
                if ($isSaleClosed) {
                    $validated['next_followup_date'] = null;
                }
                Lead::applyPipelineDateForStage($stage, $validated, $lead);
            }
        }

        $custName = $request->has('customer_name') ? trim((string) $validated['customer_name']) : $lead->customer_name;
        $custType = $request->has('customer_type') ? $validated['customer_type'] : ($lead->customer_type ?? 'user');
        $custMobile = $request->has('mobile') ? trim((string) $validated['mobile']) : $lead->mobile;
        $custEmail = $request->has('email') ? (!empty($validated['email']) ? trim((string) $validated['email']) : null) : $lead->email;

        $customerId = $lead->customer_id;

        // Logic: Resolve customer safely avoiding unique constraint violations on customers_mobile_unique
        $customer = null;
        try {
            $existingCustomerWithMobile = !empty($custMobile)
                ? Customer::withTrashed()->where('mobile', $custMobile)->first()
                : null;

            if ($existingCustomerWithMobile) {
                if ($existingCustomerWithMobile->trashed()) {
                    $existingCustomerWithMobile->restore();
                }
                $customer = $existingCustomerWithMobile;
                $updateCust = [
                    'name'          => $custName,
                    'customer_type' => $custType,
                    'email'         => $custEmail,
                ];
                $customer->update($updateCust);
            } elseif ($customerId) {
                $customer = Customer::find($customerId);
                if ($customer) {
                    $updateCust = [
                        'name'          => $custName,
                        'customer_type' => $custType,
                        'email'         => $custEmail,
                    ];
                    if (!empty($custMobile)) {
                        $updateCust['mobile'] = $custMobile;
                    }
                    $customer->update($updateCust);
                }
            }

            if (!$customer && !empty($custMobile)) {
                $customer = Customer::create([
                    'name'          => $custName,
                    'customer_type' => $custType,
                    'mobile'        => $custMobile,
                    'email'         => $custEmail,
                    'status'        => 1,
                    'created_by'    => Auth::id(),
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error resolving customer in web lead update: ' . $e->getMessage());
            if (!empty($custMobile)) {
                $customer = Customer::withTrashed()->where('mobile', $custMobile)->first();
            }
        }

        if ($customer) {
            $customerId = $customer->customer_id;
        }

        $validated['customer_id']   = $customerId;
        $validated['customer_name'] = $custName;
        $validated['customer_type'] = $custType;
        $validated['mobile']        = $custMobile;
        $validated['email']         = $custEmail;

        // Process multiple branches
        $branchIds = (array) $request->input('branch_ids', []);
        if (empty($branchIds) && !empty($validated['branch_id'])) {
            $branchIds = [$validated['branch_id']];
        }
        if ($request->has('branch_ids') || $request->has('branch_id')) {
            $validated['branch_id'] = !empty($branchIds) ? $branchIds[0] : null;
        }

        // Process multiple teams
        $teamIds = (array) $request->input('team_ids', []);
        if (empty($teamIds) && !empty($validated['team_id'])) {
            $teamIds = [$validated['team_id']];
        }
        if ($request->has('team_ids') || $request->has('team_id')) {
            $validated['team_id'] = !empty($teamIds) ? $teamIds[0] : null;
        }

        unset($validated['branch_ids'], $validated['team_ids']);

        $lead->update($validated);

        // Sync multiple branches
        if ($request->has('branch_ids') || $request->has('branch_id')) {
            if (!empty($branchIds)) {
                $branchSync = [];
                foreach ($branchIds as $idx => $bId) {
                    $branchSync[$bId] = ['is_primary' => ($idx === 0)];
                }
                $lead->branches()->sync($branchSync);
            } else {
                $lead->branches()->detach();
            }
        }

        // Sync multiple teams
        if ($request->has('team_ids') || $request->has('team_id')) {
            if (!empty($teamIds)) {
                $teamSync = [];
                foreach ($teamIds as $idx => $tId) {
                    $teamSync[$tId] = ['is_primary' => ($idx === 0)];
                }
                $lead->teams()->sync($teamSync);
            } else {
                $lead->teams()->detach();
            }
        }

        // Requirement 9: sales closed - credit request trigger
        $this->checkAndCreateSalesClosedCreditRequest($lead);

        return response()->json([
            'status'  => true,
            'message' => 'Lead updated successfully.',
            'data'    => $lead
        ]);
    }

    /**
     * Quick-update Lead Stage directly from Leads list and auto-stamp pipeline date.
     */
    public function updateStage(Request $request, $id)
    {
        $user = Auth::user();
        $lead = Lead::forUser($user)->where('lead_id', $id)->first();
        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found or access denied.',
            ], 404);
        }

        $validated = $request->validate([
            'lead_stage_id'  => ['required', 'exists:lead_stages,lead_stage_id'],
            'lost_reason_id' => ['nullable', 'exists:lost_reasons,lost_reason_id'],
        ]);

        $stage = LeadStage::find($validated['lead_stage_id']);
        $updateData = [
            'lead_stage_id' => (int) $stage->lead_stage_id,
        ];

        $stageName = strtolower(trim($stage->name));
        if (str_contains($stageName, 'reject') || str_contains($stageName, 'lost')) {
            if (!empty($validated['lost_reason_id'])) {
                $updateData['lost_reason_id'] = (int) $validated['lost_reason_id'];
            }
        } elseif (str_contains($stageName, 'sale') && str_contains($stageName, 'close')) {
            $updateData['lost_reason_id'] = null;
            $updateData['next_followup_date'] = null;
        } else {
            $updateData['lost_reason_id'] = null;
        }

        Lead::applyPipelineDateForStage($stage, $updateData, $lead, $user?->id);
        $lead->update($updateData);
        $this->checkAndCreateSalesClosedCreditRequest($lead);

        $freshRelations = ['leadStage:lead_stage_id,name', 'lostReason:lost_reason_id,reason'];
        if (Schema::hasColumn('leads', 'login_by')) {
            $freshRelations = array_merge($freshRelations, ['loginUser:id,name', 'approvedUser:id,name', 'dispatchedUser:id,name', 'rejectedUser:id,name']);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Lead stage updated to ' . $stage->name . '.',
            'data'    => $lead->fresh($freshRelations),
        ]);
    }

    public function toggleQuality($id)
    {
        $user = Auth::user();
        $lead = Lead::forUser($user)->where('lead_id', $id)->first();
        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found or access denied.',
            ], 404);
        }

        $lead->is_quality_lead = !$lead->is_quality_lead;
        $lead->save();

        return response()->json([
            'status'          => true,
            'message'         => $lead->is_quality_lead ? 'Marked as Quality Lead.' : 'Removed from Quality Leads.',
            'is_quality_lead' => (bool) $lead->is_quality_lead,
        ]);
    }

    /**
     * Build dynamic validation rules and attribute labels for custom fields
     */
    private function getCustomFieldsRules()
    {
        $customFields = \App\Models\LeadCustomField::where('status', 1)->get();
        $rules = [];
        $attributes = [];

        foreach ($customFields as $cf) {
            $fieldKey = 'custom_fields.' . $cf->field_name;
            $fieldRules = [];

            if ($cf->is_required === 'Yes') {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            switch ($cf->field_type) {
                case 'Number':
                    $fieldRules[] = 'numeric';
                    break;
                case 'Date':
                    $fieldRules[] = 'date';
                    break;
                case 'Dropdown':
                case 'Text':
                case 'Textarea':
                case 'Checkbox':
                default:
                    $fieldRules[] = 'string';
                    break;
            }

            $rules[$fieldKey] = $fieldRules;
            $attributes[$fieldKey] = $cf->field_label;
        }

        return [$rules, $attributes];
    }

    /**
     * Normalize custom field values (especially handling unchecked checkboxes as '0')
     */
    private function processCustomFieldsPayload(array $customFieldsData)
    {
        $allFields = \App\Models\LeadCustomField::where('status', 1)->get();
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

    /**
     * Requirement 9: When lead stage is Sales Closed, create a credit request
     */
    private function checkAndCreateSalesClosedCreditRequest(Lead $lead)
    {
        if (!$lead->lead_stage_id) {
            return;
        }

        $stage = LeadStage::find($lead->lead_stage_id);
        if ($stage && (str_contains(strtolower($stage->name), 'closed') || str_contains(strtolower($stage->name), 'won') || str_contains(strtolower($stage->name), 'sale'))) {
            // Check if credit request already exists for this lead
            $exists = \App\Models\CreditRequest::where('lead_id', $lead->lead_id)->first();
            if (!$exists) {
                $customer = Customer::find($lead->customer_id);
                \App\Models\CreditRequest::create([
                    'lead_id'       => $lead->lead_id,
                    'customer_id'   => $lead->customer_id,
                    'username'      => $customer->name ?? null,
                    'phone'         => $customer->mobile ?? null,
                    'email'         => $customer->email ?? null,
                    'credit_amount' => $lead->expected_amount ?? 0.00,
                    'is_estimate'   => false,
                    'status'        => 'Pending Accountant / HR Approval',
                    'requested_by'  => Auth::id(),
                ]);
            }
        }
    }

    public function destroy($id)
    {
        $lead = Lead::forUser(Auth::user())->find($id);
        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.'
            ], 404);
        }

        $lead->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Lead deleted successfully.'
        ]);
    }

    public function changeStatus(Request $request, $id)
    {
        $lead = Lead::forUser(Auth::user())->find($id);
        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.'
            ], 404);
        }

        $lead->status = $lead->status == 1 ? 0 : 1;
        $lead->save();

        return response()->json([
            'status'  => true,
            'message' => 'Lead status updated successfully.',
            'new_status' => $lead->status
        ]);
    }

    /**
     * Download a sample import template for leads.
     */
    public function downloadImportTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Lead Import Template');

        $headers = [
            'A1' => 'customer_name*',
            'B1' => 'mobile*',
            'C1' => 'customer_type (user/reseller)*',
            'D1' => 'lead_title*',
            'E1' => 'email',
            'F1' => 'priority (low/medium/high/urgent)',
            'G1' => 'expected_amount',
            'H1' => 'next_followup_date (YYYY-MM-DD)',
            'I1' => 'description',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        // Sample row
        $sheet->setCellValue('A2', 'John Doe');
        $sheet->setCellValue('B2', '9876543210');
        $sheet->setCellValue('C2', 'user');
        $sheet->setCellValue('D2', 'Website Design Project');
        $sheet->setCellValue('E2', 'john@example.com');
        $sheet->setCellValue('F2', 'medium');
        $sheet->setCellValue('G2', '50000');
        $sheet->setCellValue('H2', date('Y-m-d'));
        $sheet->setCellValue('I2', 'Sample lead notes');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'lead_import_template.xlsx';
        $tempPath = storage_path('app/' . $fileName);
        $writer->save($tempPath);

        return response()->download($tempPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Import leads from Excel/CSV.
     */
    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $user = Auth::user();
        $uploadedFile = $request->file('excel_file');
        $fullPath = $uploadedFile->getRealPath() ?: $uploadedFile->getPathname();

        try {
            if (!$fullPath || !is_file($fullPath) || !is_readable($fullPath)) {
                throw new \RuntimeException('The uploaded file is not readable. Please upload it again.');
            }

            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
            $sheet       = $spreadsheet->getActiveSheet();
            $rows        = $sheet->toArray(null, true, true, true);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => 'Could not read the uploaded file. Please use the provided Excel/CSV template and try again.'], 422);
        }

        $imported  = 0;
        $skipped   = 0;
        $errors    = [];
        $rowIndex  = 0;

        foreach ($rows as $row) {
            $rowIndex++;

            // Skip header row
            if ($rowIndex === 1) {
                continue;
            }

            $customerName = trim((string)($row['A'] ?? ''));
            $mobile       = trim((string)($row['B'] ?? ''));
            $customerType = strtolower(trim((string)($row['C'] ?? 'user')));
            $leadTitle    = trim((string)($row['D'] ?? ''));
            $email        = trim((string)($row['E'] ?? ''));
            $priority     = strtolower(trim((string)($row['F'] ?? 'medium')));
            $expectedAmt  = trim((string)($row['G'] ?? ''));
            $followupDate = trim((string)($row['H'] ?? ''));
            $description  = trim((string)($row['I'] ?? ''));

            // Skip completely empty rows
            if (empty($customerName) && empty($mobile) && empty($leadTitle)) {
                continue;
            }

            // Validate required fields
            if (empty($customerName) || empty($mobile) || empty($leadTitle)) {
                $errors[] = "Row {$rowIndex}: customer_name, mobile and lead_title are required.";
                $skipped++;
                continue;
            }

            if (!in_array($customerType, ['user', 'reseller'])) {
                $customerType = 'user';
            }

            if (!in_array($priority, ['low', 'medium', 'high', 'urgent'])) {
                $priority = 'medium';
            }

            $resolvedOrg = User::resolveValidBranchesAndTeams(null, null, $user);

            try {
                // Find or create customer
                $customer = \App\Models\Customer::where('mobile', $mobile)->first();
                if (!$customer) {
                    $customer = \App\Models\Customer::create([
                        'name'          => $customerName,
                        'mobile'        => $mobile,
                        'email'         => $email ?: null,
                        'customer_type' => $customerType,
                        'branch_id'     => $resolvedOrg['primary_branch_id'],
                        'team_id'       => $resolvedOrg['primary_team_id'],
                        'created_by'    => $user->id,
                        'status'        => 1,
                    ]);
                }

                \App\Models\Lead::create([
                    'customer_id'    => $customer->customer_id,
                    'customer_name'  => $customerName,
                    'customer_type'  => $customerType,
                    'mobile'         => $mobile,
                    'email'          => $email ?: null,
                    'lead_title'     => $leadTitle,
                    'priority'       => $priority,
                    'expected_amount'=> is_numeric($expectedAmt) ? (float)$expectedAmt : null,
                    'next_followup_date' => !empty($followupDate) ? date('Y-m-d', strtotime($followupDate)) : null,
                    'description'    => $description ?: null,
                    'branch_id'      => $resolvedOrg['primary_branch_id'],
                    'team_id'        => $resolvedOrg['primary_team_id'],
                    'assigned_to'    => $user->id,
                    'created_by'     => $user->id,
                    'status'         => 1,
                ]);

                $imported++;
            } catch (\Exception $e) {
                $errors[] = "Row {$rowIndex}: " . $e->getMessage();
                $skipped++;
            }
        }

        return response()->json([
            'status'   => true,
            'message'  => "{$imported} lead(s) imported successfully." . ($skipped > 0 ? " {$skipped} row(s) skipped." : ''),
            'imported' => $imported,
            'skipped'  => $skipped,
            'errors'   => $errors,
        ]);
    }
}
