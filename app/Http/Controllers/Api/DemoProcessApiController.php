<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DemoProcess;
use App\Models\DemoProcessCustomField;
use App\Models\Lead;
use App\Models\LeadRequirement;
use App\Models\LeadSetting;
use App\Models\LeadSource;
use App\Models\User;
use App\Notifications\DemoProcessCreated;
use App\Notifications\DemoProcessFinished;
use App\Notifications\DemoProcessConflictNotification;
use App\Traits\SendsPushNotifications;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

use App\Traits\HasApiPermissionCheck;
use App\Traits\NormalizesApiPayload;

class DemoProcessApiController extends Controller
{
    use HasApiPermissionCheck, NormalizesApiPayload, SendsPushNotifications;
    /**
     * Get dropdown data, custom fields, and configuration for Demo Process form.
     * GET /api/v1/demo-processes/form-data
     */
    public function getFormData(Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'demo-processes.view')
            && !$this->hasPermission($currentUser, 'demo-processes.create')
            && !$this->hasPermission($currentUser, 'demo-processes.edit')
        ) {
            return response()->json(['status' => false, 'message' => 'Access denied. You do not have permission to view Demo Process.'], 403);
        }

        // Active Staff List
        $staffList = User::where('status', 1)
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'email', 'mobile_number', 'designation']);

        if ($staffList->isEmpty()) {
            $staffList = User::orderBy('name', 'asc')->get(['id', 'name', 'email', 'mobile_number', 'designation']);
        }

        // Product Managers (Assigned By options)
        $productManagers = User::where('status', 1)
            ->where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->where('name', 'like', '%Product Manager%')
                       ->orWhere('name', 'like', '%Super Admin%')
                       ->orWhere('name', 'like', '%Admin%');
                })->orWhere('id', 1);
            })->orderBy('name', 'asc')->get(['id', 'name', 'email', 'designation']);

        if ($productManagers->isEmpty()) {
            $productManagers = $staffList;
        }

        // Support Team (Sub Assigned By options)
        $supportTeam = User::where('status', 1)
            ->where(function ($q) {
                $q->whereHas('roles', function ($rq) {
                    $rq->where('name', 'like', '%Support%')
                       ->orWhere('name', 'like', '%Product Manager%')
                       ->orWhere('name', 'like', '%Super Admin%')
                       ->orWhere('name', 'like', '%Admin%');
                })->orWhere('id', 1);
            })->orderBy('name', 'asc')->get(['id', 'name', 'email', 'designation']);

        if ($supportTeam->isEmpty()) {
            $supportTeam = $staffList;
        }

        // Lead Sources
        $leadSources = LeadSource::orderBy('name', 'asc')
            ->get(['lead_sources_id as id', 'name']);

        // Customers list scoped to current user
        $customerQuery = Customer::query();
        if ($currentUser && !$currentUser->isAdmin() && !$currentUser->isSuperAdmin()) {
            $customerQuery->forUser($currentUser);
        }
        $customers = $customerQuery->where('status', 1)->with('latestLead')->orderBy('name', 'asc')
            ->get(['customer_id as id', 'name', 'mobile', 'email', 'customer_type']);

        // Products / Lead Requirements
        $leadRequirements = LeadRequirement::orderBy('name', 'asc')
            ->get(['lead_requirements_id as id', 'name']);

        // Custom Fields
        $customFields = DemoProcessCustomField::where('status', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $isSalesTeam = $this->isSalesTeamUser($currentUser);

        return response()->json([
            'status' => true,
            'data' => [
                'staff_list'        => $staffList,
                'product_managers'  => $productManagers,
                'support_team'      => $supportTeam,
                'lead_sources'      => $leadSources,
                'customers'         => $customers,
                'lead_requirements' => $leadRequirements,
                'products'          => $leadRequirements,
                'custom_fields'     => $customFields,
                'static_fields'     => \App\Models\LeadSetting::getModuleFieldConfig('demo_process'),
                'customer_types'    => [
                    'New Customer',
                    'Existing Customer',
                    'Referral',
                    'Corporate',
                    'Individual',
                ],
                'status_options'    => ['Pending', 'Finished'],
                'is_sales_team'     => $isSalesTeam,
            ],
        ]);
    }

    /**
     * Get paginated list of Demo Processes with filtering and search.
     * GET /api/v1/demo-processes
     */
    public function index(Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'demo-processes.view')) {
            return response()->json(['status' => false, 'message' => 'Access denied. You do not have permission to access Demo Process.'], 403);
        }

        // Scoped to current user (Admin sees all, Staff sees created/assigned/sub-assigned)
        $query = DemoProcess::forUser($currentUser)
            ->with([
                'creator:id,name,email',
                'assignedUser:id,name,email',
                'subAssignedUser:id,name,email',
                'leadSource:lead_sources_id,name',
                'leadRequirement:lead_requirements_id,name',
            ]);

        // Status filter
        if ($request->filled('status') && strtolower($request->input('status')) !== 'all') {
            $query->where('status', $request->input('status'));
        }

        // Creator filter
        if ($request->filled('created_by')) {
            $query->where('created_by', $request->input('created_by'));
        }

        // Assigned PM filter
        if ($request->filled('assigned_by')) {
            $query->where('assigned_by', $request->input('assigned_by'));
        }

        // Sub-assigned Support filter
        if ($request->filled('sub_assigned_by')) {
            $query->where('sub_assigned_by', $request->input('sub_assigned_by'));
        }

        // Lead Requirement / Product filter
        if ($request->filled('lead_requirement_id')) {
            $query->where('lead_requirement_id', $request->input('lead_requirement_id'));
        }

        // Search query
        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('customer_name', 'LIKE', "%{$s}%")
                  ->orWhere('customer_phone', 'LIKE', "%{$s}%")
                  ->orWhere('remarks', 'LIKE', "%{$s}%")
                  ->orWhereHas('leadRequirement', function ($rq) use ($s) {
                      $rq->where('name', 'LIKE', "%{$s}%");
                  });
            });
        }

        // Date Range filters (supports from_date/to_date, form_date/to_date, start_date/end_date, date, or month)
        $rawStart = $request->input('from_date') 
            ?? $request->input('form_date') 
            ?? $request->input('start_date') 
            ?? $request->input('fromDate') 
            ?? $request->query('from_date') 
            ?? $request->query('form_date') 
            ?? $request->input('from-date');

        $rawEnd   = $request->input('to_date') 
            ?? $request->input('end_date') 
            ?? $request->input('toDate') 
            ?? $request->query('to_date') 
            ?? $request->query('to.date') 
            ?? $request->input('to.date') 
            ?? $request->input('to-date');

        $rawDate  = $request->input('date');
        $month    = $request->input('month');

        if (!empty($rawDate)) {
            $query->where(function ($q) use ($rawDate) {
                $q->whereDate('demo_date', $rawDate)
                  ->orWhereDate('created_at', $rawDate);
            });
        } elseif (!empty($rawStart) && !empty($rawEnd)) {
            $query->where(function ($q) use ($rawStart, $rawEnd) {
                $q->whereBetween('demo_date', [$rawStart, $rawEnd])
                  ->orWhereBetween('created_at', [$rawStart . ' 00:00:00', $rawEnd . ' 23:59:59']);
            });
        } elseif (!empty($rawStart)) {
            $query->where(function ($q) use ($rawStart) {
                $q->whereDate('demo_date', '>=', $rawStart)
                  ->orWhereDate('created_at', '>=', $rawStart);
            });
        } elseif (!empty($rawEnd)) {
            $query->where(function ($q) use ($rawEnd) {
                $q->whereDate('demo_date', '<=', $rawEnd)
                  ->orWhereDate('created_at', '<=', $rawEnd);
            });
        } elseif (!empty($month)) {
            [$year, $selectedMonth] = array_pad(explode('-', $month), 2, null);
            $y = $year ?: date('Y');
            $m = $selectedMonth ?: date('m');
            $query->where(function ($q) use ($y, $m) {
                $q->where(function ($sub) use ($y, $m) {
                    $sub->whereYear('demo_date', $y)->whereMonth('demo_date', $m);
                })->orWhere(function ($sub) use ($y, $m) {
                    $sub->whereYear('created_at', $y)->whereMonth('created_at', $m);
                });
            });
        }

        $perPage = max(1, min((int) ($request->input('per_page', 15)), 100));
        $paginated = $query->orderBy('demo_process_id', 'desc')->paginate($perPage);

        // Transform items
        $paginated->getCollection()->transform(function ($dp) {
            return $this->formatDemoProcessItem($dp);
        });

        // Summary counts for current user
        $summaryQuery = DemoProcess::forUser($currentUser);
        $totalDemos = (clone $summaryQuery)->count();
        $pendingDemos = (clone $summaryQuery)->where('status', 'Pending')->count();
        $finishedDemos = (clone $summaryQuery)->where('status', 'Finished')->count();

        return response()->json([
            'status'  => true,
            'message' => 'Demo processes fetched successfully.',
            'summary' => [
                'total'    => $totalDemos,
                'pending'  => $pendingDemos,
                'finished' => $finishedDemos,
            ],
            'data'    => $paginated,
        ]);
    }

    /**
     * Store a new Demo Process.
     * POST /api/v1/demo-processes
     */
    public function store(Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'demo-processes.create')) {
            return $this->permissionDeniedResponse('create Demo Process');
        }

        $payload = $this->normalizeDemoPayload($request, 'Pending');

        $rules = [
            'customer_name'       => 'required|string|max:255',
            'customer_phone'      => 'required|string|max:30',
            'lead_requirement_id' => 'nullable|exists:lead_requirements,lead_requirements_id',
            'lead_source_id'      => 'nullable|exists:lead_sources,lead_sources_id',
            'demo_date'           => 'required|date',
            'demo_time'           => 'required|string|max:20',
            'customer_type'       => 'nullable|string|max:100',
            'assigned_by'         => 'nullable|exists:users,id',
            'sub_assigned_by'     => 'nullable|exists:users,id',
            'remarks'             => 'nullable|string',
            'status'              => 'nullable|in:Pending,Finished',
            'custom_fields'       => 'nullable|array',
        ];

        // Required custom fields validation
        $requiredCustomFields = DemoProcessCustomField::where('status', 1)->where('is_required', 'Yes')->get();
        $customAttributes = [];
        foreach ($requiredCustomFields as $rcf) {
            $rules["custom_fields.{$rcf->field_name}"] = 'required';
            $customAttributes["custom_fields.{$rcf->field_name}"] = $rcf->field_label;
        }

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('demo_process', $rules);
        $validator = Validator::make($payload, $rules);
        $validator->setAttributeNames($customAttributes);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $demoDateYmd = $this->parseDateYmd($payload['demo_date'] ?? null) ?? ($payload['demo_date'] ?? null);
        $demoTimeStr = substr(trim((string) ($payload['demo_time'] ?? '')), 0, 20);

        // Validate slot conflict (within 1 hour)
        $conflictingDemo = DemoProcess::findConflictingSlot($demoDateYmd, $demoTimeStr);
        if ($conflictingDemo) {
            $msg = 'A demo is already scheduled for this time. Please schedule the demo at least 1 hour later.';
            try {
                $currentUser->notify(new DemoProcessConflictNotification($demoDateYmd, $demoTimeStr, $conflictingDemo));
                $this->sendPushNotification(
                    $currentUser,
                    'Demo Slot Already Booked',
                    $msg,
                    ['type' => 'demo_conflict']
                );
            } catch (\Throwable $e) {
                Log::error('DemoProcessApiController: Error sending DemoProcessConflictNotification: ' . $e->getMessage());
            }

            return response()->json([
                'status'  => false,
                'message' => $msg,
                'errors'  => [
                    'demo_time' => [$msg],
                ],
            ], 422);
        }

        $isSalesTeam = $this->isSalesTeamUser($currentUser);

        // Auto-resolve product / lead requirement from customer phone if omitted
        $leadReqId = !empty($payload['lead_requirement_id']) ? (int) $payload['lead_requirement_id'] : null;
        if (!$leadReqId && !empty($payload['customer_phone'])) {
            $matchedLead = Lead::whereHas('customer', function ($q) use ($payload) {
                $q->where('mobile', trim((string) $payload['customer_phone']));
            })->latest('lead_id')->first();
            if ($matchedLead && $matchedLead->lead_requirement_id) {
                $leadReqId = $matchedLead->lead_requirement_id;
            }
        }

        try {
            $demoProcess = DemoProcess::create([
                'customer_name'       => trim((string) $payload['customer_name']),
                'customer_phone'      => trim((string) ($payload['customer_phone'] ?? '')),
                'lead_requirement_id' => $leadReqId,
                'lead_source_id'      => !empty($payload['lead_source_id']) ? (int) $payload['lead_source_id'] : null,
                'demo_date'           => $demoDateYmd ?: now()->toDateString(),
                'demo_time'           => $demoTimeStr ?: now()->format('H:i'),
                'customer_type'       => $payload['customer_type'] ?? null,
                'created_by'          => $currentUser->id,
                'assigned_by'         => !empty($payload['assigned_by']) ? (int) $payload['assigned_by'] : null,
                'sub_assigned_by'     => $isSalesTeam ? null : (!empty($payload['sub_assigned_by']) ? (int) $payload['sub_assigned_by'] : null),
                'status'              => $payload['status'] ?? 'Pending',
                'remarks'             => $payload['remarks'] ?? null,
                'custom_fields'       => $payload['custom_fields'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error('DemoProcess API store error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to create Demo Process: ' . $e->getMessage(),
            ], 500);
        }

        // Send notifications
        $this->sendDemoNotifications($demoProcess, 'created');

        $fresh = $demoProcess->fresh(['creator', 'assignedUser', 'subAssignedUser', 'leadSource', 'leadRequirement']);

        return response()->json([
            'status'  => true,
            'message' => 'Demo Process created successfully.',
            'data'    => $this->formatDemoProcessItem($fresh),
        ], 201);
    }

    /**
     * Get single Demo Process record details.
     * GET /api/v1/demo-processes/{id}
     */
    public function show($id, Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'demo-processes.view')) {
            return response()->json(['status' => false, 'message' => 'Access denied. You do not have permission to view Demo Process.'], 403);
        }

        $demoProcess = DemoProcess::forUser($currentUser)
            ->with(['creator', 'assignedUser', 'subAssignedUser', 'leadSource', 'leadRequirement'])
            ->find($id);

        if (!$demoProcess) {
            return response()->json([
                'status'  => false,
                'message' => 'Demo Process record not found or access denied.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $this->formatDemoProcessItem($demoProcess),
        ]);
    }

    /**
     * Get Demo Process record formatted for Edit.
     * GET /api/v1/demo-processes/edit/{id}
     */
    public function edit($id, Request $request): JsonResponse
    {
        return $this->show($id, $request);
    }

    /**
     * Update an existing Demo Process.
     * POST /api/v1/demo-processes/update/{id} (or PUT /api/v1/demo-processes/{id})
     */
    public function update(Request $request, $id): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'demo-processes.edit')) {
            return response()->json(['status' => false, 'message' => 'Access denied. You do not have permission to edit Demo Process.'], 403);
        }

        $demoProcess = DemoProcess::forUser($currentUser)->find($id);
        if (!$demoProcess) {
            return response()->json([
                'status'  => false,
                'message' => 'Demo Process record not found or access denied.',
            ], 404);
        }

        $payload = $this->normalizeDemoPayload($request, $demoProcess->status ?? 'Pending');

        $rules = [
            'customer_name'       => 'required|string|max:255',
            'customer_phone'      => 'required|string|max:30',
            'lead_requirement_id' => 'nullable|exists:lead_requirements,lead_requirements_id',
            'lead_source_id'      => 'nullable|exists:lead_sources,lead_sources_id',
            'demo_date'           => 'required|date',
            'demo_time'           => 'required|string|max:20',
            'customer_type'       => 'nullable|string|max:100',
            'assigned_by'         => 'nullable|exists:users,id',
            'sub_assigned_by'     => 'nullable|exists:users,id',
            'status'              => 'required|in:Pending,Finished',
            'remarks'             => 'nullable|string',
            'custom_fields'       => 'nullable|array',
        ];

        // Required custom fields validation
        $requiredCustomFields = DemoProcessCustomField::where('status', 1)->where('is_required', 'Yes')->get();
        $customAttributes = [];
        foreach ($requiredCustomFields as $rcf) {
            $rules["custom_fields.{$rcf->field_name}"] = 'required';
            $customAttributes["custom_fields.{$rcf->field_name}"] = $rcf->field_label;
        }

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('demo_process', $rules);
        $validator = Validator::make($payload, $rules);
        $validator->setAttributeNames($customAttributes);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $demoDateYmd = $this->parseDateYmd($payload['demo_date'] ?? null) ?? ($payload['demo_date'] ?? null);
        $demoTimeStr = substr(trim((string) ($payload['demo_time'] ?? '')), 0, 20);

        // Validate slot conflict (within 1 hour), excluding current demo
        $conflictingDemo = DemoProcess::findConflictingSlot($demoDateYmd, $demoTimeStr, (int) $id);
        if ($conflictingDemo) {
            $msg = 'A demo is already scheduled for this time. Please schedule the demo at least 1 hour later.';
            try {
                $currentUser->notify(new DemoProcessConflictNotification($demoDateYmd, $demoTimeStr, $conflictingDemo));
                $this->sendPushNotification(
                    $currentUser,
                    'Demo Slot Already Booked',
                    $msg,
                    ['type' => 'demo_conflict']
                );
            } catch (\Throwable $e) {
                Log::error('DemoProcessApiController: Error sending DemoProcessConflictNotification: ' . $e->getMessage());
            }

            return response()->json([
                'status'  => false,
                'message' => $msg,
                'errors'  => [
                    'demo_time' => [$msg],
                ],
            ], 422);
        }

        $oldStatus = $demoProcess->status;
        $newStatus = $payload['status'];
        $isSalesTeam = $this->isSalesTeamUser($currentUser);

        try {
            $demoProcess->update([
                'customer_name'       => trim((string) $payload['customer_name']),
                'customer_phone'      => trim((string) ($payload['customer_phone'] ?? $demoProcess->customer_phone ?? '')),
                'lead_requirement_id' => !empty($payload['lead_requirement_id']) ? (int) $payload['lead_requirement_id'] : null,
                'lead_source_id'      => !empty($payload['lead_source_id']) ? (int) $payload['lead_source_id'] : null,
                'demo_date'           => $demoDateYmd ?: $demoProcess->demo_date,
                'demo_time'           => $demoTimeStr ?: $demoProcess->demo_time,
                'customer_type'       => $payload['customer_type'] ?? null,
                'assigned_by'         => !empty($payload['assigned_by']) ? (int) $payload['assigned_by'] : null,
                'sub_assigned_by'     => $isSalesTeam ? $demoProcess->sub_assigned_by : (!empty($payload['sub_assigned_by']) ? (int) $payload['sub_assigned_by'] : null),
                'status'              => $newStatus,
                'remarks'             => $payload['remarks'] ?? null,
                'custom_fields'       => $payload['custom_fields'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error('DemoProcess API update error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update Demo Process: ' . $e->getMessage(),
            ], 500);
        }

        if ($oldStatus !== 'Finished' && $newStatus === 'Finished') {
            $this->sendDemoNotifications($demoProcess, 'finished');
        }

        $fresh = $demoProcess->fresh(['creator', 'assignedUser', 'subAssignedUser', 'leadSource', 'leadRequirement']);

        return response()->json([
            'status'  => true,
            'message' => 'Demo Process updated successfully.',
            'data'    => $this->formatDemoProcessItem($fresh),
        ]);
    }

    /**
     * Toggle or update Demo Process status (Pending / Finished).
     * POST /api/v1/demo-processes/change-status/{id}
     */
    public function changeStatus(Request $request, $id): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'demo-processes.edit')) {
            return response()->json(['status' => false, 'message' => 'Access denied. You do not have permission to edit Demo Process.'], 403);
        }

        $demoProcess = DemoProcess::forUser($currentUser)->find($id);
        if (!$demoProcess) {
            return response()->json([
                'status'  => false,
                'message' => 'Demo Process record not found or access denied.',
            ], 404);
        }

        $newStatus = $request->input('status');
        if (!in_array($newStatus, ['Pending', 'Finished'])) {
            $newStatus = ($demoProcess->status === 'Finished') ? 'Pending' : 'Finished';
        }

        $oldStatus = $demoProcess->status;
        $demoProcess->update(['status' => $newStatus]);

        if ($oldStatus !== 'Finished' && $newStatus === 'Finished') {
            $this->sendDemoNotifications($demoProcess, 'finished');
        }

        return response()->json([
            'status'     => true,
            'message'    => "Demo Process status updated to {$newStatus}.",
            'new_status' => $newStatus,
            'data'       => $this->formatDemoProcessItem($demoProcess->fresh(['creator', 'assignedUser', 'subAssignedUser', 'leadSource', 'leadRequirement'])),
        ]);
    }

    /**
     * Delete (soft-delete) a Demo Process record.
     * DELETE /api/v1/demo-processes/delete/{id} (or DELETE /api/v1/demo-processes/{id})
     */
    public function destroy($id, Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'demo-processes.delete')) {
            return response()->json(['status' => false, 'message' => 'Access denied. You do not have permission to delete Demo Process.'], 403);
        }

        $demoProcess = DemoProcess::forUser($currentUser)->find($id);
        if (!$demoProcess) {
            return response()->json([
                'status'  => false,
                'message' => 'Demo Process record not found or access denied.',
            ], 404);
        }

        $demoProcess->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Demo Process deleted successfully.',
        ]);
    }

    /**
     * Format a DemoProcess item consistently for API consumption.
     */
    private function formatDemoProcessItem(DemoProcess $dp): array
    {
        $tz = config('app.timezone', 'Asia/Kolkata');
        $reqName = $dp->leadRequirement ? $dp->leadRequirement->name : ($dp->leadSource ? $dp->leadSource->name : 'N/A');

        $formattedTime = $dp->demo_time;
        if (!empty($dp->demo_time)) {
            try {
                $formattedTime = Carbon::parse($dp->demo_time)->format('h:i A');
            } catch (\Exception $e) {}
        }

        return [
            'demo_process_id'     => (int) $dp->demo_process_id,
            'customer_name'       => $dp->customer_name,
            'customer_phone'      => $dp->customer_phone,
            'lead_source_id'      => $dp->lead_source_id ? (int) $dp->lead_source_id : null,
            'lead_source'         => $dp->leadSource ? $dp->leadSource->name : 'N/A',
            'lead_requirement_id' => $dp->lead_requirement_id ? (int) $dp->lead_requirement_id : null,
            'lead_requirement'    => $reqName,
            'product_name'        => $reqName,
            'demo_date'           => $dp->demo_date ? $dp->demo_date->format('Y-m-d') : null,
            'demo_date_formatted' => $dp->demo_date ? $dp->demo_date->format('d M Y') : 'N/A',
            'demo_time'           => $dp->demo_time,
            'demo_time_formatted' => $formattedTime,
            'customer_type'       => $dp->customer_type ?? 'N/A',
            'created_by'          => $dp->created_by ? (int) $dp->created_by : null,
            'creator_name'        => $dp->creator ? $dp->creator->name : 'N/A',
            'assigned_by'         => $dp->assigned_by ? (int) $dp->assigned_by : null,
            'assigned_user_name'  => $dp->assignedUser ? $dp->assignedUser->name : 'Unassigned',
            'sub_assigned_by'     => $dp->sub_assigned_by ? (int) $dp->sub_assigned_by : null,
            'sub_assigned_user_name' => $dp->subAssignedUser ? $dp->subAssignedUser->name : 'Unassigned',
            'status'              => $dp->status,
            'status_color'        => strtolower($dp->status) === 'finished' ? 'success' : 'warning',
            'remarks'             => $dp->remarks,
            'custom_fields'       => $dp->custom_fields ?? [],
            'created_at'          => $dp->created_at ? $dp->created_at->copy()->setTimezone($tz)->format('Y-m-d H:i:s') : null,
            'created_at_formatted'=> $dp->created_at ? $dp->created_at->copy()->setTimezone($tz)->format('d M Y, h:i A') : '',
        ];
    }

    /**
     * Send targeted notifications to involved users (creator, PM, Support, Super Admin).
     */
    private function sendDemoNotifications(DemoProcess $demoProcess, string $type)
    {
        try {
            $demoProcess->loadMissing('leadRequirement', 'leadSource', 'creator');

            $recipientIds = array_values(array_filter(array_unique([
                $demoProcess->created_by,
                $demoProcess->assigned_by,
                $demoProcess->sub_assigned_by,
                1, // Super Admin
            ])));

            $recipients = User::whereIn('id', $recipientIds)->get()->unique('id');

            foreach ($recipients as $recipient) {
                if ($type === 'created') {
                    $recipient->notify(new DemoProcessCreated($demoProcess));
                } elseif ($type === 'finished') {
                    $recipient->notify(new DemoProcessFinished($demoProcess));
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error sending demo process notifications: ' . $e->getMessage());
        }
    }

    /**
     * Check if user belongs to sales team role.
     */
    protected function isSalesTeamUser($user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user || $user->isSuperAdmin()) {
            return false;
        }

        return $user->hasRole('sales team') || $user->roles->contains(function ($r) {
            return strtolower($r->name) === 'sales team';
        });
    }

    /**
     * Normalize mobile app Demo Process payloads before validation and storage.
     */
    private function normalizeDemoPayload(Request $request, ?string $defaultStatus = 'Pending'): array
    {
        $payload = $request->all();

        $this->normalizeNullableFkIds($payload, ['lead_requirement_id', 'lead_source_id', 'assigned_by', 'sub_assigned_by']);
        $this->normalizeNullableScalars($payload, ['customer_type', 'remarks']);
        $this->normalizeDateFields($payload, ['demo_date']);

        if (isset($payload['demo_time']) && is_string($payload['demo_time'])) {
            $payload['demo_time'] = trim($payload['demo_time']);
        }

        if (!array_key_exists('status', $payload) || $payload['status'] === null || $payload['status'] === '') {
            if ($defaultStatus !== null) {
                $payload['status'] = $defaultStatus;
            }
        }
        $this->normalizeCaseInsensitiveEnum($payload, 'status', [
            'pending'   => 'Pending',
            'open'      => 'Pending',
            '0'         => 'Pending',
            'finished'  => 'Finished',
            'completed' => 'Finished',
            'done'      => 'Finished',
            '1'         => 'Finished',
        ]);

        if (isset($payload['custom_fields']) && is_string($payload['custom_fields'])) {
            $decoded = json_decode($payload['custom_fields'], true);
            $payload['custom_fields'] = is_array($decoded) ? $decoded : null;
        }
        if (!empty($payload['custom_fields']) && is_array($payload['custom_fields'])) {
            $dateFields = DemoProcessCustomField::where('status', 1)
                ->where('field_type', 'Date')
                ->pluck('field_name')
                ->all();
            $this->normalizeCustomFieldDateValues($payload, $dateFields);
        }

        return $payload;
    }
}
