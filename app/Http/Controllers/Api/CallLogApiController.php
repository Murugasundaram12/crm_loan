<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallLog;
use App\Models\CallRecording;
use App\Models\Customer;
use App\Models\DailyLearning;
use App\Models\Dealer;
use App\Models\Followup;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\PendingWork;
use App\Models\Proposal;
use App\Models\CreditRequest;
use App\Models\DemoProcess;
use App\Models\User;
use App\Traits\HasApiPermissionCheck;
use App\Traits\NormalizesApiPayload;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CallLogApiController extends Controller
{
    use HasApiPermissionCheck, NormalizesApiPayload;

    /**
     * Get list of call logs formatted with mobile parameters.
     * GET /api/v1/call-logs
     */
    public function index(Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'call-logs.view')) {
            return $this->permissionDeniedResponse('Call Logs module');
        }

        $query = CallLog::forUser($currentUser)
            ->with(['customer', 'dealer:id,name,owner_name,mobile,dealer_type', 'followup', 'lead', 'user', 'toUser', 'recording']);

        // Filter by call_category (customer / staff / dealer)
        if ($request->filled('call_category')) {
            $cat = strtolower(trim((string) $request->input('call_category')));
            if ($cat === 'dealer') {
                $query->whereNotNull('dealer_id');
            } elseif ($cat === 'customer') {
                $query->where('call_category', 'customer');
                // Exclude dealer calls from Customer/Lead list unless dealer_id or call_for=dealer is explicitly requested
                if (!$request->filled('dealer_id') && strtolower(trim((string) $request->input('call_for', ''))) !== 'dealer') {
                    $query->whereNull('dealer_id');
                }
            } elseif ($cat === 'staff') {
                $query->where('call_category', 'staff');
            }
        }

        // Filter by call_for (dealer / lead)
        if ($request->filled('call_for')) {
            $callFor = strtolower(trim((string) $request->input('call_for')));
            if ($callFor === 'dealer') {
                $query->whereNotNull('dealer_id');
            } elseif ($callFor === 'lead') {
                $query->whereNull('dealer_id');
            }
        }

        // Filter by dealer_id
        if ($request->filled('dealer_id')) {
            $dDigits = preg_replace('/\D/', '', (string) $request->input('dealer_id'));
            if (!empty($dDigits) && (int) $dDigits > 0) {
                $query->where('dealer_id', (int) $dDigits);
            }
        }

        // Filter by phone number
        if ($request->filled('phone_number') || $request->filled('phone')) {
            $phone = trim($request->input('phone_number') ?? $request->input('phone'));
            $query->where('phone', 'LIKE', "%{$phone}%");
        }

        // Filter by customer
        if ($request->filled('customer_id')) {
            $rawCustId = trim((string) $request->input('customer_id'));
            $lowerCust = strtolower($rawCustId);
            if ($rawCustId !== '0' && $lowerCust !== 'null' && $lowerCust !== 'undefined') {
                $cleanCustId = preg_replace('/\D/', '', $rawCustId);
                $query->where(function ($q) use ($rawCustId, $cleanCustId) {
                    $q->where('customer_code', $rawCustId);
                    if (!empty($cleanCustId) && (int) $cleanCustId > 0) {
                        $q->orWhere('customer_id', (int) $cleanCustId);
                    }
                });
            }
        }

        // Filter by lead
        if ($request->filled('lead_id')) {
            $rawLeadId = trim((string) $request->input('lead_id'));
            $cleanLeadId = preg_replace('/\D/', '', $rawLeadId);
            if (!empty($cleanLeadId) && (int) $cleanLeadId > 0) {
                $query->where('lead_id', (int) $cleanLeadId);
            }
        }

        // Filter by status
        if ($request->filled('status') || $request->filled('call_status')) {
            $status = trim((string) ($request->input('status') ?? $request->input('call_status')));
            $lowerStatus = strtolower($status);
            if ($status !== '' && $lowerStatus !== 'all' && $lowerStatus !== 'null') {
                $query->where('call_status', $status);
            }
        }

        // Filter by search query
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('phone', 'LIKE', "%{$search}%")
                    ->orWhere('customer_name', 'LIKE', "%{$search}%")
                    ->orWhere('customer_code', 'LIKE', "%{$search}%")
                    ->orWhere('notes', 'LIKE', "%{$search}%");
            });
        }

        // Date range filters (support start_date/end_date, from_date/to_date, date, or month)
        $date = $this->parseDateYmd($request->input('date'));
        $monthMeta = $this->parseMonthFilter($request->input('month'));
        $startDate = $this->parseDateYmd($request->input('start_date') ?? $request->input('from_date'));
        $endDate = $this->parseDateYmd($request->input('end_date') ?? $request->input('to_date'));

        if ($startDate && $endDate) {
            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
            $query->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('call_start_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                    ->orWhereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            });
        } elseif ($date) {
            $query->where(function ($q) use ($date) {
                $q->whereDate('call_start_time', $date)
                    ->orWhereDate('created_at', $date);
            });
        } elseif ($monthMeta) {
            $y = $monthMeta['year'];
            $m = $monthMeta['month'];
            $query->where(function ($q) use ($y, $m) {
                $q->where(function ($sub) use ($y, $m) {
                    $sub->whereYear('call_start_time', $y)->whereMonth('call_start_time', $m);
                })->orWhere(function ($sub) use ($y, $m) {
                    $sub->whereYear('created_at', $y)->whereMonth('created_at', $m);
                });
            });
        }

        $perPage = max(1, min((int) ($request->input('per_page', 15)), 100));
        $paginated = $query->orderBy('call_id', 'desc')->paginate($perPage);

        // Transform items to match the exact mobile parameters
        $paginated->getCollection()->transform(function ($item) {
            return $this->formatCallLogItem($item);
        });

        return response()->json([
            'status' => true,
            'data' => $paginated,
        ]);
    }

    /**
     * Store a call log / call recording with mobile parameters.
     * POST /api/v1/call-logs (and POST /api/v1/call-recordings)
     */
    public function store(Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'call-logs.create')) {
            return $this->permissionDeniedResponse('record Call Log');
        }

        $validator = Validator::make($request->all(), [
            'lead_id' => ['nullable'],
            'dealer_id' => ['nullable'],
            'phone_number' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'call_start_time' => ['nullable'],
            'call_end_time' => ['nullable'],
            'call_duration' => ['nullable', 'string', 'max:50'],
            'duration' => ['nullable', 'string', 'max:50'],
            'customer_id' => ['nullable'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'followup_id' => ['nullable'],
            'followup_date' => ['nullable'],
            'followuo_date' => ['nullable'],
            'next_followup_date' => ['nullable'],
            'followup_type' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string'],
            'remark' => ['nullable', 'string'],
            'forward_to' => ['nullable'],
            'followup_status' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:100'],
            'call_status' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'call_type' => ['nullable', 'string', 'max:50'],
            'recording_file' => $request->hasFile('recording_file')
                ? ['nullable', 'file', 'max:20480', 'mimes:mp3,mpeg,mpga,mp4,wav,m4a,ogg,aac,webm,flac,amr,3gp']
                : ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'client_call_id' => ['nullable', 'string', 'max:120'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $idempotencyKey = trim((string) ($request->header('Idempotency-Key') ?: $request->input('idempotency_key') ?: $request->input('client_call_id') ?: ''));
        if ($idempotencyKey !== '') {
            $cacheKey = 'call_log_idem_' . $currentUser->id . '_' . sha1($idempotencyKey);
            $existingCallId = \Illuminate\Support\Facades\Cache::get($cacheKey);
            if ($existingCallId) {
                $existingLog = CallLog::with(['customer', 'followup', 'recording', 'user'])->find($existingCallId);
                if ($existingLog) {
                    return response()->json([
                        'status' => true,
                        'message' => 'Call log already recorded (idempotent replay).',
                        'duplicate_prevented' => true,
                        'data' => $this->formatCallLogItem($existingLog),
                    ], 200);
                }
            }
        }

        $phoneNumber = trim((string) ($request->input('phone_number') ?? $request->input('phone')));
        if (empty($phoneNumber)) {
            return response()->json([
                'status' => false,
                'message' => 'Phone number is required.',
                'errors' => ['phone_number' => ['The phone number field is required.']]
            ], 422);
        }

        // Parse Start & End Times
        $tz = config('app.timezone', 'Asia/Kolkata');
        $startTime = $this->parseDateTimeYmdHis($request->input('call_start_time'));
        $endTime = $this->parseDateTimeYmdHis($request->input('call_end_time'));

        // Duration calculation or assignment
        $duration = $request->input('call_duration') ?? $request->input('duration');
        if (is_string($duration) && in_array(strtolower(trim($duration)), ['', 'null', 'undefined'], true)) {
            $duration = null;
        }
        if (empty($duration) && $startTime && $endTime) {
            try {
                $s = Carbon::parse($startTime, $tz);
                $e = Carbon::parse($endTime, $tz);
                $diffSec = max(0, $s->diffInSeconds($e));
                $duration = $diffSec >= 3600
                    ? sprintf('%02d:%02d:%02d', intdiv($diffSec, 3600), intdiv($diffSec % 3600, 60), $diffSec % 60)
                    : gmdate('i:s', $diffSec);
            } catch (\Throwable $e) {
            }
        }

        $leadId = null;
        $customerId = null;
        $customerCode = null;
        $rawCustName = $request->input('customer_name');
        $customerName = (is_string($rawCustName) && !in_array(strtolower(trim($rawCustName)), ['null', 'undefined'], true))
            ? trim($rawCustName)
            : '';
        $followupId = null;
        $followupCode = null;
        $followupDate = null;

        // 1. Parse Followup ID & Followup Code (if calling from Follow-ups Page)
        $rawFollowupId = $request->input('followup_id');
        if (is_string($rawFollowupId) && in_array(strtolower(trim($rawFollowupId)), ['', '0', 'fol_0', 'null', 'undefined'], true)) {
            $rawFollowupId = null;
        }
        $followupCode = !empty($rawFollowupId) ? (string) $rawFollowupId : null;

        if (!empty($rawFollowupId)) {
            $fDigits = preg_replace('/\D/', '', (string) $rawFollowupId);
            if (!empty($fDigits) && (int) $fDigits > 0) {
                $foundFoll = Followup::with('lead.customer')->find((int) $fDigits);
                if ($foundFoll) {
                    $followupId = $foundFoll->followups_id;
                    if (empty($leadId) && !empty($foundFoll->lead_id)) {
                        $leadId = $foundFoll->lead_id;
                    }
                    if (empty($customerId) && !empty($foundFoll->lead?->customer_id)) {
                        $customerId = $foundFoll->lead->customer_id;
                        $customerCode = "CUST_{$customerId}";
                    }
                    if (empty($customerName) && !empty($foundFoll->lead?->customer?->name)) {
                        $customerName = $foundFoll->lead->customer->name;
                    }
                    if (empty($followupDate) && !empty($foundFoll->next_followup_date)) {
                        $followupDate = $this->parseDateYmd($foundFoll->next_followup_date);
                    }
                }
            }
        }

        // 2. Parse Lead ID & Lead Code (if calling from Leads Page)
        $rawLeadId = $request->input('lead_id');
        if (!empty($rawLeadId) && empty($leadId)) {
            $lDigits = preg_replace('/\D/', '', (string) $rawLeadId);
            if (!empty($lDigits) && (int) $lDigits > 0) {
                $foundLead = Lead::with('customer')->find((int) $lDigits);
                if ($foundLead) {
                    $leadId = $foundLead->lead_id;
                    if (empty($customerId) && !empty($foundLead->customer_id)) {
                        $customerId = $foundLead->customer_id;
                        $customerCode = "CUST_{$foundLead->customer_id}";
                    }
                    if (empty($customerName) && !empty($foundLead->customer?->name)) {
                        $customerName = $foundLead->customer->name;
                    }
                }
            }
        }

        // 2b. Parse Dealer ID (if calling a Dealer)
        $dealerId = null;
        $rawDealerId = $request->input('dealer_id');
        if (!empty($rawDealerId)) {
            $dDigits = preg_replace('/\D/', '', (string) $rawDealerId);
            if (!empty($dDigits) && (int) $dDigits > 0) {
                $foundDealer = Dealer::find((int) $dDigits);
                if ($foundDealer) {
                    $dealerId = $foundDealer->id;
                    if (empty($customerCode)) {
                        $customerCode = "DLR_{$foundDealer->id}";
                    }
                    if (empty($customerName)) {
                        $customerName = $foundDealer->name;
                    }
                }
            }
        }

        // 3. Parse Customer ID & Customer Code (if calling from Customers Page)
        $rawCustomerId = $request->input('customer_id');
        if (!empty($rawCustomerId)) {
            $digitsOnly = preg_replace('/\D/', '', (string) $rawCustomerId);
            if (!empty($digitsOnly) && (int) $digitsOnly > 0) {
                $foundCust = Customer::find((int) $digitsOnly);
                if ($foundCust) {
                    $customerId = $foundCust->customer_id;
                    $customerCode = "CUST_{$foundCust->customer_id}";
                    if (empty($customerName)) {
                        $customerName = $foundCust->name;
                    }
                }
            }
        }

        // Fallback: If customer not resolved by ID, attempt lookup by phone number (skip for explicit dealer calls)
        if (!$dealerId && !$customerId && !empty($phoneNumber)) {
            $cleanPhone = preg_replace('/[^\d+]/', '', $phoneNumber);
            $last10 = substr(preg_replace('/\D/', '', $cleanPhone), -10);
            if (!empty($last10)) {
                $foundByPhone = Customer::where(function ($q) use ($last10) {
                    $q->where('mobile', 'LIKE', "%{$last10}%")
                      ->orWhere('alternate_mobile', 'LIKE', "%{$last10}%");
                })->first();
                if ($foundByPhone) {
                    $customerId = $foundByPhone->customer_id;
                    if (empty($customerCode)) {
                        $customerCode = "CUST_{$foundByPhone->customer_id}";
                    }
                    if (empty($customerName)) {
                        $customerName = $foundByPhone->name;
                    }
                }
            }
        }

        // 4. Auto-resolve Lead ID from customer_id if lead_id was not explicitly sent (skip for dealer calls)
        if (empty($dealerId) && empty($leadId) && !empty($customerId)) {
            $customerLead = Lead::where('customer_id', $customerId)
                ->whereHas('followups')
                ->orderBy('lead_id', 'desc')
                ->first()
                ?? Lead::where('customer_id', $customerId)
                ->orderBy('lead_id', 'desc')
                ->first();
            if ($customerLead) {
                $leadId = $customerLead->lead_id;
            }
        }

        // 4b. Fallback: If leadId is still empty, check if customer_name or phone_number matches a customer who has leads
        if (empty($dealerId) && empty($leadId)) {
            if (!empty($customerName)) {
                $matchedByName = Customer::where('name', 'LIKE', "%{$customerName}%")
                    ->whereHas('leads')
                    ->first();
                if ($matchedByName) {
                    $customerLead = Lead::where('customer_id', $matchedByName->customer_id)
                        ->whereHas('followups')
                        ->orderBy('lead_id', 'desc')
                        ->first()
                        ?? Lead::where('customer_id', $matchedByName->customer_id)
                        ->orderBy('lead_id', 'desc')
                        ->first();
                    if ($customerLead) {
                        $leadId = $customerLead->lead_id;
                        $customerId = $matchedByName->customer_id;
                        $customerCode = "CUST_{$matchedByName->customer_id}";
                        $customerName = $matchedByName->name;
                    }
                }
            }

            if (empty($leadId) && !empty($phoneNumber)) {
                $cleanPhone = preg_replace('/[^\d+]/', '', $phoneNumber);
                $last10 = substr(preg_replace('/\D/', '', $cleanPhone), -10);
                if (!empty($last10)) {
                    $matchedByPhone = Customer::where(function ($q) use ($last10) {
                        $q->where('mobile', 'LIKE', "%{$last10}%")
                          ->orWhere('alternate_mobile', 'LIKE', "%{$last10}%");
                    })->whereHas('leads')->first();
                    if ($matchedByPhone) {
                        $customerLead = Lead::where('customer_id', $matchedByPhone->customer_id)
                            ->whereHas('followups')
                            ->orderBy('lead_id', 'desc')
                            ->first()
                            ?? Lead::where('customer_id', $matchedByPhone->customer_id)
                            ->orderBy('lead_id', 'desc')
                            ->first();
                        if ($customerLead) {
                            $leadId = $customerLead->lead_id;
                            $customerId = $matchedByPhone->customer_id;
                            $customerCode = "CUST_{$matchedByPhone->customer_id}";
                            if (empty($customerName)) {
                                $customerName = $matchedByPhone->name;
                            }
                        }
                    }
                }
            }
        }

        // 4b. Detect Staff-to-Staff call (explicit to_user_id / receiver_id, or matching another staff's mobile_number)
        $toUserId = null;
        $callCategory = strtolower(trim((string) $request->input('call_category', '')));
        $explicitToUserId = $request->input('to_user_id') ?? $request->input('receiver_id');
        if (!empty($explicitToUserId) && is_numeric($explicitToUserId)) {
            $targetStaff = User::find((int) $explicitToUserId);
            if ($targetStaff) {
                $toUserId = (int) $targetStaff->id;
                $callCategory = 'staff';
                if (empty($customerName)) {
                    $customerName = $targetStaff->name;
                }
            }
        } elseif (empty($leadId) && empty($customerId) && !empty($phoneNumber)) {
            $digitsOnly = preg_replace('/\D/', '', $phoneNumber);
            $last10 = strlen($digitsOnly) >= 10 ? substr($digitsOnly, -10) : '';
            if ($last10 !== '') {
                $matchedStaff = User::where('id', '!=', $currentUser->id)
                    ->where('status', 1)
                    ->whereRaw("REPLACE(REPLACE(REPLACE(COALESCE(mobile_number, ''), ' ', ''), '-', ''), '+', '') LIKE ?", ["%{$last10}%"])
                    ->first();
                if ($matchedStaff) {
                    $toUserId = (int) $matchedStaff->id;
                    $callCategory = 'staff';
                    if (empty($customerName)) {
                        $customerName = $matchedStaff->name;
                    }
                }
            }
        }
        if (!in_array($callCategory, ['customer', 'staff'], true)) {
            $callCategory = $toUserId ? 'staff' : 'customer';
        }

        // 5. Auto-resolve Followup ID from lead_id if followup_id was not explicitly sent
        if (empty($followupId) && !empty($leadId)) {
            $leadFollowup = Followup::where('lead_id', $leadId)
                ->orderBy('followups_id', 'desc')
                ->first();
            if ($leadFollowup) {
                $followupId = $leadFollowup->followups_id;
                $followupCode = "FOL_{$followupId}";
                if (empty($followupDate) && !empty($leadFollowup->next_followup_date)) {
                    $followupDate = Carbon::parse($leadFollowup->next_followup_date)->format('Y-m-d');
                }
            }
        }

        // Status & Notes
        $rawCallStatus = trim((string) ($request->input('status') ?? $request->input('call_status') ?? ''));
        $status = ($rawCallStatus !== '' && strtolower($rawCallStatus) !== 'null') ? $rawCallStatus : 'Answered';
        $rawCallType = trim((string) ($request->input('call_type') ?? ''));
        $callType = ($rawCallType !== '' && strtolower($rawCallType) !== 'null') ? $rawCallType : 'Outbound';
        $notes = $request->input('notes') ?? $request->input('remarks') ?? $request->input('remark');

        $resolvedOrg = User::resolveValidBranchesAndTeams(null, null, $currentUser);
        $primaryBranchId = $resolvedOrg['primary_branch_id'];
        $primaryTeamId = $resolvedOrg['primary_team_id'];
        $branchIds = $resolvedOrg['branch_ids'];
        $teamIds = $resolvedOrg['team_ids'];

        $rawFollowupDate = $request->input('followup_date')
            ?? $request->input('followuo_date')
            ?? $request->input('next_followup_date');

        $parsedFollowupDateTime = $this->parseDateTimeYmdHis($rawFollowupDate);
        $parsedFollowupYmd = $this->parseDateYmd($rawFollowupDate);
        if ($parsedFollowupYmd) {
            $followupDate = $parsedFollowupYmd;
        }

        // Detect or set call source (customers / leads / followups / direct)
        $callSource = $request->input('call_source');
        if (empty($callSource)) {
            if (!empty($rawFollowupId)) {
                $callSource = 'followup';
            } elseif (!empty($rawLeadId)) {
                $callSource = 'lead';
            } elseif (!empty($rawCustomerId)) {
                $callSource = 'customer';
            } else {
                $callSource = 'direct';
            }
        }

        $safePhone = substr($phoneNumber, 0, 30);
        $safeCustMobile = substr($phoneNumber, 0, 20);

        try {
            $callLog = DB::transaction(function () use (
                $request,
                $currentUser,
                $tz,
                $parsedFollowupDateTime,
                $parsedFollowupYmd,
                &$leadId,
                &$dealerId,
                &$customerId,
                &$customerCode,
                &$customerName,
                &$followupId,
                &$followupCode,
                $followupDate,
                $primaryBranchId,
                $primaryTeamId,
                $branchIds,
                $teamIds,
                $safePhone,
                $safeCustMobile,
                $duration,
                $notes,
                $callType,
                $callSource,
                $startTime,
                $endTime,
                $status,
                $toUserId,
                $callCategory
            ) {
                if (!$dealerId && $callCategory !== 'staff' && !empty($parsedFollowupDateTime)) {
                    if (empty($leadId)) {
                        if (!empty($customerId)) {
                            $custLead = Lead::where('customer_id', $customerId)->orderBy('lead_id', 'desc')->first();
                            if ($custLead) {
                                $leadId = $custLead->lead_id;
                            } else {
                                $existingCustomer = Customer::find($customerId);
                                $newLead = Lead::create([
                                    'customer_id'        => $customerId,
                                    'customer_name'      => $existingCustomer?->name ?? ($customerName ?: null),
                                    'customer_type'      => $existingCustomer?->customer_type ?? 'user',
                                    'mobile'             => $existingCustomer?->mobile ?? $safeCustMobile,
                                    'email'              => $existingCustomer?->email,
                                    'branch_id'          => $primaryBranchId,
                                    'team_id'            => $primaryTeamId,
                                    'lead_title'         => 'Call Inquiry - ' . (!empty($customerName) ? $customerName : $safePhone),
                                    'assigned_to'        => $currentUser->id,
                                    'created_by'         => $currentUser->id,
                                    'status'             => 1,
                                    'next_followup_date' => $parsedFollowupYmd,
                                ]);
                                if (!empty($branchIds)) {
                                    $bSync = [];
                                    foreach ($branchIds as $i => $bId) {
                                        $bSync[$bId] = ['is_primary' => ($i === 0)];
                                    }
                                    $newLead->branches()->sync($bSync);
                                }
                                if (!empty($teamIds)) {
                                    $tSync = [];
                                    foreach ($teamIds as $i => $tId) {
                                        $tSync[$tId] = ['is_primary' => ($i === 0)];
                                    }
                                    $newLead->teams()->sync($tSync);
                                }
                                $leadId = $newLead->lead_id;
                            }
                        } else {
                            $existingCust = !empty($safeCustMobile)
                                ? Customer::withTrashed()->where('mobile', $safeCustMobile)->first()
                                : null;

                            if ($existingCust) {
                                if ($existingCust->trashed()) {
                                    $existingCust->restore();
                                }
                                $customerId = $existingCust->customer_id;
                                $customerCode = "CUST_{$customerId}";
                                if (empty($customerName)) {
                                    $customerName = $existingCust->name;
                                }
                            } else {
                                $newCust = Customer::create([
                                    'customer_type' => 'user',
                                    'name'          => !empty($customerName) ? $customerName : "Customer ({$safeCustMobile})",
                                    'mobile'        => $safeCustMobile,
                                    'branch_id'     => $primaryBranchId,
                                    'team_id'       => $primaryTeamId,
                                    'status'        => 1,
                                    'created_by'    => $currentUser->id,
                                ]);
                                if (!empty($branchIds)) {
                                    $bSync = [];
                                    foreach ($branchIds as $i => $bId) {
                                        $bSync[$bId] = ['is_primary' => ($i === 0)];
                                    }
                                    $newCust->branches()->sync($bSync);
                                }
                                if (!empty($teamIds)) {
                                    $tSync = [];
                                    foreach ($teamIds as $i => $tId) {
                                        $tSync[$tId] = ['is_primary' => ($i === 0)];
                                    }
                                    $newCust->teams()->sync($tSync);
                                }
                                $customerId = $newCust->customer_id;
                                $customerCode = "CUST_{$customerId}";
                                $customerName = $newCust->name;
                            }

                            $newLead = Lead::create([
                                'customer_id'        => $customerId,
                                'customer_name'      => $customerName,
                                'customer_type'      => 'user',
                                'mobile'             => $safeCustMobile,
                                'branch_id'          => $primaryBranchId,
                                'team_id'            => $primaryTeamId,
                                'lead_title'         => 'Call Inquiry - ' . $customerName,
                                'assigned_to'        => $currentUser->id,
                                'created_by'         => $currentUser->id,
                                'status'             => 1,
                                'next_followup_date' => $parsedFollowupYmd,
                            ]);
                            $leadId = $newLead->lead_id;
                        }
                    }

                    if (!empty($followupId)) {
                        $prevFollowup = Followup::find($followupId);
                        if ($prevFollowup && in_array(strtolower($prevFollowup->followup_status ?? ''), ['pending', 'open'], true)) {
                            $prevFollowup->update(['followup_status' => 'Completed']);
                        }
                    }

                    $fTypePayload = ['followup_type' => $request->input('followup_type', 'Call')];
                    $this->normalizeCaseInsensitiveEnum($fTypePayload, 'followup_type', [
                        'call' => 'Call', 'meeting' => 'Meeting', 'email' => 'Email', 'whatsapp' => 'WhatsApp', 'other' => 'Other',
                    ]);
                    $followupType = $fTypePayload['followup_type'] ?? 'Call';

                    $fStatusPayload = ['followup_status' => $request->input('followup_status', 'Pending')];
                    $this->normalizeCaseInsensitiveEnum($fStatusPayload, 'followup_status', [
                        'pending' => 'Pending', 'open' => 'Pending', 'completed' => 'Completed', 'cancelled' => 'Cancelled',
                    ]);
                    $newFollowupStatus = $fStatusPayload['followup_status'] ?? 'Pending';

                    $forwardPayload = ['forward_to' => $request->input('forward_to')];
                    $this->normalizeNullableFkIds($forwardPayload, ['forward_to']);
                    $forwardTo = !empty($forwardPayload['forward_to']) && User::where('id', (int) $forwardPayload['forward_to'])->exists()
                        ? (int) $forwardPayload['forward_to']
                        : ((!empty($leadId) ? Lead::where('lead_id', $leadId)->value('assigned_to') : null) ?? $currentUser->id);

                    $followupRemarks = $request->input('remarks') ?? $notes ?? null;

                    $newFollowup = Followup::create([
                        'lead_id'            => (int) $leadId,
                        'customer_id'        => $customerId,
                        'followup_type'      => $followupType,
                        'duration'           => $duration,
                        'remarks'            => $followupRemarks,
                        'next_followup_date' => $parsedFollowupDateTime,
                        'followup_status'    => $newFollowupStatus,
                        'forward_to'         => $forwardTo,
                        'created_by'         => $currentUser->id,
                    ]);

                    if (!empty($leadId) && $parsedFollowupYmd) {
                        Lead::where('lead_id', $leadId)->update([
                            'next_followup_date' => $parsedFollowupYmd,
                        ]);
                    }

                    $followupId = $newFollowup->followups_id;
                    $followupCode = "FOL_{$newFollowup->followups_id}";
                }

                // Handle Audio Recording file upload or file path string
                $recordingFilePath = null;
                $recordingId = null;

                if ($request->hasFile('recording_file')) {
                    $file = $request->file('recording_file');
                    $fileName = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
                    $destinationPath = public_path('uploads/call_recordings');

                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0777, true);
                    }

                    $file->move($destinationPath, $fileName);
                    $recordingFilePath = 'uploads/call_recordings/' . $fileName;

                    $recording = CallRecording::create([
                        'lead_id'        => $leadId,
                        'dealer_id'      => $dealerId,
                        'customer_id'    => $customerId,
                        'recording_file' => $recordingFilePath,
                        'duration'       => $duration,
                        'created_by'     => $currentUser->id,
                    ]);
                    $recordingId = $recording->call_id;
                } elseif ($request->filled('recording_file') && is_string($request->input('recording_file'))) {
                    $rawFileString = trim((string) $request->input('recording_file'));
                    if ($rawFileString !== ''
                        && !in_array(strtolower($rawFileString), ['null', 'undefined'], true)
                        && !str_contains($rawFileString, '..')) {
                        $recordingFilePath = ltrim(str_replace('\\', '/', $rawFileString), '/');
                        $recording = CallRecording::create([
                            'lead_id'        => $leadId,
                            'dealer_id'      => $dealerId,
                            'customer_id'    => $customerId,
                            'recording_file' => $recordingFilePath,
                            'duration'       => $duration,
                            'created_by'     => $currentUser->id,
                        ]);
                        $recordingId = $recording->call_id;
                    }
                }

                return CallLog::create([
                    'user_id'         => $currentUser->id,
                    'to_user_id'      => $toUserId,
                    'lead_id'         => $leadId,
                    'dealer_id'       => $dealerId,
                    'customer_id'     => $customerId,
                    'customer_code'   => $customerCode ?? (!empty($customerId) ? "CUST_{$customerId}" : null),
                    'customer_name'   => !empty($customerName) ? $customerName : null,
                    'followup_id'     => $followupId,
                    'followup_code'   => $followupCode ?? (!empty($followupId) ? "FOL_{$followupId}" : null),
                    'followup_date'   => $followupDate,
                    'phone'           => $safePhone,
                    'call_type'       => $callType,
                    'call_category'   => $callCategory,
                    'call_source'     => $callSource,
                    'duration'        => $duration,
                    'call_start_time' => $startTime,
                    'call_end_time'   => $endTime,
                    'call_status'     => $status,
                    'notes'           => $notes,
                    'recording_id'    => $recordingId,
                    'recording_file'  => $recordingFilePath,
                    'created_at'      => $startTime ? Carbon::parse($startTime, $tz) : Carbon::now($tz),
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('CallLog API store error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to record call log: ' . $e->getMessage(),
            ], 500);
        }

        if ($idempotencyKey !== '' && $callLog) {
            $cacheKey = 'call_log_idem_' . $currentUser->id . '_' . sha1($idempotencyKey);
            \Illuminate\Support\Facades\Cache::put($cacheKey, $callLog->call_id, now()->addHours(24));
        }

        $formattedData = $this->formatCallLogItem($callLog->fresh(['customer', 'dealer:id,name,owner_name,mobile,dealer_type', 'followup', 'recording', 'user']));

        return response()->json([
            'status' => true,
            'message' => 'Call log recorded successfully.',
            'data' => $formattedData,
        ], 201);
    }

    /**
     * Get single call log details.
     * GET /api/v1/call-logs/{id}
     */
    public function show($id, Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'call-logs.view')) {
            return $this->permissionDeniedResponse('view Call Log');
        }

        $log = CallLog::forUser($currentUser)
            ->with(['customer', 'dealer:id,name,owner_name,mobile,dealer_type', 'followup', 'lead', 'user', 'recording'])
            ->find($id);

        if (!$log) {
            return response()->json([
                'status' => false,
                'message' => 'Call log record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $this->formatCallLogItem($log),
        ]);
    }

    /**
     * Helper to transform CallLog model into the exact requested mobile format.
     */
    private function formatCallLogItem(CallLog $log): array
    {
        $tz = config('app.timezone', 'Asia/Kolkata');

        // Format timestamps in local application timezone (no UTC Z shift) so mobile parses as local time
        $startTime = $log->call_start_time ? $log->call_start_time->copy()->setTimezone($tz) : null;
        $endTime = $log->call_end_time ? $log->call_end_time->copy()->setTimezone($tz) : null;
        $createdAt = $log->created_at ? $log->created_at->copy()->setTimezone($tz) : null;

        $primaryTime = $startTime ?: $createdAt;

        $startTimeFormatted = $startTime ? $startTime->format('Y-m-d\TH:i:s') : null;
        $endTimeFormatted = $endTime ? $endTime->format('Y-m-d\TH:i:s') : null;

        // Customer identifier
        $customerIdStr = $log->customer_code
            ?? (!empty($log->customer_id) ? "CUST_{$log->customer_id}" : null);

        $customerNameStr = $log->customer_name
            ?? ($log->customer ? $log->customer->name : null);

        // Follow-up identifier & date
        $followupIdStr = $log->followup_code
            ?? (!empty($log->followup_id) ? "FOL_{$log->followup_id}" : null);

        $followupDateFormatted = $log->followup_date
            ? Carbon::parse($log->followup_date)->format('d-m-Y')
            : null;

        // Recording file and URL
        $recordingFile = $log->recording_file
            ?? ($log->recording ? $log->recording->recording_file : null);

        $recId = $log->recording_id ?? ($log->recording ? $log->recording->call_id : null);
        $recordingUrl = $recId
            ? url('/api/v1/call-recordings/' . $recId . '/play')
            : ($log->recording_url ?: get_media_url($recordingFile));

        return [
            'call_id' => (int) $log->call_id,
            'lead_id' => $log->lead_id ? (int) $log->lead_id : null,
            'lead_title' => $log->lead ? $log->lead->lead_title : null,
            'dealer_id' => $log->dealer_id ? (int) $log->dealer_id : null,
            'dealer_name' => $log->dealer ? $log->dealer->name : null,
            'dealer_type' => $log->dealer ? $log->dealer->dealer_type : null,
            'call_for' => $log->dealer_id ? 'dealer' : (($log->call_category ?? 'customer') === 'staff' ? 'staff' : 'lead'),
            'phone_number' => $log->phone,
            'call_start_time' => $startTimeFormatted,
            'call_end_time' => $endTimeFormatted,
            'call_duration' => $log->duration,
            'customer_id' => $customerIdStr,
            'customer_name' => $customerNameStr,
            'followup_id' => $followupIdStr,
            'followuo_date' => $followupDateFormatted,
            'followup_date' => $followupDateFormatted,
            'status' => $log->call_status,
            'notes' => $log->notes,
            'remarks' => $log->notes,
            'recording_file' => $recordingFile ? basename($recordingFile) : null,
            'recording_path' => $recordingFile,
            'recording_url' => $recordingUrl,
            'call_type' => $log->call_type,
            'call_category' => $log->call_category ?? 'customer',
            'call_source' => $log->call_source ?? 'direct',
            'created_at' => $createdAt ? $createdAt->format('Y-m-d H:i:s') : null,
            'call_time' => $primaryTime ? $primaryTime->format('g:i A') : '',
            'call_date' => $primaryTime ? $primaryTime->format('d M Y') : '',
            'call_date_time' => $primaryTime ? $primaryTime->format('d M Y, h:i A') : '',
            'staff_id' => $log->user_id,
            'staff_name' => $log->user ? $log->user->name : null,
            'to_user_id' => $log->to_user_id ? (int) $log->to_user_id : null,
            'to_user_name' => $log->toUser ? $log->toUser->name : null,
        ];
    }

    /**
     * Get active staff directory for Staff-to-Staff calling.
     * GET /api/v1/call-logs/staff-directory
     */
    public function staffDirectory(Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $staff = User::with(['branch:id,name', 'team:id,name', 'branches:id,name', 'teams:id,name'])
            ->where('status', 1)
            ->where('id', '!=', $currentUser->id)
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'email', 'mobile_number', 'designation', 'branch_id', 'team_id'])
            ->map(function ($u) {
                $branchNames = $u->branches->pluck('name')->filter()->values()->all();
                if (empty($branchNames) && $u->branch?->name) {
                    $branchNames = [$u->branch->name];
                }
                $teamNames = $u->teams->pluck('name')->filter()->values()->all();
                if (empty($teamNames) && $u->team?->name) {
                    $teamNames = [$u->team->name];
                }

                return [
                    'id'            => (int) $u->id,
                    'name'          => $u->name,
                    'email'         => $u->email,
                    'mobile_number' => $u->mobile_number,
                    'designation'   => $u->designation,
                    'branch_id'     => $u->branch_id ? (int) $u->branch_id : null,
                    'branch_name'   => !empty($branchNames) ? implode(', ', $branchNames) : null,
                    'branches'      => $branchNames,
                    'team_id'       => $u->team_id ? (int) $u->team_id : null,
                    'team_name'     => !empty($teamNames) ? implode(', ', $teamNames) : null,
                    'teams'         => $teamNames,
                ];
            })
            ->values();

        return response()->json([
            'status'  => true,
            'message' => 'Staff directory fetched successfully.',
            'data'    => $staff,
        ]);
    }

    /**
     * Mobile App Call Report API with date-wise filtering, time-based breakdown & summary.
     * GET /api/v1/call-report
     */
    public function report(Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'call-log-reports.view') && !$this->hasPermission($currentUser, 'call-logs.view')) {
            return $this->permissionDeniedResponse('Call Reports');
        }

        // Parse date range (supports from_date/to_date, start_date/end_date, or single date)
        $rawFromDate = $request->input('from_date') ?? $request->input('start_date') ?? $request->input('date');
        $rawToDate = $request->input('to_date') ?? $request->input('end_date') ?? $request->input('date');

        $fromDate = $this->parseDateYmd($rawFromDate) ?? date('Y-m-d');
        $toDate = $this->parseDateYmd($rawToDate) ?? date('Y-m-d');

        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        // Base query for user's calls in the selected date range (checks call_start_time or created_at)
        $baseQuery = CallLog::forUser($currentUser)
            ->where(function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('call_start_time', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                    ->orWhereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
            });

        if ($request->filled('staff_id') || $request->filled('user_id')) {
            $targetStaffId = $request->input('staff_id') ?? $request->input('user_id');
            if ($currentUser->isAdmin()) {
                $baseQuery->where('user_id', $targetStaffId);
            }
        }

        if ($request->filled('call_for')) {
            $callFor = strtolower(trim((string) $request->input('call_for')));
            if ($callFor === 'dealer') {
                $baseQuery->whereNotNull('dealer_id');
            } elseif ($callFor === 'lead') {
                $baseQuery->whereNull('dealer_id');
            }
        }

        if ($request->filled('dealer_id')) {
            $dDigits = preg_replace('/\D/', '', (string) $request->input('dealer_id'));
            if (!empty($dDigits) && (int) $dDigits > 0) {
                $baseQuery->where('dealer_id', (int) $dDigits);
            }
        }

        $baseQuery->with(['dealer:id,name,owner_name,mobile,dealer_type']);

        $tz = config('app.timezone', 'Asia/Kolkata');
        $allDateCalls = (clone $baseQuery)->orderBy('call_id', 'ASC')->get();

        // 1. Top Card Header
        $isSingleDay = ($fromDate === $toDate);
        $isToday = ($fromDate === date('Y-m-d') && $isSingleDay);
        $reportTitle = $isToday ? "Today's Call Report" : "Call Report";
        $formattedDate = $isSingleDay
            ? Carbon::parse($fromDate)->format('d M Y')
            : Carbon::parse($fromDate)->format('d M Y') . ' – ' . Carbon::parse($toDate)->format('d M Y');

        // Earliest and latest call time in application timezone
        $firstCall = $allDateCalls->first();
        $lastCall = $allDateCalls->last();
        $firstTime = $firstCall ? ($firstCall->call_start_time ?: $firstCall->created_at)?->copy()->setTimezone($tz) : null;
        $lastTime = $lastCall ? ($lastCall->call_start_time ?: $lastCall->created_at)?->copy()->setTimezone($tz) : null;
        $timeRangeText = ($firstTime && $lastTime)
            ? $firstTime->format('g:i A') . ' – ' . $lastTime->format('g:i A')
            : '09:00 AM – 06:00 PM';

        // 2. Summary counts
        $totalCustomers = Customer::forUser($currentUser)->count();

        // Calls completed (answered / completed calls)
        $answeredCallsCount = $allDateCalls->filter(fn($c) => in_array(strtolower(trim($c->call_status ?? '')), ['answered', 'completed']))->count();
        $busyCallsCount = $allDateCalls->filter(fn($c) => in_array(strtolower(trim($c->call_status ?? '')), ['busy', 'line busy']))->count();
        $noAnswerCallsCount = $allDateCalls->filter(fn($c) => in_array(strtolower(trim($c->call_status ?? '')), ['no answer', 'missed', 'rejected', 'declined', 'unanswered']))->count();
        $switchedOffCallsCount = $allDateCalls->filter(fn($c) => in_array(strtolower(trim($c->call_status ?? '')), ['switched off', 'switch off', 'switched_off', 'not reachable', 'out of reach']))->count();

        // Calls completed in top card
        $callsCompleted = $answeredCallsCount;
        $pendingCalls = max(0, $totalCustomers - $callsCompleted);

        // 3. Time-based Breakdown (based on actual call time in application timezone)
        // Slots: 9:00 - 11:30 AM, 11:30 AM - 1:30 PM, 2:00 - 3:00 PM, 3:00 - 6:00 PM
        $slot1Count = $allDateCalls->filter(function ($c) use ($tz) {
            $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
            $t = $timeObj ? $timeObj->format('H:i') : '00:00';
            return $t >= '09:00' && $t < '11:30';
        })->count();

        $slot2Count = $allDateCalls->filter(function ($c) use ($tz) {
            $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
            $t = $timeObj ? $timeObj->format('H:i') : '00:00';
            return $t >= '11:30' && $t <= '13:30';
        })->count();

        $slot3Count = $allDateCalls->filter(function ($c) use ($tz) {
            $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
            $t = $timeObj ? $timeObj->format('H:i') : '00:00';
            return $t >= '14:00' && $t < '15:00';
        })->count();

        $slot4Count = $allDateCalls->filter(function ($c) use ($tz) {
            $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
            $t = $timeObj ? $timeObj->format('H:i') : '00:00';
            return $t >= '15:00' && $t <= '18:00';
        })->count();

        // Optional time slot filter if passed in request
        $rawSlot = $request->input('time_slot') ?? $request->input('slot');
        $selectedSlotKey = null;

        if (!empty($rawSlot)) {
            $cleanSlot = strtolower(trim((string) $rawSlot));
            if (in_array($cleanSlot, ['1', '09:00-11:30', '9:00-11:30', '9-11.30', '9-11:30', '9:00 am → 11:30 am', '9:00 am - 11:30 am'])) {
                $selectedSlotKey = '09:00-11:30';
            } elseif (in_array($cleanSlot, ['2', '11:30-13:30', '11:30-1:30', '11.30-1.30', '11:30-1.30', '11:30 am → 1:30 pm', '11:30 am - 1:30 pm'])) {
                $selectedSlotKey = '11:30-13:30';
            } elseif (in_array($cleanSlot, ['3', '14:00-15:00', '2:00-3:00', '2-3', '2:00 pm → 3:00 pm', '2:00 pm - 3:00 pm'])) {
                $selectedSlotKey = '14:00-15:00';
            } elseif (in_array($cleanSlot, ['4', '15:00-18:00', '3:00-6:00', '3-6', '3:00 pm → 6:00 pm', '3:00 pm - 6:00 pm'])) {
                $selectedSlotKey = '15:00-18:00';
            }
        }

        $timeBreakdown = [
            [
                'slot_id' => 1,
                'slot_key' => '09:00-11:30',
                'slot' => '9:00 AM → 11:30 AM',
                'start_time' => '09:00',
                'end_time' => '11:30',
                'label' => '09:00 AM – 11:30 AM',
                'calls_count' => $slot1Count,
                'calls_text' => "{$slot1Count} calls",
                'is_selected' => $selectedSlotKey === '09:00-11:30',
            ],
            [
                'slot_id' => 2,
                'slot_key' => '11:30-13:30',
                'slot' => '11:30 AM → 1:30 PM',
                'start_time' => '11:30',
                'end_time' => '13:30',
                'label' => '11:30 AM – 01:30 PM',
                'calls_count' => $slot2Count,
                'calls_text' => "{$slot2Count} calls",
                'is_selected' => $selectedSlotKey === '11:30-13:30',
            ],
            [
                'slot_id' => 3,
                'slot_key' => '14:00-15:00',
                'slot' => '2:00 PM → 3:00 PM',
                'start_time' => '14:00',
                'end_time' => '15:00',
                'label' => '02:00 PM – 03:00 PM',
                'calls_count' => $slot3Count,
                'calls_text' => "{$slot3Count} calls",
                'is_selected' => $selectedSlotKey === '14:00-15:00',
            ],
            [
                'slot_id' => 4,
                'slot_key' => '15:00-18:00',
                'slot' => '3:00 PM → 6:00 PM',
                'start_time' => '15:00',
                'end_time' => '18:00',
                'label' => '03:00 PM – 06:00 PM',
                'calls_count' => $slot4Count,
                'calls_text' => "{$slot4Count} calls",
                'is_selected' => $selectedSlotKey === '15:00-18:00',
            ],
        ];

        // 4. Filter Call Details list by selected status pill
        $statusFilter = trim((string) ($request->input('status') ?? $request->input('call_status') ?? 'All'));
        if ($statusFilter === '') {
            $statusFilter = 'All';
        }
        $filteredQuery = clone $baseQuery;

        if (!empty($statusFilter) && strtolower($statusFilter) !== 'all') {
            $sf = strtolower($statusFilter);
            if ($sf === 'answered') {
                $filteredQuery->where(function ($q) {
                    $q->where('call_status', 'Answered')
                      ->orWhere('call_status', 'Completed');
                });
            } elseif ($sf === 'busy') {
                $filteredQuery->where(function ($q) {
                    $q->where('call_status', 'Busy')
                      ->orWhere('call_status', 'Line Busy');
                });
            } elseif (in_array($sf, ['switched off', 'switch off', 'switched_off', 'not reachable'])) {
                $filteredQuery->where(function ($q) {
                    $q->where('call_status', 'Switched Off')
                      ->orWhere('call_status', 'Switch Off')
                      ->orWhere('call_status', 'switched_off')
                      ->orWhere('call_status', 'Not Reachable')
                      ->orWhere('call_status', 'Out of Reach');
                });
            } elseif (in_array($sf, ['no answer', 'missed', 'rejected', 'declined'])) {
                $filteredQuery->where(function ($q) {
                    $q->whereIn('call_status', ['No Answer', 'Missed', 'Rejected', 'Declined', 'Unanswered']);
                });
            } else {
                $filteredQuery->where(function ($q) use ($statusFilter) {
                    $q->where('call_status', $statusFilter)
                      ->orWhere('call_status', ucfirst($statusFilter));
                });
            }
        }

        // Call type filter
        if ($request->filled('call_type') && strtolower($request->input('call_type')) !== 'all') {
            $filteredQuery->where('call_type', $request->input('call_type'));
        }

        // Call category filter (customer / staff)
        if ($request->filled('call_category') && strtolower($request->input('call_category')) !== 'all') {
            $cat = strtolower(trim((string) $request->input('call_category')));
            if (in_array($cat, ['customer', 'staff'], true)) {
                $filteredQuery->where('call_category', $cat);
            }
        }

        // Customer filter
        if ($request->filled('customer_id')) {
            $cleanCustId = preg_replace('/\D/', '', (string) $request->input('customer_id'));
            if (!empty($cleanCustId) && (int) $cleanCustId > 0) {
                $filteredQuery->where('customer_id', (int) $cleanCustId);
            }
        }

        // Search filter
        if ($request->filled('search')) {
            $s = trim($request->input('search'));
            $filteredQuery->where(function ($q) use ($s) {
                $q->where('phone', 'LIKE', "%{$s}%")
                  ->orWhere('customer_name', 'LIKE', "%{$s}%")
                  ->orWhere('customer_code', 'LIKE', "%{$s}%");
            });
        }

        $callLogs = $filteredQuery
            ->with(['customer', 'lead', 'recording', 'user', 'toUser'])
            ->orderBy('call_id', 'DESC')
            ->get();

        // Filter call logs by slot if selected
        if (!empty($selectedSlotKey)) {
            if ($selectedSlotKey === '09:00-11:30') {
                $callLogs = $callLogs->filter(function ($c) use ($tz) {
                    $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                    $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                    return $t >= '09:00' && $t < '11:30';
                });
            } elseif ($selectedSlotKey === '11:30-13:30') {
                $callLogs = $callLogs->filter(function ($c) use ($tz) {
                    $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                    $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                    return $t >= '11:30' && $t <= '13:30';
                });
            } elseif ($selectedSlotKey === '14:00-15:00') {
                $callLogs = $callLogs->filter(function ($c) use ($tz) {
                    $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                    $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                    return $t >= '14:00' && $t < '15:00';
                });
            } elseif ($selectedSlotKey === '15:00-18:00') {
                $callLogs = $callLogs->filter(function ($c) use ($tz) {
                    $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                    $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                    return $t >= '15:00' && $t <= '18:00';
                });
            }
        } elseif ($request->filled('from_time') && $request->filled('to_time')) {
            $fDt = $this->parseCarbonFlexible($request->input('from_time'));
            $tDt = $this->parseCarbonFlexible($request->input('to_time'));
            $fTime = $fDt ? $fDt->format('H:i') : trim((string) $request->input('from_time'));
            $tTime = $tDt ? $tDt->format('H:i') : trim((string) $request->input('to_time'));
            $callLogs = $callLogs->filter(function ($c) use ($tz, $fTime, $tTime) {
                $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                return $t >= $fTime && $t <= $tTime;
            });
        }

        // 5. Query Pending Works for the date range (defaults to today; filters by from_date & to_date)
        $pendingWorkQuery = PendingWork::with('user:id,name,email,mobile_number');

        if ($request->filled('staff_id') || $request->filled('user_id')) {
            $targetStaffId = $request->input('staff_id') ?? $request->input('user_id');
            if ($currentUser->isAdmin() || $currentUser->isSuperAdmin()) {
                $pendingWorkQuery->where('user_id', $targetStaffId);
            } else {
                $pendingWorkQuery->where('user_id', $currentUser->id);
            }
        } else {
            if (!$currentUser->isAdmin() && !$currentUser->isSuperAdmin()) {
                $pendingWorkQuery->where('user_id', $currentUser->id);
            }
        }

        $pendingWorkQuery->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate);

        if ($request->filled('pending_work_status')) {
            $pwPayload = ['status' => $request->input('pending_work_status')];
            $this->normalizeCaseInsensitiveEnum($pwPayload, 'status', [
                '0' => 0, 'pending' => 0,
                '1' => 1, 'process' => 1, 'in process' => 1, 'in_process' => 1,
                '2' => 2, 'finished' => 2, 'completed' => 2,
            ]);
            if (is_numeric($pwPayload['status'])) {
                $pendingWorkQuery->where('status', (int) $pwPayload['status']);
            }
        }

        $pendingWorksList = $pendingWorkQuery->orderBy('date', 'desc')->orderBy('pending_id', 'desc')->get();

        $pendingWorksByStaffAndDate = [];
        $pendingWorksByDate = [];
        foreach ($pendingWorksList as $pw) {
            $pwDate = $pw->date ? Carbon::parse($pw->date)->format('Y-m-d') : null;
            if (!$pwDate) {
                continue;
            }
            $staffKey = ($pw->user_id ?? 0) . '_' . $pwDate;
            if (!isset($pendingWorksByStaffAndDate[$staffKey])) {
                $pendingWorksByStaffAndDate[$staffKey] = [];
            }
            if (!empty(trim((string)$pw->notes))) {
                $pendingWorksByStaffAndDate[$staffKey][] = trim($pw->notes);
            }

            if (!isset($pendingWorksByDate[$pwDate])) {
                $pendingWorksByDate[$pwDate] = [];
            }
            if (!empty(trim((string)$pw->notes))) {
                $pendingWorksByDate[$pwDate][] = trim($pw->notes);
            }
        }

        $pendingWorksData = $pendingWorksList->map(function ($pw) {
            return [
                'pending_id'     => (int) $pw->pending_id,
                'user_id'        => (int) $pw->user_id,
                'staff_name'     => $pw->user ? $pw->user->name : null,
                'staff_email'    => $pw->user ? $pw->user->email : null,
                'staff_mobile'   => $pw->user ? $pw->user->mobile_number : null,
                'date'           => $pw->date ? Carbon::parse($pw->date)->format('Y-m-d') : null,
                'formatted_date' => $pw->date ? Carbon::parse($pw->date)->format('d M Y') : null,
                'notes'          => $pw->notes,
                'status'         => (int) $pw->status,
                'status_label'   => $pw->status_label,
                'created_at'     => $pw->created_at ? $pw->created_at->format('Y-m-d H:i:s') : null,
            ];
        })->values();

        // Fetch Daily Learning records for the same date range and staff context
        $dailyLearningQuery = DailyLearning::with('user:id,name,email,mobile_number');
        if ($request->filled('staff_id') || $request->filled('user_id')) {
            $targetStaffId = $request->input('staff_id') ?? $request->input('user_id');
            if ($currentUser->isAdmin() || $currentUser->isSuperAdmin()) {
                $dailyLearningQuery->where('user_id', $targetStaffId);
            } else {
                $dailyLearningQuery->where('user_id', $currentUser->id);
            }
        } else {
            if (!$currentUser->isAdmin() && !$currentUser->isSuperAdmin()) {
                $dailyLearningQuery->where('user_id', $currentUser->id);
            }
        }

        $dailyLearningQuery->whereDate('date', '>=', $fromDate)
            ->whereDate('date', '<=', $toDate);

        $dailyLearningsList = $dailyLearningQuery->orderBy('date', 'desc')->orderBy('daily_learning_id', 'desc')->get();

        $dailyLearningsByStaffAndDate = [];
        $dailyLearningsByDate = [];
        foreach ($dailyLearningsList as $dl) {
            $dlDate = $dl->date ? Carbon::parse($dl->date)->format('Y-m-d') : null;
            if (!$dlDate) {
                continue;
            }
            $staffKey = ($dl->user_id ?? 0) . '_' . $dlDate;
            if (!isset($dailyLearningsByStaffAndDate[$staffKey])) {
                $dailyLearningsByStaffAndDate[$staffKey] = [];
            }
            if (!empty(trim((string)$dl->notes))) {
                $dailyLearningsByStaffAndDate[$staffKey][] = trim($dl->notes);
            }

            if (!isset($dailyLearningsByDate[$dlDate])) {
                $dailyLearningsByDate[$dlDate] = [];
            }
            if (!empty(trim((string)$dl->notes))) {
                $dailyLearningsByDate[$dlDate][] = trim($dl->notes);
            }
        }

        $dailyLearningsData = $dailyLearningsList->map(function ($dl) {
            return [
                'daily_learning_id' => (int) $dl->daily_learning_id,
                'user_id'           => (int) $dl->user_id,
                'staff_name'        => $dl->user ? $dl->user->name : null,
                'staff_email'       => $dl->user ? $dl->user->email : null,
                'staff_mobile'      => $dl->user ? $dl->user->mobile_number : null,
                'date'              => $dl->date ? Carbon::parse($dl->date)->format('Y-m-d') : null,
                'formatted_date'    => $dl->date ? Carbon::parse($dl->date)->format('d M Y') : null,
                'notes'             => $dl->notes,
                'created_at'        => $dl->created_at ? $dl->created_at->format('Y-m-d H:i:s') : null,
            ];
        })->values();

        // Paginate call_details only (keep calls_count & summary based on full filtered dataset)
        $totalCallsCount = $callLogs->count();
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));
        $lastPage = max(1, (int) ceil($totalCallsCount / $perPage));
        $paginatedCallLogs = $callLogs->slice(($page - 1) * $perPage, $perPage)->values();

        // Format Call Details items for mobile UI cards (without duplicate pending_work_notes / daily_learning_notes)
        $callDetails = $paginatedCallLogs->map(function ($log) {
            $statusLower = strtolower(trim($log->call_status ?? ''));
            $isAnswered = in_array($statusLower, ['answered', 'completed']);
            $isBusy = in_array($statusLower, ['busy', 'line busy']);
            $isSwitchedOff = in_array($statusLower, ['switched off', 'switch off', 'switched_off', 'not reachable', 'out of reach']);
            $isNoAnswer = in_array($statusLower, ['no answer', 'missed', 'rejected', 'declined', 'unanswered']);

            if ($isAnswered) {
                $displayStatus = 'Answered';
                $statusColor = 'success';
            } elseif ($isBusy) {
                $displayStatus = 'Busy';
                $statusColor = 'warning';
            } elseif ($isSwitchedOff) {
                $displayStatus = 'Switched Off';
                $statusColor = 'secondary';
            } elseif ($isNoAnswer) {
                $displayStatus = 'No Answer';
                $statusColor = 'danger';
            } else {
                $displayStatus = $log->call_status ?: 'No Answer';
                $statusColor = 'danger';
            }

            $callType = $log->call_type ?? 'Outbound';
            $isOutbound = strtolower($callType) !== 'inbound';
            $callDirection = $isOutbound ? 'outbound' : 'inbound';

            $recordingFile = $log->recording_file
                ?? ($log->recording ? $log->recording->recording_file : null);
            $recId = $log->recording_id ?? ($log->recording ? $log->recording->call_id : null);
            $recordingUrl = $recId
                ? url('/api/v1/call-recordings/' . $recId . '/play')
                : ($log->recording_url ?: get_media_url($recordingFile));

            $tz = config('app.timezone', 'Asia/Kolkata');
            $startTime = $log->call_start_time ? $log->call_start_time->copy()->setTimezone($tz) : null;
            $createdAt = $log->created_at ? $log->created_at->copy()->setTimezone($tz) : null;
            $primaryTime = $startTime ?: $createdAt;

            return [
                'call_id' => (int) $log->call_id,
                'customer_name' => $log->customer_name ?: ($log->customer ? $log->customer->name : 'Unknown Customer'),
                'customer_id' => $log->customer_code ?? (!empty($log->customer_id) ? "CUST_{$log->customer_id}" : null),
                'phone_number' => $log->phone,
                'call_time' => $primaryTime ? $primaryTime->format('g:i A') : '',
                'call_date' => $primaryTime ? $primaryTime->format('d M Y') : '',
                'call_start_time' => $startTime ? $startTime->format('Y-m-d\TH:i:s') : null,
                'status' => $displayStatus,
                'status_color' => $statusColor,
                'call_type' => $callType,
                'call_category' => $log->call_category ?? 'customer',
                'call_direction' => $callDirection,
                'duration' => $log->duration ?? '00:00',
                'lead_id' => $log->lead_id ? (int) $log->lead_id : null,
                'lead_title' => $log->lead ? $log->lead->lead_title : null,
                'dealer_id' => $log->dealer_id ? (int) $log->dealer_id : null,
                'dealer_name' => $log->dealer ? $log->dealer->name : null,
                'dealer_type' => $log->dealer ? $log->dealer->dealer_type : null,
                'call_for' => $log->dealer_id ? 'dealer' : (($log->call_category ?? 'customer') === 'staff' ? 'staff' : 'lead'),
                'staff_id' => $log->user_id ? (int) $log->user_id : null,
                'staff_name' => $log->user ? $log->user->name : null,
                'to_user_id' => $log->to_user_id ? (int) $log->to_user_id : null,
                'to_user_name' => $log->toUser ? $log->toUser->name : null,
                'notes' => $log->notes,
                'remarks' => $log->notes,
                'recording_file' => $recordingFile ? basename($recordingFile) : null,
                'recording_url' => $recordingUrl,
            ];
        })->values();

        return response()->json([
            'status' => true,
            'message' => 'Call report fetched successfully.',
            'data' => [
                'top_card' => [
                    'report_title'          => $reportTitle,
                    'date_text'             => $formattedDate,
                    'time_range'            => $timeRangeText,
                    'total_customers'       => $totalCustomers,
                    'calls_completed'       => $callsCompleted,
                    'pending_calls'         => $pendingCalls,
                    'pending_works_count'   => $pendingWorksList->count(),
                    'daily_learnings_count' => $dailyLearningsList->count(),
                ],
                'pending_works_count' => $pendingWorksList->count(),
                'pending_works_summary' => [
                    'total'      => $pendingWorksList->count(),
                    'pending'    => $pendingWorksList->where('status', PendingWork::STATUS_PENDING)->count(),
                    'in_process' => $pendingWorksList->where('status', PendingWork::STATUS_PROCESS)->count(),
                    'finished'   => $pendingWorksList->where('status', PendingWork::STATUS_FINISHED)->count(),
                ],
                'pending_works' => $pendingWorksData,
                'daily_learnings_count' => $dailyLearningsList->count(),
                'daily_learnings' => $dailyLearningsData,
                'time_breakdown' => $timeBreakdown,
                'filter_options' => [
                    'from_date' => $fromDate,
                    'to_date' => $toDate,
                    'status' => $statusFilter,
                    'active_status' => $statusFilter,
                    'call_status' => $statusFilter,
                    'time_slot' => $selectedSlotKey,
                    'active_time_slot' => $selectedSlotKey,
                    'status_pills' => ['All', 'Answered', 'Busy', 'No Answer', 'Switched Off'],
                    'status_options' => [
                        [
                            'key' => 'All',
                            'label' => 'All',
                            'count' => $allDateCalls->count(),
                            'is_selected' => strtolower($statusFilter) === 'all' || empty($statusFilter),
                        ],
                        [
                            'key' => 'Answered',
                            'label' => 'Answered',
                            'count' => $answeredCallsCount,
                            'is_selected' => strtolower($statusFilter) === 'answered',
                        ],
                        [
                            'key' => 'Busy',
                            'label' => 'Busy',
                            'count' => $busyCallsCount,
                            'is_selected' => strtolower($statusFilter) === 'busy',
                        ],
                        [
                            'key' => 'No Answer',
                            'label' => 'No Answer',
                            'count' => $noAnswerCallsCount,
                            'is_selected' => in_array(strtolower($statusFilter), ['no answer', 'missed', 'rejected', 'declined']),
                        ],
                        [
                            'key' => 'Switched Off',
                            'label' => 'Switched Off',
                            'count' => $switchedOffCallsCount,
                            'is_selected' => in_array(strtolower($statusFilter), ['switched off', 'switch off', 'switched_off', 'not reachable']),
                        ],
                    ],
                ],
                'calls_count' => $totalCallsCount,
                'pagination' => [
                    'current_page'   => $page,
                    'per_page'       => $perPage,
                    'total'          => $totalCallsCount,
                    'last_page'      => $lastPage,
                    'has_more_pages' => $page < $lastPage,
                ],
                'call_details' => $callDetails,
                ...$this->getCallReportModuleData($request, $currentUser, $fromDate, $toDate),
            ],
        ]);
    }

    /**
     * Fetch Proposals, Credit Requests, and Demo Processes for call-report and PDF.
     */
    private function getCallReportModuleData(Request $request, User $currentUser, ?string $fromDate = null, ?string $toDate = null): array
    {
        $targetStaffId = null;
        if (($request->filled('staff_id') || $request->filled('user_id')) && ($currentUser->isAdmin() || $currentUser->isSuperAdmin())) {
            $targetStaffId = (int) ($request->input('staff_id') ?? $request->input('user_id'));
        }

        // 1. Proposals
        $proposalQuery = Proposal::forUser($currentUser)
            ->with(['items', 'leadRequirement:lead_requirements_id,name'])
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', $toDate));
        if ($targetStaffId) {
            $proposalQuery->where(fn ($q) => $q->where('created_by', $targetStaffId)->orWhere('sales_manager_id', $targetStaffId));
        }
        $proposals = $proposalQuery->orderBy('proposal_id', 'desc')->get()->map(function ($p) {
            $pkgLabels = $p->items->map(function ($item) {
                if (!empty($item->product_package)) {
                    return $item->product_package;
                }
                if (isset($item->package) && is_numeric($item->package) && (float) $item->package > 0) {
                    return number_format((float) $item->package);
                }
                return null;
            })->filter()->values()->implode(', ');

            return [
                'proposal_id'      => (int) $p->proposal_id,
                'customer'         => $p->customer_name,
                'product_package'  => $pkgLabels ?: '-',
                'lead_requirement' => $p->lead_requirement_name ?? $p->leadRequirement?->name,
                'status'           => $p->status,
            ];
        })->values();

        // 2. Credit Requests
        $creditQuery = CreditRequest::forUser($currentUser)
            ->with(['customer:customer_id,name', 'requester:id,name'])
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', $toDate));
        if ($targetStaffId) {
            $creditQuery->where('requested_by', $targetStaffId);
        }
        $creditRequests = $creditQuery->orderBy('credit_request_id', 'desc')->get()->map(fn ($cr) => [
            'credit_request_id' => (int) $cr->credit_request_id,
            'name'              => $cr->customer?->name,
            'request_by'        => $cr->requester?->name,
            'status'            => $cr->status,
        ])->values();

        // 3. Demo Processes
        $demoQuery = DemoProcess::forUser($currentUser)
            ->with(['leadRequirement:lead_requirements_id,name'])
            ->when($fromDate, fn ($q) => $q->whereDate('demo_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('demo_date', '<=', $toDate));
        if ($targetStaffId) {
            $demoQuery->where(fn ($q) => $q->where('created_by', $targetStaffId)->orWhere('assigned_by', $targetStaffId)->orWhere('sub_assigned_by', $targetStaffId));
        }
        $demoProcesses = $demoQuery->orderBy('demo_process_id', 'desc')->get()->map(fn ($dp) => [
            'demo_process_id' => (int) $dp->demo_process_id,
            'customer'        => $dp->customer_name,
            'lead'            => $dp->leadRequirement?->name,
            'date'            => $dp->demo_date ? Carbon::parse($dp->demo_date)->format('Y-m-d') : null,
            'time'            => $dp->demo_time,
            'status'          => $dp->status,
        ])->values();

        return [
            'proposals_count'       => $proposals->count(),
            'proposals'             => $proposals,
            'credit_requests_count' => $creditRequests->count(),
            'credit_requests'       => $creditRequests,
            'demo_processes_count'  => $demoProcesses->count(),
            'demo_processes'        => $demoProcesses,
        ];
    }

    /**
     * Generate and export Call Report as PDF.
     * Supports both:
     * 1. Without filter: generates report for all available call records.
     * 2. With filter: generates report applying date, status, staff, type, search filters.
     *
     * GET /api/v1/call-report/pdf
     * GET /api/v1/call-report-pdf
     */
    public function exportPdf(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser && $request->filled('token')) {
            $token = $request->query('token');
            $tokenObj = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
            if ($tokenObj) {
                $currentUser = $tokenObj->tokenable;
                Auth::setUser($currentUser);
            }
        }

        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'call-log-reports.view') && !$this->hasPermission($currentUser, 'call-logs.view')) {
            return $this->permissionDeniedResponse('export Call Report PDF');
        }

        $query = CallLog::forUser($currentUser);

        // Check if any date filter is applied
        $hasDateFilter = $request->filled('date')
            || $request->filled('from_date')
            || $request->filled('to_date')
            || $request->filled('start_date')
            || $request->filled('end_date');

        $isFiltered = false;

        if ($hasDateFilter) {
            $isFiltered = true;
            if ($request->filled('date')) {
                try {
                    $fromDate = Carbon::parse($request->input('date'))->format('Y-m-d');
                } catch (\Exception $e) {
                    $fromDate = date('Y-m-d');
                }
                $toDate = $fromDate;
            } else {
                $rawFromDate = $request->input('from_date') ?? $request->input('start_date') ?? date('Y-m-d');
                $rawToDate = $request->input('to_date') ?? $request->input('end_date') ?? date('Y-m-d');

                try {
                    $fromDate = Carbon::parse($rawFromDate)->format('Y-m-d');
                } catch (\Exception $e) {
                    $fromDate = date('Y-m-d');
                }

                try {
                    $toDate = Carbon::parse($rawToDate)->format('Y-m-d');
                } catch (\Exception $e) {
                    $toDate = date('Y-m-d');
                }

                if ($fromDate > $toDate) {
                    [$fromDate, $toDate] = [$toDate, $fromDate];
                }
            }

            $dateRangeText = ($fromDate === $toDate)
                ? Carbon::parse($fromDate)->format('d M Y')
                : Carbon::parse($fromDate)->format('d M Y') . ' - ' . Carbon::parse($toDate)->format('d M Y');

            $query->where(function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('call_start_time', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                  ->orWhereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
            });
        } else {
            // Scenario 1: Without filter - show all call logs
            $dateRangeText = 'All Time';
        }

        // Status Filter
        $statusFilter = $request->input('status');
        if ($request->filled('status') && strtolower($statusFilter) !== 'all') {
            $isFiltered = true;
            $sf = strtolower($statusFilter);
            if ($sf === 'answered') {
                $query->where(function ($q) {
                    $q->where('call_status', 'Answered')
                      ->orWhere('call_status', 'Completed');
                });
            } elseif ($sf === 'busy') {
                $query->where(function ($q) {
                    $q->where('call_status', 'Busy')
                      ->orWhere('call_status', 'Line Busy');
                });
            } elseif (in_array($sf, ['switched off', 'switch off', 'switched_off', 'not reachable'])) {
                $query->where(function ($q) {
                    $q->where('call_status', 'Switched Off')
                      ->orWhere('call_status', 'Switch Off')
                      ->orWhere('call_status', 'switched_off')
                      ->orWhere('call_status', 'Not Reachable')
                      ->orWhere('call_status', 'Out of Reach');
                });
            } elseif (in_array($sf, ['no answer', 'missed', 'rejected', 'declined'])) {
                $query->where(function ($q) {
                    $q->whereIn('call_status', ['No Answer', 'Missed', 'Rejected', 'Declined', 'Unanswered']);
                });
            } else {
                $query->where(function ($q) use ($statusFilter) {
                    $q->where('call_status', $statusFilter)
                      ->orWhere('call_status', ucfirst($statusFilter));
                });
            }
        }

        // Staff / User filter
        $staffName = null;
        if ($request->filled('staff_id') || $request->filled('user_id')) {
            $isFiltered = true;
            $targetStaffId = $request->input('staff_id') ?? $request->input('user_id');
            if ($currentUser->isAdmin()) {
                $query->where('user_id', $targetStaffId);
            }
            $staffUser = User::find($targetStaffId);
            if ($staffUser) {
                $staffName = $staffUser->name;
            }
        }

        // Call type filter (Inbound / Outbound)
        if ($request->filled('call_type') && strtolower($request->input('call_type')) !== 'all') {
            $isFiltered = true;
            $query->where('call_type', $request->input('call_type'));
        }

        // Customer filter
        if ($request->filled('customer_id')) {
            $isFiltered = true;
            $query->where('customer_id', $request->input('customer_id'));
        }

        // Lead filter
        if ($request->filled('lead_id')) {
            $isFiltered = true;
            $query->where('lead_id', $request->input('lead_id'));
        }

        // Phone search filter
        if ($request->filled('phone')) {
            $isFiltered = true;
            $query->where('phone', 'LIKE', '%' . trim($request->input('phone')) . '%');
        }

        // Keyword search
        if ($request->filled('search')) {
            $isFiltered = true;
            $s = trim($request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('phone', 'LIKE', "%{$s}%")
                  ->orWhere('customer_name', 'LIKE', "%{$s}%")
                  ->orWhere('customer_code', 'LIKE', "%{$s}%");
            });
        }

        $filterMode = $isFiltered ? 'Filtered' : 'All Records (No Filter)';

        $callLogs = $query
            ->with(['customer', 'lead', 'recording', 'user'])
            ->orderBy('call_id', 'DESC')
            ->get();

        $tz = config('app.timezone', 'Asia/Kolkata');

        // Optional time slot filter if passed in export request
        $rawSlot = $request->input('time_slot') ?? $request->input('slot');
        $slotText = null;
        if (!empty($rawSlot)) {
            $isFiltered = true;
            $cleanSlot = strtolower(trim((string) $rawSlot));
            if (in_array($cleanSlot, ['1', '09:00-11:30', '9:00-11:30', '9-11.30', '9-11:30', '9:00 am → 11:30 am', '9:00 am - 11:30 am'])) {
                $slotText = '09:00 AM – 11:30 AM';
                $callLogs = $callLogs->filter(function ($c) use ($tz) {
                    $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                    $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                    return $t >= '09:00' && $t < '11:30';
                });
            } elseif (in_array($cleanSlot, ['2', '11:30-13:30', '11:30-1:30', '11.30-1.30', '11:30-1.30', '11:30 am → 1:30 pm', '11:30 am - 1:30 pm'])) {
                $slotText = '11:30 AM – 01:30 PM';
                $callLogs = $callLogs->filter(function ($c) use ($tz) {
                    $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                    $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                    return $t >= '11:30' && $t <= '13:30';
                });
            } elseif (in_array($cleanSlot, ['3', '14:00-15:00', '2:00-3:00', '2-3', '2:00 pm → 3:00 pm', '2:00 pm - 3:00 pm'])) {
                $slotText = '02:00 PM – 03:00 PM';
                $callLogs = $callLogs->filter(function ($c) use ($tz) {
                    $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                    $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                    return $t >= '14:00' && $t < '15:00';
                });
            } elseif (in_array($cleanSlot, ['4', '15:00-18:00', '3:00-6:00', '3-6', '3:00 pm → 6:00 pm', '3:00 pm - 6:00 pm'])) {
                $slotText = '03:00 PM – 06:00 PM';
                $callLogs = $callLogs->filter(function ($c) use ($tz) {
                    $timeObj = ($c->call_start_time ?: $c->created_at)?->copy()->setTimezone($tz);
                    $t = $timeObj ? $timeObj->format('H:i') : '00:00';
                    return $t >= '15:00' && $t <= '18:00';
                });
            }
        }
        // Calculate summary statistics
        $totalCalls = $callLogs->count();
        $answeredCalls = 0;
        $busyCalls = 0;
        $noAnswerCalls = 0;
        $totalDurationSec = 0;

        // Query Pending Works for mapping into call logs
        $pendingWorkQuery = PendingWork::with('user:id,name,email,mobile_number');

        if ($request->filled('staff_id') || $request->filled('user_id')) {
            $targetStaffId = $request->input('staff_id') ?? $request->input('user_id');
            if ($currentUser->isAdmin() || $currentUser->isSuperAdmin()) {
                $pendingWorkQuery->where('user_id', $targetStaffId);
            } else {
                $pendingWorkQuery->where('user_id', $currentUser->id);
            }
        } else {
            if (!$currentUser->isAdmin() && !$currentUser->isSuperAdmin()) {
                $pendingWorkQuery->where('user_id', $currentUser->id);
            }
        }

        if ($hasDateFilter && !empty($fromDate) && !empty($toDate)) {
            $pendingWorkQuery->whereDate('date', '>=', $fromDate)
                ->whereDate('date', '<=', $toDate);
        }

        if ($request->filled('pending_work_status')) {
            $pendingWorkQuery->where('status', (int) $request->input('pending_work_status'));
        }

        $pendingWorksList = $pendingWorkQuery->orderBy('date', 'desc')->orderBy('pending_id', 'desc')->get();

        $pendingWorksByStaffAndDate = [];
        $pendingWorksByDate = [];
        foreach ($pendingWorksList as $pw) {
            $pwDate = $pw->date ? Carbon::parse($pw->date)->format('Y-m-d') : null;
            if (!$pwDate) {
                continue;
            }
            $staffKey = ($pw->user_id ?? 0) . '_' . $pwDate;
            if (!isset($pendingWorksByStaffAndDate[$staffKey])) {
                $pendingWorksByStaffAndDate[$staffKey] = [];
            }
            if (!empty(trim((string)$pw->notes))) {
                $pendingWorksByStaffAndDate[$staffKey][] = trim($pw->notes);
            }

            if (!isset($pendingWorksByDate[$pwDate])) {
                $pendingWorksByDate[$pwDate] = [];
            }
            if (!empty(trim((string)$pw->notes))) {
                $pendingWorksByDate[$pwDate][] = trim($pw->notes);
            }
        }

        // Query Daily Learnings for mapping into call logs
        $dailyLearningQuery = DailyLearning::with('user:id,name,email,mobile_number');

        if ($request->filled('staff_id') || $request->filled('user_id')) {
            $targetStaffId = $request->input('staff_id') ?? $request->input('user_id');
            if ($currentUser->isAdmin() || $currentUser->isSuperAdmin()) {
                $dailyLearningQuery->where('user_id', $targetStaffId);
            } else {
                $dailyLearningQuery->where('user_id', $currentUser->id);
            }
        } else {
            if (!$currentUser->isAdmin() && !$currentUser->isSuperAdmin()) {
                $dailyLearningQuery->where('user_id', $currentUser->id);
            }
        }

        if ($hasDateFilter && !empty($fromDate) && !empty($toDate)) {
            $dailyLearningQuery->whereDate('date', '>=', $fromDate)
                ->whereDate('date', '<=', $toDate);
        }

        $dailyLearningsList = $dailyLearningQuery->orderBy('date', 'desc')->orderBy('daily_learning_id', 'desc')->get();

        $dailyLearningsByStaffAndDate = [];
        $dailyLearningsByDate = [];
        foreach ($dailyLearningsList as $dl) {
            $dlDate = $dl->date ? Carbon::parse($dl->date)->format('Y-m-d') : null;
            if (!$dlDate) {
                continue;
            }
            $staffKey = ($dl->user_id ?? 0) . '_' . $dlDate;
            if (!isset($dailyLearningsByStaffAndDate[$staffKey])) {
                $dailyLearningsByStaffAndDate[$staffKey] = [];
            }
            if (!empty(trim((string)$dl->notes))) {
                $dailyLearningsByStaffAndDate[$staffKey][] = trim($dl->notes);
            }

            if (!isset($dailyLearningsByDate[$dlDate])) {
                $dailyLearningsByDate[$dlDate] = [];
            }
            if (!empty(trim((string)$dl->notes))) {
                $dailyLearningsByDate[$dlDate][] = trim($dl->notes);
            }
        }

        $formattedCalls = [];

        foreach ($callLogs as $log) {
            $statusLower = strtolower(trim($log->call_status ?? ''));
            if (in_array($statusLower, ['answered', 'completed'])) {
                $answeredCalls++;
                $displayStatus = 'Answered';
            } elseif (in_array($statusLower, ['busy', 'line busy'])) {
                $busyCalls++;
                $displayStatus = 'Busy';
            } elseif (in_array($statusLower, ['switched off', 'switch off', 'switched_off', 'not reachable', 'out of reach'])) {
                $noAnswerCalls++;
                $displayStatus = 'Switched Off';
            } elseif (in_array($statusLower, ['no answer', 'missed', 'rejected', 'declined', 'unanswered'])) {
                $noAnswerCalls++;
                $displayStatus = 'No Answer';
            } else {
                $displayStatus = $log->call_status ?: 'No Answer';
                $noAnswerCalls++;
            }

            // Duration calculation
            $dur = $log->duration;
            $durSec = 0;
            if (is_numeric($dur)) {
                $durSec = (int) $dur;
            } elseif (is_string($dur) && str_contains($dur, ':')) {
                $parts = explode(':', $dur);
                if (count($parts) === 3) {
                    $durSec = ((int)$parts[0] * 3600) + ((int)$parts[1] * 60) + (int)$parts[2];
                } elseif (count($parts) === 2) {
                    $durSec = ((int)$parts[0] * 60) + (int)$parts[1];
                }
            }
            $totalDurationSec += $durSec;

            $formattedDuration = $durSec > 0
                ? sprintf('%02d:%02d', floor($durSec / 60), $durSec % 60)
                : ($log->duration ?: '00:00');

            $startTime = $log->call_start_time ? $log->call_start_time->copy()->setTimezone($tz) : null;
            $createdAt = $log->created_at ? $log->created_at->copy()->setTimezone($tz) : null;
            $primaryTime = $startTime ?: $createdAt;
            $callDateYmd = $primaryTime ? $primaryTime->format('Y-m-d') : null;

            $customerName = $log->customer_name ?: ($log->customer ? $log->customer->name : 'Unknown Customer');
            $customerId = $log->customer_code ?? (!empty($log->customer_id) ? "CUST_{$log->customer_id}" : null);

            $staffId = $log->user_id ?? 0;
            $staffDateKey = $staffId . '_' . $callDateYmd;
            $pwNotesList = $pendingWorksByStaffAndDate[$staffDateKey]
                ?? ($pendingWorksByDate[$callDateYmd] ?? []);
            $pwNotesText = !empty($pwNotesList) ? implode("\n", array_unique($pwNotesList)) : null;

            $dlNotesList = $dailyLearningsByStaffAndDate[$staffDateKey]
                ?? ($dailyLearningsByDate[$callDateYmd] ?? []);
            $dlNotesText = !empty($dlNotesList) ? implode("\n", array_unique($dlNotesList)) : null;

            $formattedCalls[] = [
                'call_id' => (int) $log->call_id,
                'call_date' => $primaryTime ? $primaryTime->format('d M Y') : '—',
                'call_time' => $primaryTime ? $primaryTime->format('g:i A') : '—',
                'customer_name' => $customerName,
                'customer_id' => $customerId,
                'phone_number' => $log->phone ?: '—',
                'lead_id' => $log->lead_id ? (int) $log->lead_id : null,
                'lead_title' => $log->lead ? $log->lead->lead_title : null,
                'dealer_id' => $log->dealer_id ? (int) $log->dealer_id : null,
                'dealer_name' => $log->dealer ? $log->dealer->name : null,
                'dealer_type' => $log->dealer ? $log->dealer->dealer_type : null,
                'call_for' => $log->dealer_id ? 'dealer' : (($log->call_category ?? 'customer') === 'staff' ? 'staff' : 'lead'),
                'call_type' => $log->call_type ? ucfirst($log->call_type) : 'Outbound',
                'duration' => $formattedDuration,
                'status' => $displayStatus,
                'staff_name' => $log->user ? $log->user->name : 'Staff',
                'notes' => $log->notes,
            'remarks' => $log->notes,
                'pending_work_notes' => $pwNotesText,
                'daily_learning_notes' => $dlNotesText,
            ];
        }

        // Format total duration string
        $hours = floor($totalDurationSec / 3600);
        $minutes = floor(($totalDurationSec % 3600) / 60);
        $seconds = $totalDurationSec % 60;
        if ($hours > 0) {
            $formattedTotalDuration = "{$hours}h {$minutes}m {$seconds}s";
        } elseif ($minutes > 0) {
            $formattedTotalDuration = "{$minutes}m {$seconds}s";
        } else {
            $formattedTotalDuration = "{$seconds}s";
        }

        $viewData = [
            'filters' => [
                'date_range_text' => $dateRangeText,
                'status' => $request->input('status', 'All'),
                'time_slot' => $slotText,
                'staff_name' => $staffName,
                'call_type' => $request->input('call_type', 'All'),
                'filter_mode' => $filterMode,
            ],
            'generated_at' => Carbon::now($tz)->format('d M Y, g:i A'),
            'generated_by' => $currentUser->name ?? 'Admin',
            'summary' => [
                'total_calls' => $totalCalls,
                'answered_calls' => $answeredCalls,
                'busy_calls' => $busyCalls,
                'no_answer_calls' => $noAnswerCalls,
                'total_duration' => $formattedTotalDuration,
            ],
            'calls' => $formattedCalls,
            ...$this->getCallReportModuleData($request, $currentUser, $hasDateFilter ? $fromDate : null, $hasDateFilter ? $toDate : null),
        ];

        // Ensure DomPDF wrapper is registered in container even if cache/packages.php is stale on live server
        if (!app()->bound('dompdf.wrapper')) {
            (new \Barryvdh\DomPDF\ServiceProvider(app()))->register();
        }

        $pdf = Pdf::loadView('call_logs.pdf', $viewData)
            ->setPaper('a4', 'landscape');

        $dateSlug = $hasDateFilter ? str_replace([' ', '-', '/'], '_', $dateRangeText) : 'all_time';
        $fileName = 'call_report_' . $dateSlug . '_' . date('Ymd_His') . '.pdf';

        // Support JSON response with base64 for mobile apps if requested
        if ($request->input('format') === 'json' || $request->boolean('base64')) {
            $pdfContent = $pdf->output();
            return response()->json([
                'status' => true,
                'message' => 'Call report PDF generated successfully.',
                'filter_mode' => $filterMode,
                'date_range' => $dateRangeText,
                'total_records' => $totalCalls,
                'filename' => $fileName,
                'pdf_base64' => base64_encode($pdfContent),
            ]);
        }

        // Stream or download
        if ($request->input('action') === 'stream' || $request->boolean('stream') || $request->input('view') === '1') {
            return $pdf->stream($fileName);
        }

        return $pdf->download($fileName);
    }

    /**
     * Retrieve Total Calls, Customers, Leads, and Follow-ups summary with period filter (day, week, month, year, all).
     * GET /api/v1/dashboard/total-calls
     * GET /api/v1/calls/summary
     */
    public function totalCallsSummary(Request $request): JsonResponse
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $period = $request->input('period', 'day');
        $validPeriods = ['day', 'today', 'daily', 'week', 'weekly', 'month', 'monthly', 'year', 'yearly', 'all', 'all_time'];
        if (!in_array(strtolower((string)$period), $validPeriods)) {
            $period = 'day';
        }

        $data = CallLog::getSummaryForUser($currentUser, $period);

        // Additive Daily Call Target metrics (aligned with Phase 3 & Bank Manager Dashboard)
        $targetDate = $request->input('date') ?: Carbon::today()->toDateString();

        if (!$currentUser->isAdmin() && !$currentUser->isSuperAdmin()) {
            // Non-admin users always see their own personal daily call target & progress
            $empIds = [$currentUser->id];
            $dailyTarget = $currentUser->effective_daily_call_target;
        } else {
            $scopedIds = $currentUser->scopedStaffIds();

            if ($scopedIds === null) {
                $empQuery = User::query()
                    ->where('id', '!=', 1)
                    ->whereDoesntHave('roles', function ($q) {
                        $q->whereIn('name', ['Super Admin', 'Super-Admin', 'super admin', 'super-admin', 'Admin', 'admin']);
                    });
            } else {
                $empQuery = User::query()->whereIn('id', $scopedIds);
            }

            $employees = $empQuery->get(['id', 'daily_call_target']);
            $empIds = $employees->pluck('id')->all();

            $dailyTarget = $employees->sum(fn ($emp) => $emp->effective_daily_call_target);
            if ($dailyTarget === 0 && $employees->isEmpty()) {
                $dailyTarget = $currentUser->effective_daily_call_target;
                $empIds = [$currentUser->id];
            }
        }

        $completedCalls = CallLog::forUser($currentUser)
            ->whereIn('user_id', !empty($empIds) ? $empIds : [0])
            ->whereIn('call_status', ['Answered', 'Completed'])
            ->where(function ($q) use ($targetDate) {
                $q->whereDate('call_start_time', $targetDate)
                  ->orWhere(function ($q2) use ($targetDate) {
                      $q2->whereNull('call_start_time')
                         ->whereDate('created_at', $targetDate);
                  });
            })
            ->count();

        $pendingCalls = max(0, $dailyTarget - $completedCalls);
        $achievementPct = $dailyTarget > 0 ? round(($completedCalls / $dailyTarget) * 100, 1) : 0;

        $dealerCallsToday = 0;
        $leadCallsToday = $completedCalls;
        if (\Illuminate\Support\Facades\Schema::hasColumn('call_logs', 'dealer_id')) {
            $dealerCallsToday = CallLog::forUser($currentUser)
                ->whereIn('user_id', !empty($empIds) ? $empIds : [0])
                ->whereIn('call_status', ['Answered', 'Completed'])
                ->whereNotNull('dealer_id')
                ->where(function ($q) use ($targetDate) {
                    $q->whereDate('call_start_time', $targetDate)
                      ->orWhere(function ($q2) use ($targetDate) {
                          $q2->whereNull('call_start_time')
                             ->whereDate('created_at', $targetDate);
                      });
                })
                ->count();
            $leadCallsToday = max(0, $completedCalls - $dealerCallsToday);
        }

        // Today's Loan Pipeline stats for Mobile User Dashboard
        $hasPipelineCols = \Illuminate\Support\Facades\Schema::hasColumn('leads', 'login_date')
            && \Illuminate\Support\Facades\Schema::hasColumn('leads', 'dispatched_date');
        $hasExpectedCol = \Illuminate\Support\Facades\Schema::hasColumn('leads', 'expected_amount');
        $hasApprovedCol = \Illuminate\Support\Facades\Schema::hasColumn('leads', 'approved_amount');
        $hasDebitedCol = \Illuminate\Support\Facades\Schema::hasColumn('leads', 'debited_amount');
        $hasLostCol = \Illuminate\Support\Facades\Schema::hasColumn('leads', 'lost_reason_id');

        $leadBase = Lead::forUser($currentUser);
        $tsStart = $targetDate . ' 00:00:00';
        $tsEnd = $targetDate . ' 23:59:59';

        $applyPipeFilter = function ($q, string $dateCol, string $stagePattern) use ($hasPipelineCols, $targetDate, $tsStart, $tsEnd) {
            if ($hasPipelineCols) {
                $q->whereDate("leads.{$dateCol}", $targetDate)
                  ->orWhere(function ($sub) use ($dateCol, $stagePattern, $tsStart, $tsEnd) {
                      $sub->whereNull("leads.{$dateCol}")
                          ->whereHas('leadStage', fn ($sq) => $sq->whereRaw($stagePattern))
                          ->whereBetween('leads.updated_at', [$tsStart, $tsEnd]);
                  });
            } else {
                $q->whereHas('leadStage', fn ($sq) => $sq->whereRaw($stagePattern))
                  ->whereBetween('leads.updated_at', [$tsStart, $tsEnd]);
            }
        };

        $loginRows = (clone $leadBase)->where(fn ($q) => $applyPipeFilter($q, 'login_date', "LOWER(name) LIKE '%login%'"));
        $loginCount = (clone $loginRows)->count();
        $loginAmount = $hasPipelineCols
            ? (float) (clone $loginRows)->selectRaw('COALESCE(SUM(COALESCE(login_amount, expected_amount, 0)), 0) as amt')->value('amt')
            : ($hasExpectedCol
                ? (float) (clone $loginRows)->selectRaw('COALESCE(SUM(COALESCE(expected_amount, 0)), 0) as amt')->value('amt')
                : 0.0);

        $approvedRows = (clone $leadBase)->where(fn ($q) => $applyPipeFilter($q, 'approved_date', "LOWER(name) LIKE '%approved%'"));
        $approvedCount = (clone $approvedRows)->count();
        $approvedAmount = $hasApprovedCol
            ? (float) (clone $approvedRows)->selectRaw('COALESCE(SUM(COALESCE(approved_amount, 0)), 0) as amt')->value('amt')
            : 0.0;

        $dispatchedRows = (clone $leadBase)->where(fn ($q) => $applyPipeFilter($q, 'dispatched_date', "(LOWER(name) LIKE '%debited%' OR LOWER(name) LIKE '%dispatched%')"));
        $dispatchedCount = (clone $dispatchedRows)->count();
        $dispatchedAmount = $hasDebitedCol
            ? (float) (clone $dispatchedRows)->selectRaw('COALESCE(SUM(COALESCE(debited_amount, 0)), 0) as amt')->value('amt')
            : 0.0;

        $rejectedRows = (clone $leadBase)->where(function ($q) use ($hasLostCol) {
            if ($hasLostCol) {
                $q->whereNotNull('leads.lost_reason_id')
                  ->orWhereHas('leadStage', fn ($sq) => $sq->whereRaw("LOWER(name) LIKE '%reject%' OR LOWER(name) LIKE '%lost%'"));
            } else {
                $q->whereHas('leadStage', fn ($sq) => $sq->whereRaw("LOWER(name) LIKE '%reject%' OR LOWER(name) LIKE '%lost%'"));
            }
        })->whereBetween('leads.updated_at', [$tsStart, $tsEnd]);
        $rejectedCount = $rejectedRows->count();

        $data['daily_target']                  = $dailyTarget;
        $data['completed_calls']               = $completedCalls;
        $data['pending_calls']                 = $pendingCalls;
        $data['dealer_calls_today']            = $dealerCallsToday;
        $data['lead_calls_today']              = $leadCallsToday;
        $data['target_achievement_percentage'] = $achievementPct;
        $data['target_date']                   = $targetDate;

        $data['today_login_count']             = $loginCount;
        $data['today_login_amount']            = round($loginAmount, 2);
        $data['today_approved_count']          = $approvedCount;
        $data['today_approved_amount']         = round($approvedAmount, 2);
        $data['today_dispatched_count']        = $dispatchedCount;
        $data['today_dispatched_amount']       = round($dispatchedAmount, 2);
        $data['today_rejected_count']          = $rejectedCount;
        $data['loan_pipeline'] = [
            'login' => [
                'count'  => $loginCount,
                'amount' => round($loginAmount, 2),
            ],
            'approved' => [
                'count'  => $approvedCount,
                'amount' => round($approvedAmount, 2),
            ],
            'dispatched' => [
                'count'  => $dispatchedCount,
                'amount' => round($dispatchedAmount, 2),
            ],
            'rejected' => [
                'count' => $rejectedCount,
            ],
        ];

        return response()->json([
            'status'  => true,
            'message' => 'Dashboard summary retrieved successfully.',
            'period'  => $data['period'],
            'data'    => $data,
        ]);
    }
}
