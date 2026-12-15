<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExtraWork;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ExtraWorkApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'staff_id' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = ExtraWork::forUser($user)->with('user:id,name,email,mobile_number,designation');
        if (($user->isAdmin() || $user->isSuperAdmin()) && $request->filled('staff_id')) {
            $query->where('user_id', $request->input('staff_id'));
        }
        if ($request->filled('date')) {
            $query->whereDate('date', $request->input('date'));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->input('to_date'));
        }

        $items = $query->orderByDesc('date')->orderByDesc('extra_id')->get();

        return response()->json([
            'status' => true,
            'count' => $items->count(),
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'extra_work' => ['required', 'string'],
            'date' => ['nullable', 'date'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $item = ExtraWork::create([
            'user_id' => $request->user()->id,
            'date' => $validator->validated()['date'] ?? Carbon::today()->toDateString(),
            'extra_work' => $validator->validated()['extra_work'],
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Extra work created successfully.',
            'data' => $item->load('user:id,name,email,mobile_number'),
        ], 201);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $item = ExtraWork::forUser($request->user())
            ->with('user:id,name,email,mobile_number')
            ->find($id);
        if (! $item) {
            return response()->json(['status' => false, 'message' => 'Extra work not found.'], 404);
        }

        return response()->json(['status' => true, 'data' => $item]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $item = ExtraWork::forUser($request->user())->find($id);
        if (! $item) {
            return response()->json(['status' => false, 'message' => 'Extra work not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'extra_work' => ['required', 'string'],
            'date' => ['nullable', 'date'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $item->update([
            'extra_work' => $validator->validated()['extra_work'],
            'date' => $validator->validated()['date'] ?? $item->date,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Extra work updated successfully.',
            'data' => $item->load('user:id,name,email,mobile_number'),
        ]);
    }

    public function destroy(Request $request, $id): JsonResponse
    {
        $item = ExtraWork::forUser($request->user())->find($id);
        if (! $item) {
            return response()->json(['status' => false, 'message' => 'Extra work not found.'], 404);
        }

        $item->delete();

        return response()->json(['status' => true, 'message' => 'Extra work deleted successfully.']);
    }
}
