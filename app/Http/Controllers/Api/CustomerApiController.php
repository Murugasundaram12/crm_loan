<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerCustomField;
use App\Models\User;
use App\Models\LeadRequirement;
use App\Models\LeadStage;
use App\Models\Followup;
use Carbon\Carbon;
use App\Traits\HasApiPermissionCheck;
use App\Traits\NormalizesApiPayload;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CustomerApiController extends Controller
{
    use HasApiPermissionCheck, NormalizesApiPayload;
    /**
     * Get user options formatted for dropdowns in mobile app (Owner By, Created By, Assign By).
     */
    private function getUserDropdownOptions()
    {
        return User::orderBy('name', 'asc')->get(['id', 'name', 'email'])->map(function ($u) {
            $emailSuffix = !empty($u->email) ? " ({$u->email})" : "";
            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'label' => $u->name . $emailSuffix,
            ];
        })->values();
    }

    public function search(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'customers.view')
            && !$this->hasPermission($currentUser, 'customers.create')
            && !$this->hasPermission($currentUser, 'customers.edit')
        ) {
            return $this->permissionDeniedResponse('Customer module');
        }

        $query = Customer::orderBy('customer_id', 'desc');

        if ($currentUser) {
            $query->forUser($currentUser);
        }
        // Normalize parameter keys and values (trim trailing/leading spaces from query parameters)
        $params = [];
        foreach ($request->all() as $k => $v) {
            $params[trim((string) $k)] = is_string($v) ? trim($v) : $v;
        }

        $search = $params['search'] ?? $params['q'] ?? $params['keyword'] ?? $params['query'] ?? null;
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $customerType = $params['customer_type'] ?? null;
        if (!empty($customerType)) {
            $query->where('customer_type', $customerType);
        }

        $rawStatus = $params['status'] ?? null;
        if ($rawStatus !== '' && $rawStatus !== null) {
            $lowerStatus = strtolower(trim((string) $rawStatus));
            if ($lowerStatus === 'active' || $lowerStatus === '1' || $lowerStatus === 'true') {
                $query->where('status', 1);
            } elseif ($lowerStatus === 'inactive' || $lowerStatus === 'closed' || $lowerStatus === '0' || $lowerStatus === 'false') {
                $query->where('status', 0);
            }
        }

        $leadReqId = $params['lead_requirement_id'] ?? null;
        if (!empty($leadReqId)) {
            $query->where('lead_requirement_id', $leadReqId);
        }

        $leadStageId = $params['lead_stage_id'] ?? null;
        if (!empty($leadStageId)) {
            $query->where('lead_stage_id', $leadStageId);
        }

        $perPage = (int) ($params['per_page'] ?? 20);
        if ($perPage <= 0) {
            $perPage = 20;
        }
        $customers = $query->paginate($perPage);

        $data = collect($customers->items())->map(function ($c) {
            return [
                'customer_id'   => $c->customer_id,
                'customer_type' => $c->customer_type,
                'customer_name' => $c->name,
                'email'         => $c->email,
                'mobile'        => $c->mobile,
            ];
        })->values();

        return response()->json([
            'status' => true,
            'message' => 'Customers retrieved successfully.',
            'data' => $data,
            'pagination' => [
                'total' => $customers->total(),
                'per_page' => $customers->perPage(),
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
            ],
        ]);
    }

    /**
     * Get formatted customer custom fields definition.
     */
    private function getFormattedCustomFields()
    {
        $customFields = CustomerCustomField::where('status', 1)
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
                'id' => $cf->id,
                'field_name' => $cf->field_name,
                'field_label' => $cf->field_label,
                'field_type' => $cf->field_type, // 'Text', 'Number', 'Dropdown', 'Textarea', 'Date', 'Checkbox'
                'field_options' => $options,
                'raw_options' => $cf->field_options ?? '',
                'is_required' => $isRequired,
                'placeholder' => ($cf->field_type === 'Dropdown' ? 'Select ' : 'Enter ') . $cf->field_label,
                'sort_order' => (int) ($cf->sort_order ?? 0),
            ];
        })->values();
    }



    /**
     * Dedicated endpoint returning all form metadata, options, and defaults for Add/Edit Customer in mobile app.
     * Accessible via GET api/v1/customers/form-data
     */
    public function getFormData(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'customers.view')
            && !$this->hasPermission($currentUser, 'customers.create')
            && !$this->hasPermission($currentUser, 'customers.edit')
        ) {
            return $this->permissionDeniedResponse('Customer module');
        }

        $userOptions = $this->getUserDropdownOptions();
        $customFields = $this->getFormattedCustomFields();

        $leadRequirements = LeadRequirement::where('status', 1)
            ->orderBy('name', 'asc')
            ->get(['lead_requirements_id', 'name'])
            ->map(function ($req) {
                return [
                    'value' => $req->lead_requirements_id,
                    'id'    => $req->lead_requirements_id,
                    'label' => $req->name,
                    'name'  => $req->name,
                ];
            })->values();

        $leadStages = LeadStage::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('lead_stage_id', 'asc')
            ->get(['lead_stage_id', 'name'])
            ->map(function ($stage) {
                return [
                    'value' => $stage->lead_stage_id,
                    'id'    => $stage->lead_stage_id,
                    'label' => $stage->name,
                    'name'  => $stage->name,
                ];
            })->values();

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

        return response()->json([
            'status' => true,
            'message' => 'Customer form data retrieved successfully.',
            'data' => [
                'branches' => $branches,
                'teams' => $teams,
                'owner_by_options' => $userOptions,
                'assign_by_options' => $userOptions,
                'lead_requirement_options' => $leadRequirements,
                'lead_stage_options' => $leadStages,
                'lead_requirements' => $leadRequirements,
                'lead_stages' => $leadStages,
                'customer_types' => [
                    ['value' => 'user', 'label' => 'User'],
                    ['value' => 'reseller', 'label' => 'Reseller'],
                ],
                'statuses' => [
                    ['value' => 1, 'label' => 'Active'],
                    ['value' => 0, 'label' => 'Inactive'],
                ],
                'custom_fields' => $customFields,
                'static_fields' => \App\Models\LeadSetting::getModuleFieldConfig('customer'),
                'defaults' => [
                    'created_by' => $currentUser ? $currentUser->id : null,
                    'created_by_name' => $currentUser ? $currentUser->name : null,
                    'owner_by' => $currentUser ? $currentUser->id : null,
                    'owner_by_name' => $currentUser ? $currentUser->name : null,
                    'assign_by' => null,
                    'lead_requirement_id' => null,
                    'lead_stage_id' => null,
                    'customer_type' => 'user',
                    'country' => 'India',
                    'branch_id' => $branches->first()['id'] ?? null,
                    'branch_ids' => $branches->isNotEmpty() ? [$branches->first()['id']] : [],
                    'team_id' => null,
                    'team_ids' => [],
                    'status' => 1,
                ],
            ],
        ]);
    }

    /**
     * Dedicated endpoint returning users/staff list for dropdown selections.
     * Accessible via GET api/v1/customers/users
     */
    public function getUsers(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'customers.view')
            && !$this->hasPermission($currentUser, 'customers.create')
            && !$this->hasPermission($currentUser, 'customers.edit')
        ) {
            return $this->permissionDeniedResponse('Customer module');
        }

        $users = $this->getUserDropdownOptions();

        return response()->json([
            'status' => true,
            'message' => 'Users list retrieved successfully.',
            'data' => $users,
        ]);
    }

    /**
     * Store a new customer from the mobile app, supporting standard fields, dropdowns, and dynamic additional fields.
     * Accessible via POST api/v1/customers
     */
    public function store(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'customers.create')) {
            return $this->permissionDeniedResponse('create Customer');
        }

        // 1. Normalize customer_type
        $rawType = strtolower(trim((string) $request->input('customer_type', 'user')));
        $customerType = in_array($rawType, ['reseller', 'company']) ? 'reseller' : 'user';

        // 2. Normalize status
        $rawStatus = $request->input('status', 1);
        if (is_string($rawStatus)) {
            $lowerStatus = strtolower(trim($rawStatus));
            $status = ($lowerStatus === 'inactive' || $lowerStatus === '0') ? 0 : 1;
        } else {
            $status = $rawStatus ? 1 : 0;
        }

        // 3. Extract and consolidate custom fields
        $customFieldsInput = $request->input('custom_fields', []);
        if (is_string($customFieldsInput)) {
            $decoded = json_decode($customFieldsInput, true);
            $customFieldsInput = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($customFieldsInput)) {
            $customFieldsInput = [];
        }

        $allConfiguredFields = CustomerCustomField::where('status', 1)->get();
        foreach ($allConfiguredFields as $cf) {
            if (!isset($customFieldsInput[$cf->field_name]) && $request->has($cf->field_name)) {
                $customFieldsInput[$cf->field_name] = $request->input($cf->field_name);
            }
        }

        // Remarks is stored directly in customers.remarks column (not inside custom_fields)

        // Process Checkboxes to '1' or '0'
        foreach ($allConfiguredFields as $cf) {
            if ($cf->field_type === 'Checkbox') {
                if (isset($customFieldsInput[$cf->field_name])) {
                    $val = $customFieldsInput[$cf->field_name];
                    $customFieldsInput[$cf->field_name] = ($val == 1 || $val === '1' || $val === true || strtolower((string) $val) === 'yes') ? '1' : '0';
                } else {
                    $customFieldsInput[$cf->field_name] = '0';
                }
            }
        }

        // 4. Normalize payload before validation (FKs, ID arrays, Date custom fields, nullable strings)
        $payload = $this->normalizeCustomerPayload($request, $customFieldsInput, $allConfiguredFields, $customerType, $status);

        // 5. Build Validation Rules
        $rules = [
            'branch_id' => ['nullable'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer'],
            'team_id' => ['nullable'],
            'team_ids' => ['nullable', 'array'],
            'team_ids.*' => ['integer'],
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:20', Rule::unique('customers', 'mobile')->withoutTrashed()],
            'email' => ['nullable', 'email', 'max:255'],
            'alternate_mobile' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'owner_by' => ['nullable', 'exists:users,id'],
            'assign_by' => ['nullable', 'exists:users,id'],
            'created_by' => ['nullable', 'exists:users,id'],
            'lead_requirement_id' => ['nullable', 'exists:lead_requirements,lead_requirements_id'],
            'lead_stage_id' => ['nullable', 'exists:lead_stages,lead_stage_id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];

        $attributes = [
            'name' => 'Customer Name',
            'mobile' => 'Mobile Number',
            'owner_by' => 'Owner By',
            'assign_by' => 'Assign By',
            'created_by' => 'Created By',
            'lead_requirement_id' => 'Lead Requirement',
            'lead_stage_id' => 'Lead Stage',
        ];

        // Dynamic validation rules from CustomerCustomField
        foreach ($allConfiguredFields as $cf) {
            $key = 'custom_fields.' . $cf->field_name;
            $fieldRules = [];

            $isReq = in_array(strtolower((string) $cf->is_required), ['yes', '1', 'true'], true);
            if ($isReq) {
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

            $rules[$key] = $fieldRules;
            $attributes[$key] = $cf->field_label;
        }

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('customer', $rules);
        $validator = Validator::make($payload, $rules, [], $attributes);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $customFieldsInput = $payload['custom_fields'];
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        $creatorId = !empty($payload['created_by']) ? (int) $payload['created_by'] : ($user ? $user->id : null);
        $ownerId = !empty($payload['owner_by']) ? (int) $payload['owner_by'] : null;
        $assignId = !empty($payload['assign_by']) ? (int) $payload['assign_by'] : null;

        // Process multiple branches and teams safely against existing DB rows
        $resolvedOrg = User::resolveValidBranchesAndTeams(
            $payload['branch_ids'] ?? ($payload['branch_id'] ?? null),
            $payload['team_ids'] ?? ($payload['team_id'] ?? null),
            $user
        );
        $branchIds = $resolvedOrg['branch_ids'];
        $teamIds = $resolvedOrg['team_ids'];
        $primaryBranchId = $resolvedOrg['primary_branch_id'];
        $primaryTeamId = $resolvedOrg['primary_team_id'];

        $remarksValue = $request->filled('remarks') ? trim((string) $request->input('remarks')) : null;

        try {
            $customer = DB::transaction(function () use ($payload, $customerType, $primaryBranchId, $primaryTeamId, $ownerId, $assignId, $creatorId, $status, $customFieldsInput, $branchIds, $teamIds, $remarksValue) {
                // Free soft-deleted customer mobile only after validation succeeds
                $mobile = trim((string) $payload['mobile']);
                $trashed = Customer::onlyTrashed()->where('mobile', $mobile)->first();
                if ($trashed) {
                    $suffix = '_d' . $trashed->customer_id;
                    $maxLen = 20 - strlen($suffix);
                    $trashed->mobile = substr($trashed->mobile, 0, $maxLen) . $suffix;
                    $trashed->saveQuietly();
                }

                $customer = Customer::create([
                    'customer_type' => $customerType,
                    'name' => trim((string) $payload['name']),
                    'company_name' => $payload['company_name'] ?? null,
                    'mobile' => $mobile,
                    'email' => $payload['email'] ?? null,
                    'alternate_mobile' => $payload['alternate_mobile'] ?? null,
                    'address' => $payload['address'] ?? null,
                    'city' => $payload['city'] ?? null,
                    'state' => $payload['state'] ?? null,
                    'country' => $payload['country'] ?? 'India',
                    'pincode' => $payload['pincode'] ?? null,
                    'remarks' => $remarksValue,
                    'branch_id' => $primaryBranchId,
                    'team_id' => $primaryTeamId,
                    'owner_by' => $ownerId,
                    'assign_by' => $assignId,
                    'created_by' => $creatorId,
                    'lead_requirement_id' => !empty($payload['lead_requirement_id']) ? (int) $payload['lead_requirement_id'] : null,
                    'lead_stage_id' => !empty($payload['lead_stage_id']) ? (int) $payload['lead_stage_id'] : null,
                    'status' => $status,
                    'custom_fields' => !empty($customFieldsInput) ? $customFieldsInput : null,
                ]);

                if (!empty($branchIds)) {
                    $branchSync = [];
                    foreach ($branchIds as $idx => $bId) {
                        $branchSync[$bId] = ['is_primary' => ($idx === 0)];
                    }
                    $customer->branches()->sync($branchSync);
                }

                if (!empty($teamIds)) {
                    $teamSync = [];
                    foreach ($teamIds as $idx => $tId) {
                        $teamSync[$tId] = ['is_primary' => ($idx === 0)];
                    }
                    $customer->teams()->sync($teamSync);
                }

                return $customer;
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) == 1062 || str_contains($e->getMessage(), 'Duplicate entry')) {
                return response()->json([
                    'status' => false,
                    'message' => 'The mobile number has already been taken.',
                    'errors' => [
                        'mobile' => ['The mobile number has already been taken.']
                    ],
                ], 422);
            }
            Log::error('Customer API store error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to create customer: ' . $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            Log::error('Customer API store unexpected error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to create customer: ' . $e->getMessage(),
            ], 500);
        }

        // Sync Followup Date to Followup module
        $followupDate = $customFieldsInput['followup_date'] ?? $request->input('followup_date');
        if (!empty($followupDate)) {
            $this->syncFollowupDate($customer, $followupDate);
        }

        $customer->loadMissing([
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
            'creator:id,name,email',
            'owner:id,name,email',
            'assignedBy:id,name,email',
            'leadRequirement:lead_requirements_id,name',
            'leadStage:lead_stage_id,name',
        ]);

        $assignedBranchIds = $customer->branches->pluck('id')->values()->all();
        if (empty($assignedBranchIds) && !empty($customer->branch_id)) {
            $assignedBranchIds = [$customer->branch_id];
        }

        $assignedTeamIds = $customer->teams->pluck('id')->values()->all();
        if (empty($assignedTeamIds) && !empty($customer->team_id)) {
            $assignedTeamIds = [$customer->team_id];
        }

        $customerData = $customer->toArray();
        $customerData['branch_ids'] = $assignedBranchIds;
        $customerData['team_ids']   = $assignedTeamIds;

        return response()->json([
            'status' => true,
            'message' => 'Customer created successfully.',
            'data' => $customerData,
        ], 201);
    }

    /**
     * List customers for the logged-in staff user.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'customers.view')) {
            return $this->permissionDeniedResponse('Customer module');
        }

        $query = Customer::with([
            'creator:id,name,email',
            'owner:id,name,email',
            'assignedBy:id,name,email',
            'leadRequirement:lead_requirements_id,name',
            'leadStage:lead_stage_id,name',
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
        ])->qualifiedForCustomerList()->orderBy('customer_id', 'desc');

        if ($user) {
            $query->forUser($user);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($request->filled('customer_type')) {
            $query->where('customer_type', $request->input('customer_type'));
        }

        if ($request->filled('lead_requirement_id')) {
            $leadReqId = $request->input('lead_requirement_id');
            $query->where(function ($q) use ($leadReqId) {
                $q->where('lead_requirement_id', $leadReqId)
                  ->orWhereHas('leads', function ($lq) use ($leadReqId) {
                      $lq->where('lead_requirement_id', $leadReqId);
                  });
            });
        }

        if ($request->filled('lead_stage_id')) {
            $leadStageId = $request->input('lead_stage_id');
            $query->where(function ($q) use ($leadStageId) {
                $q->where('lead_stage_id', $leadStageId)
                  ->orWhereHas('leads', function ($lq) use ($leadStageId) {
                      $lq->where('lead_stage_id', $leadStageId);
                  });
            });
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

        if ($request->has('status') && $request->input('status') !== '' && $request->input('status') !== null) {
            $rawStatus = strtolower(trim((string) $request->input('status')));
            if ($rawStatus === 'active' || $rawStatus === '1' || $rawStatus === 'true') {
                $query->where('status', 1);
            } elseif ($rawStatus === 'inactive' || $rawStatus === 'closed' || $rawStatus === '0' || $rawStatus === 'false') {
                $query->where('status', 0);
            }
        }

        // Date Range filters (supports from_date/to_date, start_date/end_date, fromDate/toDate, to.date)
        $rawFrom = $request->input('from_date')
            ?? $request->input('form_date')
            ?? $request->input('start_date')
            ?? $request->input('fromDate')
            ?? $request->query('from_date')
            ?? $request->query('form_date')
            ?? $request->input('from-date');

        $rawTo = $request->input('to_date')
            ?? $request->input('end_date')
            ?? $request->input('toDate')
            ?? $request->query('to_date')
            ?? $request->query('to.date')
            ?? $request->input('to.date')
            ?? $request->input('to-date');

        if (!empty($rawFrom) && !empty($rawTo)) {
            try {
                $start = Carbon::parse(trim((string) $rawFrom))->startOfDay();
                $end   = Carbon::parse(trim((string) $rawTo))->endOfDay();
                $query->whereBetween('created_at', [$start, $end]);
            } catch (\Exception $e) {
                $query->whereBetween('created_at', [trim((string) $rawFrom) . ' 00:00:00', trim((string) $rawTo) . ' 23:59:59']);
            }
        } elseif (!empty($rawFrom)) {
            try {
                $start = Carbon::parse(trim((string) $rawFrom))->startOfDay();
                $query->where('created_at', '>=', $start);
            } catch (\Exception $e) {
                $query->whereDate('created_at', '>=', trim((string) $rawFrom));
            }
        } elseif (!empty($rawTo)) {
            try {
                $end = Carbon::parse(trim((string) $rawTo))->endOfDay();
                $query->where('created_at', '<=', $end);
            } catch (\Exception $e) {
                $query->whereDate('created_at', '<=', trim((string) $rawTo));
            }
        }

        $perPage = (int) $request->input('per_page', 20);
        $customers = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'message' => 'Customers retrieved successfully.',
            'data' => $customers->items(),
            'pagination' => [
                'total' => $customers->total(),
                'per_page' => $customers->perPage(),
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
            ],
        ]);
    }

    /**
     * Get a single customer by ID.
     */
    public function show($id)
    {
        $user = request()->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'customers.view')) {
            return $this->permissionDeniedResponse('view Customer');
        }

        $customer = $this->findCustomer($id);

        if (!$customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        $customer->loadMissing([
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
            'creator:id,name,email',
            'owner:id,name,email',
            'assignedBy:id,name,email',
            'leadRequirement:lead_requirements_id,name',
            'leadStage:lead_stage_id,name',
        ]);

        $assignedBranchIds = $customer->branches->pluck('id')->values()->all();
        if (empty($assignedBranchIds) && !empty($customer->branch_id)) {
            $assignedBranchIds = [$customer->branch_id];
        }

        $assignedTeamIds = $customer->teams->pluck('id')->values()->all();
        if (empty($assignedTeamIds) && !empty($customer->team_id)) {
            $assignedTeamIds = [$customer->team_id];
        }

        $customerData = $customer->toArray();
        $customerData['branch_ids'] = $assignedBranchIds;
        $customerData['team_ids']   = $assignedTeamIds;

        return response()->json([
            'status' => true,
            'data' => $customerData,
        ]);
    }

    /**
     * Fetch customer data along with active custom fields and dropdown options for pre-filling the mobile edit form.
     */
    public function edit($id)
    {
        $user = request()->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($user, 'customers.view')) {
            return $this->permissionDeniedResponse('view Customer');
        }

        $customer = $this->findCustomer($id);

        if (!$customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        $customer->loadMissing([
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
            'creator:id,name,email',
            'owner:id,name,email',
            'assignedBy:id,name,email',
            'leadRequirement:lead_requirements_id,name',
            'leadStage:lead_stage_id,name',
        ]);

        $assignedBranchIds = $customer->branches->pluck('id')->values()->all();
        if (empty($assignedBranchIds) && !empty($customer->branch_id)) {
            $assignedBranchIds = [$customer->branch_id];
        }

        $assignedTeamIds = $customer->teams->pluck('id')->values()->all();
        if (empty($assignedTeamIds) && !empty($customer->team_id)) {
            $assignedTeamIds = [$customer->team_id];
        }

        $customerData = $customer->toArray();
        $customerData['branch_ids'] = $assignedBranchIds;
        $customerData['team_ids']   = $assignedTeamIds;

        $customFields = CustomerCustomField::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $customerCustomFields = is_array($customer->custom_fields) ? $customer->custom_fields : [];

        $formattedFields = $customFields->map(function ($cf) use ($customerCustomFields) {
            $options = [];
            if (!empty($cf->field_options)) {
                $options = array_values(array_filter(array_map('trim', explode(',', $cf->field_options))));
            }

            $isRequired = in_array(strtolower((string) $cf->is_required), ['yes', '1', 'true'], true);
            $currentValue = $customerCustomFields[$cf->field_name] ?? null;

            return [
                'id' => $cf->id,
                'field_name' => $cf->field_name,
                'field_label' => $cf->field_label,
                'field_type' => $cf->field_type,
                'field_options' => $options,
                'raw_options' => $cf->field_options ?? '',
                'is_required' => $isRequired,
                'placeholder' => ($cf->field_type === 'Dropdown' ? 'Select ' : 'Enter ') . $cf->field_label,
                'current_value' => $currentValue,
                'sort_order' => (int) ($cf->sort_order ?? 0),
            ];
        });

        $userOptions = $this->getUserDropdownOptions();

        $leadRequirements = LeadRequirement::where('status', 1)
            ->orderBy('name', 'asc')
            ->get(['lead_requirements_id', 'name'])
            ->map(function ($req) {
                return [
                    'value' => $req->lead_requirements_id,
                    'id'    => $req->lead_requirements_id,
                    'label' => $req->name,
                    'name'  => $req->name,
                ];
            })->values();

        $leadStages = LeadStage::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('lead_stage_id', 'asc')
            ->get(['lead_stage_id', 'name'])
            ->map(function ($stage) {
                return [
                    'value' => $stage->lead_stage_id,
                    'id'    => $stage->lead_stage_id,
                    'label' => $stage->name,
                    'name'  => $stage->name,
                ];
            })->values();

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

        return response()->json([
            'status' => true,
            'message' => 'Customer details for edit retrieved successfully.',
            'data' => $customerData,
            'branches' => $branchOptions,
            'teams' => $teamOptions,
            'branch_options' => $branchOptions,
            'team_options' => $teamOptions,
            'custom_fields_definition' => $formattedFields,
            'owner_by_options' => $userOptions,
            'created_by_options' => $userOptions,
            'assign_by_options' => $userOptions,
            'lead_requirement_options' => $leadRequirements,
            'lead_stage_options' => $leadStages,
            'lead_requirements' => $leadRequirements,
            'lead_stages' => $leadStages,
            'customer_type_options' => [
                ['value' => 'user', 'label' => 'User'],
                ['value' => 'reseller', 'label' => 'Reseller'],
            ],
            'status_options' => [
                ['value' => 1, 'label' => 'Active'],
                ['value' => 0, 'label' => 'Inactive'],
            ],
        ]);
    }

    /**
     * Update an existing customer from the mobile app, supporting standard and additional custom fields.
     */
    public function update(Request $request, $id)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'customers.edit')) {
            return $this->permissionDeniedResponse('edit Customer');
        }

        $customer = $this->findCustomer($id);

        if (!$customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        // 1. Normalize customer_type
        $customerType = $customer->customer_type;
        if ($request->has('customer_type')) {
            $rawType = strtolower(trim((string) $request->input('customer_type')));
            if (in_array($rawType, ['user'])) {
                $customerType = 'user';
            } elseif (in_array($rawType, ['reseller', 'company'])) {
                $customerType = 'reseller';
            }
        }

        // 2. Normalize status
        $status = $customer->status;
        if ($request->has('status')) {
            $rawStatus = $request->input('status');
            if (is_string($rawStatus)) {
                $lowerStatus = strtolower(trim($rawStatus));
                $status = ($lowerStatus === 'inactive' || $lowerStatus === '0') ? 0 : 1;
            } else {
                $status = $rawStatus ? 1 : 0;
            }
        }

        // 3. Extract and consolidate custom fields
        $existingCustomFields = is_array($customer->custom_fields) ? $customer->custom_fields : [];
        $customFieldsInput = $request->input('custom_fields', null);

        if (is_string($customFieldsInput)) {
            $decoded = json_decode($customFieldsInput, true);
            $customFieldsInput = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($customFieldsInput)) {
            $customFieldsInput = [];
        }

        $allConfiguredFields = CustomerCustomField::where('status', 1)->get();
        foreach ($allConfiguredFields as $cf) {
            if (!isset($customFieldsInput[$cf->field_name]) && $request->has($cf->field_name)) {
                $customFieldsInput[$cf->field_name] = $request->input($cf->field_name);
            }
        }

        $mergedCustomFields = array_merge($existingCustomFields, $customFieldsInput);

        // Process Checkboxes to '1' or '0'
        foreach ($allConfiguredFields as $cf) {
            if ($cf->field_type === 'Checkbox') {
                if (isset($mergedCustomFields[$cf->field_name])) {
                    $val = $mergedCustomFields[$cf->field_name];
                    $mergedCustomFields[$cf->field_name] = ($val == 1 || $val === '1' || $val === true || strtolower((string) $val) === 'yes') ? '1' : '0';
                }
            }
        }

        // 4. Normalize payload before validation
        $payload = $this->normalizeCustomerPayload($request, $mergedCustomFields, $allConfiguredFields, $customerType, $status);

        // 5. Build Validation Rules
        $rules = [
            'branch_id' => ['sometimes', 'nullable'],
            'branch_ids' => ['sometimes', 'nullable', 'array'],
            'branch_ids.*' => ['integer'],
            'team_id' => ['sometimes', 'nullable'],
            'team_ids' => ['sometimes', 'nullable', 'array'],
            'team_ids.*' => ['integer'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'mobile' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('customers', 'mobile')->ignore($customer->customer_id, 'customer_id')->withoutTrashed()
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'alternate_mobile' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'owner_by' => ['nullable', 'exists:users,id'],
            'assign_by' => ['nullable', 'exists:users,id'],
            'created_by' => ['nullable', 'exists:users,id'],
            'lead_requirement_id' => ['nullable', 'exists:lead_requirements,lead_requirements_id'],
            'lead_stage_id' => ['nullable', 'exists:lead_stages,lead_stage_id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];

        $attributes = [
            'name' => 'Customer Name',
            'mobile' => 'Mobile Number',
            'owner_by' => 'Owner By',
            'assign_by' => 'Assign By',
            'created_by' => 'Created By',
            'lead_requirement_id' => 'Lead Requirement',
            'lead_stage_id' => 'Lead Stage',
        ];

        $mergedCustomFields = $payload['custom_fields'];

        foreach ($allConfiguredFields as $cf) {
            $key = 'custom_fields.' . $cf->field_name;
            $fieldRules = [];

            $isReq = in_array(strtolower((string) $cf->is_required), ['yes', '1', 'true'], true);
            $curVal = $mergedCustomFields[$cf->field_name] ?? null;
            if ($isReq && ($curVal === null || trim((string) $curVal) === '')) {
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

            $rules[$key] = $fieldRules;
            $attributes[$key] = $cf->field_label;
        }

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('customer', $rules);
        $validator = Validator::make($payload, $rules, [], $attributes);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $updateData = [
            'customer_type' => $customerType,
            'status' => $status,
            'custom_fields' => !empty($mergedCustomFields) ? $mergedCustomFields : null,
        ];
        if ($request->has('remarks')) {
            $updateData['remarks'] = $request->filled('remarks') ? trim((string) $request->input('remarks')) : null;
        }

        if ($request->has('name') && !empty($payload['name'])) {
            $updateData['name'] = trim((string) $payload['name']);
        }
        if ($request->has('company_name')) {
            $updateData['company_name'] = $payload['company_name'] ?? null;
        }
        if ($request->has('mobile') && !empty($payload['mobile'])) {
            $updateData['mobile'] = trim((string) $payload['mobile']);
        }
        if ($request->has('email')) {
            $updateData['email'] = $payload['email'] ?? null;
        }
        if ($request->has('alternate_mobile')) {
            $updateData['alternate_mobile'] = $payload['alternate_mobile'] ?? null;
        }
        if ($request->has('address')) {
            $updateData['address'] = $payload['address'] ?? null;
        }
        if ($request->has('city')) {
            $updateData['city'] = $payload['city'] ?? null;
        }
        if ($request->has('state')) {
            $updateData['state'] = $payload['state'] ?? null;
        }
        if ($request->has('country')) {
            $updateData['country'] = $payload['country'] ?? null;
        }
        if ($request->has('pincode')) {
            $updateData['pincode'] = $payload['pincode'] ?? null;
        }
        if ($request->has('owner_by')) {
            $updateData['owner_by'] = !empty($payload['owner_by']) ? (int) $payload['owner_by'] : null;
        }
        if ($request->has('assign_by')) {
            $updateData['assign_by'] = !empty($payload['assign_by']) ? (int) $payload['assign_by'] : null;
        }
        if ($request->has('created_by')) {
            $updateData['created_by'] = !empty($payload['created_by']) ? (int) $payload['created_by'] : $customer->created_by;
        }
        if ($request->has('lead_requirement_id')) {
            $updateData['lead_requirement_id'] = !empty($payload['lead_requirement_id']) ? (int) $payload['lead_requirement_id'] : null;
        }
        if ($request->has('lead_stage_id')) {
            $updateData['lead_stage_id'] = !empty($payload['lead_stage_id']) ? (int) $payload['lead_stage_id'] : null;
        }

        $branchIdsToSync = null;
        if ($request->has('branch_ids') || $request->has('branch_id')) {
            $resolvedB = User::resolveValidBranchesAndTeams(
                $payload['branch_ids'] ?? ($payload['branch_id'] ?? null),
                null
            );
            $branchIdsToSync = $resolvedB['branch_ids'];
            $updateData['branch_id'] = $resolvedB['primary_branch_id'];
        }

        $teamIdsToSync = null;
        if ($request->has('team_ids') || $request->has('team_id')) {
            $resolvedT = User::resolveValidBranchesAndTeams(
                null,
                $payload['team_ids'] ?? ($payload['team_id'] ?? null)
            );
            $teamIdsToSync = $resolvedT['team_ids'];
            $updateData['team_id'] = $resolvedT['primary_team_id'];
        }

        try {
            DB::transaction(function () use ($request, $customer, $updateData, $branchIdsToSync, $teamIdsToSync, $payload) {
                if ($request->has('mobile') && !empty($payload['mobile'])) {
                    $trashed = Customer::onlyTrashed()
                        ->where('mobile', trim((string) $payload['mobile']))
                        ->where('customer_id', '!=', $customer->customer_id)
                        ->first();
                    if ($trashed) {
                        $suffix = '_d' . $trashed->customer_id;
                        $maxLen = 20 - strlen($suffix);
                        $trashed->mobile = substr($trashed->mobile, 0, $maxLen) . $suffix;
                        $trashed->saveQuietly();
                    }
                }

                $customer->update($updateData);

                if ($branchIdsToSync !== null) {
                    if (!empty($branchIdsToSync)) {
                        $branchSync = [];
                        foreach ($branchIdsToSync as $idx => $bId) {
                            $branchSync[$bId] = ['is_primary' => ($idx === 0)];
                        }
                        $customer->branches()->sync($branchSync);
                    } else {
                        $customer->branches()->detach();
                    }
                }

                if ($teamIdsToSync !== null) {
                    if (!empty($teamIdsToSync)) {
                        $teamSync = [];
                        foreach ($teamIdsToSync as $idx => $tId) {
                            $teamSync[$tId] = ['is_primary' => ($idx === 0)];
                        }
                        $customer->teams()->sync($teamSync);
                    } else {
                        $customer->teams()->detach();
                    }
                }
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) == 1062 || str_contains($e->getMessage(), 'Duplicate entry')) {
                return response()->json([
                    'status' => false,
                    'message' => 'The mobile number has already been taken.',
                    'errors' => [
                        'mobile' => ['The mobile number has already been taken.']
                    ],
                ], 422);
            }
            Log::error('Customer API update error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to update customer: ' . $e->getMessage(),
            ], 500);
        } catch (\Throwable $e) {
            Log::error('Customer API update unexpected error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Failed to update customer: ' . $e->getMessage(),
            ], 500);
        }

        $followupDate = $mergedCustomFields['followup_date'] ?? $request->input('followup_date');
        if ($request->has('custom_fields.followup_date') || $request->has('followup_date') || isset($customFieldsInput['followup_date'])) {
            $this->syncFollowupDate($customer, $followupDate);
        }

        $customer->loadMissing([
            'branch:id,name,code',
            'team:id,name,code',
            'branches:id,name,code',
            'teams:id,name,code',
            'creator:id,name,email',
            'owner:id,name,email',
            'assignedBy:id,name,email',
            'leadRequirement:lead_requirements_id,name',
            'leadStage:lead_stage_id,name',
        ]);

        $assignedBranchIds = $customer->branches->pluck('id')->values()->all();
        if (empty($assignedBranchIds) && !empty($customer->branch_id)) {
            $assignedBranchIds = [$customer->branch_id];
        }

        $assignedTeamIds = $customer->teams->pluck('id')->values()->all();
        if (empty($assignedTeamIds) && !empty($customer->team_id)) {
            $assignedTeamIds = [$customer->team_id];
        }

        $customerData = $customer->toArray();
        $customerData['branch_ids'] = $assignedBranchIds;
        $customerData['team_ids']   = $assignedTeamIds;

        return response()->json([
            'status' => true,
            'message' => 'Customer updated successfully.',
            'data' => $customerData,
        ]);
    }

    /**
     * Sync Customer "Followup Date" custom field with Follow-ups module
     */
    protected function syncFollowupDate(Customer $customer, ?string $followupDate): void
    {
        if (empty($followupDate)) {
            return;
        }

        try {
            $parsedDate = $this->parseDateTimeYmdHis($followupDate);
            if (!$parsedDate) {
                return;
            }

            $followup = Followup::where('customer_id', $customer->customer_id)
                ->where('followup_status', 'Pending')
                ->latest('followups_id')
                ->first();

            if ($followup) {
                $followup->update([
                    'next_followup_date' => $parsedDate,
                    'forward_to'         => $customer->assign_by ?? $customer->owner_by ?? $followup->forward_to,
                ]);
            } else {
                $user = request()->user() ?? Auth::user() ?? auth('sanctum')->user();
                Followup::create([
                    'customer_id'        => $customer->customer_id,
                    'lead_id'            => $customer->latestLead?->lead_id,
                    'followup_type'      => 'Call',
                    'duration'           => '5 minutes',
                    'remarks'            => 'Follow-up for customer ' . $customer->name,
                    'next_followup_date' => $parsedDate,
                    'followup_status'    => 'Pending',
                    'forward_to'         => $customer->assign_by ?? $customer->owner_by,
                    'created_by'         => $user ? $user->id : $customer->created_by,
                ]);
            }

            if ($customer->latestLead) {
                $leadDate = $this->parseDateYmd($followupDate);
                if ($leadDate) {
                    $customer->latestLead->update([
                        'next_followup_date' => $leadDate,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('syncFollowupDate failed in CustomerApiController: ' . $e->getMessage());
        }
    }

    /**
     * Delete (soft-delete) customer.
     */
    public function destroy($id)
    {
        $currentUser = request()->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'customers.delete')) {
            return $this->permissionDeniedResponse('delete Customer');
        }

        $customer = $this->findCustomer($id);

        if (!$customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        $customer->delete();

        return response()->json([
            'status' => true,
            'message' => 'Customer deleted successfully.',
        ]);
    }

    /**
     * Change customer status (Active / Inactive).
     */
    public function changeStatus(Request $request, $id)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'customers.edit')) {
            return $this->permissionDeniedResponse('edit Customer');
        }

        $customer = $this->findCustomer($id);

        if (!$customer) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        }

        if ($request->has('status')) {
            $rawStatus = $request->input('status');
            $newStatus = (strtolower((string) $rawStatus) === 'active' || $rawStatus == 1 || $rawStatus === '1') ? 1 : 0;
        } else {
            $newStatus = $customer->status == 1 ? 0 : 1;
        }

        $customer->status = $newStatus;
        $customer->save();

        return response()->json([
            'status' => true,
            'message' => 'Customer status updated successfully.',
            'data' => [
                'customer_id' => $customer->customer_id,
                'status' => $customer->status,
                'status_text' => $customer->status == 1 ? 'Active' : 'Inactive',
            ],
        ]);
    }

    /**
     * Normalize customer payload for mobile app store/update.
     */
    private function normalizeCustomerPayload(
        Request $request,
        array $customFields,
        $allConfiguredFields,
        string $customerType,
        int $status
    ): array {
        $payload = $request->all();
        $payload['customer_type'] = $customerType;
        $payload['status'] = $status;
        $payload['custom_fields'] = $customFields;

        $this->normalizeNullableFkIds($payload, [
            'branch_id',
            'team_id',
            'owner_by',
            'assign_by',
            'created_by',
            'lead_requirement_id',
            'lead_stage_id',
        ]);
        $this->normalizeNullableIdArrays($payload, ['branch_ids', 'team_ids']);
        $this->normalizeNullableScalars($payload, [
            'company_name',
            'email',
            'alternate_mobile',
            'address',
            'city',
            'state',
            'country',
            'pincode',
            'remarks',
        ]);

        $dateFields = $allConfiguredFields
            ->filter(fn ($cf) => $cf->field_type === 'Date')
            ->pluck('field_name')
            ->all();
        $this->normalizeCustomFieldDateValues($payload, $dateFields);

        return $payload;
    }

    /**
     * Find customer within the authenticated user's access scope.
     */
    private function findCustomer($id)
    {
        $user = request()->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return null;
        }

        return Customer::forUser($user)->find($id);
    }
}
