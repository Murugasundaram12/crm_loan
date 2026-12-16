<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\CallLog;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DailyTargetReportService
{
    /**
     * Build employee-wise target vs completed/pending calls report for a date or date range.
     */
    public function buildTargetReport(?User $user, Request $request): array
    {
        $today = Carbon::today()->toDateString();
        $filterType = strtolower(trim((string) $request->input('filter_type', '')));

        if ($filterType === 'daily') {
            $fromDate = $request->input('date') ?: $today;
            $toDate   = $fromDate;
        } elseif ($filterType === 'weekly') {
            $fromDate = Carbon::now()->startOfWeek()->toDateString();
            $toDate   = Carbon::now()->endOfWeek()->toDateString();
        } elseif ($filterType === 'monthly') {
            $monthVal = $request->input('month') ?: Carbon::now()->format('Y-m');
            $monthCarbon = Carbon::parse($monthVal . '-01');
            $fromDate = $monthCarbon->copy()->startOfMonth()->toDateString();
            $toDate   = $monthCarbon->copy()->endOfMonth()->toDateString();
        } else {
            $fromDate = $request->input('from_date') ?: ($request->input('date') ?: $today);
            $toDate   = $request->input('to_date') ?: $fromDate;
            if (!$filterType) {
                $filterType = ($fromDate === $toDate && $fromDate === $today) ? 'daily' : 'custom';
            }
        }

        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $daysCount = max(1, Carbon::parse($fromDate)->diffInDays(Carbon::parse($toDate)) + 1);

        $branchId          = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $teamId            = $request->filled('team_id') ? (int) $request->input('team_id') : null;
        $employeeId        = $request->filled('employee_id') ? (int) $request->input('employee_id') : null;
        $achievementStatus = $request->filled('achievement_status') ? strtolower(trim((string) $request->input('achievement_status'))) : null;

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
                $q->whereBetween(DB::raw('DATE(call_start_time)'), [$fromDate, $toDate])
                  ->orWhere(function ($q2) use ($fromDate, $toDate) {
                      $q2->whereNull('call_start_time')
                         ->whereBetween(DB::raw('DATE(created_at)'), [$fromDate, $toDate]);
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

            if ($achievementStatus === 'achieved' && $achievement < 100) {
                continue;
            }
            if ($achievementStatus === 'on_track' && ($achievement < 75 || $achievement >= 100)) {
                continue;
            }
            if ($achievementStatus === 'below' && $achievement >= 75) {
                continue;
            }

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
                'filter_type'        => $filterType,
                'date'               => $request->input('date') ?: $fromDate,
                'month'              => $request->input('month') ?: Carbon::parse($fromDate)->format('Y-m'),
                'from_date'          => $fromDate,
                'to_date'            => $toDate,
                'days_count'         => $daysCount,
                'branch_id'          => $branchId,
                'team_id'            => $teamId,
                'employee_id'        => $employeeId,
                'achievement_status' => $achievementStatus,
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
            'canEditTarget' => $user && ($user->isAdmin() || $user->isSuperAdmin() || $user->isBankManager() || $user->can('daily-targets.edit') || $user->can('staff.edit')),
        ];
    }
}
