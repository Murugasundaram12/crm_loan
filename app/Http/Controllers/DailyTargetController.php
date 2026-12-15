<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CallLog;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DailyTargetController extends Controller
{
    /**
     * Display employee-wise daily call targets and date-wise achievement report.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $report = $this->buildTargetReport($user, $request);

        return view('daily_targets.index', $report);
    }

    /**
     * Build target vs completed/pending calls report for a date or date range.
     */
    public function buildTargetReport(?User $user, Request $request): array
    {
        $today = Carbon::today()->toDateString();
        $fromDate = $request->input('from_date') ?: ($request->input('date') ?: $today);
        $toDate   = $request->input('to_date') ?: $fromDate;

        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $daysCount = max(1, Carbon::parse($fromDate)->diffInDays(Carbon::parse($toDate)) + 1);

        $branchId   = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $teamId     = $request->filled('team_id') ? (int) $request->input('team_id') : null;
        $employeeId = $request->filled('employee_id') ? (int) $request->input('employee_id') : null;

        $scopedStaffIds = $user ? $user->scopedStaffIds() : [];

        $employeeQuery = User::query()
            ->with(['branch:id,name', 'team:id,name', 'roles:id,name'])
            ->where('id', '!=', 1)
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Super-Admin', 'super admin', 'super-admin', 'Admin', 'admin']);
            });

        if ($scopedStaffIds !== null) {
            $employeeQuery->whereIn('id', $scopedStaffIds);
        }

        if ($branchId) {
            $employeeQuery->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)
                  ->orWhereHas('branches', fn ($bq) => $bq->where('branches.id', $branchId));
            });
        }

        if ($teamId) {
            $employeeQuery->where(function ($q) use ($teamId) {
                $q->where('team_id', $teamId)
                  ->orWhereHas('teams', fn ($tq) => $tq->where('teams.id', $teamId));
            });
        }

        if ($employeeId) {
            $employeeQuery->where('id', $employeeId);
        }

        $employees = $employeeQuery->orderBy('name')->get();
        $employeeIds = $employees->pluck('id')->all();

        $completedCallsByUser = CallLog::forUser($user)
            ->whereIn('user_id', !empty($employeeIds) ? $employeeIds : [0])
            ->whereIn('call_status', ['Answered', 'Completed'])
            ->where(function ($q) use ($fromDate, $toDate) {
                $q->whereBetween(\Illuminate\Support\Facades\DB::raw('DATE(call_start_time)'), [$fromDate, $toDate])
                  ->orWhere(function ($q2) use ($fromDate, $toDate) {
                      $q2->whereNull('call_start_time')
                         ->whereBetween(\Illuminate\Support\Facades\DB::raw('DATE(created_at)'), [$fromDate, $toDate]);
                  });
            })
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $rows = [];
        $totalTarget = 0;
        $totalCompleted = 0;

        foreach ($employees as $emp) {
            $dailyTarget = $emp->effective_daily_call_target;
            $periodTarget = $dailyTarget * $daysCount;
            $completed = (int) ($completedCallsByUser[$emp->id] ?? 0);
            $pending = max(0, $periodTarget - $completed);
            $achievement = $periodTarget > 0 ? round(($completed / $periodTarget) * 100, 1) : 0;

            $totalTarget += $periodTarget;
            $totalCompleted += $completed;

            $rows[] = [
                'user_id'         => $emp->id,
                'name'            => $emp->name,
                'branch'          => $emp->branch->name ?? 'N/A',
                'team'            => $emp->team->name ?? 'N/A',
                'daily_target'    => $dailyTarget,
                'period_target'   => $periodTarget,
                'completed_calls' => $completed,
                'pending_calls'   => $pending,
                'achievement'     => $achievement,
            ];
        }

        $branchOptionsQuery = Branch::where('status', 1)->orderBy('name');
        $accessibleBranchIds = $user ? $user->accessibleBranchIds() : [];
        if ($accessibleBranchIds !== null) {
            $branchOptionsQuery->whereIn('id', $accessibleBranchIds);
        }

        $teamOptionsQuery = Team::where('status', 1)->orderBy('name');
        $accessibleTeamIds = $user ? $user->accessibleTeamIds() : [];
        if ($accessibleTeamIds !== null) {
            $teamOptionsQuery->whereIn('id', $accessibleTeamIds);
        }

        return [
            'filters' => [
                'from_date'   => $fromDate,
                'to_date'     => $toDate,
                'days_count'  => $daysCount,
                'branch_id'   => $branchId,
                'team_id'     => $teamId,
                'employee_id' => $employeeId,
            ],
            'branches'   => $branchOptionsQuery->get(['id', 'name']),
            'teams'      => $teamOptionsQuery->get(['id', 'name']),
            'employees'  => $employees,
            'rows'       => $rows,
            'summary'    => [
                'total_target'        => $totalTarget,
                'total_completed'     => $totalCompleted,
                'total_pending'       => max(0, $totalTarget - $totalCompleted),
                'overall_achievement' => $totalTarget > 0 ? round(($totalCompleted / $totalTarget) * 100, 1) : 0,
            ],
            'canEditTarget' => $user && ($user->isAdmin() || $user->isSuperAdmin() || $user->isBankManager() || $user->can('staff.edit')),
        ];
    }

    /**
     * Update an employee's daily call target.
     */
    public function update(Request $request, int $id)
    {
        $currentUser = Auth::user();
        if (!$currentUser || (!$currentUser->isAdmin() && !$currentUser->isSuperAdmin() && !$currentUser->isBankManager() && !$currentUser->can('staff.edit'))) {
            abort(403, 'Unauthorized to update daily targets.');
        }

        $targetUser = User::findOrFail($id);

        $validated = $request->validate([
            'daily_call_target' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $targetUser->daily_call_target = (int) $validated['daily_call_target'];
        $targetUser->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'            => true,
                'message'           => 'Daily call target updated successfully.',
                'daily_call_target' => $targetUser->daily_call_target,
            ]);
        }

        return redirect()->back()->with('success', "Daily call target updated for {$targetUser->name}.");
    }
}
