<?php

namespace App\Http\Controllers;

use App\Models\DemoProcess;
use App\Models\DemoProcessCustomField;
use App\Models\LeadSetting;
use App\Models\LeadSource;
use App\Models\Customer;
use App\Models\LeadRequirement;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\DemoProcessCreated;
use App\Notifications\DemoProcessFinished;
use App\Notifications\DemoProcessConflictNotification;
use App\Traits\SendsPushNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class DemoProcessController extends Controller
{
    use SendsPushNotifications;

    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        $staffList = User::orderBy('name', 'asc')->get();

        // Product Managers & Support Team staff list
        $productManagers = User::whereHas('roles', function ($q) {
            $q->where('name', 'like', '%Product Manager%')
              ->orWhere('name', 'like', '%Super Admin%')
              ->orWhere('name', 'like', '%Admin%');
        })->orWhere('id', 1)->orderBy('name', 'asc')->get();

        if ($productManagers->isEmpty()) {
            $productManagers = $staffList;
        }

        $supportTeam = User::whereHas('roles', function ($q) {
            $q->where('name', 'like', '%Support%')
              ->orWhere('name', 'like', '%Product Manager%')
              ->orWhere('name', 'like', '%Super Admin%')
              ->orWhere('name', 'like', '%Admin%');
        })->orWhere('id', 1)->orderBy('name', 'asc')->get();

        if ($supportTeam->isEmpty()) {
            $supportTeam = $staffList;
        }

        $leadSources = LeadSource::orderBy('name', 'asc')->get();
        $user = Auth::user();
        $customers = Customer::forUser($user)->with('latestLead')->where('status', 1)->orderBy('name', 'asc')->get();
        $leadRequirements = LeadRequirement::orderBy('name', 'asc')->get();
        $customFields = DemoProcessCustomField::where('status', 1)->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->get();

        $setting = LeadSetting::getSettings();

        $standardFields = [
            'customer_name'   => 'Customer Name',
            'customer_phone'  => 'Phone Number',
            'lead_source'     => 'Lead Source',
            'lead_stage'      => 'Lead Stages',
            'lead_requirement'=> 'Lead Requirements',
            'lost_reason'     => 'Lost Reason',
            'demo_date'       => 'Demo Date',
            'demo_time'       => 'Demo Timing',
            'customer_type'   => 'Customer Type',
            'created_by'      => 'Created By (Sales)',
            'assigned_by'     => 'Assigned By (PM)',
            'sub_assigned_by' => 'Sub Assigned By (Support)',
            'status'          => 'Status',
            'remarks'         => 'Remarks',
            'created_at'      => 'Created Date',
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

        $savedColumns = $setting->demo_process_list_columns;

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

        $isSalesTeam = $this->isSalesTeamUser();

        return view('demo_processes.view', compact(
            'staffList',
            'productManagers',
            'supportTeam',
            'leadSources',
            'customers',
            'leadRequirements',
            'customFields',
            'visibleColumns',
            'isSalesTeam'
        ));
    }

    public function listData(Request $request = null)
    {
        $request = $request ?? request();
        $user = Auth::user();
        $query = DemoProcess::forUser($user);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->input('created_by'));
        }

        $filterType = $request->input('filter_type');
        $date       = $request->input('date');
        $month      = $request->input('month');
        $startDate  = $request->input('start_date');
        $endDate    = $request->input('end_date');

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
            if (!empty($startDate)) {
                $query->whereDate('created_at', '>=', $startDate);
            }
            if (!empty($endDate)) {
                $query->whereDate('created_at', '<=', $endDate);
            }
        }

        $demoProcesses = $query->with([
                'creator:id,name,email',
                'assignedUser:id,name,email',
                'subAssignedUser:id,name,email',
                'leadSource:lead_sources_id,name',
                'leadRequirement:lead_requirements_id,name'
            ])
            ->orderBy('demo_process_id', 'DESC')
            ->get();

        $data = $demoProcesses->map(function ($dp) {
            $reqName = $dp->leadRequirement ? $dp->leadRequirement->name : ($dp->leadSource ? $dp->leadSource->name : 'N/A');
            return [
                'demo_process_id' => $dp->demo_process_id,
                'customer_name'   => $dp->customer_name,
                'customer_phone'  => $dp->customer_phone,
                'lead_source_id'  => $dp->lead_source_id,
                'lead_source'     => $dp->leadSource ? $dp->leadSource->name : 'N/A',
                'lead_requirement_id' => $dp->lead_requirement_id,
                'lead_requirement'=> $reqName,
                'product_name'    => $reqName,
                'product_text'    => $reqName,
                'demo_date'       => $dp->demo_date ? $dp->demo_date->format('Y-m-d') : null,
                'demo_date_formatted' => $dp->demo_date ? $dp->demo_date->format('d/m/Y') : 'N/A',
                'demo_time'       => $dp->demo_time,
                'customer_type'   => $dp->customer_type ?? 'N/A',
                'created_by'      => $dp->created_by,
                'creator'         => $dp->creator,
                'assigned_by'     => $dp->assigned_by,
                'assigned_user'   => $dp->assignedUser,
                'sub_assigned_by' => $dp->sub_assigned_by,
                'sub_assigned_user' => $dp->subAssignedUser,
                'status'          => $dp->status,
                'remarks'         => $dp->remarks,
                'created_at'      => $dp->created_at ? $dp->created_at->format('d/m/Y H:i') : '',
                'custom_fields'   => $dp->custom_fields ?? [],
            ];
        });

        return response()->json([
            'status' => true,
            'data'   => $data,
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'customer_name'       => 'required|string|max:255',
            'customer_phone'      => 'required|string|max:30',
            'lead_requirement_id' => 'nullable|exists:lead_requirements,lead_requirements_id',
            'lead_source_id'      => 'nullable|exists:lead_sources,lead_sources_id',
            'demo_date'           => 'required|date|after_or_equal:today',
            'demo_time'           => 'required|string',
            'customer_type'       => 'nullable|string|max:100',
            'assigned_by'         => 'nullable|exists:users,id',
            'sub_assigned_by'     => 'nullable|exists:users,id',
            'remarks'             => 'nullable|string',
        ];

        $requiredCustomFields = DemoProcessCustomField::where('status', 1)->where('is_required', 'Yes')->get();
        $customAttributes = [];
        foreach ($requiredCustomFields as $rcf) {
            $rules["custom_fields.{$rcf->field_name}"] = 'required';
            $customAttributes["custom_fields.{$rcf->field_name}"] = $rcf->field_label;
        }

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('demo_process', $rules);
        $validator = Validator::make($request->all(), $rules);
        $validator->setAttributeNames($customAttributes);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Validate demo_time cannot be in the past if demo_date is today
        if ($request->input('demo_date') === date('Y-m-d')) {
            $currentTime = date('H:i');
            if ($request->input('demo_time') < $currentTime) {
                return response()->json([
                    'status' => false,
                    'errors' => [
                        'demo_time' => ['Demo timing cannot be in the past for today.']
                    ]
                ], 422);
            }
        }

        // Validate slot conflict (two staff cannot book conflicting slots within 1 hour)
        $conflictingDemo = DemoProcess::findConflictingSlot($request->input('demo_date'), $request->input('demo_time'));
        if ($conflictingDemo) {
            $msg = 'A demo is already scheduled for this time. Please schedule the demo at least 1 hour later.';
            $user = Auth::user();
            if ($user) {
                try {
                    $user->notify(new DemoProcessConflictNotification($request->input('demo_date'), $request->input('demo_time'), $conflictingDemo));
                    $this->sendPushNotification(
                        $user,
                        'Demo Slot Already Booked',
                        $msg,
                        ['type' => 'demo_conflict']
                    );
                } catch (\Throwable $e) {
                    Log::error('Error sending DemoProcessConflictNotification: ' . $e->getMessage());
                }
            }

            return response()->json([
                'status'  => false,
                'message' => $msg,
                'errors'  => [
                    'demo_time' => [$msg],
                ],
            ], 422);
        }

        $user = Auth::user();
        $isSalesTeam = $this->isSalesTeamUser($user);

        $leadReqId = $request->filled('lead_requirement_id') ? $request->input('lead_requirement_id') : null;
        if (!$leadReqId && $request->filled('customer_phone')) {
            $matchedLead = Lead::whereHas('customer', function ($q) use ($request) {
                $q->where('mobile', $request->input('customer_phone'));
            })->latest('lead_id')->first();
            if ($matchedLead && $matchedLead->lead_requirement_id) {
                $leadReqId = $matchedLead->lead_requirement_id;
            }
        }

        $demoProcess = DemoProcess::create([
            'customer_name'       => $request->input('customer_name'),
            'customer_phone'      => $request->input('customer_phone') ?? '',
            'lead_requirement_id' => $leadReqId,
            'lead_source_id'      => $request->filled('lead_source_id') ? $request->input('lead_source_id') : null,
            'demo_date'           => $request->input('demo_date') ?: now()->toDateString(),
            'demo_time'           => $request->input('demo_time') ?: now()->format('H:i'),
            'customer_type'       => $request->input('customer_type'),
            'created_by'          => $user->id,
            'assigned_by'         => $request->filled('assigned_by') ? $request->input('assigned_by') : null,
            'sub_assigned_by'     => $isSalesTeam ? null : ($request->filled('sub_assigned_by') ? $request->input('sub_assigned_by') : null),
            'status'              => 'Pending',
            'remarks'             => $request->input('remarks'),
            'custom_fields'       => $request->input('custom_fields'),
        ]);

        // Send Notifications to involved recipients
        $this->sendDemoNotifications($demoProcess, 'created');

        return response()->json([
            'status'  => true,
            'message' => 'Demo Process created successfully.',
            'data'    => $demoProcess,
        ]);
    }

    public function edit($id)
    {
        $user = Auth::user();
        $demoProcess = DemoProcess::forUser($user)->find($id);

        if (!$demoProcess) {
            return response()->json([
                'status'  => false,
                'message' => 'Demo Process record not found or access denied.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'demo_process_id'     => $demoProcess->demo_process_id,
                'customer_name'       => $demoProcess->customer_name,
                'customer_phone'      => $demoProcess->customer_phone,
                'lead_requirement_id' => $demoProcess->lead_requirement_id,
                'lead_source_id'      => $demoProcess->lead_source_id,
                'demo_date'           => $demoProcess->demo_date ? $demoProcess->demo_date->format('Y-m-d') : '',
                'demo_time'           => $demoProcess->demo_time,
                'customer_type'       => $demoProcess->customer_type,
                'assigned_by'         => $demoProcess->assigned_by,
                'sub_assigned_by'     => $demoProcess->sub_assigned_by,
                'status'              => $demoProcess->status,
                'remarks'             => $demoProcess->remarks,
                'custom_fields'       => $demoProcess->custom_fields ?? [],
            ],
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $demoProcess = DemoProcess::forUser($user)->find($id);

        if (!$demoProcess) {
            return response()->json([
                'status'  => false,
                'message' => 'Demo Process record not found or access denied.'
            ], 404);
        }

        $rules = [
            'customer_name'       => 'required|string|max:255',
            'customer_phone'      => 'required|string|max:30',
            'lead_requirement_id' => 'nullable|exists:lead_requirements,lead_requirements_id',
            'lead_source_id'      => 'nullable|exists:lead_sources,lead_sources_id',
            'demo_date'           => 'required|date',
            'demo_time'           => 'required|string',
            'customer_type'       => 'nullable|string|max:100',
            'assigned_by'         => 'nullable|exists:users,id',
            'sub_assigned_by'     => 'nullable|exists:users,id',
            'status'              => 'required|in:Pending,Finished',
            'remarks'             => 'nullable|string',
        ];

        $requiredCustomFields = DemoProcessCustomField::where('status', 1)->where('is_required', 'Yes')->get();
        $customAttributes = [];
        foreach ($requiredCustomFields as $rcf) {
            $rules["custom_fields.{$rcf->field_name}"] = 'required';
            $customAttributes["custom_fields.{$rcf->field_name}"] = $rcf->field_label;
        }

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('demo_process', $rules);
        $validator = Validator::make($request->all(), $rules);
        $validator->setAttributeNames($customAttributes);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        // Validate slot conflict (within 1 hour), excluding current demo
        $conflictingDemo = DemoProcess::findConflictingSlot($request->input('demo_date'), $request->input('demo_time'), (int) $id);
        if ($conflictingDemo) {
            $msg = 'A demo is already scheduled for this time. Please schedule the demo at least 1 hour later.';
            $user = Auth::user();
            if ($user) {
                try {
                    $user->notify(new DemoProcessConflictNotification($request->input('demo_date'), $request->input('demo_time'), $conflictingDemo));
                    $this->sendPushNotification(
                        $user,
                        'Demo Slot Already Booked',
                        $msg,
                        ['type' => 'demo_conflict']
                    );
                } catch (\Throwable $e) {
                    Log::error('Error sending DemoProcessConflictNotification: ' . $e->getMessage());
                }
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
        $newStatus = $request->input('status');





        $user = Auth::user();
        $isSalesTeam = $this->isSalesTeamUser($user);

        $demoProcess->update([
            'customer_name'       => $request->input('customer_name'),
            'customer_phone'      => $request->input('customer_phone') ?? ($demoProcess->customer_phone ?? ''),
            'lead_requirement_id' => $request->filled('lead_requirement_id') ? $request->input('lead_requirement_id') : null,
            'lead_source_id'      => $request->filled('lead_source_id') ? $request->input('lead_source_id') : null,
            'demo_date'           => $request->input('demo_date') ?: $demoProcess->demo_date,
            'demo_time'           => $request->input('demo_time') ?: $demoProcess->demo_time,
            'customer_type'       => $request->input('customer_type'),
            'assigned_by'         => $request->filled('assigned_by') ? $request->input('assigned_by') : null,
            'sub_assigned_by'     => $isSalesTeam ? $demoProcess->sub_assigned_by : ($request->filled('sub_assigned_by') ? $request->input('sub_assigned_by') : null),
            'status'              => $newStatus,
            'remarks'         => $request->input('remarks'),
            'custom_fields'   => $request->input('custom_fields'),
        ]);

        if ($oldStatus !== 'Finished' && $newStatus === 'Finished') {
            $this->sendDemoNotifications($demoProcess, 'finished');
        }

        return response()->json([
            'status'  => true,
            'message' => 'Demo Process updated successfully.',
            'data'    => $demoProcess,
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $user = Auth::user();
        $demoProcess = DemoProcess::forUser($user)->find($id);

        if (!$demoProcess) {
            return response()->json([
                'status'  => false,
                'message' => 'Demo Process record not found or access denied.'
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
        ]);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $demoProcess = DemoProcess::forUser($user)->find($id);

        if (!$demoProcess) {
            return response()->json([
                'status'  => false,
                'message' => 'Demo Process record not found or access denied.'
            ], 404);
        }

        $demoProcess->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Demo Process deleted successfully.'
        ]);
    }

    /**
     * Send targeted notifications to involved users (deduplicated)
     */
    private function sendDemoNotifications(DemoProcess $demoProcess, string $type)
    {
        $demoProcess->loadMissing('leadRequirement', 'leadSource', 'creator');

        $recipientIds = array_values(array_filter(array_unique([
            $demoProcess->created_by,
            $demoProcess->assigned_by,
            $demoProcess->sub_assigned_by,
            1, // Super Admin
        ])));

        $recipients = User::whereIn('id', $recipientIds)->get()->unique('id');

        $pushData = [
            'demo_process_id' => $demoProcess->demo_process_id,
            'id'              => $demoProcess->demo_process_id,
            'status'          => $demoProcess->status,
            'type'            => 'demo_process',
        ];
        $demoDate = $demoProcess->demo_date ? $demoProcess->demo_date->format('d/m/Y') : 'N/A';
        $demoTime = $demoProcess->demo_time ?? 'N/A';
        $creatorName = $demoProcess->creator ? $demoProcess->creator->name : 'Sales Staff';
        $products = $demoProcess->leadRequirement ? $demoProcess->leadRequirement->name : 'N/A';

        foreach ($recipients as $recipient) {
            if ($type === 'created') {
                $recipient->notify(new DemoProcessCreated($demoProcess));

                $this->sendPushNotification(
                    $recipient,
                    'Demo Process Created',
                    "New Demo Process for {$demoProcess->customer_name} ({$demoProcess->customer_phone}). Product: {$products}. Date: {$demoDate}, Timing: {$demoTime}. Created By: {$creatorName}.",
                    $pushData
                );
            } elseif ($type === 'finished') {
                $recipient->notify(new DemoProcessFinished($demoProcess));

                $this->sendPushNotification(
                    $recipient,
                    'Demo Process Finished',
                    "Demo for {$demoProcess->customer_name} has been completed successfully.",
                    $pushData
                );
            }
        }
    }

    /**
     * Check if user belongs to sales team role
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
}
