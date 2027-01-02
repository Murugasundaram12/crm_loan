<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CreditRequest;
use App\Models\Lead;
use App\Models\LeadCustomField;
use App\Models\LeadRequirement;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\LostReason;
use App\Models\User;
use App\Traits\HasApiPermissionCheck;
use App\Traits\NormalizesApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class LeadApiController extends Controller
{
    use HasApiPermissionCheck, NormalizesApiPayload;

    /**
     * Dedicated endpoint returning all form metadata, options, and defaults for Add/Edit Lead in mobile app.
     * Accessible via GET api/v1/leads/form-data
     */
    public function getFormData(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'leads.view')) {
            return $this->permissionDeniedResponse('Lead module');
        }

        $userOptions = $this->getUserDropdownOptions();
        $customFields = $this->getFormattedCustomFields();

        $customers = Customer::query();
        if ($currentUser) {
            $customers->forUser($currentUser);
        }
        $customerOptions = $customers->where('status', 1)
            ->orderBy('name')
            ->get(['customer_id', 'name', 'mobile', 'email'])
            ->map(function ($c) {
                $extra = !empty($c->mobile) ? " ({$c->mobile})" : "";
                return [
                    'value' => $c->customer_id,
                    'label' => $c->name . $extra,
                    'name' => $c->name,
                    'mobile' => $c->mobile,
                    'email' => $c->email,
                ];
            });

        $leadsources = LeadSource::where('status', 1)
            ->orderBy('lead_sources_id', 'asc')
            ->get()
            ->map(function ($source) {
                return [
                    'value' => $source->lead_sources_id,
                    'label' => $source->name,
                ];
            });

        $leadRequirements = LeadRequirement::where('status', 1)
            ->orderBy('lead_requirements_id', 'asc')
            ->get()
            ->map(function ($req) {
                return [
                    'value' => $req->lead_requirements_id,
                    'label' => $req->name,
                ];
            });

        $leadstages = LeadStage::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('lead_stage_id', 'asc')
            ->get()
            ->map(function ($stage) {
                return [
                    'value' => $stage->lead_stage_id,
                    'label' => $stage->name,
                ];
            });

        $lostreasons = LostReason::where('status', 1)
            ->orderBy('lost_reason_id', 'asc')
            ->get()
            ->map(function ($lr) {
                return [
                    'value' => $lr->lost_reason_id,
                    'label' => $lr->reason,
                ];
            });

        $branches = \App\Models\Branch::where('status', 1)->orderBy('name')->get(['id', 'name', 'code'])->map(fn($b) => [
            'id'    => $b->id,
            'value' => $b->id,
            'name'  => $b->name,
            'code'  => $b->code,
            'label' => "{$b->name} ({$b->code})",
        ])->values();

        $teams = \App\Models\Team::where('status', 1)->orderBy('name')->get(['id', 'branch_id', 'name', 'code'])->map(fn($t) => [
            'id'        => $t->id,
            'value'     => $t->id,
            'branch_id' => $t->branch_id,
            'name'      => $t->name,
            'code'      => $t->code,
            'label'     => "{$t->name} ({$t->code})",
        ])->values();

        if ($request->filled('assigned_to')) {
            $assignedStaff = collect($userOptions)->firstWhere('value', (int) $request->input('assigned_to'));
            if ($assignedStaff) {
                $allowedBranchIds = $assignedStaff['branch_ids'] ?? [];
                $allowedTeamIds   = $assignedStaff['team_ids'] ?? [];
                $branches = $branches->whereIn('id', $allowedBranchIds)->values();
                $teams    = $teams->whereIn('id', $allowedTeamIds)->values();
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Lead form data retrieved successfully.',
            'data' => [
                'branches' => $branches,
                'teams' => $teams,
                'customers' => $customerOptions,
                'lead_sources' => $leadsources,
                'lead_requirements' => $leadRequirements,
                'lead_stages' => $leadstages,
                'lost_reasons' => $lostreasons,
                'finance_banks' => \Illuminate\Support\Facades\Schema::hasTable('finance_banks')
                    ? \App\Models\FinanceBank::where('status', 1)->orderBy('name')->get(['id', 'name'])
                    : [],
                'assigned_to_staff' => $userOptions,
                'priorities' => [
                    ['value' => 'low', 'label' => 'Low'],
                    ['value' => 'medium', 'label' => 'Medium'],
                    ['value' => 'high', 'label' => 'High'],
                    ['value' => 'urgent', 'label' => 'Urgent'],
                ],
                'statuses' => [
                    ['value' => 1, 'label' => 'Active / In-Progress'],
                    ['value' => 0, 'label' => 'Inactive / Closed'],
                ],
                'customer_types' => [
                    ['value' => 'user', 'label' => 'User'],
                    ['value' => 'reseller', 'label' => 'Reseller'],
                ],
                'custom_fields' => $customFields,
                'static_fields' => \App\Models\LeadSetting::getModuleFieldConfig('lead'),
                'defaults' => [
                    'created_by' => $currentUser ? $currentUser->id : null,
                    'created_by_name' => $currentUser ? $currentUser->name : null,
                    'priority' => 'medium',
                    'status' => 1,
                    'lead_stage_id' => Lead::defaultNewFollowupStageId(),
                    'assigned_to' => $currentUser ? $currentUser->id : null,
                ],
            ],
        ]);
    }

    /**
     * List leads with filters, search, and pagination.
     * Accessible via GET api/v1/leads
     */
    public function index(Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'leads.view')) {
            return $this->permissionDeniedResponse('Lead module');
        }

        $query = Lead::with([
            'customer:customer_id,name,mobile,email,customer_type',
            'dealer:id,name,owner_name,mobile,city,dealer_type',
            'leadSource:lead_sources_id,name',
            'leadStage:lead_stage_id,name',
            'leadRequirement:lead_requirements_id,name',
            'lostReason:lost_reason_id,reason',
            'assignedUser:id,name,email',
            'creator:id,name,email',
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
        ])->orderBy('lead_id', 'desc');

        if ($user) {
            $query->forUser($user);
        }

        // Search across title, description, and customer details
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('lead_title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Filters matching Admin Leads table
        if ($request->filled('lead_title')) {
            $query->where('lead_title', $request->input('lead_title'));
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        // Filter by Lead Source (supports ID or static names e.g., 'Google', 'Referral', 'Cold Call', single or array)
        $rawSource = $request->input('lead_source_id', $request->input('lead_source', $request->input('source_id', $request->input('source'))));
        if ($rawSource !== null && $rawSource !== '') {
            $sourceList = is_array($rawSource) ? $rawSource : explode(',', (string) $rawSource);
            $cleanSources = [];
            foreach ($sourceList as $src) {
                $val = trim((string) $src);
                if ($val !== '' && strtolower($val) !== 'all') {
                    $cleanSources[] = $val;
                }
            }
            if (!empty($cleanSources)) {
                $sourceIds = [];
                $sourceNames = [];
                foreach ($cleanSources as $val) {
                    if (is_numeric($val)) {
                        $num = (int) $val;
                        if ($num > 0) {
                            $sourceIds[] = $num;
                        }
                    } else {
                        $sourceObj = LeadSource::where('name', $val)
                            ->orWhere('name', 'like', "%{$val}%")
                            ->first();
                        if ($sourceObj) {
                            $sourceIds[] = $sourceObj->lead_sources_id;
                        } else {
                            $sourceNames[] = $val;
                        }
                    }
                }
                if (!empty($sourceIds) || !empty($sourceNames)) {
                    $query->where(function ($sq) use ($sourceIds, $sourceNames) {
                        if (!empty($sourceIds)) {
                            $sq->whereIn('lead_source_id', $sourceIds);
                        }
                        if (!empty($sourceNames)) {
                            foreach ($sourceNames as $name) {
                                $sq->orWhereHas('leadSource', function ($lsq) use ($name) {
                                    $lsq->where('name', 'like', "%{$name}%");
                                });
                            }
                        }
                    });
                }
            }
        }

        // Filter by Quality Lead flag
        if (\Illuminate\Support\Facades\Schema::hasColumn('leads', 'is_quality_lead') && $request->boolean('is_quality_lead')) {
            $query->where('is_quality_lead', true);
        }

        // Filter by Lead Stage (supports ID or static names e.g., 'New', 'Contacted', 'Qualified', single or array)
        $rawStage = $request->input('lead_stage_id', $request->input('lead_stage', $request->input('stage_id', $request->input('stage'))));
        if ($rawStage !== null && $rawStage !== '') {
            $stageList = is_array($rawStage) ? $rawStage : explode(',', (string) $rawStage);
            $cleanStages = [];
            foreach ($stageList as $st) {
                $val = trim((string) $st);
                if ($val !== '' && strtolower($val) !== 'all') {
                    $cleanStages[] = $val;
                }
            }
            if (!empty($cleanStages)) {
                $stageIds = [];
                $stageNames = [];
                foreach ($cleanStages as $val) {
                    if (is_numeric($val)) {
                        $num = (int) $val;
                        if ($num > 0) {
                            $stageIds[] = $num;
                        }
                    } else {
                        $stageObj = LeadStage::where('name', $val)
                            ->orWhere('name', 'like', "%{$val}%")
                            ->first();
                        if ($stageObj) {
                            $stageIds[] = $stageObj->lead_stage_id;
                        } else {
                            $stageNames[] = $val;
                        }
                    }
                }
                if (!empty($stageIds) || !empty($stageNames)) {
                    $query->where(function ($sq) use ($stageIds, $stageNames) {
                        if (!empty($stageIds)) {
                            $sq->whereIn('lead_stage_id', $stageIds);
                        }
                        if (!empty($stageNames)) {
                            foreach ($stageNames as $name) {
                                $sq->orWhereHas('leadStage', function ($lsq) use ($name) {
                                    $lsq->where('name', 'like', "%{$name}%");
                                });
                            }
                        }
                    });
                }
            }
        }

        if ((int) $request->input('lead_requirement_id', 0) > 0) {
            $query->where('lead_requirement_id', (int) $request->input('lead_requirement_id'));
        }

        if ((int) $request->input('lost_reason_id', 0) > 0) {
            $query->where('lost_reason_id', (int) $request->input('lost_reason_id'));
        }

        if ((int) $request->input('assigned_to', 0) > 0) {
            $query->where('assigned_to', (int) $request->input('assigned_to'));
        }

        if ((int) $request->input('created_by', 0) > 0) {
            $query->where('created_by', (int) $request->input('created_by'));
        }

        // Branch filter (supports primary column and pivot branches)
        if ($request->filled('branch_id') || $request->filled('branch_ids')) {
            $rawB = $request->input('branch_ids', $request->input('branch_id'));
            $bList = is_array($rawB) ? $rawB : explode(',', (string)$rawB);
            $bList = array_values(array_filter(array_map('intval', $bList)));
            if (!empty($bList)) {
                $query->where(function ($bq) use ($bList) {
                    $bq->whereIn('branch_id', $bList)
                       ->orWhereHas('branches', function ($pbq) use ($bList) {
                           $pbq->whereIn('branches.id', $bList);
                       });
                });
            }
        }

        // Team filter (supports primary column and pivot teams)
        if ($request->filled('team_id') || $request->filled('team_ids')) {
            $rawT = $request->input('team_ids', $request->input('team_id'));
            $tList = is_array($rawT) ? $rawT : explode(',', (string)$rawT);
            $tList = array_values(array_filter(array_map('intval', $tList)));
            if (!empty($tList)) {
                $query->where(function ($tq) use ($tList) {
                    $tq->whereIn('team_id', $tList)
                       ->orWhereHas('teams', function ($ptq) use ($tList) {
                           $ptq->whereIn('teams.id', $tList);
                       });
                });
            }
        }

        // Filter by Priority (supports case-insensitive e.g. 'High', 'Medium', 'Low', ignores 'All')
        if ($request->has('priority') && $request->input('priority') !== '' && $request->input('priority') !== null) {
            $rawPriority = $request->input('priority');
            $priorityList = is_array($rawPriority) ? $rawPriority : explode(',', (string) $rawPriority);
            $validPriorities = [];
            foreach ($priorityList as $p) {
                $clean = strtolower(trim((string) $p));
                if ($clean !== '' && $clean !== 'all') {
                    $validPriorities[] = $clean;
                }
            }
            if (!empty($validPriorities)) {
                $query->whereIn('priority', $validPriorities);
            }
        }

        if ($request->has('status') && $request->input('status') !== '' && $request->input('status') !== null) {
            $rawStatus = strtolower(trim((string) $request->input('status')));
            if ($rawStatus === 'active' || $rawStatus === '1' || $rawStatus === 'true') {
                $query->where('status', 1);
            } elseif ($rawStatus === 'inactive' || $rawStatus === 'closed' || $rawStatus === '0' || $rawStatus === 'false') {
                $query->where('status', 0);
            }
        }

        // Date period filtering (supports filter_type: daily, weekly, monthly, custom, from_date/to_date, start_date/end_date, date, month)
        $filterType = $request->input('filter_type');
        $date       = $request->input('date');
        $month      = $request->input('month');
        $startDate = $request->input('from_date') 
            ?? $request->input('form_date') 
            ?? $request->input('start_date') 
            ?? $request->input('fromDate') 
            ?? $request->query('from_date') 
            ?? $request->query('form_date') 
            ?? $request->input('from-date');

        $endDate   = $request->input('to_date') 
            ?? $request->input('end_date') 
            ?? $request->input('toDate') 
            ?? $request->query('to_date') 
            ?? $request->query('to.date') 
            ?? $request->input('to.date') 
            ?? $request->input('to-date');

        if ($filterType === 'daily' && !empty($date)) {
            $query->whereDate('created_at', $date);
        } elseif ($filterType === 'weekly') {
            $refDate = !empty($startDate) ? Carbon::parse($startDate) : Carbon::today();
            $query->whereBetween('created_at', [
                $refDate->copy()->startOfWeek(),
                $refDate->copy()->endOfWeek(),
            ]);
        } elseif ($filterType === 'monthly' && !empty($month)) {
            [$year, $selectedMonth] = array_pad(explode('-', $month), 2, null);
            $query->whereYear('created_at', $year ?: date('Y'))
                ->whereMonth('created_at', $selectedMonth ?: date('m'));
        } elseif ($filterType === 'custom') {
            if (!empty($startDate) && !empty($endDate)) {
                try {
                    $query->whereBetween('created_at', [Carbon::parse(trim((string)$startDate))->startOfDay(), Carbon::parse(trim((string)$endDate))->endOfDay()]);
                } catch (\Exception $e) {
                    $query->whereBetween('created_at', [trim((string)$startDate) . ' 00:00:00', trim((string)$endDate) . ' 23:59:59']);
                }
            } elseif (!empty($startDate)) {
                try {
                    $query->where('created_at', '>=', Carbon::parse(trim((string)$startDate))->startOfDay());
                } catch (\Exception $e) {
                    $query->whereDate('created_at', '>=', trim((string)$startDate));
                }
            } elseif (!empty($endDate)) {
                try {
                    $query->where('created_at', '<=', Carbon::parse(trim((string)$endDate))->endOfDay());
                } catch (\Exception $e) {
                    $query->whereDate('created_at', '<=', trim((string)$endDate));
                }
            }
        } elseif (!empty($startDate) && !empty($endDate)) {
            try {
                $query->whereBetween('created_at', [Carbon::parse(trim((string)$startDate))->startOfDay(), Carbon::parse(trim((string)$endDate))->endOfDay()]);
            } catch (\Exception $e) {
                $query->whereBetween('created_at', [trim((string)$startDate) . ' 00:00:00', trim((string)$endDate) . ' 23:59:59']);
            }
        } elseif (!empty($startDate)) {
            try {
                $query->where('created_at', '>=', Carbon::parse(trim((string)$startDate))->startOfDay());
            } catch (\Exception $e) {
                $query->whereDate('created_at', '>=', trim((string)$startDate));
            }
        } elseif (!empty($endDate)) {
            try {
                $query->where('created_at', '<=', Carbon::parse(trim((string)$endDate))->endOfDay());
            } catch (\Exception $e) {
                $query->whereDate('created_at', '<=', trim((string)$endDate));
            }
        }

        $perPage = (int) $request->input('per_page', 20);
        $leads = $query->paginate($perPage);
        $leads->getCollection()->transform(function ($lead) {
            if (empty($lead->customer_type)) {
                $lead->customer_type = $lead->customer?->customer_type ?? 'user';
            }
            return $lead;
        });

        return response()->json([
            'status' => true,
            'message' => 'Leads retrieved successfully.',
            'data' => $leads->items(),
            'pagination' => [
                'total' => $leads->total(),
                'per_page' => $leads->perPage(),
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage(),
            ],
        ]);
    }

    /**
     * Store a new lead supporting all modal fields and dynamic additional fields.
     * Accessible via POST api/v1/leads
     */
    public function store(Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'leads.create')) {
            return $this->permissionDeniedResponse('create Lead');
        }

        $isAdmin = $user ? $user->isAdmin() : false;

        // 1. Extract dynamic custom fields & normalize mobile payload
        $customFieldsInput = $this->extractCustomFieldsPayload($request);
        [$customRules, $customAttributes] = $this->getCustomFieldsRules(false);
        $payload = $this->normalizeLeadRequestPayload($request, $customFieldsInput, 'medium', 1);
        $priority = $payload['priority'];
        $status = $payload['status'];

        // 2. Build validation rules for all Admin Lead Modal fields
        $baseRules = [
            'branch_id'           => ['nullable'],
            'branch_ids'          => ['nullable', 'array'],
            'branch_ids.*'        => ['integer'],
            'team_id'             => ['nullable'],
            'team_ids'            => ['nullable', 'array'],
            'team_ids.*'          => ['integer'],
            'customer_id'         => ['nullable', 'exists:customers,customer_id'],
            'dealer_id'           => ['nullable', 'exists:dealers,id'],
            'customer_name'       => ['nullable', 'string', 'max:255'],
            'name'                => ['nullable', 'string', 'max:255'],
            'customer_type'       => ['nullable', 'in:user,reseller'],
            'mobile'              => ['nullable', 'string', 'max:20'],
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
            'created_by'          => ['nullable', 'exists:users,id'],
        ];

        $baseAttributes = [
            'customer_id'         => 'Customer',
            'customer_name'       => 'Customer Name',
            'name'                => 'Customer Name',
            'mobile'              => 'Mobile Number',
            'email'               => 'Email Address',
            'customer_type'       => 'Customer Type',
            'lead_title'          => 'Lead Title',
            'lead_source_id'      => 'Lead Source',
            'lead_stage_id'       => 'Lead Stage',
            'lead_requirement_id' => 'Lead Requirement',
            'assigned_to'         => 'Assigned Staff',
            'priority'            => 'Priority',
            'expected_amount'     => 'Expected Amount',
            'next_followup_date'  => 'Next Follow-up Date',
            'lost_reason_id'      => 'Lost Reason',
            'status'              => 'Status',
        ];

        $rules = array_merge($baseRules, $customRules);
        $attributes = array_merge($baseAttributes, $customAttributes);

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('lead', $rules);
        $validator = Validator::make($payload, $rules, [], $attributes);

        if (!$validator->fails()) {
            $approvedAmt = $payload['approved_amount'] ?? null;
            $debitedAmt  = $payload['debited_amount'] ?? null;
            if ($approvedAmt !== null && $approvedAmt !== '' && $debitedAmt !== null && $debitedAmt !== '' && (float) $debitedAmt > (float) $approvedAmt) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Debited amount cannot exceed approved amount.',
                    'errors'  => ['debited_amount' => ['Debited amount cannot exceed approved amount.']],
                ], 422);
            }
        }

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        // Stage logic: hide/nullify lost_reason_id & next_followup_date
        $lostReasonId = !empty($validated['lost_reason_id']) ? (int) $validated['lost_reason_id'] : null;
        $nextFollowupDate = $this->parseDateYmd($validated['next_followup_date'] ?? null);
        $isSaleClosed = false;

        if (!empty($validated['lead_stage_id'])) {
            $stage = LeadStage::find($validated['lead_stage_id']);
            if ($stage) {
                $stageName = strtolower(trim($stage->name));
                $isSaleClosed = str_contains($stageName, 'sale') && str_contains($stageName, 'close');
                $isSharedProposal = str_contains($stageName, 'shared proposal');

                if ($isSaleClosed || $isSharedProposal) {
                    $lostReasonId = null;
                }
                if ($isSaleClosed) {
                    $nextFollowupDate = null;
                }
            }
        }

        // Process multiple branches and teams safely against live DB rows
        $resolvedOrg = User::resolveValidBranchesAndTeams(
            $payload['branch_ids'] ?? ($payload['branch_id'] ?? null),
            $payload['team_ids'] ?? ($payload['team_id'] ?? null),
            $user
        );
        $branchIds = $resolvedOrg['branch_ids'];
        $teamIds = $resolvedOrg['team_ids'];
        $primaryBranchId = $resolvedOrg['primary_branch_id'];
        $primaryTeamId = $resolvedOrg['primary_team_id'];

        // Resolve or create Customer
        $customerId = null;
        $custName = trim((string) ($validated['customer_name'] ?? $validated['name'] ?? ''));
        $custMobile = trim((string) ($validated['mobile'] ?? ''));
        $custEmail = !empty($validated['email']) ? trim((string) $validated['email']) : null;
        $custType = !empty($validated['customer_type']) ? $validated['customer_type'] : 'user';

        $customer = null;
        try {
            // 1. If mobile is provided, check if any customer already exists with this mobile (including soft-deleted)
            $existingCustomerWithMobile = !empty($custMobile)
                ? Customer::withTrashed()->where('mobile', $custMobile)->first()
                : null;

            if ($existingCustomerWithMobile) {
                if ($existingCustomerWithMobile->trashed()) {
                    $existingCustomerWithMobile->restore();
                }
                $customer = $existingCustomerWithMobile;
                $updateCust = [];
                if (!empty($custName)) $updateCust['name'] = $custName;
                if (!empty($custType)) $updateCust['customer_type'] = $custType;
                if ($custEmail !== null) $updateCust['email'] = $custEmail;
                if (empty($customer->branch_id) && !empty($primaryBranchId)) $updateCust['branch_id'] = $primaryBranchId;
                if (empty($customer->team_id) && !empty($primaryTeamId)) $updateCust['team_id'] = $primaryTeamId;
                if (!empty($updateCust)) {
                    $customer->update($updateCust);
                }
            } elseif (!empty($validated['customer_id'])) {
                $customer = Customer::find($validated['customer_id']);
                if ($customer) {
                    $updateCust = [];
                    if (!empty($custName)) $updateCust['name'] = $custName;
                    if (!empty($custType)) $updateCust['customer_type'] = $custType;
                    if (!empty($custMobile)) $updateCust['mobile'] = $custMobile;
                    if ($custEmail !== null) $updateCust['email'] = $custEmail;
                    if (!empty($updateCust)) {
                        $customer->update($updateCust);
                    }
                }
            }

            // 2. If no customer exists and mobile is provided, create a new customer
            if (!$customer && !empty($custMobile)) {
                $customer = Customer::create([
                    'name'          => !empty($custName) ? $custName : 'Lead Customer',
                    'customer_type' => $custType,
                    'mobile'        => $custMobile,
                    'email'         => $custEmail,
                    'branch_id'     => $primaryBranchId,
                    'team_id'       => $primaryTeamId,
                    'status'        => 1,
                    'created_by'    => $user ? $user->id : null,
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
            \Illuminate\Support\Facades\Log::warning('Error resolving customer in lead store: ' . $e->getMessage());
            if (!empty($custMobile)) {
                $customer = Customer::withTrashed()->where('mobile', $custMobile)->first();
            }
        }

        if (!empty($customer)) {
            $customerId = $customer->customer_id;
            if ($custName === '' && !empty($customer->name)) {
                $custName = $customer->name;
            }
            if ($custMobile === '' && !empty($customer->mobile)) {
                $custMobile = $customer->mobile;
            }
            if ($custEmail === null && !empty($customer->email)) {
                $custEmail = $customer->email;
            }
            if (empty($validated['customer_type']) && !empty($customer->customer_type)) {
                $custType = $customer->customer_type;
            }
        }

        // Normalize checkboxes and format in custom_fields
        $processedCustomFields = $this->processCustomFieldsPayload($customFieldsInput);

        $assignedTo = !empty($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;
        if (!$isAdmin && empty($assignedTo) && $user) {
            $assignedTo = $user->id;
        }

        $createdBy = ($isAdmin && !empty($validated['created_by']))
            ? (int) $validated['created_by']
            : ($user ? $user->id : null);

        $leadStageId = !empty($validated['lead_stage_id'])
            ? (int) $validated['lead_stage_id']
            : Lead::defaultNewFollowupStageId();
        $createStage = $leadStageId ? LeadStage::find($leadStageId) : null;
        Lead::applyPipelineDateForStage($createStage, $validated);

        try {
            $lead = Lead::create([
                'customer_id'         => $customerId,
                'dealer_id'           => !empty($validated['dealer_id']) ? (int) $validated['dealer_id'] : null,
                'customer_name'       => !empty($custName) ? $custName : null,
                'customer_type'       => $custType,
                'mobile'              => !empty($custMobile) ? $custMobile : null,
                'email'               => $custEmail,
                'branch_id'           => $primaryBranchId,
                'team_id'             => $primaryTeamId,
                'lead_title'          => trim((string) $validated['lead_title']),
                'lead_source_id'      => !empty($validated['lead_source_id']) ? (int) $validated['lead_source_id'] : null,
                'lead_stage_id'       => $leadStageId,
                'lead_requirement_id' => !empty($validated['lead_requirement_id']) ? (int) $validated['lead_requirement_id'] : null,
                'assigned_to'         => $assignedTo,
                'priority'            => $priority,
                'expected_amount'     => isset($validated['expected_amount']) && $validated['expected_amount'] !== '' ? $validated['expected_amount'] : null,
                'approved_amount'     => isset($validated['approved_amount']) && $validated['approved_amount'] !== '' ? $validated['approved_amount'] : null,
                'debited_amount'      => isset($validated['debited_amount']) && $validated['debited_amount'] !== '' ? $validated['debited_amount'] : null,
                'finance_bank_name'   => !empty($validated['finance_bank_name']) ? trim((string) $validated['finance_bank_name']) : null,
                'login_amount'        => isset($validated['login_amount']) && $validated['login_amount'] !== '' ? $validated['login_amount'] : null,
                'login_date'          => !empty($validated['login_date']) ? $this->parseDateYmd($validated['login_date']) : null,
                'approved_date'       => !empty($validated['approved_date']) ? $this->parseDateYmd($validated['approved_date']) : null,
                'dispatched_date'     => !empty($validated['dispatched_date']) ? $this->parseDateYmd($validated['dispatched_date']) : null,
                'vehicle_model'       => !empty($validated['vehicle_model']) ? trim((string) $validated['vehicle_model']) : null,
                'vehicle_number'      => !empty($validated['vehicle_number']) ? trim((string) $validated['vehicle_number']) : null,
                'vehicle_year'        => !empty($validated['vehicle_year']) ? (int) $validated['vehicle_year'] : null,
                'description'         => !empty($validated['description']) ? $validated['description'] : null,
                'next_followup_date'  => $nextFollowupDate,
                'status'              => $status,
                'lost_reason_id'      => $lostReasonId,
                'created_by'          => $createdBy,
                'custom_fields'       => !empty($processedCustomFields) ? $processedCustomFields : null,
            ]);

            if (!empty($branchIds)) {
                $branchSync = [];
                foreach ($branchIds as $idx => $bId) {
                    $branchSync[$bId] = ['is_primary' => ($idx === 0)];
                }
                $lead->branches()->sync($branchSync);
            }

            if (!empty($teamIds)) {
                $teamSync = [];
                foreach ($teamIds as $idx => $tId) {
                    $teamSync[$tId] = ['is_primary' => ($idx === 0)];
                }
                $lead->teams()->sync($teamSync);
            }

            $this->checkAndCreateSalesClosedCreditRequest($lead, $user ? $user->id : null);
        } catch (\Throwable $e) {
            Log::error('Failed to store lead via API: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to create lead: ' . $e->getMessage(),
            ], 500);
        }

        $lead->loadMissing([
            'customer:customer_id,name,mobile,email,customer_type',
            'dealer:id,name,owner_name,mobile,city,dealer_type',
            'leadSource:lead_sources_id,name',
            'leadStage:lead_stage_id,name',
            'leadRequirement:lead_requirements_id,name',
            'lostReason:lost_reason_id,reason',
            'assignedUser:id,name,email',
            'creator:id,name,email',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Lead created successfully.',
            'data'    => $lead,
        ], 201);
    }

    /**
     * Show single lead details by ID.
     * Accessible via GET api/v1/leads/{id}
     */
    public function show($id, Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'leads.view')) {
            return $this->permissionDeniedResponse('view Lead');
        }

        $lead = $this->findLeadForUser($id, $user);

        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.',
            ], 404);
        }

        $lead->loadMissing([
            'customer:customer_id,name,mobile,email,customer_type',
            'dealer:id,name,owner_name,mobile,city,dealer_type',
            'leadSource:lead_sources_id,name',
            'leadStage:lead_stage_id,name',
            'leadRequirement:lead_requirements_id,name',
            'lostReason:lost_reason_id,reason',
            'assignedUser:id,name,email',
            'creator:id,name,email',
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
        ]);

        $assignedBranchIds = $lead->branches->pluck('id')->values()->all();
        if (empty($assignedBranchIds) && !empty($lead->branch_id)) {
            $assignedBranchIds = [(int)$lead->branch_id];
        }

        $assignedTeamIds = $lead->teams->pluck('id')->values()->all();
        if (empty($assignedTeamIds) && !empty($lead->team_id)) {
            $assignedTeamIds = [(int)$lead->team_id];
        }

        $leadData = $lead->toArray();
        $leadData['customer_type'] = $lead->customer_type ?: ($lead->customer?->customer_type ?? 'user');
        $leadData['branch_ids'] = $assignedBranchIds;
        $leadData['team_ids']   = $assignedTeamIds;
        $leadData['pending_amount'] = $lead->pending_amount;

        return response()->json([
            'status' => true,
            'data'   => $leadData,
        ]);
    }

    /**
     * Fetch lead data pre-filled along with active custom fields and options for editing.
     * Accessible via GET api/v1/leads/edit/{id}
     */
    public function edit($id, Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'leads.view')) {
            return $this->permissionDeniedResponse('view Lead');
        }

        $lead = $this->findLeadForUser($id, $user);

        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.',
            ], 404);
        }

        $lead->loadMissing([
            'customer:customer_id,name,mobile,email,customer_type',
            'dealer:id,name,owner_name,mobile,city,dealer_type',
            'leadSource:lead_sources_id,name',
            'leadStage:lead_stage_id,name',
            'leadRequirement:lead_requirements_id,name',
            'lostReason:lost_reason_id,reason',
            'assignedUser:id,name,email',
            'creator:id,name,email',
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
        ]);

        $assignedBranchIds = $lead->branches->pluck('id')->values()->all();
        if (empty($assignedBranchIds) && !empty($lead->branch_id)) {
            $assignedBranchIds = [(int)$lead->branch_id];
        }

        $assignedTeamIds = $lead->teams->pluck('id')->values()->all();
        if (empty($assignedTeamIds) && !empty($lead->team_id)) {
            $assignedTeamIds = [(int)$lead->team_id];
        }

        $leadData = $lead->toArray();
        $leadData['customer_type'] = $lead->customer_type ?: ($lead->customer?->customer_type ?? 'user');
        $leadData['branch_ids'] = $assignedBranchIds;
        $leadData['team_ids']   = $assignedTeamIds;

        $customFields = LeadCustomField::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $leadCustomValues = is_array($lead->custom_fields) ? $lead->custom_fields : [];

        $formattedFields = $customFields->map(function ($cf) use ($leadCustomValues) {
            $options = [];
            if (!empty($cf->field_options)) {
                $options = array_values(array_filter(array_map('trim', explode(',', $cf->field_options))));
            }

            $isRequired = in_array(strtolower((string) $cf->is_required), ['yes', '1', 'true'], true);
            $currentValue = $leadCustomValues[$cf->field_name] ?? null;

            return [
                'id'            => $cf->id,
                'field_name'    => $cf->field_name,
                'field_label'   => $cf->field_label,
                'field_type'    => $cf->field_type,
                'field_options' => $options,
                'raw_options'   => $cf->field_options ?? '',
                'is_required'   => $isRequired,
                'placeholder'   => ($cf->field_type === 'Dropdown' ? 'Select ' : 'Enter ') . $cf->field_label,
                'current_value' => $currentValue,
                'sort_order'    => (int) ($cf->sort_order ?? 0),
            ];
        });

        $userOptions = $this->getUserDropdownOptions();

        $customers = Customer::query();
        if ($user) {
            $customers->forUser($user);
        }
        $customerOptions = $customers->where('status', 1)
            ->orderBy('name')
            ->get(['customer_id', 'name', 'mobile', 'email'])
            ->map(function ($c) {
                $extra = !empty($c->mobile) ? " ({$c->mobile})" : "";
                return [
                    'value' => $c->customer_id,
                    'label' => $c->name . $extra,
                    'name'  => $c->name,
                    'mobile' => $c->mobile,
                    'email' => $c->email,
                ];
            });

        $leadsources = LeadSource::where('status', 1)->orderBy('name')->get(['lead_sources_id as value', 'name as label']);
        $leadstages = LeadStage::where('status', 1)->orderBy('sort_order')->get(['lead_stage_id as value', 'name as label']);
        $leadRequirements = LeadRequirement::where('status', 1)->orderBy('name')->get(['lead_requirements_id as value', 'name as label']);
        $lostreasons = LostReason::where('status', 1)->orderBy('reason')->get(['lost_reason_id as value', 'reason as label']);

        $branchOptions = \App\Models\Branch::where('status', 1)->orderBy('name')->get(['id', 'name', 'code'])->map(fn($b) => [
            'value' => $b->id,
            'id'    => $b->id,
            'name'  => $b->name,
            'code'  => $b->code,
            'label' => "{$b->name} ({$b->code})",
        ])->values();

        $teamOptions = \App\Models\Team::where('status', 1)->orderBy('name')->get(['id', 'branch_id', 'name', 'code'])->map(fn($t) => [
            'value'     => $t->id,
            'id'        => $t->id,
            'branch_id' => $t->branch_id,
            'name'      => $t->name,
            'code'      => $t->code,
            'label'     => "{$t->name} ({$t->code})",
        ])->values();

        $assignedStaffId = $request->filled('assigned_to') ? (int) $request->input('assigned_to') : ($lead->assigned_to ? (int) $lead->assigned_to : null);
        if ($assignedStaffId) {
            $assignedStaff = collect($userOptions)->firstWhere('value', $assignedStaffId);
            if ($assignedStaff) {
                $allowedBranchIds = $assignedStaff['branch_ids'] ?? [];
                $allowedTeamIds   = $assignedStaff['team_ids'] ?? [];
                $branchOptions    = $branchOptions->whereIn('id', $allowedBranchIds)->values();
                $teamOptions      = $teamOptions->whereIn('id', $allowedTeamIds)->values();
            }
        }

        return response()->json([
            'status'                   => true,
            'message'                  => 'Lead details for edit retrieved successfully.',
            'data'                     => $leadData,
            'branches'                 => $branchOptions,
            'teams'                    => $teamOptions,
            'branch_options'           => $branchOptions,
            'team_options'             => $teamOptions,
            'custom_fields_definition' => $formattedFields,
            'customer_options'         => $customerOptions,
            'lead_source_options'      => $leadsources,
            'lead_stage_options'       => $leadstages,
            'lead_requirement_options' => $leadRequirements,
            'lost_reason_options'      => $lostreasons,
            'assigned_to_options'      => $userOptions,
            'priority_options'         => [
                ['value' => 'low', 'label' => 'Low'],
                ['value' => 'medium', 'label' => 'Medium'],
                ['value' => 'high', 'label' => 'High'],
                ['value' => 'urgent', 'label' => 'Urgent'],
            ],
            'status_options'           => [
                ['value' => 1, 'label' => 'Active / In-Progress'],
                ['value' => 0, 'label' => 'Inactive / Closed'],
            ],
        ]);
    }

    /**
     * Update an existing lead.
     * Accessible via POST api/v1/leads/update/{id} or PUT api/v1/leads/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'leads.edit')) {
            return $this->permissionDeniedResponse('edit Lead');
        }

        $lead = $this->findLeadForUser($id, $user);

        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.',
            ], 404);
        }

        // 1. Extract and merge custom fields & normalize mobile payload
        $existingCustomFields = is_array($lead->custom_fields) ? $lead->custom_fields : [];
        $customFieldsInput = $this->extractCustomFieldsPayload($request);
        $mergedCustomFields = array_merge($existingCustomFields, $customFieldsInput);
        $payload = $this->normalizeLeadRequestPayload($request, $mergedCustomFields, $lead->priority ?? 'medium', (int) ($lead->status ?? 1));
        $priority = $payload['priority'];
        $status = $payload['status'];

        // 2. Build validation rules (using 'sometimes' so partial updates work safely)
        [$customRules, $customAttributes] = $this->getCustomFieldsRules(true);

        $baseRules = [
            'branch_id'           => ['sometimes', 'nullable'],
            'branch_ids'          => ['sometimes', 'nullable', 'array'],
            'branch_ids.*'        => ['integer'],
            'team_id'             => ['sometimes', 'nullable'],
            'team_ids'            => ['sometimes', 'nullable', 'array'],
            'team_ids.*'          => ['integer'],
            'customer_id'         => ['sometimes', 'nullable', 'exists:customers,customer_id'],
            'dealer_id'           => ['sometimes', 'nullable', 'exists:dealers,id'],
            'customer_name'       => ['sometimes', 'nullable', 'string', 'max:255'],
            'name'                => ['sometimes', 'nullable', 'string', 'max:255'],
            'customer_type'       => ['sometimes', 'nullable', 'in:user,reseller'],
            'mobile'              => ['sometimes', 'nullable', 'string', 'max:20'],
            'email'               => ['sometimes', 'nullable', 'email', 'max:255'],
            'lead_title'          => ['sometimes', 'required', 'string', 'max:255'],
            'lead_source_id'      => ['nullable', 'exists:lead_sources,lead_sources_id'],
            'lead_stage_id'       => ['nullable', 'exists:lead_stages,lead_stage_id'],
            'lead_requirement_id' => ['nullable', 'exists:lead_requirements,lead_requirements_id'],
            'assigned_to'         => ['nullable', 'exists:users,id'],
            'priority'            => ['sometimes', 'required', 'in:low,medium,high,urgent'],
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
            'status'              => ['sometimes', 'required', 'in:0,1'],
            'lost_reason_id'      => ['nullable', 'exists:lost_reasons,lost_reason_id'],
        ];

        $baseAttributes = [
            'customer_id'         => 'Customer',
            'lead_title'          => 'Lead Title',
            'lead_source_id'      => 'Lead Source',
            'lead_stage_id'       => 'Lead Stage',
            'lead_requirement_id' => 'Lead Requirement',
            'assigned_to'         => 'Assigned Staff',
            'priority'            => 'Priority',
            'expected_amount'     => 'Expected Amount',
            'next_followup_date'  => 'Next Follow-up Date',
            'lost_reason_id'      => 'Lost Reason',
            'status'              => 'Status',
        ];

        $rules = array_merge($baseRules, $customRules);
        $attributes = array_merge($baseAttributes, $customAttributes);

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('lead', $rules);
        $validator = Validator::make($payload, $rules, [], $attributes);

        if (!$validator->fails()) {
            $approvedAmt = $payload['approved_amount'] ?? null;
            $debitedAmt  = $payload['debited_amount'] ?? null;
            if ($approvedAmt !== null && $approvedAmt !== '' && $debitedAmt !== null && $debitedAmt !== '' && (float) $debitedAmt > (float) $approvedAmt) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Debited amount cannot exceed approved amount.',
                    'errors'  => ['debited_amount' => ['Debited amount cannot exceed approved amount.']],
                ], 422);
            }
        }

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $effectiveApproved = array_key_exists('approved_amount', $payload)
            ? ($payload['approved_amount'] !== '' ? $payload['approved_amount'] : null)
            : $lead->approved_amount;
        $effectiveDebited = array_key_exists('debited_amount', $payload)
            ? ($payload['debited_amount'] !== '' ? $payload['debited_amount'] : null)
            : $lead->debited_amount;
        if ($effectiveApproved !== null && $effectiveDebited !== null && (float) $effectiveDebited > (float) $effectiveApproved) {
            return response()->json([
                'status'  => false,
                'message' => 'Debited amount cannot exceed approved amount.',
                'errors'  => ['debited_amount' => ['Debited amount cannot exceed approved amount.']],
            ], 422);
        }

        $processedCustomFields = $this->processCustomFieldsPayload($mergedCustomFields);

        $updateData = [
            'custom_fields' => !empty($processedCustomFields) ? $processedCustomFields : null,
        ];

        if ($request->has('customer_id')) {
            $updateData['customer_id'] = !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null;
        }
        if (array_key_exists('lead_title', $payload) && ($request->has('lead_title') || $request->has('title'))) {
            $updateData['lead_title'] = trim((string) $payload['lead_title']);
        }
        if ($request->has('lead_source_id')) {
            $updateData['lead_source_id'] = !empty($payload['lead_source_id']) ? (int) $payload['lead_source_id'] : null;
        }
        if ($request->has('lead_stage_id')) {
            $updateData['lead_stage_id'] = !empty($payload['lead_stage_id']) ? (int) $payload['lead_stage_id'] : null;
        }
        if ($request->has('lead_requirement_id')) {
            $updateData['lead_requirement_id'] = !empty($payload['lead_requirement_id']) ? (int) $payload['lead_requirement_id'] : null;
        }
        if ($request->has('assigned_to')) {
            $updateData['assigned_to'] = !empty($payload['assigned_to']) ? (int) $payload['assigned_to'] : null;
        }
        if ($request->has('priority')) {
            $updateData['priority'] = $priority;
        }
        if ($request->has('expected_amount')) {
            $updateData['expected_amount'] = isset($payload['expected_amount']) && $payload['expected_amount'] !== '' ? $payload['expected_amount'] : null;
        }
        if ($request->has('approved_amount')) {
            $updateData['approved_amount'] = isset($payload['approved_amount']) && $payload['approved_amount'] !== '' ? $payload['approved_amount'] : null;
        }
        if ($request->has('debited_amount')) {
            $updateData['debited_amount'] = isset($payload['debited_amount']) && $payload['debited_amount'] !== '' ? $payload['debited_amount'] : null;
        }
        if ($request->has('vehicle_model')) {
            $updateData['vehicle_model'] = !empty($payload['vehicle_model']) ? trim((string) $payload['vehicle_model']) : null;
        }
        if ($request->has('vehicle_number')) {
            $updateData['vehicle_number'] = !empty($payload['vehicle_number']) ? trim((string) $payload['vehicle_number']) : null;
        }
        if ($request->has('vehicle_year')) {
            $updateData['vehicle_year'] = !empty($payload['vehicle_year']) ? (int) $payload['vehicle_year'] : null;
        }
        if ($request->has('description')) {
            $updateData['description'] = !empty($payload['description']) ? $payload['description'] : null;
        }
        if ($request->has('next_followup_date')) {
            $updateData['next_followup_date'] = $this->parseDateYmd($payload['next_followup_date'] ?? null);
        }
        if ($request->has('status')) {
            $updateData['status'] = $status;
        }
        if ($request->has('lost_reason_id')) {
            $updateData['lost_reason_id'] = !empty($payload['lost_reason_id']) ? (int) $payload['lost_reason_id'] : null;
        }

        // Update customer fields on lead
        if ($request->has('customer_name') || $request->has('name')) {
            $rawName = trim((string) ($payload['customer_name'] ?? $payload['name'] ?? ''));
            $updateData['customer_name'] = $rawName !== '' ? $rawName : null;
        }
        if ($request->has('customer_type')) {
            $updateData['customer_type'] = $payload['customer_type'] ?? 'user';
        }
        if ($request->has('mobile')) {
            $rawMobile = trim((string) ($payload['mobile'] ?? ''));
            $updateData['mobile'] = $rawMobile !== '' ? $rawMobile : null;
        }
        if ($request->has('email')) {
            $updateData['email'] = !empty($payload['email']) ? trim((string) $payload['email']) : null;
        }

        // Stage logic: hide/nullify lost_reason_id & next_followup_date
        $activeStageId = array_key_exists('lead_stage_id', $updateData) ? $updateData['lead_stage_id'] : $lead->lead_stage_id;
        $isSaleClosed = false;
        if (!empty($activeStageId)) {
            $stage = LeadStage::find($activeStageId);
            if ($stage) {
                $stageName = strtolower(trim($stage->name));
                $isSaleClosed = str_contains($stageName, 'sale') && str_contains($stageName, 'close');
                $isSharedProposal = str_contains($stageName, 'shared proposal');

                if ($isSaleClosed || $isSharedProposal) {
                    $updateData['lost_reason_id'] = null;
                }
                if ($isSaleClosed) {
                    $updateData['next_followup_date'] = null;
                }
            }
        }

        // Logic: Resolve customer safely avoiding unique constraint violations on customers_mobile_unique
        $currentCustName = $updateData['customer_name'] ?? $lead->customer_name;
        $currentCustType = $updateData['customer_type'] ?? ($lead->customer_type ?? 'user');
        $currentCustMobile = $updateData['mobile'] ?? $lead->mobile;
        $currentCustEmail = array_key_exists('email', $updateData) ? $updateData['email'] : $lead->email;
        $customerId = $updateData['customer_id'] ?? $lead->customer_id;

        $customer = null;
        try {
            // 1. If mobile is provided, check if ANY customer already exists with this mobile number (including soft-deleted)
            $existingCustomerWithMobile = !empty($currentCustMobile)
                ? Customer::withTrashed()->where('mobile', $currentCustMobile)->first()
                : null;

            if ($existingCustomerWithMobile) {
                if ($existingCustomerWithMobile->trashed()) {
                    $existingCustomerWithMobile->restore();
                }
                $customer = $existingCustomerWithMobile;
                $updateCust = [];
                if (!empty($currentCustName)) $updateCust['name'] = $currentCustName;
                if (!empty($currentCustType)) $updateCust['customer_type'] = $currentCustType;
                if ($currentCustEmail !== null) $updateCust['email'] = $currentCustEmail;
                if (!empty($updateCust)) {
                    $customer->update($updateCust);
                }
            } elseif ($customerId) {
                // If a specific customer was linked and no other customer owns $currentCustMobile
                $customer = Customer::find($customerId);
                if ($customer) {
                    $updateCust = [];
                    if (!empty($currentCustName)) $updateCust['name'] = $currentCustName;
                    if (!empty($currentCustType)) $updateCust['customer_type'] = $currentCustType;
                    if (!empty($currentCustMobile)) $updateCust['mobile'] = $currentCustMobile;
                    if ($currentCustEmail !== null) $updateCust['email'] = $currentCustEmail;
                    if (!empty($updateCust)) {
                        $customer->update($updateCust);
                    }
                }
            }

            // 2. If still no customer found and mobile is provided, create a new customer
            if (!$customer && !empty($currentCustMobile)) {
                $customer = Customer::create([
                    'name'          => !empty($currentCustName) ? $currentCustName : 'Lead Customer',
                    'customer_type' => $currentCustType,
                    'mobile'        => $currentCustMobile,
                    'email'         => $currentCustEmail,
                    'status'        => 1,
                    'created_by'    => $user ? $user->id : null,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error resolving customer in lead update: ' . $e->getMessage());
            if (!empty($currentCustMobile)) {
                $customer = Customer::withTrashed()->where('mobile', $currentCustMobile)->first();
            }
        }

        if ($customer) {
            $updateData['customer_id'] = $customer->customer_id;
        }

        // Process multiple branches and teams safely against live DB rows
        $branchIds = null;
        if ($request->has('branch_ids') || $request->has('branch_id')) {
            $resolvedB = User::resolveValidBranchesAndTeams(
                $request->input('branch_ids', $request->input('branch_id')),
                null
            );
            $branchIds = $resolvedB['branch_ids'];
            $updateData['branch_id'] = $resolvedB['primary_branch_id'];
        }

        $teamIds = null;
        if ($request->has('team_ids') || $request->has('team_id')) {
            $resolvedT = User::resolveValidBranchesAndTeams(
                null,
                $request->input('team_ids', $request->input('team_id'))
            );
            $teamIds = $resolvedT['team_ids'];
            $updateData['team_id'] = $resolvedT['primary_team_id'];
        }

        if ($request->has('dealer_id')) {
            $updateData['dealer_id'] = !empty($payload['dealer_id']) ? (int) $payload['dealer_id'] : null;
        }

        if ($request->has('finance_bank_name')) {
            $updateData['finance_bank_name'] = !empty($payload['finance_bank_name'])
                ? trim((string) $payload['finance_bank_name'])
                : null;
        }
        if ($request->has('login_amount')) {
            $updateData['login_amount'] = isset($payload['login_amount']) && $payload['login_amount'] !== ''
                ? $payload['login_amount']
                : null;
        }
        foreach (['login_date', 'approved_date', 'dispatched_date'] as $dateField) {
            if ($request->has($dateField)) {
                $updateData[$dateField] = $this->parseDateYmd($payload[$dateField] ?? null);
            }
        }

        if (!empty($activeStageId)) {
            Lead::applyPipelineDateForStage($stage ?? LeadStage::find($activeStageId), $updateData, $lead);
        }

        try {
            $lead->update($updateData);

            // Sync multiple branches in pivot table if provided
            if ($branchIds !== null) {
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

            // Sync multiple teams in pivot table if provided
            if ($teamIds !== null) {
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

            // Requirement: sales closed credit request trigger
            $this->checkAndCreateSalesClosedCreditRequest($lead, $user ? $user->id : null);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Lead update error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update lead: ' . $e->getMessage(),
            ], 500);
        }

        $lead->loadMissing([
            'customer:customer_id,name,mobile,email,customer_type',
            'dealer:id,name,owner_name,mobile,city,dealer_type',
            'leadSource:lead_sources_id,name',
            'leadStage:lead_stage_id,name',
            'leadRequirement:lead_requirements_id,name',
            'lostReason:lost_reason_id,reason',
            'assignedUser:id,name,email',
            'creator:id,name,email',
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
        ]);

        $assignedBranchIds = $lead->branches->pluck('id')->values()->all();
        if (empty($assignedBranchIds) && !empty($lead->branch_id)) {
            $assignedBranchIds = [(int)$lead->branch_id];
        }

        $assignedTeamIds = $lead->teams->pluck('id')->values()->all();
        if (empty($assignedTeamIds) && !empty($lead->team_id)) {
            $assignedTeamIds = [(int)$lead->team_id];
        }

        $leadData = $lead->toArray();
        $leadData['customer_type'] = $lead->customer_type ?: ($lead->customer?->customer_type ?? 'user');
        $leadData['branch_ids'] = $assignedBranchIds;
        $leadData['team_ids']   = $assignedTeamIds;
        $leadData['pending_amount'] = $lead->pending_amount;

        return response()->json([
            'status'  => true,
            'message' => 'Lead updated successfully.',
            'data'    => $leadData,
        ]);
    }

    /**
     * Quick-update Lead Stage and auto-stamp pipeline date (login_date / approved_date / dispatched_date).
     * Accessible via POST api/v1/leads/{id}/stage
     */
    public function updateStage(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'leads.edit')) {
            return $this->permissionDeniedResponse('update Lead stage');
        }

        $lead = $this->findLeadForUser($id, $user);
        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.',
            ], 404);
        }

        $rawStageId = $request->input('lead_stage_id', $request->input('stage_id'));
        $validator = Validator::make([
            'lead_stage_id'  => $rawStageId,
            'lost_reason_id' => $request->input('lost_reason_id'),
        ], [
            'lead_stage_id'  => ['required', 'exists:lead_stages,lead_stage_id'],
            'lost_reason_id' => ['nullable', 'exists:lost_reasons,lost_reason_id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $stage = LeadStage::find((int) $rawStageId);
        $updateData = [
            'lead_stage_id' => (int) $stage->lead_stage_id,
        ];

        $stageName = strtolower(trim($stage->name));
        if (str_contains($stageName, 'reject') || str_contains($stageName, 'lost')) {
            if ($request->filled('lost_reason_id')) {
                $updateData['lost_reason_id'] = (int) $request->input('lost_reason_id');
            }
        } elseif (str_contains($stageName, 'sale') && str_contains($stageName, 'close')) {
            $updateData['lost_reason_id'] = null;
            $updateData['next_followup_date'] = null;
        } else {
            $updateData['lost_reason_id'] = null;
        }

        Lead::applyPipelineDateForStage($stage, $updateData, $lead, $user->id);
        $lead->update($updateData);
        $this->checkAndCreateSalesClosedCreditRequest($lead, $user->id);

        $lead->loadMissing(['leadStage:lead_stage_id,name']);

        return response()->json([
            'status'  => true,
            'message' => 'Lead stage updated to ' . $stage->name . '.',
            'data'    => $lead,
        ]);
    }

    public function toggleQuality(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $lead = $this->findLeadForUser($id, $user);
        if (!$lead) {
            return response()->json(['status' => false, 'message' => 'Lead not found.'], 404);
        }

        $lead->is_quality_lead = !$lead->is_quality_lead;
        $lead->save();

        return response()->json([
            'status'          => true,
            'message'         => $lead->is_quality_lead ? 'Marked as Quality Lead.' : 'Removed from Quality Leads.',
            'is_quality_lead' => (bool) $lead->is_quality_lead,
            'data'            => $lead,
        ]);
    }

    /**
     * Delete an existing lead.
     * Accessible via DELETE api/v1/leads/delete/{id} or DELETE api/v1/leads/{id}
     */
    public function destroy($id, Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'leads.delete')) {
            return $this->permissionDeniedResponse('delete Lead');
        }

        $lead = $this->findLeadForUser($id, $user);

        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.',
            ], 404);
        }

        $lead->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Lead deleted successfully.',
        ]);
    }

    /**
     * Toggle or update lead active/inactive status.
     * Accessible via POST api/v1/leads/change-status/{id}
     */
    public function changeStatus(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'leads.edit')) {
            return $this->permissionDeniedResponse('edit Lead');
        }

        $lead = $this->findLeadForUser($id, $user);

        if (!$lead) {
            return response()->json([
                'status'  => false,
                'message' => 'Lead not found.',
            ], 404);
        }

        if ($request->has('status')) {
            $rawStatus = $request->input('status');
            $lead->status = ($rawStatus === 1 || $rawStatus === '1' || $rawStatus === true || strtolower((string)$rawStatus) === 'active') ? 1 : 0;
        } else {
            $lead->status = $lead->status == 1 ? 0 : 1;
        }

        $lead->save();

        return response()->json([
            'status'     => true,
            'message'    => 'Lead status updated successfully.',
            'new_status' => $lead->status,
        ]);
    }

    /**
     * Find lead accessible by the user (respects staff data scopes).
     */
    private function findLeadForUser($id, $user)
    {
        $query = Lead::query();
        if ($user) {
            $query->forUser($user);
        }
        return $query->find($id);
    }

    /**
     * Extract custom fields from either 'custom_fields' array or flat request inputs.
     */
    private function extractCustomFieldsPayload(Request $request)
    {
        $customFieldsInput = $request->input('custom_fields', []);
        if (is_string($customFieldsInput)) {
            $decoded = json_decode($customFieldsInput, true);
            $customFieldsInput = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($customFieldsInput)) {
            $customFieldsInput = [];
        }

        $allConfiguredFields = LeadCustomField::where('status', 1)->get();
        foreach ($allConfiguredFields as $cf) {
            if (!isset($customFieldsInput[$cf->field_name]) && $request->has($cf->field_name)) {
                $customFieldsInput[$cf->field_name] = $request->input($cf->field_name);
            }
        }

        return $customFieldsInput;
    }

    /**
     * Build dynamic validation rules and attribute labels for custom fields.
     */
    private function getCustomFieldsRules($isUpdate = false)
    {
        $customFields = LeadCustomField::where('status', 1)->get();
        $rules = [];
        $attributes = [];

        foreach ($customFields as $cf) {
            $fieldKey = 'custom_fields.' . $cf->field_name;
            $fieldRules = [];

            if ($isUpdate) {
                $fieldRules[] = 'sometimes';
            }

            $isReq = in_array(strtolower((string) $cf->is_required), ['yes', '1', 'true'], true);
            if ($isReq && !$isUpdate) {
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
     * Normalize custom field values (especially checkboxes).
     */
    private function processCustomFieldsPayload(array $customFieldsData)
    {
        $allFields = LeadCustomField::where('status', 1)->get();
        foreach ($allFields as $field) {
            if ($field->field_type === 'Checkbox') {
                if (isset($customFieldsData[$field->field_name])) {
                    $val = $customFieldsData[$field->field_name];
                    $customFieldsData[$field->field_name] = ($val == 1 || $val === '1' || $val === true || strtolower((string) $val) === 'yes') ? '1' : '0';
                }
            }
        }
        return $customFieldsData;
    }

    /**
     * Requirement: When lead stage is Sales Closed, create a credit request if not already present.
     */
    private function checkAndCreateSalesClosedCreditRequest(Lead $lead, $requestedBy = null)
    {
        if (!$lead->lead_stage_id) {
            return;
        }

        $stage = LeadStage::find($lead->lead_stage_id);
        if ($stage && (str_contains(strtolower($stage->name), 'closed') || str_contains(strtolower($stage->name), 'won') || str_contains(strtolower($stage->name), 'sale'))) {
            $exists = CreditRequest::where('lead_id', $lead->lead_id)->first();
            if (!$exists) {
                $customer = Customer::find($lead->customer_id);
                CreditRequest::create([
                    'lead_id'       => $lead->lead_id,
                    'customer_id'   => $lead->customer_id,
                    'username'      => $customer->name ?? null,
                    'phone'         => $customer->mobile ?? null,
                    'email'         => $customer->email ?? null,
                    'credit_amount' => $lead->expected_amount ?? 0.00,
                    'is_estimate'   => false,
                    'status'        => 'Pending Accountant / HR Approval',
                    'requested_by'  => $requestedBy ?? Auth::id(),
                ]);
            }
        }
    }

    /**
     * Get staff users dropdown options.
     */
    private function getUserDropdownOptions()
    {
        return User::staffOnly()
            ->with(['branches:id,name,code', 'teams:id,name,code,branch_id', 'branch:id,name,code', 'team:id,name,code,branch_id'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'branch_id', 'team_id'])
            ->map(function ($user) {
                $branches = $user->branches->map(fn($b) => [
                    'id'    => (int) $b->id,
                    'value' => (int) $b->id,
                    'name'  => $b->name,
                    'code'  => $b->code,
                    'label' => "{$b->name} ({$b->code})",
                ])->values();
                if ($branches->isEmpty() && $user->branch) {
                    $branches = collect([[
                        'id'    => (int) $user->branch->id,
                        'value' => (int) $user->branch->id,
                        'name'  => $user->branch->name,
                        'code'  => $user->branch->code,
                        'label' => "{$user->branch->name} ({$user->branch->code})",
                    ]]);
                }

                $teams = $user->teams->map(fn($t) => [
                    'id'        => (int) $t->id,
                    'value'     => (int) $t->id,
                    'branch_id' => $t->branch_id ? (int) $t->branch_id : null,
                    'name'      => $t->name,
                    'code'      => $t->code,
                    'label'     => "{$t->name} ({$t->code})",
                ])->values();
                if ($teams->isEmpty() && $user->team) {
                    $teams = collect([[
                        'id'        => (int) $user->team->id,
                        'value'     => (int) $user->team->id,
                        'branch_id' => $user->team->branch_id ? (int) $user->team->branch_id : null,
                        'name'      => $user->team->name,
                        'code'      => $user->team->code,
                        'label'     => "{$user->team->name} ({$user->team->code})",
                    ]]);
                }

                return [
                    'value'      => $user->id,
                    'label'      => $user->name . (!empty($user->email) ? " ({$user->email})" : ""),
                    'name'       => $user->name,
                    'email'      => $user->email,
                    'branch_id'  => $user->branch_id ? (int) $user->branch_id : null,
                    'branch_ids' => $branches->pluck('id')->all(),
                    'branches'   => $branches->all(),
                    'team_id'    => $user->team_id ? (int) $user->team_id : null,
                    'team_ids'   => $teams->pluck('id')->all(),
                    'teams'      => $teams->all(),
                ];
            });
    }

    /**
     * Get formatted custom fields definition for mobile app / API consumers.
     */
    private function getFormattedCustomFields()
    {
        $customFields = LeadCustomField::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return $customFields->map(function ($cf) {
            $options = [];
            if (!empty($cf->field_options)) {
                $options = array_values(array_filter(array_map('trim', explode(',', $cf->field_options))));
            }

            $isRequired = in_array(strtolower((string) $cf->is_required), ['yes', '1', 'true'], true);

            return [
                'id'            => $cf->id,
                'field_name'    => $cf->field_name,
                'field_label'   => $cf->field_label,
                'field_type'    => $cf->field_type,
                'field_options' => $options,
                'raw_options'   => $cf->field_options ?? '',
                'is_required'   => $isRequired,
                'placeholder'   => ($cf->field_type === 'Dropdown' ? 'Select ' : 'Enter ') . $cf->field_label,
                'sort_order'    => (int) ($cf->sort_order ?? 0),
            ];
        })->values();
    }

    /**
     * Normalize mobile app lead payloads using NormalizesApiPayload trait helpers.
     */
    private function normalizeLeadRequestPayload(
        Request $request,
        array $customFields,
        string $fallbackPriority = 'medium',
        int $fallbackStatus = 1
    ): array {
        $payload = $request->all();

        if ((!isset($payload['lead_title']) || trim((string) $payload['lead_title']) === '') && !empty($payload['title'])) {
            $payload['lead_title'] = $payload['title'];
        }

        $rawPriority = strtolower(trim((string) ($payload['priority'] ?? '')));
        $payload['priority'] = in_array($rawPriority, ['low', 'medium', 'high', 'urgent'], true)
            ? $rawPriority
            : $fallbackPriority;

        $this->normalizeBooleanStatus($payload, 'status', $fallbackStatus);
        $this->normalizeCaseInsensitiveEnum($payload, 'customer_type', [
            'user'       => 'user',
            'customer'   => 'user',
            'end user'   => 'user',
            'individual' => 'user',
            'reseller'   => 'reseller',
            'partner'    => 'reseller',
        ]);
        $this->normalizeNullableFkIds($payload, [
            'branch_id',
            'team_id',
            'customer_id',
            'lead_source_id',
            'lead_stage_id',
            'lead_requirement_id',
            'assigned_to',
            'lost_reason_id',
            'created_by',
        ]);
        $this->normalizeNullableIdArrays($payload, ['branch_ids', 'team_ids']);
        $this->normalizeNullableScalars($payload, ['email', 'mobile', 'customer_name', 'name', 'expected_amount', 'description']);
        $this->normalizeDateFields($payload, ['next_followup_date']);

        $dateFields = LeadCustomField::where('status', 1)
            ->where('field_type', 'Date')
            ->pluck('field_name')
            ->all();
        $payload['custom_fields'] = $customFields;
        $this->normalizeCustomFieldDateValues($payload, $dateFields);

        return $payload;
    }
}

