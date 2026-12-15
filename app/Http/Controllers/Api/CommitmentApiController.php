<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commitment;
use App\Traits\NormalizesApiPayload;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CommitmentApiController extends Controller
{
    use NormalizesApiPayload;
    /**
     * List commitments for the authenticated staff.
     * GET /api/v1/commitments
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $query = Commitment::forUser($user)->with('user:id,name,email,mobile_number,designation');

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

        $list = $query->orderBy('date', 'desc')->orderBy('commitment_id', 'desc')->get();

        return response()->json([
            'status' => true,
            'count'  => $list->count(),
            'data'   => $list,
        ]);
    }

    /**
     * Create a new commitment entry from mobile app.
     * POST /api/v1/commitments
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

        $validator = Validator::make($payload, [
            'notes' => ['required', 'string'],
            'date'  => ['nullable', 'date'],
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

        try {
            $item = Commitment::create([
                'user_id' => $user->id,
                'date'    => $date,
                'notes'   => $payload['notes'],
            ]);
        } catch (\Throwable $e) {
            Log::error('Commitment API store error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to create commitment: ' . $e->getMessage(),
            ], 500);
        }

        $item->load('user:id,name,email,mobile_number');

        return response()->json([
            'status'  => true,
            'message' => 'Commitment recorded successfully.',
            'data'    => $item,
        ], 201);
    }

    /**
     * View single commitment item.
     * GET /api/v1/commitments/{id}
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = Commitment::forUser($user)->with('user:id,name,email,mobile_number')->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Commitment not found.'], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $item,
        ]);
    }

    /**
     * Update commitment.
     * POST /api/v1/commitments/update/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = Commitment::forUser($user)->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Commitment not found.'], 404);
        }

        $payload = $request->all();
        $this->normalizeNullableScalars($payload, ['notes']);
        $this->normalizeDateFields($payload, ['date']);

        $validator = Validator::make($payload, [
            'notes' => ['nullable', 'string'],
            'date'  => ['nullable', 'date'],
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

        try {
            $item->save();
        } catch (\Throwable $e) {
            Log::error('Commitment API update error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update commitment: ' . $e->getMessage(),
            ], 500);
        }
        $item->load('user:id,name,email,mobile_number');

        return response()->json([
            'status'  => true,
            'message' => 'Commitment updated successfully.',
            'data'    => $item,
        ]);
    }

    /**
     * Delete commitment.
     * DELETE /api/v1/commitments/delete/{id}
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = Commitment::forUser($user)->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Commitment not found.'], 404);
        }

        $item->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Commitment deleted successfully.',
        ]);
    }
}
