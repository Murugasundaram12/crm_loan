<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\CallRecording;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\Lead;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CallRecordingController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        $user         = Auth::user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        $data['leads']     = Lead::forUser($user)->with('customer')->orderBy('lead_id', 'DESC')->get();
        $data['dealers']   = Dealer::forUser($user)->where('status', 1)->orderBy('name')->get(['id', 'name', 'mobile', 'dealer_type']);
        $data['staffs']    = $isSuperAdmin ? User::staffOnly()->orderBy('name')->get() : User::where('id', $user->id)->get();
        $data['customers'] = Customer::forUser($user)->where('status', 1)->orderBy('name')->get();

        return view('call_recordings.view', $data);
    }

    public function listData(Request $request = null)
    {
        $request = $request ?? request();

        $query = CallRecording::forUser(Auth::user())->with([
            'lead:lead_id,lead_title,customer_id',
            'lead.customer:customer_id,name',
            'dealer:id,name,mobile,dealer_type',
            'creator:id,name'
        ]);

        if ($request->filled('user_id')) {
            $query->where('created_by', $request->input('user_id'));
        }

        if ($request->filled('lead_id')) {
            $query->where('lead_id', $request->input('lead_id'));
        }

        if ($request->filled('dealer_id')) {
            $query->where('dealer_id', (int) $request->input('dealer_id'));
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

        $countBase = clone $query;
        $categoryCounts = [
            'all'    => (clone $countBase)->count(),
            'lead'   => (clone $countBase)->whereNull('dealer_id')->count(),
            'dealer' => (clone $countBase)->whereNotNull('dealer_id')->count(),
        ];

        if ($request->filled('call_for')) {
            $callFor = strtolower(trim((string) $request->input('call_for')));
            if ($callFor === 'dealer') {
                $query->whereNotNull('dealer_id');
            } elseif ($callFor === 'lead') {
                $query->whereNull('dealer_id');
            }
        }

        $recordings = $query->orderBy('call_id', 'DESC')->get()->map(function ($rec) {
            $arr = $rec->toArray();
            $arr['recording_url'] = route('admin.call-recordings.play', $rec->call_id);
            return $arr;
        });

        return response()->json([
            'status'          => true,
            'data'            => $recordings,
            'category_counts' => $categoryCounts,
        ]);
    }

    /**
     * Authenticated & scoped Web playback for a call recording.
     */
    public function play($id)
    {
        $recording = CallRecording::forUser(Auth::user())->find($id);
        if (!$recording || empty($recording->recording_file)) {
            abort(404, 'Call recording not found.');
        }

        $relativePath = ltrim(str_replace('\\', '/', (string) $recording->recording_file), '/');
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            abort(403, 'Invalid recording path.');
        }

        $fullPath = realpath(public_path($relativePath));
        $publicRoot = realpath(public_path());
        if (!$fullPath || !$publicRoot || !str_starts_with($fullPath, $publicRoot) || !is_file($fullPath)) {
            abort(404, 'Recording file not found.');
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'mp3'  => 'audio/mpeg',
            'wav'  => 'audio/wav',
            'm4a'  => 'audio/mp4',
            'aac'  => 'audio/aac',
            'ogg'  => 'audio/ogg',
            'webm' => 'audio/webm',
        ];
        $headers = [
            'Accept-Ranges' => 'bytes',
        ];
        if (isset($mimeMap[$ext])) {
            $headers['Content-Type'] = $mimeMap[$ext];
        }

        return response()->file($fullPath, $headers);
    }

    public function store(Request $request)
    {
        $callFor = strtolower(trim((string) $request->input('call_for', 'lead')));
        $validated = $request->validate([
            'call_for'       => ['nullable', 'in:lead,dealer'],
            'lead_id'        => [$callFor === 'dealer' ? 'nullable' : 'required', 'exists:leads,lead_id'],
            'dealer_id'      => [$callFor === 'dealer' ? 'required' : 'nullable', 'exists:dealers,id'],
            'duration'       => ['nullable', 'string', 'max:100'],
            'recording_file' => ['required', 'file', 'max:20480', 'mimes:mp3,mpeg,mpga,mp4,wav,m4a,ogg,aac,webm,flac'],
        ]);

        if ($request->hasFile('recording_file')) {
            $file = $request->file('recording_file');
            $fileName = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
            $destinationPath = public_path('uploads/call_recordings');

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            $file->move($destinationPath, $fileName);
            $filePath = 'uploads/call_recordings/' . $fileName;

            $recording = CallRecording::create([
                'lead_id'        => $callFor === 'dealer' ? null : ($validated['lead_id'] ?? null),
                'dealer_id'      => $callFor === 'dealer' ? ($validated['dealer_id'] ?? null) : null,
                'duration'       => $validated['duration'] ?? null,
                'recording_file' => $filePath,
                'created_by'     => Auth::id(),
            ]);

            // Auto-create a corresponding CallLog entry so manual uploads appear in Call Logs & Call Log Report
            $user = Auth::user();
            $phone = '-';
            $custId = null;
            $custName = null;
            $branchId = $user?->branch_id;
            $teamId = $user?->team_id;

            if ($recording->dealer_id) {
                $dealer = Dealer::find($recording->dealer_id);
                if ($dealer) {
                    $phone = $dealer->mobile ?: '-';
                    $custName = $dealer->name;
                    $branchId = $dealer->branch_id ?? $branchId;
                }
            } elseif ($recording->lead_id) {
                $lead = Lead::with('customer')->find($recording->lead_id);
                if ($lead) {
                    $phone = $lead->mobile ?: ($lead->customer?->mobile ?: '-');
                    $custId = $lead->customer_id;
                    $custName = $lead->customer_name ?: $lead->customer?->name;
                    $branchId = $lead->branch_id ?? $branchId;
                    $teamId = $lead->team_id ?? $teamId;
                }
            }

            CallLog::create([
                'user_id'         => Auth::id(),
                'lead_id'         => $recording->lead_id,
                'dealer_id'       => $recording->dealer_id,
                'customer_id'     => $custId,
                'customer_name'   => $custName,
                'call_category'   => 'customer',
                'phone'           => $phone,
                'call_type'       => 'Outbound',
                'duration'        => $recording->duration ?? '00:00',
                'call_status'     => 'Answered',
                'recording_id'    => $recording->call_id,
                'call_start_time' => now(),
                'call_end_time'   => now(),
                'branch_id'       => $branchId,
                'team_id'         => $teamId,
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'Call recording uploaded successfully.',
                'data'    => $recording
            ]);
        }

        return response()->json([
            'status'  => false,
            'message' => 'Audio file upload failed.'
        ], 422);
    }

    public function edit($id)
    {
        $recording = CallRecording::forUser(Auth::user())->with(['lead.customer', 'dealer:id,name,mobile,dealer_type', 'creator'])->find($id);
        if (!$recording) {
            return response()->json([
                'status'  => false,
                'message' => 'Call recording not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $recording
        ]);
    }

    public function update(Request $request, $id)
    {
        $recording = CallRecording::forUser(Auth::user())->find($id);
        if (!$recording) {
            return response()->json([
                'status'  => false,
                'message' => 'Call recording not found.'
            ], 404);
        }

        $callFor = strtolower(trim((string) $request->input('call_for', $recording->dealer_id ? 'dealer' : 'lead')));
        $validated = $request->validate([
            'call_for'       => ['nullable', 'in:lead,dealer'],
            'lead_id'        => [$callFor === 'dealer' ? 'nullable' : 'required', 'exists:leads,lead_id'],
            'dealer_id'      => [$callFor === 'dealer' ? 'required' : 'nullable', 'exists:dealers,id'],
            'duration'       => ['nullable', 'string', 'max:100'],
            'recording_file' => ['nullable', 'file', 'max:20480', 'mimes:mp3,mpeg,mpga,mp4,wav,m4a,ogg,aac,webm,flac'],
        ]);

        $recording->lead_id   = $callFor === 'dealer' ? null : ($validated['lead_id'] ?? null);
        $recording->dealer_id = $callFor === 'dealer' ? ($validated['dealer_id'] ?? null) : null;
        $recording->duration  = $validated['duration'] ?? null;

        if ($request->hasFile('recording_file')) {
            // Delete old file
            if (!empty($recording->recording_file) && file_exists(public_path($recording->recording_file))) {
                @unlink(public_path($recording->recording_file));
            }

            $file = $request->file('recording_file');
            $fileName = time() . '_' . str_replace(' ', '_', $file->getClientOriginalName());
            $destinationPath = public_path('uploads/call_recordings');

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            $file->move($destinationPath, $fileName);
            $recording->recording_file = 'uploads/call_recordings/' . $fileName;
        }

        $recording->save();

        return response()->json([
            'status'  => true,
            'message' => 'Call recording updated successfully.',
            'data'    => $recording
        ]);
    }

    public function destroy($id)
    {
        $recording = CallRecording::forUser(Auth::user())->find($id);
        if (!$recording) {
            return response()->json([
                'status'  => false,
                'message' => 'Call recording not found.'
            ], 404);
        }

        // Delete physical audio file from storage
        delete_file($recording->recording_file);

        $recording->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Call recording and audio file deleted successfully.'
        ]);
    }
}
