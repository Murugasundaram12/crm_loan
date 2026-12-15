<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PendingWork;
use App\Traits\NormalizesApiPayload;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PendingWorkApiController extends Controller
{
    use NormalizesApiPayload;

    private const STATUS_LABEL_MAP = [
        '0'          => PendingWork::STATUS_PENDING,
        'pending'    => PendingWork::STATUS_PENDING,
        'open'       => PendingWork::STATUS_PENDING,
        '1'          => PendingWork::STATUS_PROCESS,
        'process'    => PendingWork::STATUS_PROCESS,
        'in process' => PendingWork::STATUS_PROCESS,
        'in_process' => PendingWork::STATUS_PROCESS,
        'progress'   => PendingWork::STATUS_PROCESS,
        '2'          => PendingWork::STATUS_FINISHED,
        'finished'   => PendingWork::STATUS_FINISHED,
        'completed'  => PendingWork::STATUS_FINISHED,
        'done'       => PendingWork::STATUS_FINISHED,
    ];

    /**
     * List pending works for the authenticated staff.
     * GET /api/v1/pending-works
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $query = PendingWork::forUser($user)->with('user:id,name,email,mobile_number,designation');

        // Allow Admin to filter by specific staff user_id
        $staffId = $this->positiveIntFilter($request, 'staff_id');
        if ($staffId && ($user->isAdmin() || $user->isSuperAdmin())) {
            $query->where('user_id', $staffId);
        }

        // Date filter
        if ($date = $this->parseDateYmd($request->input('date'))) {
            $query->whereDate('date', $date);
        }
        if ($fromDate = $this->parseDateYmd($request->input('from_date'))) {
            $query->whereDate('date', '>=', $fromDate);
        }
        if ($toDate = $this->parseDateYmd($request->input('to_date'))) {
            $query->whereDate('date', '<=', $toDate);
        }

        // Status filter (0 = Pending, 1 = Process, 2 = Finished)
        if ($request->filled('status')) {
            $statusPayload = ['status' => $request->input('status')];
            $this->normalizeCaseInsensitiveEnum($statusPayload, 'status', self::STATUS_LABEL_MAP);
            if ($statusPayload['status'] !== null && is_numeric($statusPayload['status'])) {
                $query->where('status', (int) $statusPayload['status']);
            }
        }

        $list = $query->orderBy('date', 'desc')->orderBy('pending_id', 'desc')->get();

        return response()->json([
            'status' => true,
            'count'  => $list->count(),
            'data'   => $list,
        ]);
    }

    /**
     * Create a new pending work from mobile app.
     * POST /api/v1/pending-works
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $payload = $request->all();
        $this->normalizeNullableScalars($payload, ['notes']);
        $this->normalizeDateFields($payload, ['date']);
        $this->normalizeCaseInsensitiveEnum($payload, 'status', self::STATUS_LABEL_MAP);

        $validator = Validator::make($payload, [
            'notes'  => ['required', 'string'],
            'date'   => ['nullable', 'date'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $date = !empty($payload['date'])
            ? ($this->parseDateYmd($payload['date']) ?? Carbon::today()->toDateString())
            : Carbon::today()->toDateString();

        $status = (array_key_exists('status', $payload) && $payload['status'] !== null)
            ? (int) $payload['status']
            : PendingWork::STATUS_PENDING;

        try {
            $pendingWork = PendingWork::create([
                'user_id' => $user->id,
                'date'    => $date,
                'notes'   => $payload['notes'],
                'status'  => $status,
            ]);
        } catch (\Throwable $e) {
            Log::error('PendingWork API store error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to create pending work: ' . $e->getMessage(),
            ], 500);
        }

        $pendingWork->load('user:id,name,email,mobile_number');

        return response()->json([
            'status'  => true,
            'message' => 'Pending work created successfully.',
            'data'    => $pendingWork,
        ], 201);
    }

    /**
     * View single pending work item.
     * GET /api/v1/pending-works/{id}
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = PendingWork::forUser($user)->with('user:id,name,email,mobile_number')->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Pending work not found.'], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $item,
        ]);
    }

    /**
     * Update pending work.
     * POST /api/v1/pending-works/update/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = PendingWork::forUser($user)->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Pending work not found.'], 404);
        }

        $payload = $request->all();
        $this->normalizeNullableScalars($payload, ['notes']);
        $this->normalizeDateFields($payload, ['date']);
        $this->normalizeCaseInsensitiveEnum($payload, 'status', self::STATUS_LABEL_MAP);

        $validator = Validator::make($payload, [
            'notes'  => ['nullable', 'string'],
            'date'   => ['nullable', 'date'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        if (array_key_exists('notes', $payload) && $payload['notes'] !== null) {
            $item->notes = $payload['notes'];
        }
        if (!empty($payload['date'])) {
            $item->date = $this->parseDateYmd($payload['date']) ?? $item->date;
        }
        if (array_key_exists('status', $payload) && $payload['status'] !== null) {
            $item->status = (int) $payload['status'];
        }

        try {
            $item->save();
        } catch (\Throwable $e) {
            Log::error('PendingWork API update error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update pending work: ' . $e->getMessage(),
            ], 500);
        }
        $item->load('user:id,name,email,mobile_number');

        return response()->json([
            'status'  => true,
            'message' => 'Pending work updated successfully.',
            'data'    => $item,
        ]);
    }

    /**
     * Change status of pending work (0: Pending, 1: Process, 2: Finished).
     * POST /api/v1/pending-works/change-status/{id}
     */
    public function changeStatus(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = PendingWork::forUser($user)->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Pending work not found.'], 404);
        }

        $payload = $request->all();
        $this->normalizeCaseInsensitiveEnum($payload, 'status', self::STATUS_LABEL_MAP);

        $validator = Validator::make($payload, [
            'status' => ['required', 'integer', 'in:0,1,2'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $item->status = (int) $payload['status'];
            $item->save();
        } catch (\Throwable $e) {
            Log::error('PendingWork API changeStatus error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update pending work status: ' . $e->getMessage(),
            ], 500);
        }
        $item->load('user:id,name,email,mobile_number');

        return response()->json([
            'status'  => true,
            'message' => 'Status updated successfully.',
            'data'    => $item,
        ]);
    }

    /**
     * Delete pending work.
     * DELETE /api/v1/pending-works/delete/{id}
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = PendingWork::forUser($user)->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Pending work not found.'], 404);
        }

        $item->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Pending work deleted successfully.',
        ]);
    }
}
