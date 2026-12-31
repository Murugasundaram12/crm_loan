<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\CallRecording;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CallLogController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        return view('call_logs.view', $this->formData());
    }

    public function listData(Request $request = null)
    {
        $request = $request ?? request();

        $query = CallLog::forUser(Auth::user())->with($this->relations());

        if ($request->filled('user_id')) {
            $uid = $request->input('user_id');
            $query->where(fn ($q) => $q->where('user_id', $uid)->orWhere('to_user_id', $uid));
        }

        $countBase = clone $query;
        $catCounts = [
            'all'      => (clone $countBase)->count(),
            'customer' => (clone $countBase)->where('call_category', 'customer')->whereNull('dealer_id')->count(),
            'dealer'   => (clone $countBase)->whereNotNull('dealer_id')->count(),
            'staff'    => (clone $countBase)->where('call_category', 'staff')->count(),
        ];

        if ($request->filled('call_category')) {
            $cat = strtolower(trim((string) $request->input('call_category')));
            if ($cat === 'dealer') {
                $query->whereNotNull('dealer_id');
            } elseif ($cat === 'customer') {
                $query->where('call_category', 'customer')->whereNull('dealer_id');
            } elseif ($cat === 'staff') {
                $query->where('call_category', 'staff');
            }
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

        $filterType = $request->input('filter_type', 'all');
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
                $startOfWeek = Carbon::now()->setISODate($wYear, $wWeek)->startOfWeek();
                $endOfWeek   = Carbon::now()->setISODate($wYear, $wWeek)->endOfWeek();
                $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            } else {
                $refDate = !empty($startDate) ? Carbon::parse($startDate) : (!empty($date) ? Carbon::parse($date) : Carbon::today());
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

        $logs = $query->orderBy('call_id', 'DESC')->get()->map(function ($log) {
            $arr = $log->toArray();
            $recId = $log->recording_id ?? ($log->recording?->call_id);
            if ($recId) {
                $arr['recording_url'] = route('admin.call-recordings.play', $recId);
            }
            return $arr;
        });

        return response()->json([
            'status'          => true,
            'data'            => $logs,
            'category_counts' => $catCounts,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateCallLog($request);

        if (empty($validated['user_id'])) {
            $validated['user_id'] = Auth::id();
        }

        if (!empty($validated['to_user_id'])) {
            $validated['call_category'] = 'staff';
        } elseif (empty($validated['lead_id']) && !empty($validated['phone'])) {
            $digitsOnly = preg_replace('/\D/', '', $validated['phone']);
            $last10 = strlen($digitsOnly) >= 10 ? substr($digitsOnly, -10) : '';
            if ($last10 !== '') {
                $matchedStaff = User::where('id', '!=', $validated['user_id'])
                    ->where('status', 1)
                    ->whereRaw("REPLACE(REPLACE(REPLACE(COALESCE(mobile_number, ''), ' ', ''), '-', ''), '+', '') LIKE ?", ["%{$last10}%"])
                    ->first();
                if ($matchedStaff) {
                    $validated['to_user_id'] = $matchedStaff->id;
                    $validated['call_category'] = 'staff';
                    $validated['customer_name'] = $matchedStaff->name;
                }
            }
        }
        $validated['call_category'] = $validated['call_category'] ?? 'customer';

        $log = CallLog::create($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Call log saved successfully.',
            'data'    => $log,
        ]);
    }

    public function edit($id)
    {
        $log = CallLog::forUser(Auth::user())->with($this->relations())->find($id);

        if (!$log) {
            return response()->json([
                'status'  => false,
                'message' => 'Call log not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $log,
        ]);
    }

    public function update(Request $request, $id)
    {
        $log = CallLog::forUser(Auth::user())->find($id);

        if (!$log) {
            return response()->json([
                'status'  => false,
                'message' => 'Call log not found.',
            ], 404);
        }

        $log->update($this->validateCallLog($request));

        return response()->json([
            'status'  => true,
            'message' => 'Call log updated successfully.',
            'data'    => $log,
        ]);
    }

    public function destroy($id)
    {
        $log = CallLog::forUser(Auth::user())->find($id);

        if (!$log) {
            return response()->json([
                'status'  => false,
                'message' => 'Call log not found.',
            ], 404);
        }

        $log->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Call log deleted successfully.',
        ]);
    }

    public function report(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->reportData($request);
        }

        return view('call_logs.report', $this->formData());
    }

    public function reportData(Request $request)
    {
        $countBase = $this->filteredReportQuery($request, false);
        $catCounts = [
            'all'      => (clone $countBase)->count(),
            'customer' => (clone $countBase)->where('call_category', 'customer')->whereNull('dealer_id')->count(),
            'dealer'   => (clone $countBase)->whereNotNull('dealer_id')->count(),
            'staff'    => (clone $countBase)->where('call_category', 'staff')->count(),
        ];

        $logs = $this->filteredReportQuery($request, true)
            ->with($this->relations())
            ->orderBy('created_at', 'DESC')
            ->get();

        return response()->json([
            'status'          => true,
            'summary'         => $this->summary($logs),
            'category_counts' => $catCounts,
            'data'            => $logs,
        ]);
    }

    private function formData(): array
    {
        $user         = Auth::user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        return [
            'leads'      => Lead::forUser($user)->with('customer')->orderBy('lead_id', 'DESC')->get(),
            'staffs'     => $isSuperAdmin ? User::staffOnly()->orderBy('name')->get() : User::where('id', $user->id)->get(),
            'customers'  => Customer::forUser($user)->where('status', 1)->orderBy('name')->get(),
            'recordings' => CallRecording::forUser($user)->with('lead.customer')->orderBy('call_id', 'DESC')->get(),
        ];
    }

    private function relations(): array
    {
        return [
            'customer:customer_id,name',
            'dealer:id,name,mobile,dealer_type',
            'lead:lead_id,lead_title,customer_id',
            'lead.customer:customer_id,name',
            'user:id,name,email',
            'toUser:id,name,email,mobile_number',
            'recording:call_id,lead_id,duration,recording_file',
        ];
    }

    private function validateCallLog(Request $request): array
    {
        return $request->validate([
            'lead_id'       => ['nullable', 'exists:leads,lead_id'],
            'user_id'       => ['nullable', 'exists:users,id'],
            'to_user_id'    => ['nullable', 'exists:users,id'],
            'call_category' => ['nullable', 'in:customer,staff'],
            'phone'         => ['required', 'string', 'max:30'],
            'call_type'     => ['required', 'string', 'max:50'],
            'duration'      => ['nullable', 'string', 'max:100'],
            'call_status'   => ['required', 'string', 'max:100'],
            'recording_id'  => ['nullable', 'exists:call_recordings,call_id'],
            'created_at'    => ['nullable', 'date'],
        ]);
    }

    private function filteredReportQuery(Request $request, bool $applyCategory = true)
    {
        $user       = Auth::user();
        $filterType = $request->input('filter_type', 'all');
        $date       = $request->input('date');
        $month      = $request->input('month');
        $startDate  = $request->input('start_date');
        $endDate    = $request->input('end_date');

        $query = CallLog::forUser($user);

        if ($request->filled('user_id')) {
            $uid = $request->input('user_id');
            $query->where(fn ($q) => $q->where('user_id', $uid)->orWhere('to_user_id', $uid));
        }

        if ($applyCategory && $request->filled('call_category')) {
            $cat = strtolower(trim((string) $request->input('call_category')));
            if ($cat === 'dealer') {
                $query->whereNotNull('dealer_id');
            } elseif ($cat === 'customer') {
                $query->where('call_category', 'customer')->whereNull('dealer_id');
            } elseif ($cat === 'staff') {
                $query->where('call_category', 'staff');
            }
        }

        if ($request->filled('lead_id')) {
            $query->where('lead_id', $request->input('lead_id'));
        }

        if ($request->filled('call_type')) {
            $query->where('call_type', $request->input('call_type'));
        }

        if ($request->filled('call_status')) {
            $query->where('call_status', $request->input('call_status'));
        } elseif ($request->filled('status')) {
            $query->where('call_status', $request->input('status'));
        }

        if ($filterType === 'daily' && !empty($date)) {
            $query->whereDate('created_at', $date);
        } elseif ($filterType === 'weekly') {
            $refDate = !empty($startDate) ? Carbon::parse($startDate) : Carbon::today();
            $query->whereBetween('created_at', [
                $refDate->copy()->startOfWeek(),
                $refDate->copy()->endOfWeek(),
            ]);
        } elseif ($filterType === 'monthly') {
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

        return $query;
    }

    private function summary($logs): array
    {
        return [
            'total_calls'     => $logs->count(),
            'inbound_calls'   => $logs->where('call_type', 'Inbound')->count(),
            'outbound_calls'  => $logs->where('call_type', 'Outbound')->count(),
            'missed_calls'    => $logs->filter(fn ($log) => in_array($log->call_status, ['Missed', 'No Answer']))->count(),
            'completed_calls' => $logs->filter(fn ($log) => in_array(strtolower(trim((string) $log->call_status)), ['answered', 'completed'], true))->count(),
            'recorded_calls'  => $logs->whereNotNull('recording_id')->count(),
        ];
    }
}
