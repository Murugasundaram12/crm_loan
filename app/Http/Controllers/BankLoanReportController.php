<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Lead;
use App\Models\LeadRequirement;
use App\Models\LeadStage;
use App\Models\Team;
use App\Models\User;
use App\Services\DailyTargetReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BankLoanReportController extends Controller
{
    public function __construct(private DailyTargetReportService $targetReportService)
    {
    }

    /**
     * Ensure the user is authorized to view Bank Loan Reports.
     */
    public function authorizeReportAccess(?User $user): void
    {
        if (!$user) {
            abort(403, 'Unauthorized to access Bank Loan Reports.');
        }

        if (
            $user->isSuperAdmin()
            || $user->isAdmin()
            || $user->isBankManager()
            || $user->can('loan-reports.view')
        ) {
            return;
        }

        abort(403, 'Unauthorized to access Bank Loan Reports.');
    }

    /**
     * Display the Bank Loan Reports hub (Step 3 will render Blade view; JSON fallback before view exists).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $this->authorizeReportAccess($user);

        $activeReport = $this->normalizeReportType($request->input('report', 'category'));
        $options      = $this->scopedFilterOptions($user);
        $reportData   = $this->resolveReportData($user, $activeReport, $request);

        $payload = [
            'activeReport' => $activeReport,
            'filters'      => $this->parseFilters($request),
            'options'      => $options,
            'reportData'   => $reportData,
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        if (view()->exists('reports.index')) {
            return view('reports.index', $payload);
        }

        return response()->json([
            'status' => true,
            'data'   => $payload,
        ]);
    }

    /**
     * AJAX DataTables endpoint for Bank Loan Reports.
     */
    public function listData(Request $request)
    {
        $user = Auth::user();
        $this->authorizeReportAccess($user);

        $activeReport = $this->normalizeReportType($request->input('report', 'category'));
        $reportData   = $this->resolveReportData($user, $activeReport, $request);

        return response()->json([
            'status'       => true,
            'activeReport' => $activeReport,
            'filters'      => $this->parseFilters($request),
            'summary'      => $reportData['summary'] ?? [],
            'data'         => $reportData['rows'] ?? [],
        ]);
    }

    /**
     * Export the currently selected report as an Excel-compatible UTF-8 CSV stream.
     */
    public function exportCsv(Request $request)
    {
        $user = Auth::user();
        $this->authorizeReportAccess($user);

        $reportType = $this->normalizeReportType($request->input('report', 'category'));
        $dataset    = $this->buildExportDataset($user, $reportType, $request);
        $filename   = sprintf('loan-report-%s-%s.csv', $reportType, date('Y-m-d'));

        return response()->streamDownload(function () use ($dataset) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $dataset['headers']);

            if (empty($dataset['rows'])) {
                fputcsv($handle, ['No records found for the selected filters.']);
            } else {
                foreach ($dataset['rows'] as $row) {
                    fputcsv($handle, $row);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Export the currently selected report as a PDF using DomPDF.
     */
    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $this->authorizeReportAccess($user);

        $reportType = $this->normalizeReportType($request->input('report', 'category'));
        $dataset    = $this->buildExportDataset($user, $reportType, $request);
        $filename   = sprintf('loan-report-%s-%s.pdf', $reportType, date('Y-m-d'));

        return Pdf::loadView('reports.pdf', [
            'companyName'    => config('app.name', 'Bank Loan CRM'),
            'title'          => $dataset['title'],
            'generatedAt'    => date('d M Y H:i'),
            'appliedFilters' => $this->formatAppliedFilters($user, $request),
            'summaryCards'   => $dataset['summaryCards'] ?? [],
            'headers'        => $dataset['headers'],
            'rows'           => $dataset['rows'],
        ])->setPaper('a4', 'landscape')->download($filename);
    }

    /**
     * Parse and normalize shared report filters.
     */
    public function parseFilters(Request $request): array
    {
        $filterType = strtolower(trim((string) $request->input('filter_type', '')));
        $today      = Carbon::today()->toDateString();

        if ($filterType === 'daily') {
            $fromDate = $request->filled('date') ? Carbon::parse($request->input('date'))->toDateString() : $today;
            $toDate   = $fromDate;
        } elseif ($filterType === 'weekly') {
            $fromDate = Carbon::now()->startOfWeek()->toDateString();
            $toDate   = Carbon::now()->endOfWeek()->toDateString();
        } elseif ($filterType === 'monthly') {
            $monthVal    = $request->input('month') ?: Carbon::now()->format('Y-m');
            $monthCarbon = Carbon::parse($monthVal . '-01');
            $fromDate    = $monthCarbon->copy()->startOfMonth()->toDateString();
            $toDate      = $monthCarbon->copy()->endOfMonth()->toDateString();
        } elseif ($filterType === 'all') {
            $fromDate = null;
            $toDate   = null;
        } else {
            $fromDate = $request->filled('from_date') ? Carbon::parse($request->input('from_date'))->toDateString() : null;
            $toDate   = $request->filled('to_date') ? Carbon::parse($request->input('to_date'))->toDateString() : null;
            if (!$filterType) {
                $filterType = ($fromDate || $toDate) ? 'custom' : 'all';
            }
        }

        if ($fromDate && $toDate && $fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        return [
            'filter_type'    => $filterType ?: 'all',
            'date'           => $request->input('date') ?: $today,
            'month'          => $request->input('month') ?: Carbon::now()->format('Y-m'),
            'from_date'      => $fromDate,
            'to_date'        => $toDate,
            'branch_id'      => $request->filled('branch_id') ? (int) $request->input('branch_id') : null,
            'team_id'        => $request->filled('team_id') ? (int) $request->input('team_id') : null,
            'employee_id'    => $request->filled('employee_id') ? (int) $request->input('employee_id') : null,
            'loan_type_id'   => $request->filled('loan_type_id') ? (int) $request->input('loan_type_id') : null,
            'loan_status_id' => $request->filled('loan_status_id') ? (int) $request->input('loan_status_id') : null,
        ];
    }

    /**
     * Build scoped filter dropdown options for the current user.
     */
    public function scopedFilterOptions(?User $user): array
    {
        $this->authorizeReportAccess($user);

        $branchQuery = Branch::where('status', 1)->orderBy('name');
        $accessibleBranchIds = $user->accessibleBranchIds();
        if ($accessibleBranchIds !== null) {
            $branchQuery->whereIn('id', $accessibleBranchIds);
        }

        $teamQuery = Team::where('status', 1)->orderBy('name');
        $accessibleTeamIds = $user->accessibleTeamIds();
        if ($accessibleTeamIds !== null) {
            $teamQuery->whereIn('id', $accessibleTeamIds);
        }

        $employeeQuery = User::query()
            ->where('id', '!=', 1)
            ->whereDoesntHave('roles', function ($q) {
                $q->whereIn('name', ['Super Admin', 'Super-Admin', 'super admin', 'super-admin', 'Admin', 'admin']);
            })
            ->orderBy('name');

        $scopedStaffIds = $user->scopedStaffIds();
        if ($scopedStaffIds !== null) {
            $employeeQuery->whereIn('id', $scopedStaffIds);
        }

        return [
            'branches'     => $branchQuery->get(['id', 'name']),
            'teams'        => $teamQuery->get(['id', 'name']),
            'employees'    => $employeeQuery->get(['id', 'name', 'branch_id', 'team_id']),
            'loanTypes'    => LeadRequirement::where('status', 1)->orderBy('name')->get(['lead_requirements_id', 'name']),
            'loanStatuses' => LeadStage::where('status', 1)->orderBy('sort_order')->get(['lead_stage_id', 'name']),
        ];
    }

    /**
     * Build the base Lead query with Lead::forUser($user) applied BEFORE any user filters.
     */
    public function baseLeadQuery(?User $user, array $filters): Builder
    {
        $this->authorizeReportAccess($user);

        $query = Lead::forUser($user);

        if (!empty($filters['from_date'])) {
            $query->whereDate('leads.created_at', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->whereDate('leads.created_at', '<=', $filters['to_date']);
        }
        if (!empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
            $query->where(function ($q) use ($branchId) {
                $q->where('leads.branch_id', $branchId)
                  ->orWhereHas('branches', fn ($bq) => $bq->where('branches.id', $branchId));
            });
        }
        if (!empty($filters['team_id'])) {
            $teamId = (int) $filters['team_id'];
            $query->where(function ($q) use ($teamId) {
                $q->where('leads.team_id', $teamId)
                  ->orWhereHas('teams', fn ($tq) => $tq->where('teams.id', $teamId));
            });
        }
        if (!empty($filters['employee_id'])) {
            $empId = (int) $filters['employee_id'];
            $query->where(function ($q) use ($empId) {
                $q->where('leads.assigned_to', $empId)
                  ->orWhere('leads.created_by', $empId);
            });
        }
        if (!empty($filters['loan_type_id'])) {
            $query->where('leads.lead_requirement_id', (int) $filters['loan_type_id']);
        }
        if (!empty($filters['loan_status_id'])) {
            $query->where('leads.lead_stage_id', (int) $filters['loan_status_id']);
        }

        return $query;
    }

    /**
     * 1. Loan Category Report
     */
    public function loanCategoryReport(?User $user, Request $request): array
    {
        $filters = $this->parseFilters($request);
        $leads = $this->baseLeadQuery($user, $filters)
            ->with(['leadRequirement:lead_requirements_id,name', 'leadStage:lead_stage_id,name', 'customer:customer_id,name'])
            ->get();

        $grouped = [];
        foreach ($leads as $lead) {
            $catId   = $lead->lead_requirement_id ?? 0;
            $catName = $lead->leadRequirement->name ?? 'Uncategorized';
            $custName = trim((string) ($lead->customer_name ?: ($lead->customer?->name ?? '')));

            if (!isset($grouped[$catId])) {
                $grouped[$catId] = [
                    'category_id'      => $catId,
                    'category_name'    => $catName,
                    'customer_names'   => [],
                    'customers_display'=> '',
                    'total_leads'      => 0,
                    'requested_amount' => 0.0,
                    'approved_amount'  => 0.0,
                    'debited_amount'   => 0.0,
                    'pending_amount'   => 0.0,
                ];
            }

            if ($custName !== '' && !in_array($custName, $grouped[$catId]['customer_names'], true)) {
                $grouped[$catId]['customer_names'][] = $custName;
            }
            $grouped[$catId]['total_leads']++;
            $grouped[$catId]['requested_amount'] += (float) ($lead->expected_amount ?? 0);
            $grouped[$catId]['approved_amount']  += (float) ($lead->approved_amount ?? 0);
            $grouped[$catId]['debited_amount']   += (float) ($lead->debited_amount ?? 0);
            $grouped[$catId]['pending_amount']   += $lead->pending_amount;
        }

        $rows = array_map(function ($row) {
            $row['customers_display'] = implode(', ', $row['customer_names']);
            return $row;
        }, array_values($grouped));
        usort($rows, fn ($a, $b) => $b['total_leads'] <=> $a['total_leads']);

        return [
            'filters' => $filters,
            'rows'    => $rows,
            'summary' => [
                'total_categories' => count($rows),
                'total_leads'      => $leads->count(),
                'requested_amount' => round(array_sum(array_column($rows, 'requested_amount')), 2),
                'approved_amount'  => round(array_sum(array_column($rows, 'approved_amount')), 2),
                'debited_amount'   => round(array_sum(array_column($rows, 'debited_amount')), 2),
                'pending_amount'   => round(array_sum(array_column($rows, 'pending_amount')), 2),
            ],
        ];
    }

    /**
     * 2. Loan Status Report
     */
    public function loanStatusReport(?User $user, Request $request): array
    {
        $filters = $this->parseFilters($request);
        $leads = $this->baseLeadQuery($user, $filters)
            ->with(['leadStage:lead_stage_id,name,sort_order', 'leadRequirement:lead_requirements_id,name', 'customer:customer_id,name'])
            ->get();

        $grouped = [];
        foreach ($leads as $lead) {
            $stageId    = $lead->lead_stage_id ?? 0;
            $stageName  = $lead->leadStage->name ?? 'Unassigned';
            $sortOrder  = (int) ($lead->leadStage->sort_order ?? 999);
            $custName   = trim((string) ($lead->customer_name ?: ($lead->customer?->name ?? '')));

            if (!isset($grouped[$stageId])) {
                $grouped[$stageId] = [
                    'stage_id'         => $stageId,
                    'stage_name'       => $stageName,
                    'customer_names'   => [],
                    'customers_display'=> '',
                    'sort_order'       => $sortOrder,
                    'total_leads'      => 0,
                    'requested_amount' => 0.0,
                    'approved_amount'  => 0.0,
                    'debited_amount'   => 0.0,
                    'pending_amount'   => 0.0,
                ];
            }

            if ($custName !== '' && !in_array($custName, $grouped[$stageId]['customer_names'], true)) {
                $grouped[$stageId]['customer_names'][] = $custName;
            }
            $grouped[$stageId]['total_leads']++;
            $grouped[$stageId]['requested_amount'] += (float) ($lead->expected_amount ?? 0);
            $grouped[$stageId]['approved_amount']  += (float) ($lead->approved_amount ?? 0);
            $grouped[$stageId]['debited_amount']   += (float) ($lead->debited_amount ?? 0);
            $grouped[$stageId]['pending_amount']   += $lead->pending_amount;
        }

        $rows = array_map(function ($row) {
            $row['customers_display'] = implode(', ', $row['customer_names']);
            return $row;
        }, array_values($grouped));
        usort($rows, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);

        return [
            'filters' => $filters,
            'rows'    => $rows,
            'summary' => [
                'total_statuses'   => count($rows),
                'total_leads'      => $leads->count(),
                'requested_amount' => round(array_sum(array_column($rows, 'requested_amount')), 2),
                'approved_amount'  => round(array_sum(array_column($rows, 'approved_amount')), 2),
                'debited_amount'   => round(array_sum(array_column($rows, 'debited_amount')), 2),
                'pending_amount'   => round(array_sum(array_column($rows, 'pending_amount')), 2),
            ],
        ];
    }

    /**
     * 3. Document Pending Report
     */
    public function documentPendingReport(?User $user, Request $request): array
    {
        $filters = $this->parseFilters($request);
        $leads = $this->baseLeadQuery($user, $filters)
            ->with([
                'leadRequirement:lead_requirements_id,name',
                'leadStage:lead_stage_id,name',
                'assignedUser:id,name',
                'branch:id,name',
                'team:id,name',
                'documents:lead_documents_id,lead_id,document_type',
            ])
            ->orderByDesc('lead_id')
            ->get();

        $rows = [];
        $completeLeadsCount = 0;
        $totalMissingDocs = 0;

        foreach ($leads as $lead) {
            $requiredTypes = $lead->getRequiredDocumentTypes();
            $uploadedNormalized = $lead->documents
                ->pluck('document_type')
                ->filter()
                ->map(fn ($type) => strtolower(trim((string) $type)))
                ->unique()
                ->values()
                ->all();

            $missingTypes = [];
            $uploadedRequiredCount = 0;

            foreach ($requiredTypes as $reqType) {
                $normalizedReq = strtolower(trim($reqType));
                if (in_array($normalizedReq, $uploadedNormalized, true)) {
                    $uploadedRequiredCount++;
                } else {
                    $missingTypes[] = $reqType;
                }
            }

            if (empty($missingTypes)) {
                $completeLeadsCount++;
                continue;
            }

            $totalMissingDocs += count($missingTypes);

            $rows[] = [
                'lead_id'                 => $lead->lead_id,
                'customer_name'           => $lead->customer_name,
                'mobile'                  => $lead->mobile,
                'loan_category'           => $lead->leadRequirement->name ?? 'N/A',
                'loan_status'             => $lead->leadStage->name ?? 'N/A',
                'branch'                  => $lead->branch->name ?? 'N/A',
                'team'                    => $lead->team->name ?? 'N/A',
                'employee'                => $lead->assignedUser->name ?? 'Unassigned',
                'required_count'          => count($requiredTypes),
                'uploaded_required_count' => $uploadedRequiredCount,
                'missing_count'           => count($missingTypes),
                'missing_documents'       => $missingTypes,
            ];
        }

        return [
            'filters' => $filters,
            'rows'    => $rows,
            'summary' => [
                'total_checked_leads'    => $leads->count(),
                'pending_leads_count'    => count($rows),
                'complete_leads_count'   => $completeLeadsCount,
                'total_missing_documents' => $totalMissingDocs,
            ],
        ];
    }

    /**
     * 4. Approved / Debited Loan Report
     */
    public function approvedDebitedReport(?User $user, Request $request): array
    {
        $filters = $this->parseFilters($request);

        $approvedDebitedStageIds = LeadStage::where(function ($q) {
            $q->whereRaw('LOWER(name) LIKE ?', ['%approved%'])
              ->orWhereRaw('LOWER(name) LIKE ?', ['%debited%']);
        })->pluck('lead_stage_id')->all();

        $leads = $this->baseLeadQuery($user, $filters)
            ->where(function ($q) use ($approvedDebitedStageIds) {
                $q->where('leads.approved_amount', '>', 0)
                  ->orWhere('leads.debited_amount', '>', 0);
                if (!empty($approvedDebitedStageIds)) {
                    $q->orWhereIn('leads.lead_stage_id', $approvedDebitedStageIds);
                }
            })
            ->with([
                'leadRequirement:lead_requirements_id,name',
                'leadStage:lead_stage_id,name',
                'assignedUser:id,name',
                'branch:id,name',
                'team:id,name',
            ])
            ->orderByDesc('lead_id')
            ->get();

        $rows = [];
        $totalRequested = 0.0;
        $totalApproved  = 0.0;
        $totalDebited   = 0.0;
        $totalPending   = 0.0;

        foreach ($leads as $lead) {
            $requested = (float) ($lead->expected_amount ?? 0);
            $approved  = (float) ($lead->approved_amount ?? 0);
            $debited   = (float) ($lead->debited_amount ?? 0);
            $pending   = $lead->pending_amount;

            $totalRequested += $requested;
            $totalApproved  += $approved;
            $totalDebited   += $debited;
            $totalPending   += $pending;

            $rows[] = [
                'lead_id'          => $lead->lead_id,
                'customer_name'    => $lead->customer_name,
                'mobile'           => $lead->mobile,
                'loan_category'    => $lead->leadRequirement->name ?? 'N/A',
                'loan_status'      => $lead->leadStage->name ?? 'N/A',
                'branch'           => $lead->branch->name ?? 'N/A',
                'team'             => $lead->team->name ?? 'N/A',
                'employee'         => $lead->assignedUser->name ?? 'Unassigned',
                'requested_amount' => round($requested, 2),
                'approved_amount'  => round($approved, 2),
                'debited_amount'   => round($debited, 2),
                'pending_amount'   => round($pending, 2),
            ];
        }

        return [
            'filters' => $filters,
            'rows'    => $rows,
            'summary' => [
                'total_leads'     => count($rows),
                'total_requested' => round($totalRequested, 2),
                'total_approved'  => round($totalApproved, 2),
                'total_debited'   => round($totalDebited, 2),
                'total_pending'   => round($totalPending, 2),
            ],
        ];
    }

    /**
     * 5. Target Achievement Report (reuses DailyTargetReportService)
     */
    public function targetAchievementReport(?User $user, Request $request): array
    {
        $this->authorizeReportAccess($user);

        return $this->targetReportService->buildTargetReport($user, $request);
    }

    /**
     * 6. Month-wise / Date-wise Dealer Performance Report
     */
    public function dealerPerformanceReport(?User $user, Request $request): array
    {
        $this->authorizeReportAccess($user);

        $filters = $this->parseFilters($request);
        $query = Lead::forUser($user)
            ->whereNotNull('leads.dealer_id')
            ->with(['dealer:id,name,mobile,city,dealer_type,branch_id', 'dealer.branch:id,name', 'leadStage:lead_stage_id,name']);

        if (!empty($filters['branch_id'])) {
            $bId = (int) $filters['branch_id'];
            $query->where(function ($q) use ($bId) {
                $q->where('leads.branch_id', $bId)
                  ->orWhereHas('branches', fn ($bq) => $bq->where('branches.id', $bId));
            });
        }
        if (!empty($filters['team_id'])) {
            $tId = (int) $filters['team_id'];
            $query->where(function ($q) use ($tId) {
                $q->where('leads.team_id', $tId)
                  ->orWhereHas('teams', fn ($tq) => $tq->where('teams.id', $tId));
            });
        }
        if (!empty($filters['employee_id'])) {
            $eId = (int) $filters['employee_id'];
            $query->where(function ($q) use ($eId) {
                $q->where('leads.assigned_to', $eId)->orWhere('leads.created_by', $eId);
            });
        }
        if (!empty($filters['loan_type_id'])) {
            $query->where('leads.lead_requirement_id', (int) $filters['loan_type_id']);
        }
        if (!empty($filters['loan_status_id'])) {
            $query->where('leads.lead_stage_id', (int) $filters['loan_status_id']);
        }
        if (!empty($filters['from_date']) && !empty($filters['to_date'])) {
            $query->whereBetween('leads.created_at', [
                $filters['from_date'] . ' 00:00:00',
                $filters['to_date'] . ' 23:59:59',
            ]);
        }

        $leads = $query->get();

        $grouped = [];
        foreach ($leads as $lead) {
            $dId = (int) $lead->dealer_id;
            $dealer = $lead->dealer;
            if (!$dealer) {
                continue;
            }
            if (!isset($grouped[$dId])) {
                $grouped[$dId] = [
                    'dealer_id'         => $dId,
                    'dealer_name'       => $dealer->name,
                    'dealer_type'       => $dealer->dealer_type ?? 'dealer',
                    'mobile'            => $dealer->mobile ?? '-',
                    'city'              => $dealer->city ?? '-',
                    'branch'            => $dealer->branch?->name ?? 'All',
                    'leads_count'       => 0,
                    'login_count'       => 0,
                    'approved_count'    => 0,
                    'dispatched_count'  => 0,
                    'rejected_count'    => 0,
                    'approved_amount'   => 0.0,
                    'debited_amount'    => 0.0,
                ];
            }

            $grouped[$dId]['leads_count']++;
            $sName = strtolower(trim((string) ($lead->leadStage?->name ?? '')));
            if (str_contains($sName, 'login')) {
                $grouped[$dId]['login_count']++;
            } elseif (str_contains($sName, 'approved')) {
                $grouped[$dId]['approved_count']++;
            } elseif (str_contains($sName, 'dispatched') || str_contains($sName, 'debited')) {
                $grouped[$dId]['dispatched_count']++;
            } elseif (str_contains($sName, 'reject') || str_contains($sName, 'lost')) {
                $grouped[$dId]['rejected_count']++;
            }

            $grouped[$dId]['approved_amount'] += (float) ($lead->approved_amount ?? 0);
            $grouped[$dId]['debited_amount']  += (float) ($lead->debited_amount ?? 0);
        }

        $rows = array_values($grouped);
        usort($rows, fn ($a, $b) => $b['leads_count'] <=> $a['leads_count'] ?: $b['dispatched_count'] <=> $a['dispatched_count']);

        foreach ($rows as &$r) {
            $r['approved_amount'] = round($r['approved_amount'], 2);
            $r['debited_amount']  = round($r['debited_amount'], 2);
        }
        unset($r);

        return [
            'filters' => $filters,
            'rows'    => $rows,
            'summary' => [
                'total_dealers'          => count($rows),
                'total_leads'            => array_sum(array_column($rows, 'leads_count')),
                'total_approved_count'   => array_sum(array_column($rows, 'approved_count')),
                'total_dispatched_count' => array_sum(array_column($rows, 'dispatched_count')),
                'total_approved_amount'  => round(array_sum(array_column($rows, 'approved_amount')), 2),
                'total_debited_amount'   => round(array_sum(array_column($rows, 'debited_amount')), 2),
            ],
        ];
    }

    private function normalizeReportType(?string $type): string
    {
        $type = strtolower(trim((string) $type));
        $allowed = ['category', 'status', 'documents', 'approved', 'targets', 'dealers'];

        return in_array($type, $allowed, true) ? $type : 'category';
    }

    private function resolveReportData(User $user, string $reportType, Request $request): array
    {
        return match ($reportType) {
            'status'    => $this->loanStatusReport($user, $request),
            'documents' => $this->documentPendingReport($user, $request),
            'approved'  => $this->approvedDebitedReport($user, $request),
            'targets'   => $this->targetAchievementReport($user, $request),
            'dealers'   => $this->dealerPerformanceReport($user, $request),
            default     => $this->loanCategoryReport($user, $request),
        };
    }

    private function buildExportDataset(User $user, string $reportType, Request $request): array
    {
        $report = $this->resolveReportData($user, $reportType, $request);

        $summary = $report['summary'] ?? [];

        return match ($reportType) {
            'status' => [
                'title'        => 'Loan Status Report',
                'summaryCards' => [
                    'Total Leads'      => (string) ($summary['total_leads'] ?? 0),
                    'Requested Amount' => number_format((float) ($summary['requested_amount'] ?? 0), 2),
                    'Approved Amount'  => number_format((float) ($summary['approved_amount'] ?? 0), 2),
                    'Debited Amount'   => number_format((float) ($summary['debited_amount'] ?? 0), 2),
                    'Pending Amount'   => number_format((float) ($summary['pending_amount'] ?? 0), 2),
                ],
                'headers'      => ['Loan Status', 'Customers', 'Total Leads', 'Requested Amount', 'Approved Amount', 'Debited Amount', 'Pending Amount'],
                'rows'    => array_map(fn ($r) => [
                    $r['stage_name'],
                    $r['customers_display'] ?: '-',
                    $r['total_leads'],
                    number_format((float) $r['requested_amount'], 2, '.', ''),
                    number_format((float) $r['approved_amount'], 2, '.', ''),
                    number_format((float) $r['debited_amount'], 2, '.', ''),
                    number_format((float) $r['pending_amount'], 2, '.', ''),
                ], $report['rows']),
            ],
            'documents' => [
                'title'        => 'Document Pending Report',
                'summaryCards' => [
                    'Checked Leads'     => (string) ($summary['total_checked_leads'] ?? 0),
                    'Pending Leads'     => (string) ($summary['pending_leads_count'] ?? 0),
                    'Complete Leads'    => (string) ($summary['complete_leads_count'] ?? 0),
                    'Missing Documents' => (string) ($summary['total_missing_documents'] ?? 0),
                ],
                'headers'      => ['Lead ID', 'Customer', 'Mobile', 'Loan Category', 'Loan Status', 'Branch', 'Team', 'Employee', 'Uploaded / Required', 'Missing Documents'],
                'rows'    => array_map(fn ($r) => [
                    $r['lead_id'],
                    $r['customer_name'],
                    $r['mobile'],
                    $r['loan_category'],
                    $r['loan_status'],
                    $r['branch'],
                    $r['team'],
                    $r['employee'],
                    $r['uploaded_required_count'] . ' / ' . $r['required_count'],
                    implode(', ', $r['missing_documents']),
                ], $report['rows']),
            ],
            'approved' => [
                'title'        => 'Approved / Debited Loan Report',
                'summaryCards' => [
                    'Total Leads'     => (string) ($summary['total_leads'] ?? 0),
                    'Total Approved'  => number_format((float) ($summary['total_approved'] ?? 0), 2),
                    'Total Debited'   => number_format((float) ($summary['total_debited'] ?? 0), 2),
                    'Total Pending'   => number_format((float) ($summary['total_pending'] ?? 0), 2),
                ],
                'headers'      => ['Lead ID', 'Customer', 'Mobile', 'Loan Category', 'Loan Status', 'Branch', 'Team', 'Employee', 'Requested Amount', 'Approved Amount', 'Debited Amount', 'Pending Amount'],
                'rows'    => array_map(fn ($r) => [
                    $r['lead_id'],
                    $r['customer_name'],
                    $r['mobile'],
                    $r['loan_category'],
                    $r['loan_status'],
                    $r['branch'],
                    $r['team'],
                    $r['employee'],
                    number_format((float) $r['requested_amount'], 2, '.', ''),
                    number_format((float) $r['approved_amount'], 2, '.', ''),
                    number_format((float) $r['debited_amount'], 2, '.', ''),
                    number_format((float) $r['pending_amount'], 2, '.', ''),
                ], $report['rows']),
            ],
            'targets' => [
                'title'        => 'Target Achievement Report',
                'summaryCards' => [
                    'Total Target'       => (string) ($summary['total_target'] ?? 0),
                    'Completed Calls'    => (string) ($summary['total_completed'] ?? 0),
                    'Pending Calls'      => (string) ($summary['total_pending'] ?? 0),
                    'Overall Achievement'=> ($summary['overall_achievement'] ?? 0) . '%',
                ],
                'headers'      => ['Employee', 'Branch', 'Team', 'Daily Target', 'Period Target', 'Completed Calls', 'Pending Calls', 'Achievement (%)'],
                'rows'    => array_map(fn ($r) => [
                    $r['name'],
                    $r['branch'],
                    $r['team'],
                    $r['daily_target'],
                    $r['period_target'],
                    $r['completed_calls'],
                    $r['pending_calls'],
                    $r['achievement'] . '%',
                ], $report['rows']),
            ],
            'dealers' => [
                'title'        => 'Dealer Performance Report',
                'summaryCards' => [
                    'Active Dealers'     => (string) ($summary['total_dealers'] ?? 0),
                    'Total Leads Given'  => (string) ($summary['total_leads'] ?? 0),
                    'Approved Cases'     => (string) ($summary['total_approved_count'] ?? 0),
                    'Dispatched (Sales)' => (string) ($summary['total_dispatched_count'] ?? 0),
                    'Dispatched Amount'  => number_format((float) ($summary['total_debited_amount'] ?? 0), 2),
                ],
                'headers'      => ['Dealer', 'Type', 'Mobile', 'City', 'Branch', 'Leads Given', 'Login', 'Approved', 'Dispatched', 'Approved Amount', 'Dispatched Amount'],
                'rows'    => array_map(fn ($r) => [
                    $r['dealer_name'],
                    $r['dealer_type'] === 'prime_dealer' ? 'Prime Dealer' : 'Dealer',
                    $r['mobile'],
                    $r['city'],
                    $r['branch'],
                    $r['leads_count'],
                    $r['login_count'],
                    $r['approved_count'],
                    $r['dispatched_count'],
                    number_format((float) $r['approved_amount'], 2, '.', ''),
                    number_format((float) $r['debited_amount'], 2, '.', ''),
                ], $report['rows']),
            ],
            default => [
                'title'        => 'Loan Category Report',
                'summaryCards' => [
                    'Total Leads'      => (string) ($summary['total_leads'] ?? 0),
                    'Requested Amount' => number_format((float) ($summary['requested_amount'] ?? 0), 2),
                    'Approved Amount'  => number_format((float) ($summary['approved_amount'] ?? 0), 2),
                    'Debited Amount'   => number_format((float) ($summary['debited_amount'] ?? 0), 2),
                    'Pending Amount'   => number_format((float) ($summary['pending_amount'] ?? 0), 2),
                ],
                'headers'      => ['Loan Category', 'Customers', 'Total Leads', 'Requested Amount', 'Approved Amount', 'Debited Amount', 'Pending Amount'],
                'rows'    => array_map(fn ($r) => [
                    $r['category_name'],
                    $r['customers_display'] ?: '-',
                    $r['total_leads'],
                    number_format((float) $r['requested_amount'], 2, '.', ''),
                    number_format((float) $r['approved_amount'], 2, '.', ''),
                    number_format((float) $r['debited_amount'], 2, '.', ''),
                    number_format((float) $r['pending_amount'], 2, '.', ''),
                ], $report['rows']),
            ],
        };
    }

    private function formatAppliedFilters(User $user, Request $request): array
    {
        $filters = $this->parseFilters($request);
        $options = $this->scopedFilterOptions($user);
        $labels  = [];

        if ($filters['from_date'] || $filters['to_date']) {
            $labels[] = 'Date: ' . ($filters['from_date'] ?? 'Start') . ' to ' . ($filters['to_date'] ?? 'Today');
        }
        if ($filters['branch_id']) {
            $branch = $options['branches']->firstWhere('id', $filters['branch_id']);
            if ($branch) {
                $labels[] = 'Branch: ' . $branch->name;
            }
        }
        if ($filters['team_id']) {
            $team = $options['teams']->firstWhere('id', $filters['team_id']);
            if ($team) {
                $labels[] = 'Team: ' . $team->name;
            }
        }
        if ($filters['employee_id']) {
            $emp = $options['employees']->firstWhere('id', $filters['employee_id']);
            if ($emp) {
                $labels[] = 'Employee: ' . $emp->name;
            }
        }
        if ($filters['loan_type_id']) {
            $type = $options['loanTypes']->firstWhere('lead_requirements_id', $filters['loan_type_id']);
            if ($type) {
                $labels[] = 'Loan Type: ' . $type->name;
            }
        }
        if ($filters['loan_status_id']) {
            $status = $options['loanStatuses']->firstWhere('lead_stage_id', $filters['loan_status_id']);
            if ($status) {
                $labels[] = 'Loan Status: ' . $status->name;
            }
        }

        return $labels;
    }
}
