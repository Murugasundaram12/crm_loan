<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\User;
use App\Models\Branch;
use App\Models\Team;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\LeadRequirement;
use App\Models\LostReason;
use App\Models\Followup;
use App\Models\Attendance;
use App\Models\CallLog;
use App\Models\CallRecording;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            $data['myTodayAttendance'] = Attendance::where('user_id', $user->id)
                ->whereDate('date', date('Y-m-d'))
                ->first();
        }

        // 1. Unified Summary (Calls, Customers, Leads, Follow-ups) scoped by logged-in user role hierarchy
        $summary = CallLog::getSummaryForUser($user, 'day');
        $data['callsSummary'] = $summary;

        // Customers Module (All-Time user-scoped counts)
        $data['totalcustomers']    = $summary['total_customers'];
        $data['activecustomers']   = $summary['active_customers'];
        $data['inactivecustomers'] = $summary['inactive_customers'];

        // 2. Staff Module (Excluding Admin / Super Admin)
        $data['totalstaff'] = User::whereDoesntHave('roles', function ($query) {
            $query->whereIn('name', [
                'Super Admin',
                'Super-Admin',
                'super admin',
                'super-admin',
                'Admin',
                'admin',
            ]);
        })->count();
        $data['activestaff'] = User::whereDoesntHave('roles', function ($query) {
            $query->whereIn('name', [
                'Super Admin',
                'Super-Admin',
                'super admin',
                'super-admin',
                'Admin',
                'admin',
            ]);
        })->count();

        // 3. Roles Module
        $data['totalroles'] = Role::count();
        $data['totalbranches'] = Branch::where('status', 1)->count();
        $data['totalteams'] = Team::where('status', 1)->count();

        // 4. Leads Module (All-Time user-scoped counts)
        $data['totalleads']    = $summary['total_leads'];
        $data['activeleads']   = $summary['active_leads'];
        $data['inactiveleads'] = $summary['inactive_leads'];

        // 5. Lead Sources Module
        $data['totallead_sources']  = LeadSource::count();
        $data['activelead_sources'] = LeadSource::where('status', 1)->count();

        // 6. Lead Stages Module
        $data['totallead_stages']  = LeadStage::count();
        $data['activelead_stages'] = LeadStage::where('status', 1)->count();

        // 7. Lead Requirements Module
        $data['totallead_requirements']  = LeadRequirement::count();
        $data['activelead_requirements'] = LeadRequirement::where('status', 1)->count();

        // 8. Lost Reasons Module
        $data['totallost_reasons']  = LostReason::count();
        $data['activelost_reasons'] = LostReason::where('status', 1)->count();

        // 9. Followups Module (All-Time user-scoped counts)
        $data['totalfollowups']   = $summary['total_followups'];
        $data['pendingfollowups'] = $summary['pending_followups'];

        // Recent Records
        $data['recentCustomers'] = Customer::forUser($user)->qualifiedForCustomerList()->latest('customer_id')->take(5)->get();
        $data['recentLeads']     = Lead::forUser($user)->with(['customer', 'leadStage', 'assignedUser'])->latest('lead_id')->take(5)->get();

        $data['popularRequirements'] = LeadRequirement::withCount(['leads' => function ($q) use ($user) {
            $q->forUser($user);
        }])
        ->orderBy('leads_count', 'desc')
        ->take(5)
        ->get();

        // 10. Dynamic Sale Closed Chart Data (Default: Monthly)
        $data['saleClosedChart'] = Lead::getSaleClosedChartData($user, 'monthly');

        // 11. Bank Manager Dashboard Data (Summary Cards, Performance, Loan Statuses, Follow-ups, Recordings, Filters)
        $data['bankDashboard'] = $this->buildBankDashboardData($user, $request);

        return view('dashboard', $data);
    }

    /**
     * Build Bank Manager Dashboard metrics, tables, and filter options.
     */
    public function buildBankDashboardData(?User $user, Request $request): array
    {
        $period       = strtolower(trim((string) $request->input('period', 'day')));
        if (!in_array($period, ['day', 'week', 'month', 'year', 'all'], true)) {
            $period = 'day';
        }
        $selectedDate = $request->input('date') ?: Carbon::today()->toDateString();
        $branchId     = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $teamId       = $request->filled('team_id') ? (int) $request->input('team_id') : null;
        $employeeId   = $request->filled('employee_id') ? (int) $request->input('employee_id') : null;
        $loanTypeId   = $request->filled('loan_type_id') ? (int) $request->input('loan_type_id') : null;
        $loanStatusId = $request->filled('loan_status_id') ? (int) $request->input('loan_status_id') : null;

        $scopedStaffIds = $user ? $user->scopedStaffIds() : [];
        $hasDailyTargetColumn = Schema::hasColumn('users', 'daily_call_target');

        // Filterable employees list (excluding Super Admin ID 1 and Admin/Super Admin roles)
        $employeeQuery = User::query()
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
        $filteredEmployeeIds = $employees->pluck('id')->all();

        // Calls for selected period / date
        $callBaseQuery = CallLog::forUser($user);
        if ($period === 'week') {
            $pStart = Carbon::parse($selectedDate)->startOfWeek()->toDateString();
            $pEnd   = Carbon::parse($selectedDate)->endOfWeek()->toDateString();
            $callBaseQuery->where(function ($q) use ($pStart, $pEnd) {
                $q->whereBetween(DB::raw('DATE(call_start_time)'), [$pStart, $pEnd])
                  ->orWhere(function ($q2) use ($pStart, $pEnd) {
                      $q2->whereNull('call_start_time')
                         ->whereBetween(DB::raw('DATE(created_at)'), [$pStart, $pEnd]);
                  });
            });
        } elseif ($period === 'month') {
            $pStart = Carbon::parse($selectedDate)->startOfMonth()->toDateString();
            $pEnd   = Carbon::parse($selectedDate)->endOfMonth()->toDateString();
            $callBaseQuery->where(function ($q) use ($pStart, $pEnd) {
                $q->whereBetween(DB::raw('DATE(call_start_time)'), [$pStart, $pEnd])
                  ->orWhere(function ($q2) use ($pStart, $pEnd) {
                      $q2->whereNull('call_start_time')
                         ->whereBetween(DB::raw('DATE(created_at)'), [$pStart, $pEnd]);
                  });
            });
        } elseif ($period === 'year') {
            $pStart = Carbon::parse($selectedDate)->startOfYear()->toDateString();
            $pEnd   = Carbon::parse($selectedDate)->endOfYear()->toDateString();
            $callBaseQuery->where(function ($q) use ($pStart, $pEnd) {
                $q->whereBetween(DB::raw('DATE(call_start_time)'), [$pStart, $pEnd])
                  ->orWhere(function ($q2) use ($pStart, $pEnd) {
                      $q2->whereNull('call_start_time')
                         ->whereBetween(DB::raw('DATE(created_at)'), [$pStart, $pEnd]);
                  });
            });
        } elseif ($period === 'day') {
            $callBaseQuery->where(function ($q) use ($selectedDate) {
                $q->whereDate('call_start_time', $selectedDate)
                  ->orWhere(function ($q2) use ($selectedDate) {
                      $q2->whereNull('call_start_time')
                         ->whereDate('created_at', $selectedDate);
                  });
            });
        }

        if ($branchId || $teamId || $employeeId) {
            $callBaseQuery->whereIn('user_id', !empty($filteredEmployeeIds) ? $filteredEmployeeIds : [0]);
        }

        $todayTotalCalls = (clone $callBaseQuery)->count();
        $callsCompleted  = (clone $callBaseQuery)
            ->whereIn('call_status', ['Answered', 'Completed'])
            ->count();

        // Completed calls grouped by user_id for Employee Performance table
        $completedCallsByUser = (clone $callBaseQuery)
            ->whereIn('call_status', ['Answered', 'Completed'])
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $defaultDailyTarget = 25;
        $totalDailyTarget   = 0;
        $employeePerformance = [];

        foreach ($employees as $emp) {
            $target = ($hasDailyTargetColumn && !empty($emp->daily_call_target))
                ? (int) $emp->daily_call_target
                : $defaultDailyTarget;
            $calls = (int) ($completedCallsByUser[$emp->id] ?? 0);
            $achievement = $target > 0 ? round(($calls / $target) * 100, 1) : 0;

            $totalDailyTarget += $target;
            $employeePerformance[] = [
                'id'          => $emp->id,
                'name'        => $emp->name,
                'target'      => $target,
                'calls'       => $calls,
                'achievement' => $achievement,
            ];
        }

        if ($user && !$user->isAdmin() && !$user->isSuperAdmin() && !$employeeId) {
            $totalDailyTarget = $user->effective_daily_call_target;
        }

        // Loan Leads query
        $leadQuery = Lead::forUser($user);
        if ($branchId) {
            $leadQuery->where(function ($q) use ($branchId) {
                $q->where('leads.branch_id', $branchId)
                  ->orWhereHas('branches', fn ($bq) => $bq->where('branches.id', $branchId));
            });
        }
        if ($teamId) {
            $leadQuery->where(function ($q) use ($teamId) {
                $q->where('leads.team_id', $teamId)
                  ->orWhereHas('teams', fn ($tq) => $tq->where('teams.id', $teamId));
            });
        }
        if ($employeeId) {
            $leadQuery->where(function ($q) use ($employeeId) {
                $q->where('leads.assigned_to', $employeeId)
                  ->orWhere('leads.created_by', $employeeId);
            });
        }
        if ($loanTypeId) {
            $leadQuery->where('leads.lead_requirement_id', $loanTypeId);
        }
        if ($loanStatusId) {
            $leadQuery->where('leads.lead_stage_id', $loanStatusId);
        }

        $totalLoanLeads = (clone $leadQuery)->count();

        // Loan Status Overview (Active Bank Loan stages; fallback to standard names)
        $activeLoanStages = LeadStage::where('status', 1)->orderBy('sort_order')->get();
        if ($activeLoanStages->isEmpty()) {
            $activeLoanStages = LeadStage::orderBy('sort_order')->get();
        }

        $leadCountsByStage = (clone $leadQuery)
            ->selectRaw('lead_stage_id, COUNT(*) as total, COALESCE(SUM(expected_amount), 0) as total_amount')
            ->groupBy('lead_stage_id')
            ->get()
            ->keyBy('lead_stage_id');

        $loanStatusOverview = [];
        $approvedLoansCount = 0;
        $pendingDocumentsCount = 0;

        foreach ($activeLoanStages as $stage) {
            $row = $leadCountsByStage->get($stage->lead_stage_id);
            $count = $row ? (int) $row->total : 0;
            $amount = $row ? (float) $row->total_amount : 0.0;
            $stageNameLower = strtolower(trim((string) $stage->name));

            if (str_contains($stageNameLower, 'approved') || str_contains($stageNameLower, 'debited')) {
                $approvedLoansCount += $count;
            }
            if ($stageNameLower === 'waiting') {
                $pendingDocumentsCount += $count;
            }

            $loanStatusOverview[] = [
                'id'     => $stage->lead_stage_id,
                'name'   => $stage->name,
                'count'  => $count,
                'amount' => $amount,
            ];
        }

        // Also count leads that have 0 uploaded documents if not already counted via 'Waiting'
        $leadsWithoutDocs = (clone $leadQuery)->doesntHave('documents')->count();
        $pendingDocumentsCount = max($pendingDocumentsCount, $leadsWithoutDocs);

        // Loan Pipeline Overview (Login -> Approved -> Dispatched -> Rejected)
        $hasPipelineCols = Schema::hasColumn('leads', 'login_date') && Schema::hasColumn('leads', 'dispatched_date');
        $hasApprovedAmountCol = Schema::hasColumn('leads', 'approved_amount');
        $hasDebitedAmountCol  = Schema::hasColumn('leads', 'debited_amount');
        $hasLostReasonCol     = Schema::hasColumn('leads', 'lost_reason_id');

        $pipeRefDate = Carbon::parse($selectedDate);
        [$pipeStart, $pipeEnd] = match ($period) {
            'week'  => [$pipeRefDate->copy()->startOfWeek()->toDateString(), $pipeRefDate->copy()->endOfWeek()->toDateString()],
            'month' => [$pipeRefDate->copy()->startOfMonth()->toDateString(), $pipeRefDate->copy()->endOfMonth()->toDateString()],
            'year'  => [$pipeRefDate->copy()->startOfYear()->toDateString(), $pipeRefDate->copy()->endOfYear()->toDateString()],
            'all'   => [null, null],
            default => [$pipeRefDate->toDateString(), $pipeRefDate->toDateString()],
        };

        $applyPipelineDateFilter = function ($q, string $dateCol, string $stagePattern) use ($hasPipelineCols, $pipeStart, $pipeEnd) {
            $q->whereHas('leadStage', fn ($sq) => $sq->whereRaw($stagePattern));

            if ($pipeStart === null || $pipeEnd === null) {
                return;
            }

            $tsStart = $pipeStart . ' 00:00:00';
            $tsEnd   = $pipeEnd . ' 23:59:59';

            if ($hasPipelineCols) {
                $q->where(function ($sub) use ($dateCol, $pipeStart, $pipeEnd, $tsStart, $tsEnd) {
                    $sub->whereBetween("leads.{$dateCol}", [$pipeStart, $pipeEnd])
                        ->orWhere(function ($fb) use ($dateCol, $tsStart, $tsEnd) {
                            $fb->whereNull("leads.{$dateCol}")
                               ->whereBetween('leads.updated_at', [$tsStart, $tsEnd]);
                        });
                });
            } else {
                $q->whereBetween('leads.updated_at', [$tsStart, $tsEnd]);
            }
        };

        $loginRows = (clone $leadQuery)->where(fn ($q) => $applyPipelineDateFilter($q, 'login_date', "LOWER(name) LIKE '%login%'"));
        $loginCount = (clone $loginRows)->count();
        $loginAmount = $hasPipelineCols
            ? (float) (clone $loginRows)->selectRaw('COALESCE(SUM(COALESCE(login_amount, expected_amount, 0)), 0) as amt')->value('amt')
            : (float) (clone $loginRows)->selectRaw('COALESCE(SUM(COALESCE(expected_amount, 0)), 0) as amt')->value('amt');

        $approvedRows = (clone $leadQuery)->where(fn ($q) => $applyPipelineDateFilter($q, 'approved_date', "LOWER(name) LIKE '%approved%'"));
        $approvedPipeCount = (clone $approvedRows)->count();
        $approvedPipeAmount = $hasApprovedAmountCol
            ? (float) (clone $approvedRows)->selectRaw('COALESCE(SUM(COALESCE(approved_amount, 0)), 0) as amt')->value('amt')
            : 0.0;

        $dispatchedRows = (clone $leadQuery)->where(fn ($q) => $applyPipelineDateFilter($q, 'dispatched_date', "(LOWER(name) LIKE '%debited%' OR LOWER(name) LIKE '%dispatched%')"));
        $dispatchedCount = (clone $dispatchedRows)->count();
        $dispatchedAmount = $hasDebitedAmountCol
            ? (float) (clone $dispatchedRows)->selectRaw('COALESCE(SUM(COALESCE(debited_amount, 0)), 0) as amt')->value('amt')
            : 0.0;

        $rejectedRows = (clone $leadQuery)->where(function ($q) use ($hasLostReasonCol) {
            if ($hasLostReasonCol) {
                $q->whereNotNull('leads.lost_reason_id')
                  ->orWhereHas('leadStage', fn ($sq) => $sq->whereRaw("LOWER(name) LIKE '%reject%' OR LOWER(name) LIKE '%lost%'"));
            } else {
                $q->whereHas('leadStage', fn ($sq) => $sq->whereRaw("LOWER(name) LIKE '%reject%' OR LOWER(name) LIKE '%lost%'"));
            }
        });
        if ($pipeStart !== null && $pipeEnd !== null) {
            $rejectedRows->whereBetween('leads.updated_at', [$pipeStart . ' 00:00:00', $pipeEnd . ' 23:59:59']);
        }
        $rejectedCount = $rejectedRows->count();

        $stageIdByPattern = function (string $needle) use ($activeLoanStages) {
            $match = $activeLoanStages->first(fn ($s) => str_contains(strtolower((string) $s->name), $needle));
            return $match ? (int) $match->lead_stage_id : null;
        };
        $loginStageId      = $stageIdByPattern('login');
        $approvedStageId   = $stageIdByPattern('approved');
        $dispatchedStageId = $stageIdByPattern('dispatched') ?? $stageIdByPattern('debited');
        $rejectedStageId   = $stageIdByPattern('reject') ?? $stageIdByPattern('lost');

        // Follow-up Overview
        $followupBaseQuery = Followup::forUser($user)->where('followup_status', 'Pending');
        if ($branchId || $teamId || $employeeId) {
            $targetEmpIds = !empty($filteredEmployeeIds) ? $filteredEmployeeIds : [0];
            $followupBaseQuery->where(function ($q) use ($targetEmpIds) {
                $q->whereIn('created_by', $targetEmpIds)
                  ->orWhereIn('forward_to', $targetEmpIds);
            });
        }

        $todayStr = Carbon::today()->toDateString();
        $pendingFollowups = (clone $followupBaseQuery)->count();
        $todayFollowups   = (clone $followupBaseQuery)->whereDate('next_followup_date', $todayStr)->count();
        $upcomingFollowups = (clone $followupBaseQuery)->whereDate('next_followup_date', '>', $todayStr)->count();
        $overdueFollowups  = (clone $followupBaseQuery)->whereDate('next_followup_date', '<', $todayStr)->count();

        // Recent Call Recordings
        $recordingQuery = CallRecording::forUser($user)
            ->with(['creator:id,name', 'customer:customer_id,name,mobile', 'lead:lead_id,lead_title,customer_name']);
        if ($branchId || $teamId || $employeeId) {
            $recordingQuery->whereIn('created_by', !empty($filteredEmployeeIds) ? $filteredEmployeeIds : [0]);
        }
        $recentRecordings = $recordingQuery->latest('call_id')->take(10)->get();

        // Filter dropdown options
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

        $allEmployeesQuery = User::query()
            ->where('id', '!=', 1)
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Super-Admin', 'super admin', 'super-admin', 'Admin', 'admin']);
            })
            ->orderBy('name');
        if ($scopedStaffIds !== null) {
            $allEmployeesQuery->whereIn('id', $scopedStaffIds);
        }

        return [
            'filters' => [
                'period'         => $period,
                'date'           => $selectedDate,
                'branch_id'      => $branchId,
                'team_id'        => $teamId,
                'employee_id'    => $employeeId,
                'loan_type_id'   => $loanTypeId,
                'loan_status_id' => $loanStatusId,
            ],
            'filter_options' => [
                'branches'      => $branchOptionsQuery->get(['id', 'name']),
                'teams'         => $teamOptionsQuery->get(['id', 'name', 'branch_id']),
                'employees'     => $allEmployeesQuery->get(['id', 'name']),
                'loan_types'    => LeadRequirement::where('status', 1)->orderBy('name')->get(['lead_requirements_id', 'name']),
                'loan_statuses' => $activeLoanStages->map(fn ($s) => ['id' => $s->lead_stage_id, 'name' => $s->name])->values(),
            ],
            'summary_cards' => [
                'total_employees'   => $employees->count(),
                'today_total_calls' => $todayTotalCalls,
                'daily_target'      => $totalDailyTarget,
                'calls_completed'   => $callsCompleted,
                'pending_followups' => $pendingFollowups,
                'total_loan_leads'  => $totalLoanLeads,
                'approved_loans'    => $approvedLoansCount,
                'pending_documents' => $pendingDocumentsCount,
            ],
            'employee_performance' => $employeePerformance,
            'loan_status_overview' => $loanStatusOverview,
            'pipeline_overview'    => [
                'login_count'         => $loginCount,
                'login_amount'        => $loginAmount,
                'login_stage_id'      => $loginStageId,
                'approved_count'      => $approvedPipeCount,
                'approved_amount'     => $approvedPipeAmount,
                'approved_stage_id'   => $approvedStageId,
                'dispatched_count'    => $dispatchedCount,
                'dispatched_amount'   => $dispatchedAmount,
                'dispatched_stage_id' => $dispatchedStageId,
                'rejected_count'      => $rejectedCount,
                'rejected_stage_id'   => $rejectedStageId,
            ],
            'followup_overview'    => [
                'today'    => $todayFollowups,
                'upcoming' => $upcomingFollowups,
                'overdue'  => $overdueFollowups,
                'pending'  => $pendingFollowups,
            ],
            'recent_recordings'    => $recentRecordings,
        ];
    }

    /**
     * AJAX endpoint for filtered Dashboard Summary (day, week, month, year, all).
     */
    public function callsSummary(Request $request)
    {
        $user = Auth::user();
        $period = $request->input('period', 'day');
        $data = CallLog::getSummaryForUser($user, $period);

        return response()->json([
            'status' => true,
            'period' => $data['period'],
            'data'   => $data,
        ]);
    }

    /**
     * AJAX endpoint for dynamic Sale Closed Chart Data (weekly, monthly, yearly).
     */
    public function saleClosedChart(Request $request)
    {
        $user = Auth::user();
        $period = $request->input('period', 'monthly');
        $data = Lead::getSaleClosedChartData($user, $period);

        return response()->json([
            'status' => true,
            'period' => $period,
            'data'   => $data,
        ]);
    }
}
