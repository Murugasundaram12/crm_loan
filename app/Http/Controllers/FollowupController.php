<?php

namespace App\Http\Controllers;

use App\Models\Followup;
use App\Models\FollowupReassignment;
use App\Models\Lead;
use App\Models\User;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FollowupController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        $user    = Auth::user();
        $isAdmin = $user && $user->isAdmin();

        $data['leads']       = Lead::forUser($user)->with('customer')->orderBy('lead_id', 'DESC')->get();
        $data['customers']   = \App\Models\Customer::forUser($user)->where('status', 1)->orderBy('name')->get();
        $data['leadSources'] = \App\Models\LeadSource::where('status', 1)->orderBy('name')->get();
        $scopedIds = $user ? $user->scopedStaffIds() : [$user->id];
        if ($scopedIds === null) {
            $data['allStaffs']       = User::staffOnly()->orderBy('name')->get();
            $data['staffs']          = User::staffOnly()->orderBy('name')->get();
            $data['availableStaffs'] = User::staffOnly()->availableForAssignment()->orderBy('name')->get();
        } else {
            $data['allStaffs']       = User::whereIn('id', $scopedIds)->orderBy('name')->get();
            $data['staffs']          = User::whereIn('id', $scopedIds)->orderBy('name')->get();
            $data['availableStaffs'] = User::whereIn('id', $scopedIds)->availableForAssignment()->orderBy('name')->get();
        }

        $customFields = \App\Models\FollowupCustomField::where('status', 1)->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();

        $standardFields = [
            'lead_info'          => 'Lead Info',
            'lead_source'        => 'Lead Source',
            'lead_stage'         => 'Lead Stages',
            'lead_requirement'   => 'Lead Requirements',
            'lost_reason'        => 'Lost Reason',
            'followup_type'      => 'Type',
            'duration'           => 'Duration',
            'next_followup_date' => 'Next Follow-up Date',
            'status'             => 'Status',
            'forward_to'         => 'Forward To',
            'created_by'         => 'Created By',
            'created_at'         => 'Created At',
            'remarks'            => 'Remarks',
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
        $savedColumns = $setting->followup_list_columns;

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

        return view('followups.view', $data);
    }

    public function listData(Request $request)
    {
        $user   = Auth::user();
        $today  = \Carbon\Carbon::today()->toDateString();

        $filterType = $request->input('filter_type', 'all');
        $staffId    = $request->input('staff_id', $request->input('created_by'));
        $customDate = $request->input('date');
        $month      = $request->input('month');
        $startDate  = $request->input('start_date');
        $endDate    = $request->input('end_date');

        $query = Followup::forUser($user)->with([
            'customer' => function ($customerQuery) use ($user) {
                $customerQuery->forUser($user)->select('customer_id', 'name', 'mobile', 'customer_type', 'lead_requirement_id', 'lead_stage_id');
            },
            'customer.leadRequirement:lead_requirements_id,name',
            'customer.leadStage:lead_stage_id,name',
            'lead' => function ($leadQuery) use ($user) {
                $leadQuery->forUser($user)->select('lead_id', 'lead_title', 'customer_id', 'lead_source_id', 'lead_stage_id', 'lead_requirement_id', 'lost_reason_id');
            },
            'lead.customer' => function ($customerQuery) use ($user) {
                $customerQuery->forUser($user)->select('customer_id', 'name', 'mobile');
            },
            'lead.leadSource:lead_sources_id,name',
            'lead.leadStage:lead_stage_id,name',
            'lead.leadRequirement:lead_requirements_id,name',
            'lead.lostReason:lost_reason_id,reason',
            'forwardToUser:id,name,is_on_leave',
            'creator:id,name'
        ]);

        if (!empty($staffId)) {
            $query->where(function ($q) use ($staffId) {
                $q->where('forward_to', $staffId)
                  ->orWhere('created_by', $staffId)
                  ->orWhereHas('lead', function ($lq) use ($staffId) {
                      $lq->where('assigned_to', $staffId)
                        ->orWhere('created_by', $staffId);
                  })
                  ->orWhereHas('customer', function ($cq) use ($staffId) {
                      $cq->where('created_by', $staffId)
                        ->orWhere('owner_by', $staffId)
                        ->orWhere('assign_by', $staffId);
                  });
            });
        }

        if ($request->filled('lead_id')) {
            $query->where('lead_id', $request->input('lead_id'));
        }

        if ($request->filled('customer_id')) {
            $custId = $request->input('customer_id');
            $query->where(function ($q) use ($custId) {
                $q->where('customer_id', $custId)
                  ->orWhereHas('lead', function ($lq) use ($custId) {
                      $lq->where('customer_id', $custId);
                  });
            });
        }

        if ($request->filled('lead_source_id')) {
            $query->whereHas('lead', function ($lq) use ($request) {
                $lq->where('lead_source_id', $request->input('lead_source_id'));
            });
        }

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('followup_status', $request->input('status'));
        }

        // Apply date / period filtering
        $hasExplicitStatus = $request->filled('status') && $request->input('status') !== '';
        if ($filterType === 'today') {
            $query->whereDate('next_followup_date', '=', $today);
            if (!$hasExplicitStatus) {
                $query->where('followup_status', 'Pending');
            }
        } elseif ($filterType === 'tomorrow' || $filterType === 'upcoming') {
            $query->whereDate('next_followup_date', '>', $today);
            if (!$hasExplicitStatus) {
                $query->where('followup_status', 'Pending');
            }
        } elseif ($filterType === 'overdue') {
            $query->whereDate('next_followup_date', '<', $today)
                  ->where('followup_status', 'Pending');
        } elseif ($filterType === 'daily' && !empty($customDate)) {
            $query->whereDate('next_followup_date', '=', $customDate);
        } elseif ($filterType === 'weekly') {
            $refDate = !empty($startDate) ? \Carbon\Carbon::parse($startDate) : \Carbon\Carbon::today();
            $query->whereBetween('next_followup_date', [
                $refDate->copy()->startOfWeek(),
                $refDate->copy()->endOfWeek(),
            ]);
        } elseif ($filterType === 'monthly' && !empty($month)) {
            [$year, $selectedMonth] = array_pad(explode('-', $month), 2, null);
            $query->whereYear('next_followup_date', $year ?: date('Y'))
                ->whereMonth('next_followup_date', $selectedMonth ?: date('m'));
        } elseif ($filterType === 'custom') {
            if (!empty($startDate)) {
                $query->whereDate('next_followup_date', '>=', $startDate);
            }
            if (!empty($endDate)) {
                $query->whereDate('next_followup_date', '<=', $endDate);
            }
        }

        $followups = $query->orderBy('next_followup_date', 'ASC')->get();

        // Calculate counts for tab badges and KPI cards
        $baseCountQuery = Followup::query()->forUser($user);
        if (!empty($staffId)) {
            $baseCountQuery->where(function ($q) use ($staffId) {
                $q->where('forward_to', $staffId)
                  ->orWhere('created_by', $staffId)
                  ->orWhereHas('lead', function ($lq) use ($staffId) {
                      $lq->where('assigned_to', $staffId)
                        ->orWhere('created_by', $staffId);
                  })
                  ->orWhereHas('customer', function ($cq) use ($staffId) {
                      $cq->where('created_by', $staffId)
                        ->orWhere('owner_by', $staffId)
                        ->orWhere('assign_by', $staffId);
                  });
            });
        }
        if ($request->filled('lead_id')) {
            $baseCountQuery->where('lead_id', $request->input('lead_id'));
        }
        if ($request->filled('customer_id')) {
            $custId = $request->input('customer_id');
            $baseCountQuery->where(function ($q) use ($custId) {
                $q->where('customer_id', $custId)
                  ->orWhereHas('lead', function ($lq) use ($custId) {
                      $lq->where('customer_id', $custId);
                  });
            });
        }
        if ($request->filled('lead_source_id')) {
            $baseCountQuery->whereHas('lead', function ($lq) use ($request) {
                $lq->where('lead_source_id', $request->input('lead_source_id'));
            });
        }
        if ($request->filled('status') && $request->input('status') !== '') {
            $baseCountQuery->where('followup_status', $request->input('status'));
        }

        $counts = [
            'all'      => (clone $baseCountQuery)->count(),
            'today'    => (clone $baseCountQuery)->whereDate('next_followup_date', '=', $today)->where('followup_status', 'Pending')->count(),
            'upcoming' => (clone $baseCountQuery)->whereDate('next_followup_date', '>', $today)->where('followup_status', 'Pending')->count(),
            'overdue'  => (clone $baseCountQuery)->whereDate('next_followup_date', '<', $today)->where('followup_status', 'Pending')->count(),
        ];

        $totalFollowups    = (clone $baseCountQuery)->count();
        $staffCreatedCount = (clone $baseCountQuery)->whereNotNull('created_by')->count();

        return response()->json([
            'status'              => true,
            'counts'              => $counts,
            'total_followups'     => $totalFollowups,
            'staff_created_count' => $staffCreatedCount,
            'data'                => $followups
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'lead_id'            => ['nullable', 'exists:leads,lead_id'],
            'customer_id'        => ['nullable', 'exists:customers,customer_id'],
            'followup_type'      => ['required', 'string', 'max:100'],
            'duration'           => ['nullable', 'string', 'max:100'],
            'remarks'            => ['nullable', 'string'],
            'next_followup_date' => ['nullable', 'date'],
            'followup_status'    => ['required', 'in:Pending,Completed,Cancelled'],
            'forward_to'         => ['nullable', 'exists:users,id'],
        ];

        if ($request->input('followup_type') === 'Call') {
            $rules['duration'] = ['required', 'string', 'max:100'];
        }

        [$cfRules, $cfAttributes] = $this->getCustomFieldsRules();
        $rules = \App\Models\LeadSetting::applyStaticFieldRules('followup', array_merge($rules, $cfRules));

        $validated = $request->validate($rules, [
            'duration.required' => 'Duration is required when Follow-up Type is Call.'
        ], $cfAttributes);

        $user = Auth::user();
        $lead = !empty($validated['lead_id'])
            ? Lead::forUser($user)->find($validated['lead_id'])
            : null;
        if (!empty($validated['lead_id']) && !$lead) {
            return response()->json(['status' => false, 'message' => 'Lead not found.'], 404);
        }
        if (!empty($validated['customer_id']) && !Customer::forUser($user)->where('customer_id', $validated['customer_id'])->exists()) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        if (!empty($validated['forward_to'])) {
            $forwardUser = User::find($validated['forward_to']);
            if ($forwardUser && $forwardUser->is_on_leave) {
                return response()->json([
                    'status' => false,
                    'message' => 'The given data was invalid.',
                    'errors' => [
                        'forward_to' => ['Selected staff member is currently on leave.']
                    ]
                ], 422);
            }
        }

        $validated['followup_type'] = $validated['followup_type'] ?? 'Call';
        $validated['followup_status'] = $validated['followup_status'] ?? 'Pending';
        if ($validated['followup_type'] !== 'Call') {
            $validated['duration'] = null;
        }

        if (empty($validated['customer_id']) && !empty($validated['lead_id'])) {
            $validated['customer_id'] = $lead?->customer_id;
        }

        $validated['created_by'] = Auth::id();
        $validated['custom_fields'] = $this->processCustomFieldsPayload($request->input('custom_fields', []));

        $followup = Followup::create($validated);

        if (!empty($validated['next_followup_date'])) {
            if (!empty($validated['lead_id'])) {
                Lead::forUser($user)->where('lead_id', $validated['lead_id'])->update([
                    'next_followup_date' => $validated['next_followup_date']
                ]);
            }
            if (!empty($validated['customer_id'])) {
                $cust = Customer::forUser($user)->find($validated['customer_id']);
                if ($cust) {
                    $cFields = $cust->custom_fields ?? [];
                    $cFields['followup_date'] = Carbon::parse($validated['next_followup_date'])->format('Y-m-d');
                    $cust->custom_fields = $cFields;
                    $cust->save();
                }
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Follow-up created successfully.',
            'data'    => $followup
        ]);
    }

    public function edit($id)
    {
        $user = Auth::user();
        $followup = Followup::forUser($user)->with([
            'customer' => function ($customerQuery) use ($user) {
                $customerQuery->forUser($user);
            },
            'lead' => function ($leadQuery) use ($user) {
                $leadQuery->forUser($user);
            },
            'lead.customer' => function ($customerQuery) use ($user) {
                $customerQuery->forUser($user);
            },
            'forwardToUser',
            'creator',
        ])->find($id);
        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $followup
        ]);
    }

    public function update(Request $request, $id)
    {
        $followup = Followup::forUser(Auth::user())->find($id);
        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.'
            ], 404);
        }

        $rules = [
            'lead_id'            => ['nullable', 'exists:leads,lead_id'],
            'customer_id'        => ['nullable', 'exists:customers,customer_id'],
            'followup_type'      => ['required', 'string', 'max:100'],
            'duration'           => ['nullable', 'string', 'max:100'],
            'remarks'            => ['nullable', 'string'],
            'next_followup_date' => ['nullable', 'date'],
            'followup_status'    => ['required', 'in:Pending,Completed,Cancelled'],
            'forward_to'         => ['nullable', 'exists:users,id'],
        ];

        if ($request->input('followup_type') === 'Call') {
            $rules['duration'] = ['required', 'string', 'max:100'];
        }

        [$cfRules, $cfAttributes] = $this->getCustomFieldsRules();
        $rules = \App\Models\LeadSetting::applyStaticFieldRules('followup', array_merge($rules, $cfRules));

        $validated = $request->validate($rules, [
            'duration.required' => 'Duration is required when Follow-up Type is Call.'
        ], $cfAttributes);

        $user = Auth::user();
        if (!empty($validated['lead_id']) && !Lead::forUser($user)->where('lead_id', $validated['lead_id'])->exists()) {
            return response()->json(['status' => false, 'message' => 'Lead not found.'], 404);
        }
        if (!empty($validated['customer_id']) && !Customer::forUser($user)->where('customer_id', $validated['customer_id'])->exists()) {
            return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
        }

        if (!empty($validated['forward_to'])) {
            $forwardUser = User::find($validated['forward_to']);
            if ($forwardUser && $forwardUser->is_on_leave) {
                return response()->json([
                    'status' => false,
                    'message' => 'The given data was invalid.',
                    'errors' => [
                        'forward_to' => ['Selected staff member is currently on leave.']
                    ]
                ], 422);
            }
        }

        $validated['followup_type'] = $validated['followup_type'] ?? 'Call';
        $validated['followup_status'] = $validated['followup_status'] ?? 'Pending';
        if ($validated['followup_type'] !== 'Call') {
            $validated['duration'] = null;
        }

        $validated['custom_fields'] = $this->processCustomFieldsPayload($request->input('custom_fields', []));

        $followup->update($validated);

        if (!empty($validated['next_followup_date'])) {
            if (!empty($validated['lead_id'])) {
                Lead::forUser($user)->where('lead_id', $validated['lead_id'])->update([
                    'next_followup_date' => $validated['next_followup_date']
                ]);
            }
            $targetCustId = $followup->customer_id ?? (!empty($validated['lead_id']) ? Lead::forUser($user)->where('lead_id', $validated['lead_id'])->value('customer_id') : null);
            if ($targetCustId) {
                $cust = Customer::forUser($user)->find($targetCustId);
                if ($cust) {
                    $cFields = $cust->custom_fields ?? [];
                    $cFields['followup_date'] = Carbon::parse($validated['next_followup_date'])->format('Y-m-d');
                    $cust->custom_fields = $cFields;
                    $cust->save();
                }
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Follow-up updated successfully.',
            'data'    => $followup
        ]);
    }

    public function destroy($id)
    {
        $followup = Followup::forUser(Auth::user())->find($id);
        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.'
            ], 404);
        }

        $followup->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Follow-up deleted successfully.'
        ]);
    }

    public function changeStatus(Request $request, $id)
    {
        $user = Auth::user();
        $followup = Followup::forUser($user)->find($id);
        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.'
            ], 404);
        }

        $validated = $request->validate([
            'followup_status'    => ['nullable', 'in:Pending,Completed,Cancelled'],
            'next_followup_date' => ['nullable', 'date'],
            'next_remarks'       => ['nullable', 'string'],
        ]);

        $nextFollowup = null;

        DB::transaction(function () use ($request, $validated, $followup, $user, &$nextFollowup) {
            $status = $validated['followup_status'] ?? $request->input('followup_status');
            if (in_array($status, ['Pending', 'Completed', 'Cancelled'], true)) {
                $followup->followup_status = $status;
            } else {
                $followup->followup_status = $followup->followup_status === 'Completed' ? 'Pending' : 'Completed';
            }
            $followup->save();

            if ($followup->followup_status === 'Completed' && !empty($validated['next_followup_date'])) {
                $nextDt = Carbon::parse($validated['next_followup_date'])->format('Y-m-d H:i:s');
                $nextRemarks = trim((string) ($validated['next_remarks'] ?? ''));

                // Idempotency guard: avoid duplicate Pending follow-up on retry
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
     * Requirement 1: Get today's and overdue pending follow-ups for logged-in staff member
     */
    public function getTodayReminders(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => false, 'count' => 0, 'data' => [], 'overdue_count' => 0, 'overdue_data' => []]);
        }

        $today = \Carbon\Carbon::today()->toDateString();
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
            'forwardToUser:id,name',
            'creator:id,name'
        ];

        $followups = Followup::forUser($user)->with($relations)
            ->where('followup_status', 'Pending')
            ->whereDate('next_followup_date', '=', $today)
            ->orderBy('next_followup_date', 'ASC')
            ->get();

        $overdueFollowups = Followup::forUser($user)->with($relations)
            ->where('followup_status', 'Pending')
            ->whereDate('next_followup_date', '<', $today)
            ->orderBy('next_followup_date', 'ASC')
            ->get();

        return response()->json([
            'status'        => true,
            'count'         => $followups->count(),
            'data'          => $followups,
            'overdue_count' => $overdueFollowups->count(),
            'overdue_data'  => $overdueFollowups,
        ]);
    }

    /**
     * Chronological follow-up history for a customer or lead.
     */
    public function history(Request $request)
    {
        $user = Auth::user();
        $query = Followup::forUser($user)->with([
            'creator:id,name',
            'forwardToUser:id,name',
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
            'status' => true,
            'data'   => $history,
        ]);
    }

    /**
     * Requirement 2: Reassign a follow-up assigned to staff on leave
     */
    public function reassign(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user || (!$user->can('followups.reassign') && !$user->isSuperAdmin() && !$user->isBankManager())) {
            return response()->json([
                'status'  => false,
                'message' => 'You do not have permission to reassign follow-ups.'
            ], 403);
        }

        $followup = Followup::forUser($user)->find($id);
        if (!$followup) {
            return response()->json([
                'status'  => false,
                'message' => 'Follow-up not found.'
            ], 404);
        }

        $request->validate([
            'new_staff_id' => ['required', 'exists:users,id'],
            'notes'        => ['nullable', 'string', 'max:500'],
        ]);

        $scopedIds = $user->scopedStaffIds();
        if ($scopedIds !== null && !in_array((int) $request->new_staff_id, $scopedIds, true)) {
            return response()->json([
                'status'  => false,
                'message' => 'You can only reassign follow-ups within your authorized branch or team.'
            ], 403);
        }

        $newStaff = User::find($request->new_staff_id);
        if (!$newStaff || $newStaff->is_on_leave) {
            return response()->json([
                'status'  => false,
                'message' => 'Cannot reassign follow-up to a staff member who is currently on leave.'
            ], 422);
        }

        $previousStaffId = $followup->forward_to ?? $followup->created_by ?? Auth::id();

        if ((int)$previousStaffId === (int)$newStaff->id) {
            return response()->json([
                'status'  => false,
                'message' => 'The follow-up is already assigned to this staff member.'
            ], 422);
        }

        // Store reassignment history
        FollowupReassignment::create([
            'followup_id'       => $followup->followups_id,
            'previous_staff_id' => $previousStaffId,
            'new_staff_id'      => $newStaff->id,
            'reassigned_by'     => Auth::id(),
            'notes'             => $request->notes ?? 'Reassigned due to staff leave',
        ]);

        // Update assignment on followup
        $followup->forward_to = $newStaff->id;
        $followup->save();

        return response()->json([
            'status'  => true,
            'message' => 'Follow-up reassigned successfully to ' . $newStaff->name . '.'
        ]);
    }

    /**
     * Requirement 2: Audit Trail History of Reassignments
     */
    public function reassignmentHistory(Request $request)
    {
        $history = FollowupReassignment::with([
            'followup.lead.customer',
            'previousStaff:id,name',
            'newStaff:id,name',
            'reassignedBy:id,name'
        ])
        ->orderBy('id', 'DESC')
        ->get();

        return response()->json([
            'status' => true,
            'data'   => $history
        ]);
    }

    /**
     * Requirement 2: Get pending today's followups for staff on leave
     */
    public function getLeaveStaffFollowups(Request $request, $staffId)
    {
        $today = date('Y-m-d');
        $staff = User::find($staffId);

        if (!$staff) {
            return response()->json(['status' => false, 'message' => 'Staff not found.'], 404);
        }

        $followups = Followup::with([
            'lead:lead_id,lead_title,customer_id',
            'lead.customer:customer_id,name,mobile',
            'forwardToUser:id,name',
            'creator:id,name'
        ])
        ->where('followup_status', 'Pending')
        ->whereDate('next_followup_date', $today)
        ->where(function ($q) use ($staffId) {
            $q->where('forward_to', $staffId)
              ->orWhere(function ($q2) use ($staffId) {
                  $q2->whereNull('forward_to')
                     ->where('created_by', $staffId);
              });
        })
        ->get();

        return response()->json([
            'status' => true,
            'staff'  => $staff,
            'data'   => $followups
        ]);
    }

    private function getCustomFieldsRules()
    {
        $customFields = \App\Models\FollowupCustomField::where('status', 1)->get();
        $rules = [];
        $attributes = [];

        foreach ($customFields as $cf) {
            $key = 'custom_fields.' . $cf->field_name;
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

            $rules[$key] = $fieldRules;
            $attributes[$key] = $cf->field_label;
        }

        return [$rules, $attributes];
    }

    private function processCustomFieldsPayload(array $customFieldsData = [])
    {
        $allFields = \App\Models\FollowupCustomField::where('status', 1)->get();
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
