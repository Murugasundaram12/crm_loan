<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Followup;
use App\Models\FollowupCustomField;
use App\Models\Lead;
use App\Models\User;
use App\Models\Customer;
use App\Traits\HasApiPermissionCheck;
use App\Traits\NormalizesApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class FollowupApiController extends Controller
{
    use HasApiPermissionCheck, NormalizesApiPayload;

    /**
     * Dedicated endpoint returning all form metadata, options, and defaults for Add/Edit Follow-up in mobile app.
     * Accessible via GET api/v1/followups/form-data
     */
    public function getFormData(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'followups.view')
            && !$this->hasPermission($currentUser, 'followups.create')
            && !$this->hasPermission($currentUser, 'followups.edit')
        ) {
            return $this->permissionDeniedResponse('Follow-up module');
        }

        // Accessible leads for the user
        $leadsQuery = Lead::query();
        if ($currentUser) {
            $leadsQuery->forUser($currentUser);
        }
        $leads = $leadsQuery->with('customer:customer_id,name,mobile')
            ->orderBy('lead_id', 'desc')
            ->get(['lead_id', 'lead_title', 'customer_id'])
            ->map(function ($lead) {
                $customerName = $lead->customer->name ?? 'N/A';
                $customerMobile = !empty($lead->customer->mobile) ? " ({$lead->customer->mobile})" : "";
                return [
                    'value' => $lead->lead_id,
                    'label' => "{$lead->lead_title} ({$customerName}{$customerMobile})",
                    'lead_title' => $lead->lead_title,
                    'customer_id' => $lead->customer_id,
                    'customer_name' => $customerName,
                ];
            });

        // Accessible customers for the user
        $customersQuery = Customer::query();
        if ($currentUser) {
            $customersQuery->forUser($currentUser);
        }
        $customers = $customersQuery->orderBy('customer_id', 'desc')
            ->get(['customer_id', 'name', 'mobile'])
            ->map(function ($c) {
                $customerMobile = !empty($c->mobile) ? " ({$c->mobile})" : "";
                return [
                    'value' => $c->customer_id,
                    'label' => "{$c->name}{$customerMobile}",
                    'name'  => $c->name,
                    'mobile'=> $c->mobile,
                ];
            });

        $staffOptions = $this->getStaffDropdownOptions();
        $customFields = $this->getFormattedCustomFields();

        return response()->json([
            'status' => true,
            'message' => 'Follow-up form data retrieved successfully.',
            'data' => [
                'leads' => $leads,
                'customers' => $customers,
                'followup_types' => [
                    ['value' => 'Call', 'label' => 'Call'],
                    ['value' => 'Meeting', 'label' => 'Meeting'],
                    ['value' => 'Email', 'label' => 'Email'],
                    ['value' => 'WhatsApp', 'label' => 'WhatsApp'],
                    ['value' => 'Other', 'label' => 'Other'],
                ],
                'durations' => [
                    ['value' => '5 minutes', 'label' => '5 minutes'],
                    ['value' => '10 minutes', 'label' => '10 minutes'],
                    ['value' => '15 minutes', 'label' => '15 minutes'],
                    ['value' => '30 minutes', 'label' => '30 minutes'],
                    ['value' => '45 minutes', 'label' => '45 minutes'],
                    ['value' => '1 hour', 'label' => '1 hour'],
                    ['value' => '1.5 hours', 'label' => '1.5 hours'],
                    ['value' => '2 hours', 'label' => '2 hours'],
                ],
                'statuses' => [
                    ['value' => 'Pending', 'label' => 'Pending'],
                    ['value' => 'Completed', 'label' => 'Completed'],
                    ['value' => 'Cancelled', 'label' => 'Cancelled'],
                ],
                'forward_to_staff' => $staffOptions,
                'custom_fields' => $customFields,
                'static_fields' => \App\Models\LeadSetting::getModuleFieldConfig('followup'),
                'defaults' => [
                    'lead_id' => null,
                    'customer_id' => null,
                    'followup_type' => 'Call',
                    'duration' => '5 minutes',
                    'followup_status' => 'Pending',
                    'forward_to' => null,
                    'created_by' => $currentUser ? $currentUser->id : null,
                    'created_by_name' => $currentUser ? $currentUser->name : null,
                ],
            ],
        ]);
    }

    /**
     * List follow-ups with filters, search, and pagination.
     * Accessible via GET api/v1/followups
     */
    public function index(Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'followups.view')) {
            return $this->permissionDeniedResponse('Follow-up module');
        }

        $today = Carbon::today()->toDateString();

        $query = Followup::with([
            'customer' => function ($customerQuery) use ($user) {
                $customerQuery->forUser($user)->select('customer_id', 'name', 'mobile', 'email', 'customer_type', 'lead_requirement_id', 'lead_stage_id');
            },
            'customer.leadRequirement:lead_requirements_id,name',
            'customer.leadStage:lead_stage_id,name',
            'lead' => function ($leadQuery) use ($user) {
                $leadQuery->forUser($user)->select('lead_id', 'lead_title', 'customer_id', 'lead_source_id', 'lead_stage_id', 'lead_requirement_id', 'lost_reason_id');
            },
            'lead.customer' => function ($customerQuery) use ($user) {
                $customerQuery->forUser($user)->select('customer_id', 'name', 'mobile', 'email');
            },
            'lead.leadSource:lead_sources_id,name',
            'lead.leadStage:lead_stage_id,name',
            'lead.leadRequirement:lead_requirements_id,name',
            'lead.lostReason:lost_reason_id,reason',
            'forwardToUser:id,name,email,is_on_leave',
            'creator:id,name,email',
        ])->orderBy('next_followup_date', 'asc');

        if ($user) {
            $query->forUser($user);
        }

        // Search in lead title, customer name/mobile, and remarks
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('remarks', 'like', "%{$search}%")
                    ->orWhere('followup_type', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    })
                    ->orWhereHas('lead', function ($lq) use ($search) {
                        $lq->where('lead_title', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($cq) use ($search) {
                                $cq->where('name', 'like', "%{$search}%")
                                    ->orWhere('mobile', 'like', "%{$search}%");
                            });
                    });
            });
        }

        // Filter by specific Lead
        if ($request->filled('lead_id')) {
            $query->where('lead_id', $request->input('lead_id'));
        }

        // Filter by Customer
        if ($request->filled('customer_id')) {
            $custId = $request->input('customer_id');
            $query->where(function ($q) use ($custId) {
                $q->where('customer_id', $custId)
                  ->orWhereHas('lead', function ($lq) use ($custId) {
                      $lq->where('customer_id', $custId);
                  });
            });
        }

        // Filter by Lead Source
        if ($request->filled('lead_source_id')) {
            $query->whereHas('lead', function ($lq) use ($request) {
                $lq->where('lead_source_id', $request->input('lead_source_id'));
            });
        }

        // Filter by Follow-up Type (supports 'follow_type', 'followup_type', or 'type', case-insensitive, single or array/comma-separated)
        $rawType = $request->input('follow_type', $request->input('followup_type', $request->input('type')));
        $cleanTypes = [];
        if ($rawType !== null && $rawType !== '') {
            $typeList = is_array($rawType) ? $rawType : explode(',', (string) $rawType);
            $validTypeMap = [
                'call'     => 'Call',
                'meeting'  => 'Meeting',
                'email'    => 'Email',
                'whatsapp' => 'WhatsApp',
                'other'    => 'Other',
            ];
            foreach ($typeList as $t) {
                $val = trim((string) $t);
                $lowerVal = strtolower($val);
                if ($val !== '' && $lowerVal !== 'all') {
                    if (isset($validTypeMap[$lowerVal])) {
                        $cleanTypes[] = $validTypeMap[$lowerVal];
                    } else {
                        $cleanTypes[] = $val;
                    }
                }
            }
            if (!empty($cleanTypes)) {
                $query->whereIn('followup_type', $cleanTypes);
            }
        }


        // Filter by Status (handles 'status' or 'followup_status', case-insensitive)
        $statusInput = $request->input('status', $request->input('followup_status'));
        if (!empty($statusInput)) {
            $normalizedStatus = $this->normalizeStatusValue($statusInput);
            if ($normalizedStatus !== null) {
                $query->where('followup_status', $normalizedStatus);
            }
        }

        // Filter by Staff (forward_to or created_by)
        $staffId = $request->input('staff_id', $request->input('forward_to', $request->input('created_by')));
        if (!empty($staffId)) {
            $query->where(function ($q) use ($staffId) {
                $q->where('forward_to', $staffId)
                  ->orWhere('created_by', $staffId)
                  ->orWhereHas('lead', function ($lq) use ($staffId) {
                      $lq->where('assigned_to', $staffId)
                        ->orWhere('created_by', $staffId);
                  })
                  ->orWhereHas('customer', function ($cq) use ($staffId) {
                      $cq->where('owner_by', $staffId)
                        ->orWhere('assign_by', $staffId)
                        ->orWhere('created_by', $staffId);
                  });
            });
        }

        // Date period filtering (supports from_date, to_date, start_date, end_date, etc.)
        $filterType = $request->input('filter_type', 'all');
        $customDate = $request->input('date');
        $month      = $request->input('month');
        $fromDate   = $request->input('from_date', $request->input('start_date', $request->input('from')));
        $toDate     = $request->input('to_date', $request->input('end_date', $request->input('to')));

        // Date column to filter: defaults to 'next_followup_date', or 'created_at' if specified
        $dateColumn = ($request->input('date_field') === 'created_at' || $request->input('date_column') === 'created_at')
            ? 'created_at'
            : 'next_followup_date';

        if (!empty($fromDate) || !empty($toDate)) {
            if (!empty($fromDate)) {
                $query->whereDate($dateColumn, '>=', $fromDate);
            }
            if (!empty($toDate)) {
                $query->whereDate($dateColumn, '<=', $toDate);
            }
        } elseif ($filterType === 'today') {
            $query->whereDate('next_followup_date', '=', $today);
            if (!$request->filled('status') && !$request->filled('followup_status')) {
                $query->where('followup_status', 'Pending');
            }
        } elseif ($filterType === 'tomorrow' || $filterType === 'upcoming') {
            $query->whereDate('next_followup_date', '>', $today);
            if (!$request->filled('status') && !$request->filled('followup_status')) {
                $query->where('followup_status', 'Pending');
            }
        } elseif ($filterType === 'overdue') {
            $query->whereDate('next_followup_date', '<', $today)
                  ->where('followup_status', 'Pending');
        } elseif ($filterType === 'daily' && !empty($customDate)) {
            $query->whereDate('next_followup_date', '=', $customDate);
        } elseif ($filterType === 'weekly') {
            $refDate = !empty($fromDate) ? Carbon::parse($fromDate) : Carbon::today();
            $query->whereBetween('next_followup_date', [
                $refDate->copy()->startOfWeek(),
                $refDate->copy()->endOfWeek(),
            ]);
        } elseif ($filterType === 'monthly' && !empty($month)) {
            [$year, $selectedMonth] = array_pad(explode('-', $month), 2, null);
            $query->whereYear('next_followup_date', $year ?: date('Y'))
                ->whereMonth('next_followup_date', $selectedMonth ?: date('m'));
        }

        // Additional optional created_at range filter
        if ($request->filled('created_from_date')) {
            $query->whereDate('created_at', '>=', $request->input('created_from_date'));
        }
        if ($request->filled('created_to_date')) {
            $query->whereDate('created_at', '<=', $request->input('created_to_date'));
        }

        // Calculate counts for badges/KPIs
        $baseCountQuery = Followup::query();
        if ($user) {
            $baseCountQuery->forUser($user);
        }

        $counts = [
            'all'      => (clone $baseCountQuery)->count(),
            'today'    => (clone $baseCountQuery)->whereDate('next_followup_date', '=', $today)->where('followup_status', 'Pending')->count(),
            'upcoming' => (clone $baseCountQuery)->whereDate('next_followup_date', '>', $today)->where('followup_status', 'Pending')->count(),
            'overdue'  => (clone $baseCountQuery)->whereDate('next_followup_date', '<', $today)->where('followup_status', 'Pending')->count(),
        ];

        $perPage = (int) $request->input('per_page', 20);
        $followups = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'message' => 'Follow-ups retrieved successfully.',
            'counts' => $counts,
            'data' => $followups->items(),
            'pagination' => [
                'total' => $followups->total(),
                'per_page' => $followups->perPage(),
                'current_page' => $followups->currentPage(),
                'last_page' => $followups->lastPage(),
            ],
        ]);
    }

    /**
     * Store a new follow-up supporting all modal fields and dynamic additional fields.
     * Accessible via POST api/v1/followups
     */
    public function store(Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'followups.create')) {
            return $this->permissionDeniedResponse('create Follow-up');
        }

        // 1. Extract dynamic custom fields & normalize mobile payload before validation
        $customFieldsInput = $this->extractCustomFieldsPayload($request);
        [$customRules, $customAttributes] = $this->getCustomFieldsRules(false);
        $payload = $this->normalizeFollowupPayload($request, $customFieldsInput, 'Call', 'Pending');
        $followupType = $payload['followup_type'];
        $followupStatus = $payload['followup_status'];

        // 2. Build validation rules
        $baseRules = [
            'lead_id'            => ['nullable', 'exists:leads,lead_id'],
            'customer_id'        => ['nullable', 'exists:customers,customer_id'],
            'followup_type'      => ['required', 'string', 'in:Call,Meeting,Email,WhatsApp,Other'],
            'duration'           => ['nullable', 'string', 'max:100'],
            'remarks'            => ['nullable', 'string'],
            'next_followup_date' => ['nullable', 'date'],
            'followup_status'    => ['required', 'in:Pending,Completed,Cancelled'],
            'forward_to'         => ['nullable', 'exists:users,id'],
        ];

        if ($followupType === 'Call') {
            $baseRules['duration'] = ['required', 'string', 'max:100'];
        }

        $baseAttributes = [
            'lead_id'            => 'Lead',
            'customer_id'        => 'Customer',
            'followup_type'      => 'Follow-up Type',
            'duration'           => 'Duration',
            'remarks'            => 'Remarks / Discussion Details',
            'next_followup_date' => 'Next Follow-up Date',
            'followup_status'    => 'Status',
            'forward_to'         => 'Forward To (Staff)',
        ];

        $rules = array_merge($baseRules, $customRules);
        $attributes = array_merge($baseAttributes, $customAttributes);

        $messages = [
            'duration.required' => 'Duration is required when Follow-up Type is Call.',
        ];

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('followup', $rules);
        $validator = Validator::make($payload, $rules, $messages, $attributes);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $leadId = !empty($validated['lead_id']) ? (int) $validated['lead_id'] : null;
        $customerId = !empty($validated['customer_id']) ? (int) $validated['customer_id'] : null;
        $lead = $leadId ? Lead::forUser($user)->find($leadId) : null;
        if ($leadId && !$lead) {
            return response()->json(['status' => false, 'message' => 'Lead not found.'], 404);
        }
        if ($customerId && !Customer::forUser($user)->where('customer_id', $customerId)->exists()) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        if (!$customerId && $leadId) {
            $customerId = $lead?->customer_id;
        }

        if (empty($leadId) && empty($customerId)) {
            return response()->json([
                'status'  => false,
                'message' => 'Either lead_id or customer_id must be provided.',
                'errors'  => [
                    'lead_id' => ['Either lead_id or customer_id is required.']
                ],
            ], 422);
        }

        // 3. Validate forward_to staff is not on leave
        if (!empty($validated['forward_to'])) {
            $forwardUser = User::find($validated['forward_to']);
            if ($forwardUser && $forwardUser->is_on_leave) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Selected staff member is currently on leave.',
                    'errors'  => [
                        'forward_to' => ['Selected staff member is currently on leave.']
                    ],
                ], 422);
            }
        }

        // Duration is only preserved for Call type
        if ($validated['followup_type'] !== 'Call') {
            $validated['duration'] = null;
        }

        $processedCustomFields = $this->processCustomFieldsPayload($payload['custom_fields']);
        $nextFollowupDateTime = !empty($validated['next_followup_date'])
            ? $this->parseDateTimeYmdHis($validated['next_followup_date'])
            : null;
        $nextFollowupYmd = !empty($validated['next_followup_date'])
            ? $this->parseDateYmd($validated['next_followup_date'])
            : null;

        try {
            $followup = DB::transaction(function () use ($customerId, $leadId, $validated, $followupStatus, $nextFollowupDateTime, $nextFollowupYmd, $user, $processedCustomFields) {
                $followup = Followup::create([
                    'customer_id'        => $customerId,
                    'lead_id'            => $leadId,
                    'followup_type'      => $validated['followup_type'],
                    'duration'           => $validated['duration'] ?? null,
                    'remarks'            => !empty($validated['remarks']) ? $validated['remarks'] : null,
                    'next_followup_date' => $nextFollowupDateTime,
                    'followup_status'    => $followupStatus,
                    'forward_to'         => !empty($validated['forward_to']) ? (int) $validated['forward_to'] : null,
                    'created_by'         => $user ? $user->id : null,
                    'custom_fields'      => !empty($processedCustomFields) ? $processedCustomFields : null,
                ]);

                if ($nextFollowupYmd) {
                    if ($leadId) {
                        Lead::forUser($user)->where('lead_id', $leadId)->update([
                            'next_followup_date' => $nextFollowupYmd,
                        ]);
                    }
                    if ($customerId) {
                        $targetCustomer = Customer::forUser($user)->find($customerId);
                        if ($targetCustomer) {
                            $cFields = is_array($targetCustomer->custom_fields) ? $targetCustomer->custom_fields : [];
                            $cFields['followup_date'] = $nextFollowupYmd;
                            $targetCustomer->update(['custom_fields' => $cFields]);
                        }
                    }
                }

                return $followup;
            });
        } catch (\Throwable $e) {
            Log::error('Followup API store error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to create follow-up: ' . $e->getMessage(),
            ], 500);
        }

        $followup->loadMissing([
            'customer:customer_id,name,mobile,email,customer_type,lead_requirement_id,lead_stage_id',
            'customer.leadRequirement:lead_requirements_id,name',
            'customer.leadStage:lead_stage_id,name',
            'lead:lead_id,lead_title,customer_id,lead_source_id,lead_stage_id',
            'lead.customer:customer_id,name,mobile,email',
            'forwardToUser:id,name,email,is_on_leave',
            'creator:id,name,email',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Follow-up created successfully.',
            'data'    => $followup,
        ], 201);
    }

    /**
     * Show single follow-up details by ID.
     * Accessible via GET api/v1/followups/{id}
     */
    public function show($id, Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'followups.view')) {
            return $this->permissionDeniedResponse('view Follow-up');
        }

        $followup = $this->findFollowupForUser($id, $user);

        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.',
            ], 404);
        }

        $followup->loadMissing([
            'customer:customer_id,name,mobile,email,customer_type,lead_requirement_id,lead_stage_id',
            'customer.leadRequirement:lead_requirements_id,name',
            'customer.leadStage:lead_stage_id,name',
            'lead:lead_id,lead_title,customer_id,lead_source_id,lead_stage_id,lead_requirement_id,lost_reason_id',
            'lead.customer:customer_id,name,mobile,email',
            'lead.leadSource:lead_sources_id,name',
            'lead.leadStage:lead_stage_id,name',
            'lead.leadRequirement:lead_requirements_id,name',
            'lead.lostReason:lost_reason_id,reason',
            'forwardToUser:id,name,email,is_on_leave',
            'creator:id,name,email',
            'reassignments',
        ]);

        return response()->json([
            'status' => true,
            'data'   => $followup,
        ]);
    }

    /**
     * Fetch follow-up data along with active custom fields and options for editing.
     * Accessible via GET api/v1/followups/edit/{id}
     */
    public function edit($id, Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'followups.view')) {
            return $this->permissionDeniedResponse('view Follow-up');
        }

        $followup = $this->findFollowupForUser($id, $user);

        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.',
            ], 404);
        }

        $followup->loadMissing([
            'customer:customer_id,name,mobile,email',
            'lead:lead_id,lead_title,customer_id',
            'lead.customer:customer_id,name,mobile,email',
            'forwardToUser:id,name,email,is_on_leave',
            'creator:id,name,email',
        ]);

        $customFields = FollowupCustomField::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $followupCustomValues = is_array($followup->custom_fields) ? $followup->custom_fields : [];

        $formattedFields = $customFields->map(function ($cf) use ($followupCustomValues) {
            $options = [];
            if (!empty($cf->field_options)) {
                $options = array_values(array_filter(array_map('trim', explode(',', $cf->field_options))));
            }

            $isRequired = in_array(strtolower((string) $cf->is_required), ['yes', '1', 'true'], true);
            $currentValue = $followupCustomValues[$cf->field_name] ?? null;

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

        // Leads options
        $leadsQuery = Lead::query();
        if ($user) {
            $leadsQuery->forUser($user);
        }
        $leads = $leadsQuery->with('customer:customer_id,name,mobile')
            ->orderBy('lead_id', 'desc')
            ->get(['lead_id', 'lead_title', 'customer_id'])
            ->map(function ($lead) {
                $customerName = $lead->customer->name ?? 'N/A';
                return [
                    'value' => $lead->lead_id,
                    'label' => "{$lead->lead_title} ({$customerName})",
                ];
            });

        // Customer options
        $customersQuery = Customer::query();
        if ($user) {
            $customersQuery->forUser($user);
        }
        $customerOptions = $customersQuery->orderBy('customer_id', 'desc')
            ->get(['customer_id', 'name', 'mobile'])
            ->map(function ($c) {
                $customerMobile = !empty($c->mobile) ? " ({$c->mobile})" : "";
                return [
                    'value' => $c->customer_id,
                    'label' => "{$c->name}{$customerMobile}",
                ];
            });

        $staffOptions = $this->getStaffDropdownOptions();

        return response()->json([
            'status'                   => true,
            'message'                  => 'Follow-up details for edit retrieved successfully.',
            'data'                     => $followup,
            'custom_fields_definition' => $formattedFields,
            'lead_options'             => $leads,
            'customer_options'         => $customerOptions,
            'followup_type_options'    => [
                ['value' => 'Call', 'label' => 'Call'],
                ['value' => 'Meeting', 'label' => 'Meeting'],
                ['value' => 'Email', 'label' => 'Email'],
                ['value' => 'WhatsApp', 'label' => 'WhatsApp'],
                ['value' => 'Other', 'label' => 'Other'],
            ],
            'duration_options'         => [
                ['value' => '5 minutes', 'label' => '5 minutes'],
                ['value' => '10 minutes', 'label' => '10 minutes'],
                ['value' => '15 minutes', 'label' => '15 minutes'],
                ['value' => '30 minutes', 'label' => '30 minutes'],
                ['value' => '45 minutes', 'label' => '45 minutes'],
                ['value' => '1 hour', 'label' => '1 hour'],
                ['value' => '1.5 hours', 'label' => '1.5 hours'],
                ['value' => '2 hours', 'label' => '2 hours'],
            ],
            'status_options'           => [
                ['value' => 'Pending', 'label' => 'Pending'],
                ['value' => 'Completed', 'label' => 'Completed'],
                ['value' => 'Cancelled', 'label' => 'Cancelled'],
            ],
            'forward_to_options'       => $staffOptions,
        ]);
    }

    /**
     * Update an existing follow-up.
     * Accessible via POST api/v1/followups/update/{id} or PUT api/v1/followups/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'followups.edit')) {
            return $this->permissionDeniedResponse('edit Follow-up');
        }

        $followup = $this->findFollowupForUser($id, $user);

        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.',
            ], 404);
        }

        // 1. Extract and merge custom fields, then normalize payload before validation
        $existingCustomFields = is_array($followup->custom_fields) ? $followup->custom_fields : [];
        $customFieldsInput = $this->extractCustomFieldsPayload($request);
        $mergedCustomFields = array_merge($existingCustomFields, $customFieldsInput);
        $payload = $this->normalizeFollowupPayload($request, $mergedCustomFields, $followup->followup_type, $followup->followup_status, false);
        $followupType = $payload['followup_type'] ?? $followup->followup_type;
        $followupStatus = $payload['followup_status'] ?? $followup->followup_status;

        // 2. Build validation rules (using 'sometimes' so partial updates work safely)
        [$customRules, $customAttributes] = $this->getCustomFieldsRules(true);

        $baseRules = [
            'lead_id'            => ['sometimes', 'nullable', 'exists:leads,lead_id'],
            'customer_id'        => ['sometimes', 'nullable', 'exists:customers,customer_id'],
            'followup_type'      => ['sometimes', 'required', 'string', 'in:Call,Meeting,Email,WhatsApp,Other'],
            'duration'           => ['nullable', 'string', 'max:100'],
            'remarks'            => ['nullable', 'string'],
            'next_followup_date' => ['nullable', 'date'],
            'followup_status'    => ['sometimes', 'required', 'in:Pending,Completed,Cancelled'],
            'forward_to'         => ['nullable', 'exists:users,id'],
        ];

        if ($followupType === 'Call') {
            $baseRules['duration'] = ['sometimes', 'required', 'string', 'max:100'];
        }

        $baseAttributes = [
            'lead_id'            => 'Lead',
            'customer_id'        => 'Customer',
            'followup_type'      => 'Follow-up Type',
            'duration'           => 'Duration',
            'remarks'            => 'Remarks / Discussion Details',
            'next_followup_date' => 'Next Follow-up Date',
            'followup_status'    => 'Status',
            'forward_to'         => 'Forward To (Staff)',
        ];

        $rules = array_merge($baseRules, $customRules);
        $attributes = array_merge($baseAttributes, $customAttributes);

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('followup', $rules);
        $validator = Validator::make($payload, $rules, [], $attributes);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        if ($request->has('lead_id') && !empty($payload['lead_id'])
            && !Lead::forUser($user)->where('lead_id', $payload['lead_id'])->exists()
        ) {
            return response()->json(['status' => false, 'message' => 'Lead not found.'], 404);
        }
        if ($request->has('customer_id') && !empty($payload['customer_id'])
            && !Customer::forUser($user)->where('customer_id', $payload['customer_id'])->exists()
        ) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        // Validate forward_to staff is not on leave if changed
        if (!empty($payload['forward_to'])) {
            $forwardUser = User::find($payload['forward_to']);
            if ($forwardUser && $forwardUser->is_on_leave) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Selected staff member is currently on leave.',
                    'errors'  => [
                        'forward_to' => ['Selected staff member is currently on leave.']
                    ],
                ], 422);
            }
        }

        $processedCustomFields = $this->processCustomFieldsPayload($payload['custom_fields']);

        $updateData = [
            'custom_fields' => !empty($processedCustomFields) ? $processedCustomFields : null,
        ];

        if ($request->has('lead_id')) {
            $updateData['lead_id'] = !empty($payload['lead_id']) ? (int) $payload['lead_id'] : null;
        }
        if ($request->has('customer_id')) {
            $updateData['customer_id'] = !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null;
        }
        if (empty($updateData['customer_id']) && !empty($updateData['lead_id'])) {
            $lead = Lead::forUser($user)->find($updateData['lead_id']);
            if ($lead && $lead->customer_id) {
                $updateData['customer_id'] = $lead->customer_id;
            }
        }
        if ($request->has('followup_type')) {
            $updateData['followup_type'] = $followupType;
            if ($followupType !== 'Call') {
                $updateData['duration'] = null;
            }
        }
        if ($request->has('duration') && $followupType === 'Call') {
            $updateData['duration'] = $payload['duration'] ?? null;
        }
        if ($request->has('remarks')) {
            $updateData['remarks'] = $payload['remarks'] ?? null;
        }
        $nextFollowupYmd = null;
        if ($request->has('next_followup_date')) {
            $updateData['next_followup_date'] = !empty($payload['next_followup_date'])
                ? $this->parseDateTimeYmdHis($payload['next_followup_date'])
                : null;
            $nextFollowupYmd = !empty($payload['next_followup_date'])
                ? $this->parseDateYmd($payload['next_followup_date'])
                : null;
        }
        if ($request->has('followup_status') || $request->has('status')) {
            $updateData['followup_status'] = $followupStatus;
        }
        if ($request->has('forward_to')) {
            $updateData['forward_to'] = !empty($payload['forward_to']) ? (int) $payload['forward_to'] : null;
        }

        try {
            DB::transaction(function () use ($followup, $updateData, $nextFollowupYmd, $user) {
                $followup->update($updateData);

                $targetLeadId = array_key_exists('lead_id', $updateData) ? $updateData['lead_id'] : $followup->lead_id;
                if ($nextFollowupYmd && $targetLeadId) {
                    Lead::forUser($user)->where('lead_id', $targetLeadId)->update([
                        'next_followup_date' => $nextFollowupYmd,
                    ]);
                }

                $targetCustomerId = array_key_exists('customer_id', $updateData) ? $updateData['customer_id'] : $followup->customer_id;
                if ($nextFollowupYmd && $targetCustomerId) {
                    $targetCustomer = Customer::forUser($user)->find($targetCustomerId);
                    if ($targetCustomer) {
                        $cFields = is_array($targetCustomer->custom_fields) ? $targetCustomer->custom_fields : [];
                        $cFields['followup_date'] = $nextFollowupYmd;
                        $targetCustomer->update(['custom_fields' => $cFields]);
                    }
                }
            });
        } catch (\Throwable $e) {
            Log::error('Followup API update error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update follow-up: ' . $e->getMessage(),
            ], 500);
        }

        $followup->loadMissing([
            'customer:customer_id,name,mobile,email,customer_type,lead_requirement_id,lead_stage_id',
            'customer.leadRequirement:lead_requirements_id,name',
            'customer.leadStage:lead_stage_id,name',
            'lead:lead_id,lead_title,customer_id,lead_source_id,lead_stage_id',
            'lead.customer:customer_id,name,mobile,email',
            'forwardToUser:id,name,email,is_on_leave',
            'creator:id,name,email',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Follow-up updated successfully.',
            'data'    => $followup,
        ]);
    }

    /**
     * Delete an existing follow-up.
     * Accessible via DELETE api/v1/followups/delete/{id} or DELETE api/v1/followups/{id}
     */
    public function destroy($id, Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'followups.delete')) {
            return $this->permissionDeniedResponse('delete Follow-up');
        }

        $followup = $this->findFollowupForUser($id, $user);

        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.',
            ], 404);
        }

        $followup->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Follow-up deleted successfully.',
        ]);
    }

    /**
     * Update follow-up status (Pending, Completed, Cancelled).
     * Accessible via POST api/v1/followups/change-status/{id}
     */
    public function changeStatus(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'followups.edit')) {
            return $this->permissionDeniedResponse('edit Follow-up');
        }

        $followup = $this->findFollowupForUser($id, $user);

        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.',
            ], 404);
        }

        $nextFollowup = null;

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $followup, $user, &$nextFollowup) {
            $statusInput = $request->input('followup_status', $request->input('status'));
            if (!empty($statusInput)) {
                $norm = $this->normalizeStatusValue($statusInput);
                if ($norm) {
                    $followup->followup_status = $norm;
                }
            } else {
                // Toggle between Completed and Pending if not specified
                $followup->followup_status = $followup->followup_status === 'Completed' ? 'Pending' : 'Completed';
            }

            $followup->save();

            $nextDateRaw = $request->input('next_followup_date');
            if ($followup->followup_status === 'Completed' && !empty($nextDateRaw)) {
                $nextDt = Carbon::parse($nextDateRaw)->format('Y-m-d H:i:s');
                $nextRemarks = trim((string) $request->input('next_remarks', ''));

                $existingNext = Followup::where('lead_id', $followup->lead_id)
                    ->where('customer_id', $followup->customer_id)
                    ->where('followup_status', 'Pending')
                    ->where('next_followup_date', $nextDt)
                    ->first();

                if ($existingNext) {
                    $nextFollowup = $existingNext;
                } else {
                    $nextFollowup = Followup::create([
                        'customer_id'        => $followup->customer_id,
                        'lead_id'            => $followup->lead_id,
                        'followup_type'      => $followup->followup_type ?: 'Call',
                        'duration'           => $followup->duration,
                        'remarks'            => $nextRemarks !== '' ? $nextRemarks : ($followup->remarks ?: 'Scheduled next follow-up'),
                        'next_followup_date' => $nextDt,
                        'followup_status'    => 'Pending',
                        'forward_to'         => $followup->forward_to ?: $user->id,
                        'created_by'         => $user->id,
                    ]);

                    if (!empty($followup->lead_id)) {
                        Lead::forUser($user)->where('lead_id', $followup->lead_id)->update([
                            'next_followup_date' => Carbon::parse($nextDt)->format('Y-m-d'),
                        ]);
                    }
                }
            }
        });

        $response = [
            'status'     => true,
            'message'    => 'Follow-up status updated successfully.',
            'new_status' => $followup->followup_status,
        ];

        if ($nextFollowup) {
            $response['next_followup'] = $nextFollowup;
        }

        return response()->json($response);
    }

    /**
     * Chronological follow-up history for a customer or lead.
     * Accessible via GET api/v1/followups/history
     */
    public function history(Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'followups.view')) {
            return $this->permissionDeniedResponse('Follow-up module');
        }

        $query = Followup::forUser($user)->with([
            'creator:id,name,email',
            'forwardToUser:id,name,email',
            'reassignments.previousStaff:id,name',
            'reassignments.newStaff:id,name',
            'reassignments.reassignedBy:id,name',
        ]);

        if ($request->filled('lead_id')) {
            $query->where('lead_id', (int) $request->input('lead_id'));
        }
        if ($request->filled('customer_id')) {
            $custId = (int) $request->input('customer_id');
            $query->where(function ($q) use ($custId) {
                $q->where('customer_id', $custId)
                  ->orWhereHas('lead', fn ($lq) => $lq->where('customer_id', $custId));
            });
        }

        $history = $query->orderByDesc('created_at')->orderByDesc('followups_id')->get();

        return response()->json([
            'status'  => true,
            'message' => 'Follow-up history retrieved successfully.',
            'data'    => $history,
        ]);
    }

    /**
     * Dedicated endpoint: Get today's and overdue pending follow-ups for logged-in staff member.
     * Accessible via GET api/v1/followups/today-reminders
     */
    public function getTodayReminders(Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'count' => 0, 'data' => [], 'overdue_count' => 0, 'overdue_data' => []], 401);
        }
        if (!$this->hasPermission($user, 'followups.view')) {
            return $this->permissionDeniedResponse('Follow-up module');
        }

        $today  = Carbon::today()->toDateString();
        $relations = [
            'customer' => function ($customerQuery) use ($user) {
                $customerQuery->forUser($user)->select('customer_id', 'name', 'mobile', 'email');
            },
            'lead' => function ($leadQuery) use ($user) {
                $leadQuery->forUser($user)->select('lead_id', 'lead_title', 'customer_id', 'assigned_to');
            },
            'lead.customer' => function ($customerQuery) use ($user) {
                $customerQuery->forUser($user)->select('customer_id', 'name', 'mobile', 'email');
            },
            'forwardToUser:id,name,email',
            'creator:id,name,email',
        ];

        $followups = Followup::forUser($user)->with($relations)
            ->where('followup_status', 'Pending')
            ->whereDate('next_followup_date', '=', $today)
            ->orderBy('next_followup_date', 'asc')
            ->get();

        $overdueFollowups = Followup::forUser($user)->with($relations)
            ->where('followup_status', 'Pending')
            ->whereDate('next_followup_date', '<', $today)
            ->orderBy('next_followup_date', 'asc')
            ->get();

        return response()->json([
            'status'        => true,
            'message'       => "Today's pending follow-ups retrieved successfully.",
            'count'         => $followups->count(),
            'data'          => $followups,
            'overdue_count' => $overdueFollowups->count(),
            'overdue_data'  => $overdueFollowups,
        ]);
    }

    /**
     * Find follow-up accessible by user (respects staff data scopes).
     */
    private function findFollowupForUser($id, $user)
    {
        $query = Followup::query();
        if ($user) {
            $query->forUser($user);
        }
        return $query->find($id);
    }

    /**
     * Normalize status string into 'Pending', 'Completed', or 'Cancelled'.
     */
    private function normalizeStatusValue($status)
    {
        if ($status === null || $status === '') {
            return null;
        }

        $lower = strtolower(trim((string) $status));
        if ($lower === 'pending') {
            return 'Pending';
        }
        if ($lower === 'completed' || $lower === 'complete') {
            return 'Completed';
        }
        if ($lower === 'cancelled' || $lower === 'cancel') {
            return 'Cancelled';
        }

        return null;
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

        $allConfiguredFields = FollowupCustomField::where('status', 1)->get();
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
        $customFields = FollowupCustomField::where('status', 1)->get();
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
        $allFields = FollowupCustomField::where('status', 1)->get();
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
     * Get staff users dropdown options.
     */
    private function getStaffDropdownOptions()
    {
        return User::staffOnly()
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'is_on_leave'])
            ->map(function ($user) {
                $onLeaveTag = $user->is_on_leave ? ' (On Leave)' : '';
                return [
                    'value'       => $user->id,
                    'label'       => $user->name . $onLeaveTag,
                    'name'        => $user->name,
                    'email'       => $user->email,
                    'is_on_leave' => (bool) $user->is_on_leave,
                ];
            });
    }

    /**
     * Get formatted custom fields definition for mobile app / API consumers.
     */
    private function getFormattedCustomFields()
    {
        $customFields = FollowupCustomField::where('status', 1)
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
     * Normalize mobile app follow-up payloads for store and update.
     */
    private function normalizeFollowupPayload(
        Request $request,
        array $customFields,
        string $defaultType = 'Call',
        string $defaultStatus = 'Pending',
        bool $applyDefaults = true
    ): array {
        $payload = $request->all();

        $this->normalizeNullableFkIds($payload, ['lead_id', 'customer_id', 'forward_to']);
        $this->normalizeNullableScalars($payload, ['duration', 'remarks']);
        $this->normalizeDateFields($payload, ['next_followup_date'], true);

        if ($applyDefaults && (!array_key_exists('followup_type', $payload) || $payload['followup_type'] === null || $payload['followup_type'] === '')) {
            $payload['followup_type'] = $defaultType;
        }
        $this->normalizeCaseInsensitiveEnum($payload, 'followup_type', [
            'call'     => 'Call',
            'meeting'  => 'Meeting',
            'email'    => 'Email',
            'whatsapp' => 'WhatsApp',
            'other'    => 'Other',
        ]);

        if (!array_key_exists('followup_status', $payload) && array_key_exists('status', $payload)) {
            $payload['followup_status'] = $payload['status'];
        }
        if ($applyDefaults && (!array_key_exists('followup_status', $payload) || $payload['followup_status'] === null || $payload['followup_status'] === '')) {
            $payload['followup_status'] = $defaultStatus;
        }
        $this->normalizeCaseInsensitiveEnum($payload, 'followup_status', [
            'pending'   => 'Pending',
            'open'      => 'Pending',
            'completed' => 'Completed',
            'done'      => 'Completed',
            'closed'    => 'Completed',
            'cancelled' => 'Cancelled',
            'canceled'  => 'Cancelled',
        ]);

        $dateFields = FollowupCustomField::where('status', 1)
            ->where('field_type', 'Date')
            ->pluck('field_name')
            ->all();
        $payload['custom_fields'] = $customFields;
        $this->normalizeCustomFieldDateValues($payload, $dateFields);

        return $payload;
    }
}
