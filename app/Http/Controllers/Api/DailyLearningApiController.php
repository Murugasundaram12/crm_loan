<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyLearning;
use App\Traits\NormalizesApiPayload;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class DailyLearningApiController extends Controller
{
    use NormalizesApiPayload;
    /**
     * List daily learnings for the authenticated staff.
     * GET /api/v1/daily-learnings
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $query = DailyLearning::forUser($user)->with('user:id,name,email,mobile_number,designation');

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

        $list = $query->orderBy('date', 'desc')->orderBy('daily_learning_id', 'desc')->get();

        return response()->json([
            'status' => true,
            'count'  => $list->count(),
            'data'   => $list,
        ]);
    }

    /**
     * Create a new daily learning entry from mobile app.
     * POST /api/v1/daily-learnings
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
            $item = DailyLearning::create([
                'user_id' => $user->id,
                'date'    => $date,
                'notes'   => $payload['notes'],
            ]);
        } catch (\Throwable $e) {
            Log::error('DailyLearning API store error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to create daily learning: ' . $e->getMessage(),
            ], 500);
        }

        $item->load('user:id,name,email,mobile_number');

        return response()->json([
            'status'  => true,
            'message' => 'Daily learning recorded successfully.',
            'data'    => $item,
        ], 201);
    }

    /**
     * View single daily learning item.
     * GET /api/v1/daily-learnings/{id}
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = DailyLearning::forUser($user)->with('user:id,name,email,mobile_number')->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Daily learning not found.'], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $item,
        ]);
    }

    /**
     * Update daily learning.
     * POST /api/v1/daily-learnings/update/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = DailyLearning::forUser($user)->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Daily learning not found.'], 404);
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
            Log::error('DailyLearning API update error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Failed to update daily learning: ' . $e->getMessage(),
            ], 500);
        }
        $item->load('user:id,name,email,mobile_number');

        return response()->json([
            'status'  => true,
            'message' => 'Daily learning updated successfully.',
            'data'    => $item,
        ]);
    }

    /**
     * Delete daily learning.
     * DELETE /api/v1/daily-learnings/delete/{id}
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $item = DailyLearning::forUser($user)->find($id);
        if (!$item) {
            return response()->json(['status' => false, 'message' => 'Daily learning not found.'], 404);
        }

        $item->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Daily learning deleted successfully.',
        ]);
    }
}
