<?php

namespace App\Http\Controllers;

use App\Models\CallQualityAnalysis;
use App\Models\CallRecording;
use App\Models\GeneralSetting;
use App\Models\User;
use App\Services\AiCallAnalysisService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiQualityReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildReportData($request);
        return view('reports.ai_quality', $data);
    }

    public function analyzeNow(Request $request, AiCallAnalysisService $service)
    {
        $fromDate = $request->input('from_date') ?: ($request->input('date') ?: Carbon::today()->toDateString());
        $toDate = $request->input('to_date') ?: $fromDate;
        $result = $service->analyzePendingBatch(25, $fromDate);

        if (!$result['enabled']) {
            return redirect()
                ->route('admin.ai-quality-reports.index', ['from_date' => $fromDate, 'to_date' => $toDate])
                ->with('warning', 'AI Call Quality Filtration is disabled. Enable it in Settings -> General Settings and add your OpenAI API key.');
        }

        return redirect()
            ->route('admin.ai-quality-reports.index', ['from_date' => $fromDate, 'to_date' => $toDate])
            ->with('success', "Analyzed {$result['processed']} recording(s): {$result['quality']} Quality, {$result['skipped']} Skipped, {$result['failed']} Failed.");
    }

    public function reanalyzeRecording(Request $request, int $id, AiCallAnalysisService $service)
    {
        $fromDate = $request->input('from_date') ?: ($request->input('date') ?: Carbon::today()->toDateString());
        $toDate = $request->input('to_date') ?: $fromDate;
        $recording = CallRecording::findOrFail($id);
        $res = $service->analyzeRecording($recording, true);

        $tier = $res->quality_tier ?: $res->status;
        return redirect()
            ->route('admin.ai-quality-reports.index', array_filter([
                'from_date'   => $fromDate,
                'to_date'     => $toDate,
                'call_for'    => $request->input('call_for'),
                'employee_id' => $request->input('employee_id'),
                'quality'     => $request->input('quality'),
            ], fn ($v) => $v !== null && $v !== ''))
            ->with('success', "Re-analyzed recording #{$id}: {$tier} ({$res->quality_score}%).");
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildReportData($request, true);
        $data['companyName'] = GeneralSetting::getSettings()->company_name ?? 'Loan CRM';
        $data['generatedAt'] = Carbon::now()->format('d-m-Y h:i A');

        $pdf = Pdf::loadView('reports.ai_quality_pdf', $data)->setPaper('a4', 'portrait');
        $filename = 'ai_quality_calls_' . ($data['fromDate'] ?? date('Y-m-d')) . '_to_' . ($data['toDate'] ?? date('Y-m-d')) . '.pdf';

        return $pdf->download($filename);
    }

    private function buildReportData(Request $request, bool $onlyQualityForPdf = false): array
    {
        $user = Auth::user();
        $today = Carbon::today()->toDateString();
        $fromDate = $request->input('from_date') ?: ($request->input('date') ?: $today);
        $toDate = $request->input('to_date') ?: ($request->input('date') ?: $fromDate);
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        $date = $fromDate;
        $employeeId = $request->filled('employee_id') ? (int) $request->input('employee_id') : null;
        $qualityFilter = $onlyQualityForPdf ? '1' : $request->input('quality', 'all');
        $callFor = strtolower(trim((string) $request->input('call_for', 'all')));
        if (!in_array($callFor, ['all', 'customer', 'dealer'], true)) {
            $callFor = 'all';
        }

        $scopedStaffIds = $user->scopedStaffIds();
        $employeesQuery = User::query()
            ->where('id', '!=', 1)
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Admin']))
            ->orderBy('name');
        if ($scopedStaffIds !== null) {
            $employeesQuery->whereIn('id', $scopedStaffIds);
        }
        $employees = $employeesQuery->get(['id', 'name', 'email']);

        if ($employeeId && $scopedStaffIds !== null && !in_array($employeeId, $scopedStaffIds, true)) {
            $employeeId = null;
        }

        $recordingsQuery = CallRecording::forUser($user)
            ->with([
                'creator:id,name,email',
                'customer:customer_id,name,mobile',
                'lead:lead_id,lead_title,customer_name,mobile,expected_amount,approved_amount,lead_source_id,dealer_id',
                'lead.leadSource:lead_sources_id,name',
                'lead.dealer:id,name',
                'dealer:id,name,mobile,dealer_type',
                'qualityAnalysis',
            ])
            ->whereDate('created_at', '>=', $fromDate)
            ->whereDate('created_at', '<=', $toDate)
            ->when($employeeId, fn ($q) => $q->where('created_by', $employeeId))
            ->orderBy('created_by')
            ->orderBy('call_id', 'desc');

        $allRecordingsBase = $recordingsQuery->get();
        $categoryCounts = [
            'all'      => $allRecordingsBase->count(),
            'customer' => $allRecordingsBase->filter(fn ($r) => empty($r->dealer_id))->count(),
            'dealer'   => $allRecordingsBase->filter(fn ($r) => !empty($r->dealer_id))->count(),
        ];

        $allRecordings = $allRecordingsBase->filter(function ($r) use ($callFor) {
            if ($callFor === 'dealer') {
                return !empty($r->dealer_id);
            }
            if ($callFor === 'customer') {
                return empty($r->dealer_id);
            }
            return true;
        })->values();

        // Employee-wise summary
        $employeeSummary = $allRecordings
            ->groupBy(fn ($r) => $r->created_by ?: 0)
            ->map(function ($group) {
                $first = $group->first();
                $empName = $first->creator?->name ?? 'Unknown Staff';
                $totalCalls = $group->count();
                $analyzedCount = $group->filter(fn ($r) => $r->qualityAnalysis && $r->qualityAnalysis->status === CallQualityAnalysis::STATUS_COMPLETED)->count();
                $qualityCalls = $group->filter(fn ($r) => $r->qualityAnalysis && ($r->qualityAnalysis->quality_tier === CallQualityAnalysis::TIER_QUALITY || $r->qualityAnalysis->is_quality_call));
                $mediumCalls = $group->filter(fn ($r) => $r->qualityAnalysis && $r->qualityAnalysis->status === CallQualityAnalysis::STATUS_COMPLETED && $r->qualityAnalysis->quality_tier === CallQualityAnalysis::TIER_MEDIUM);
                $failedCalls = $group->filter(fn ($r) => $r->qualityAnalysis && $r->qualityAnalysis->status === CallQualityAnalysis::STATUS_COMPLETED && !$r->qualityAnalysis->is_quality_call && $r->qualityAnalysis->quality_tier !== CallQualityAnalysis::TIER_MEDIUM);
                $followupCalls = $qualityCalls->concat($mediumCalls)->values();

                return [
                    'employee_id'    => $first->created_by,
                    'employee_name'  => $empName,
                    'total_calls'    => $totalCalls,
                    'analyzed_calls' => $analyzedCount,
                    'quality_count'  => $qualityCalls->count(),
                    'medium_count'   => $mediumCalls->count(),
                    'failed_count'   => $failedCalls->count(),
                    'quality_calls'  => $qualityCalls->values(),
                    'followup_calls' => $followupCalls,
                ];
            })
            ->sortByDesc('quality_count')
            ->values();

        $filteredRecordings = $allRecordings->filter(function ($rec) use ($qualityFilter) {
            $qa = $rec->qualityAnalysis;
            if ($qualityFilter === '1' || $qualityFilter === 'quality') {
                return $qa && ($qa->quality_tier === CallQualityAnalysis::TIER_QUALITY || $qa->is_quality_call);
            }
            if ($qualityFilter === 'medium') {
                return $qa && $qa->quality_tier === CallQualityAnalysis::TIER_MEDIUM;
            }
            if ($qualityFilter === '0' || $qualityFilter === 'failed') {
                return $qa && $qa->status === CallQualityAnalysis::STATUS_COMPLETED && !$qa->is_quality_call && $qa->quality_tier !== CallQualityAnalysis::TIER_MEDIUM;
            }
            return true;
        })->values();

        $tierCounts = [
            'all'     => $allRecordings->count(),
            'quality' => $allRecordings->filter(fn ($r) => $r->qualityAnalysis && ($r->qualityAnalysis->quality_tier === CallQualityAnalysis::TIER_QUALITY || $r->qualityAnalysis->is_quality_call))->count(),
            'medium'  => $allRecordings->filter(fn ($r) => $r->qualityAnalysis && $r->qualityAnalysis->status === CallQualityAnalysis::STATUS_COMPLETED && $r->qualityAnalysis->quality_tier === CallQualityAnalysis::TIER_MEDIUM)->count(),
            'failed'  => $allRecordings->filter(fn ($r) => $r->qualityAnalysis && $r->qualityAnalysis->status === CallQualityAnalysis::STATUS_COMPLETED && !$r->qualityAnalysis->is_quality_call && $r->qualityAnalysis->quality_tier !== CallQualityAnalysis::TIER_MEDIUM)->count(),
        ];

        return [
            'date'               => $date,
            'fromDate'           => $fromDate,
            'toDate'             => $toDate,
            'employeeId'         => $employeeId,
            'qualityFilter'      => $qualityFilter,
            'callFor'            => $callFor,
            'categoryCounts'     => $categoryCounts,
            'tierCounts'         => $tierCounts,
            'employees'          => $employees,
            'employeeSummary'    => $employeeSummary,
            'recordings'         => $filteredRecordings,
            'totalRecordings'    => $allRecordings->count(),
            'totalQualityCalls'  => $allRecordings->filter(fn ($r) => $r->qualityAnalysis && $r->qualityAnalysis->is_quality_call)->count(),
            'totalMediumCalls'   => $employeeSummary->sum('medium_count'),
            'totalFailedCalls'   => $employeeSummary->sum('failed_count'),
            'totalPending'       => $allRecordings->filter(fn ($r) => !$r->qualityAnalysis || $r->qualityAnalysis->status === CallQualityAnalysis::STATUS_PENDING)->count(),
            'aiEnabled'          => (bool) (GeneralSetting::getSettings()->ai_quality_enabled ?? false),
        ];
    }
}
