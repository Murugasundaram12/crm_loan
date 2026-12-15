<?php

namespace App\Http\Controllers;

use App\Models\ExtraWork;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExtraWorkController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $canAssignStaff = $user->isAdmin() || $user->isSuperAdmin();
        $staffQuery = User::where('status', 1);
        if (! $canAssignStaff) {
            $staffQuery->whereKey($user->id);
        }
        $staffList = $staffQuery->orderBy('name')->get(['id', 'name', 'email', 'mobile_number']);

        return view('extra_works.index', compact('staffList', 'canAssignStaff'));
    }

    public function listData(Request $request)
    {
        $validated = $request->validate([
            'filter_type' => ['nullable', 'in:all,daily,weekly,monthly,custom'],
            'date' => ['nullable', 'date'],
            'month' => ['nullable', 'date_format:Y-m'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $query = ExtraWork::forUser(Auth::user())->with('user:id,name,email,mobile_number');

        if (! empty($validated['staff_id'])) {
            $query->where('user_id', $validated['staff_id']);
        }

        $filterType = $validated['filter_type'] ?? 'all';
        if ($filterType === 'daily') {
            $query->whereDate('date', $validated['date'] ?? Carbon::today()->toDateString());
        } elseif ($filterType === 'weekly') {
            $referenceDate = Carbon::parse($validated['start_date'] ?? Carbon::today()->toDateString());
            $query->whereBetween('date', [
                $referenceDate->copy()->startOfWeek()->toDateString(),
                $referenceDate->copy()->endOfWeek()->toDateString(),
            ]);
        } elseif ($filterType === 'monthly' && ! empty($validated['month'])) {
            [$year, $month] = explode('-', $validated['month']);
            $query->whereYear('date', $year)->whereMonth('date', $month);
        } elseif ($filterType === 'custom') {
            if (! empty($validated['start_date'])) {
                $query->whereDate('date', '>=', $validated['start_date']);
            }
            if (! empty($validated['end_date'])) {
                $query->whereDate('date', '<=', $validated['end_date']);
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('extra_work', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('mobile_number', 'like', "%{$search}%");
                    });
            });
        }

        return response()->json([
            'status' => true,
            'data' => $query->orderByDesc('created_at')->orderByDesc('extra_id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'date' => ['required', 'date'],
            'extra_work' => ['required', 'string'],
        ]);

        $user = Auth::user();
        $userId = ($user->isAdmin() || $user->isSuperAdmin()) && ! empty($validated['user_id'])
            ? (int) $validated['user_id']
            : $user->id;

        $item = ExtraWork::create([
            'user_id' => $userId,
            'date' => $validated['date'],
            'extra_work' => $validated['extra_work'],
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Extra work created successfully.',
            'data' => $item->load('user:id,name,email,mobile_number'),
        ]);
    }

    public function edit($id)
    {
        $item = ExtraWork::forUser(Auth::user())->with('user:id,name,email,mobile_number')->find($id);
        if (! $item) {
            return response()->json(['status' => false, 'message' => 'Extra work not found.'], 404);
        }

        return response()->json(['status' => true, 'data' => $item]);
    }

    public function update(Request $request, $id)
    {
        $item = ExtraWork::forUser(Auth::user())->find($id);
        if (! $item) {
            return response()->json(['status' => false, 'message' => 'Extra work not found.'], 404);
        }

        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'date' => ['required', 'date'],
            'extra_work' => ['required', 'string'],
        ]);

        $updates = [
            'date' => $validated['date'],
            'extra_work' => $validated['extra_work'],
        ];
        $user = Auth::user();
        if (($user->isAdmin() || $user->isSuperAdmin()) && ! empty($validated['user_id'])) {
            $updates['user_id'] = (int) $validated['user_id'];
        }

        $item->update($updates);

        return response()->json([
            'status' => true,
            'message' => 'Extra work updated successfully.',
            'data' => $item->load('user:id,name,email,mobile_number'),
        ]);
    }

    public function destroy($id)
    {
        $item = ExtraWork::forUser(Auth::user())->find($id);
        if (! $item) {
            return response()->json(['status' => false, 'message' => 'Extra work not found.'], 404);
        }

        $item->delete();

        return response()->json(['status' => true, 'message' => 'Extra work deleted successfully.']);
    }
}
