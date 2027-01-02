<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Dealer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DealerController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $branches = Branch::where('status', 1)
            ->when(!$user->isAdmin() && !$user->isSuperAdmin(), function ($q) use ($user) {
                $ids = $user->accessibleBranchIds() ?? [];
                if (!empty($ids)) {
                    $q->whereIn('id', $ids);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return view('dealers.view', compact('branches'));
    }

    public function listData(Request $request)
    {
        $user = Auth::user();
        $baseQuery = Dealer::forUser($user);

        if ($request->filled('branch_id')) {
            $baseQuery->where('dealers.branch_id', $request->input('branch_id'));
        }
        if ($request->filled('status') && $request->input('status') !== '') {
            $baseQuery->where('dealers.status', (int) $request->input('status'));
        }

        $totalDealers = (clone $baseQuery)->count();
        $primeDealers = (clone $baseQuery)->where('dealer_type', Dealer::TYPE_PRIME_DEALER)->count();
        $regularDealers = (clone $baseQuery)->where('dealer_type', Dealer::TYPE_DEALER)->count();
        $hasQualityCol = \Illuminate\Support\Facades\Schema::hasColumn('dealers', 'is_quality_dealer');
        $qualityDealers = $hasQualityCol ? (clone $baseQuery)->where('is_quality_dealer', true)->count() : 0;

        $query = (clone $baseQuery)
            ->with(['branch:id,name,code'])
            ->withCount(['leads', 'callLogs']);

        if ($request->filled('dealer_type')) {
            $query->where('dealers.dealer_type', $request->input('dealer_type'));
        }
        if ($hasQualityCol && $request->boolean('is_quality_dealer')) {
            $query->where('dealers.is_quality_dealer', true);
        }

        $searchValue = trim((string) data_get($request->input('search'), 'value', ''));
        if ($searchValue !== '') {
            $query->where(function ($sub) use ($searchValue) {
                $sub->where('dealers.name', 'like', "%{$searchValue}%")
                    ->orWhere('dealers.owner_name', 'like', "%{$searchValue}%")
                    ->orWhere('dealers.mobile', 'like', "%{$searchValue}%")
                    ->orWhere('dealers.city', 'like', "%{$searchValue}%");
            });
        }

        $recordsFiltered = (clone $query)->count();
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        if ($length <= 0 || $length > 500) {
            $length = 25;
        }

        $dealers = $query->orderByRaw("CASE WHEN dealer_type = 'prime_dealer' THEN 0 ELSE 1 END")
            ->orderBy('id', 'desc')
            ->skip($start)
            ->take($length)
            ->get();

        $dealerIds = $dealers->pluck('id')->all();
        $today = date('Y-m-d');
        $pipelineStats = [];
        if (!empty($dealerIds)) {
            $rows = \App\Models\Lead::whereIn('dealer_id', $dealerIds)
                ->where(function ($q) use ($today) {
                    $q->whereDate('approved_date', $today)
                      ->orWhereDate('dispatched_date', $today);
                })
                ->get(['dealer_id', 'approved_date', 'approved_amount', 'dispatched_date', 'debited_amount']);

            foreach ($rows as $r) {
                $dId = (int) $r->dealer_id;
                if (!isset($pipelineStats[$dId])) {
                    $pipelineStats[$dId] = [
                        'today_approved_count'    => 0,
                        'today_approved_amount'   => 0.0,
                        'today_dispatched_count'  => 0,
                        'today_dispatched_amount' => 0.0,
                    ];
                }
                if ($r->approved_date && substr((string) $r->approved_date, 0, 10) === $today) {
                    $pipelineStats[$dId]['today_approved_count']++;
                    $pipelineStats[$dId]['today_approved_amount'] += (float) ($r->approved_amount ?? 0);
                }
                if ($r->dispatched_date && substr((string) $r->dispatched_date, 0, 10) === $today) {
                    $pipelineStats[$dId]['today_dispatched_count']++;
                    $pipelineStats[$dId]['today_dispatched_amount'] += (float) ($r->debited_amount ?? 0);
                }
            }
        }

        $dealers->transform(function ($d) use ($pipelineStats) {
            $st = $pipelineStats[$d->id] ?? [
                'today_approved_count'    => 0,
                'today_approved_amount'   => 0.0,
                'today_dispatched_count'  => 0,
                'today_dispatched_amount' => 0.0,
            ];
            $d->setAttribute('today_approved_count', $st['today_approved_count']);
            $d->setAttribute('today_approved_amount', round($st['today_approved_amount'], 2));
            $d->setAttribute('today_dispatched_count', $st['today_dispatched_count']);
            $d->setAttribute('today_dispatched_amount', round($st['today_dispatched_amount'], 2));
            return $d;
        });

        return response()->json([
            'status'          => true,
            'draw'            => (int) $request->input('draw', 1),
            'recordsTotal'    => $totalDealers,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $dealers,
            'total_dealers'   => $totalDealers,
            'prime_dealers'   => $primeDealers,
            'regular_dealers' => $regularDealers,
            'quality_dealers' => $qualityDealers,
        ]);
    }

    public function search(Request $request)
    {
        $user = Auth::user();
        $term = trim((string) $request->input('q', $request->input('search', '')));

        $query = Dealer::forUser($user)
            ->where('status', 1)
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('owner_name', 'like', "%{$term}%")
                        ->orWhere('mobile', 'like', "%{$term}%")
                        ->orWhere('city', 'like', "%{$term}%");
                });
            })
            ->orderByRaw("CASE WHEN dealer_type = 'prime_dealer' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->limit(30)
            ->get(['id', 'name', 'owner_name', 'mobile', 'city', 'dealer_type']);

        return response()->json([
            'status' => true,
            'data'   => $query->map(function ($d) {
                $badge = $d->dealer_type === Dealer::TYPE_PRIME_DEALER ? ' [Prime]' : '';
                $meta = array_filter([$d->mobile, $d->city]);
                return [
                    'id'          => $d->id,
                    'text'        => $d->name . $badge . (!empty($meta) ? ' (' . implode(', ', $meta) . ')' : ''),
                    'name'        => $d->name,
                    'dealer_type' => $d->dealer_type,
                    'mobile'      => $d->mobile,
                    'city'        => $d->city,
                ];
            }),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                => ['required', 'string', 'max:255'],
            'owner_name'          => ['nullable', 'string', 'max:255'],
            'mobile'              => ['nullable', 'string', 'max:25'],
            'email'               => ['nullable', 'email', 'max:191'],
            'city'                => ['nullable', 'string', 'max:120'],
            'address'             => ['nullable', 'string', 'max:1000'],
            'branch_id'           => ['nullable', 'exists:branches,id'],
            'monthly_case_target' => ['nullable', 'integer', 'min:0'],
            'status'              => ['required', 'in:0,1'],
        ]);

        // Always create as normal dealer; only Super Admin can promote to Prime Dealer via edit/toggle
        $validated['dealer_type'] = Dealer::TYPE_DEALER;
        $validated['created_by'] = Auth::id();
        $validated['monthly_case_target'] = (int) ($validated['monthly_case_target'] ?? 0);

        $dealer = Dealer::create($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Dealer created successfully.',
            'data'    => $dealer,
        ]);
    }

    public function edit($id)
    {
        $dealer = Dealer::forUser(Auth::user())->find($id);
        if (!$dealer) {
            return response()->json(['status' => false, 'message' => 'Dealer not found.'], 404);
        }

        return response()->json(['status' => true, 'data' => $dealer]);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $dealer = Dealer::forUser($user)->find($id);
        if (!$dealer) {
            return response()->json(['status' => false, 'message' => 'Dealer not found.'], 404);
        }

        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isAdmin());
        if (!$isSuperAdmin && $dealer->dealer_type === Dealer::TYPE_PRIME_DEALER) {
            return response()->json(['status' => false, 'message' => 'Only Super Admin can edit a Prime Dealer.'], 403);
        }

        $validated = $request->validate([
            'name'                => ['required', 'string', 'max:255'],
            'owner_name'          => ['nullable', 'string', 'max:255'],
            'mobile'              => ['nullable', 'string', 'max:25'],
            'email'               => ['nullable', 'email', 'max:191'],
            'city'                => ['nullable', 'string', 'max:120'],
            'address'             => ['nullable', 'string', 'max:1000'],
            'branch_id'           => ['nullable', 'exists:branches,id'],
            'dealer_type'         => ['nullable', 'in:dealer,prime_dealer'],
            'monthly_case_target' => ['nullable', 'integer', 'min:0'],
            'status'              => ['required', 'in:0,1'],
        ]);

        if (!$isSuperAdmin) {
            $validated['dealer_type'] = $dealer->dealer_type;
        } else {
            $validated['dealer_type'] = $validated['dealer_type'] ?? $dealer->dealer_type;
        }

        $validated['monthly_case_target'] = (int) ($validated['monthly_case_target'] ?? 0);
        $dealer->update($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Dealer updated successfully.',
            'data'    => $dealer,
        ]);
    }

    public function togglePrime($id)
    {
        $user = Auth::user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isAdmin())) {
            return response()->json(['status' => false, 'message' => 'Only Super Admin can update Prime Dealer status.'], 403);
        }

        $dealer = Dealer::forUser($user)->find($id);
        if (!$dealer) {
            return response()->json(['status' => false, 'message' => 'Dealer not found.'], 404);
        }

        $dealer->dealer_type = $dealer->dealer_type === Dealer::TYPE_PRIME_DEALER
            ? Dealer::TYPE_DEALER
            : Dealer::TYPE_PRIME_DEALER;
        $dealer->save();

        return response()->json([
            'status'      => true,
            'message'     => $dealer->dealer_type === Dealer::TYPE_PRIME_DEALER
                ? 'Promoted to Prime Dealer.'
                : 'Changed to Dealer.',
            'dealer_type' => $dealer->dealer_type,
        ]);
    }

    public function toggleQuality($id)
    {
        $dealer = Dealer::forUser(Auth::user())->find($id);
        if (!$dealer) {
            return response()->json(['status' => false, 'message' => 'Dealer not found.'], 404);
        }

        $dealer->is_quality_dealer = !$dealer->is_quality_dealer;
        $dealer->save();

        return response()->json([
            'status'            => true,
            'message'           => $dealer->is_quality_dealer ? 'Marked as Quality Dealer.' : 'Removed from Quality Dealers.',
            'is_quality_dealer' => (bool) $dealer->is_quality_dealer,
        ]);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $dealer = Dealer::forUser($user)->find($id);
        if (!$dealer) {
            return response()->json(['status' => false, 'message' => 'Dealer not found.'], 404);
        }

        $isSuperAdmin = $user && ($user->isSuperAdmin() || $user->isAdmin());
        if (!$isSuperAdmin && $dealer->dealer_type === Dealer::TYPE_PRIME_DEALER) {
            return response()->json(['status' => false, 'message' => 'Only Super Admin can delete a Prime Dealer.'], 403);
        }

        $dealer->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Dealer deleted successfully.',
        ]);
    }

    public function downloadSampleExcel()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = ['name', 'owner_name', 'mobile', 'email', 'city', 'dealer_type', 'monthly_case_target', 'address'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            ['Abhi Cars', 'Abhi', '9840111222', 'abhi@cars.local', 'Chennai', 'prime_dealer', 30, 'Anna Nagar'],
            ['Hareesh Cars', 'Hareesh', '9840111333', 'hareesh@cars.local', 'Coimbatore', 'dealer', 10, 'RS Puram'],
        ], null, 'A2');

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'dealers_sample.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file'      => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:20480'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return response()->json(['status' => false, 'message' => 'Import file is empty.'], 422);
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $colIdx = array_flip($header);
        $userId = Auth::id();
        $defaultBranchId = $request->input('branch_id');
        $now = now();

        $inserted = 0;
        $skipped = 0;
        $duplicates = 0;
        $batch = [];

        $existingMobiles = Dealer::whereNotNull('mobile')->pluck('mobile')
            ->map(fn ($m) => strtolower(trim((string) $m)))
            ->filter()
            ->flip()
            ->all();
        $existingNames = Dealer::pluck('name')
            ->map(fn ($n) => strtolower(trim((string) $n)))
            ->filter()
            ->flip()
            ->all();

        foreach (array_slice($rows, 1) as $row) {
            $name = trim((string) ($row[$colIdx['name'] ?? 0] ?? ''));
            if ($name === '') {
                $skipped++;
                continue;
            }

            $mobile = isset($colIdx['mobile']) ? trim((string) ($row[$colIdx['mobile']] ?? '')) : '';
            $mobileKey = strtolower($mobile);
            $nameKey = strtolower($name);

            if (($mobileKey !== '' && isset($existingMobiles[$mobileKey])) || ($mobileKey === '' && isset($existingNames[$nameKey]))) {
                $duplicates++;
                continue;
            }
            if ($mobileKey !== '') {
                $existingMobiles[$mobileKey] = true;
            }
            $existingNames[$nameKey] = true;

            $authUser = Auth::user();
            $isSuperAdmin = $authUser && ($authUser->isSuperAdmin() || $authUser->isAdmin());
            $rawType = strtolower(trim((string) ($row[$colIdx['dealer_type'] ?? -1] ?? 'dealer')));
            $dealerType = ($isSuperAdmin && in_array($rawType, ['prime_dealer', 'prime dealer', 'prime', 'primedealer'], true))
                ? Dealer::TYPE_PRIME_DEALER
                : Dealer::TYPE_DEALER;

            $batch[] = [
                'name'                => $name,
                'owner_name'          => isset($colIdx['owner_name']) ? trim((string) ($row[$colIdx['owner_name']] ?? '')) ?: null : null,
                'mobile'              => $mobile !== '' ? $mobile : null,
                'email'               => isset($colIdx['email']) ? trim((string) ($row[$colIdx['email']] ?? '')) ?: null : null,
                'city'                => isset($colIdx['city']) ? trim((string) ($row[$colIdx['city']] ?? '')) ?: null : null,
                'address'             => isset($colIdx['address']) ? trim((string) ($row[$colIdx['address']] ?? '')) ?: null : null,
                'branch_id'           => $defaultBranchId ?: null,
                'dealer_type'         => $dealerType,
                'monthly_case_target' => isset($colIdx['monthly_case_target']) ? (int) ($row[$colIdx['monthly_case_target']] ?? 0) : 0,
                'status'              => 1,
                'created_by'          => $userId,
                'created_at'          => $now,
                'updated_at'          => $now,
            ];

            if (count($batch) >= 500) {
                DB::table('dealers')->insert($batch);
                $inserted += count($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            DB::table('dealers')->insert($batch);
            $inserted += count($batch);
        }

        return response()->json([
            'status'     => true,
            'message'    => "Imported {$inserted} dealer(s) successfully."
                . ($duplicates > 0 ? " Skipped {$duplicates} duplicate(s)." : '')
                . ($skipped > 0 ? " Skipped {$skipped} empty row(s)." : ''),
            'inserted'   => $inserted,
            'duplicates' => $duplicates,
            'skipped'    => $skipped,
        ]);
    }
}
