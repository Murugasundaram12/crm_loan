<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DailyTargetReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DailyTargetController extends Controller
{
    private DailyTargetReportService $targetReportService;

    public function __construct(?DailyTargetReportService $targetReportService = null)
    {
        $this->targetReportService = $targetReportService ?? app(DailyTargetReportService::class);
    }

    /**
     * Display employee-wise daily call targets and date-wise achievement report.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        $report = $this->buildTargetReport($user, $request);

        return view('daily_targets.index', $report);
    }

    /**
     * AJAX DataTables endpoint for Daily Call Targets.
     */
    public function listData(Request $request)
    {
        $user   = Auth::user();
        $report = $this->buildTargetReport($user, $request);

        return response()->json([
            'status'        => true,
            'data'          => $report['rows'],
            'summary'       => $report['summary'],
            'filters'       => $report['filters'],
            'canEditTarget' => $report['canEditTarget'],
        ]);
    }

    /**
     * Build target vs completed/pending calls report for a date or date range.
     */
    public function buildTargetReport(?User $user, Request $request): array
    {
        return $this->targetReportService->buildTargetReport($user, $request);
    }

    /**
     * Update an employee's daily call target.
     */
    public function update(Request $request, int $id)
    {
        $currentUser = Auth::user();
        if (!$currentUser || (!$currentUser->isAdmin() && !$currentUser->isSuperAdmin() && !$currentUser->isBankManager() && !$currentUser->can('daily-targets.edit') && !$currentUser->can('staff.edit'))) {
            abort(403, 'Unauthorized to update daily targets.');
        }

        $scopedIds = $currentUser->scopedStaffIds();
        if ($scopedIds !== null && !in_array($id, $scopedIds, true)) {
            abort(403, 'Unauthorized to update this employee target.');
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
