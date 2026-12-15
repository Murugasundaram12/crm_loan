<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\LeadRequirement;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProposalController extends Controller
{
    /**
     * Display a listing of proposals or return view with dropdown datasets.
     */
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData($request);
        }

        $user = Auth::user();
        $data['customers'] = Customer::forUser($user)->where('status', 1)->orderBy('name')->get();
        $data['leadRequirements'] = LeadRequirement::with('prices:lead_requirement_id,customer_type')
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        // Fetch Sales Managers safely (handles missing 'Sales Manager' role gracefully)
        $data['salesManagers'] = User::getSalesManagersForDropdown();
        $customFields = \App\Models\ProposalCustomField::where('status', 1)->orderBy('sort_order')->orderBy('id')->get();
        $data['customFields'] = $customFields;

        $standardFields = [
            'proposal_number'  => 'Proposal No',
            'customer_details' => 'Customer Details',
            'lead_requirement' => 'Lead Requirement',
            'product_packages' => 'Product Packages',
            'sales_manager'    => 'Sales Manager',
            'status'           => 'Status',
        ];
        $allFieldsMap = [];
        foreach ($standardFields as $k => $lbl) {
            $allFieldsMap[$k] = ['key' => $k, 'label' => $lbl, 'type' => 'standard'];
        }
        foreach ($customFields as $cf) {
            $allFieldsMap[$cf->field_name] = ['key' => $cf->field_name, 'label' => $cf->field_label, 'type' => 'custom', 'field' => $cf];
        }
        $savedColumns = \App\Models\LeadSetting::getSettings()->proposal_list_columns;
        if (empty($savedColumns) || !is_array($savedColumns)) {
            $savedColumns = array_keys($allFieldsMap);
        } else {
            $savedColumns = array_values(array_filter($savedColumns, fn ($k) => isset($allFieldsMap[$k])));
        }
        $visibleColumns = [];
        foreach ($savedColumns as $k) {
            $visibleColumns[] = $allFieldsMap[$k];
        }
        $data['visibleColumns'] = $visibleColumns;

        return view('proposals.view', $data);
    }

    /**
     * AJAX DataTable data endpoint for Proposals list.
     */
    public function listData(Request $request = null)
    {
        $request = $request ?? request();
        $user = Auth::user();

        $query = Proposal::forUser($user)->with([
            'customer:customer_id,name,mobile,email',
            'leadRequirement:lead_requirements_id,name',
            'salesManager:id,name,mobile_number,email',
            'creator:id,name,email',
            'items',
        ]);

        // General search
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('proposal_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_type', 'like', "%{$search}%")
                  ->orWhere('customer_mobile', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('sales_manager_name', 'like', "%{$search}%")
                  ->orWhere('lead_requirement_name', 'like', "%{$search}%")
                  ->orWhereHas('items', function ($iq) use ($search) {
                      $iq->where('product_package', 'like', "%{$search}%")
                        ->orWhere('package', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by Lead Requirement
        if ($request->filled('lead_requirement_id')) {
            $query->where('lead_requirement_id', $request->input('lead_requirement_id'));
        }

        // Filter by Sales Manager
        if ($request->filled('sales_manager_id')) {
            $query->where('sales_manager_id', $request->input('sales_manager_id'));
        }

        // Filter by Customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        // Date period filtering
        $filterType = $request->input('filter_type');
        $date       = $request->input('date');
        $month      = $request->input('month');
        $startDate  = $request->input('from_date') ?? $request->input('start_date');
        $endDate    = $request->input('to_date') ?? $request->input('end_date');

        if (!empty($startDate) || !empty($endDate)) {
            if (!empty($startDate) && !empty($endDate)) {
                if ($startDate > $endDate) {
                    [$startDate, $endDate] = [$endDate, $startDate];
                }
                $query->whereBetween('created_at', [
                    $startDate . ' 00:00:00',
                    $endDate . ' 23:59:59',
                ]);
            } elseif (!empty($startDate)) {
                $query->where('created_at', '>=', $startDate . ' 00:00:00');
            } elseif (!empty($endDate)) {
                $query->where('created_at', '<=', $endDate . ' 23:59:59');
            }
        } elseif ($filterType === 'daily' && !empty($date)) {
            $query->whereDate('created_at', $date);
        } elseif ($filterType === 'weekly') {
            $refDate = Carbon::today();
            $query->whereBetween('created_at', [
                $refDate->copy()->startOfWeek()->toDateTimeString(),
                $refDate->copy()->endOfWeek()->toDateTimeString(),
            ]);
        } elseif ($filterType === 'monthly' && !empty($month)) {
            [$year, $selectedMonth] = array_pad(explode('-', $month), 2, null);
            $query->whereYear('created_at', $year ?: date('Y'))
                ->whereMonth('created_at', $selectedMonth ?: date('m'));
        }

        $proposals = $query->orderBy('proposal_id', 'desc')->get();

        return response()->json([
            'status' => true,
            'data'   => $proposals,
        ]);
    }

    /**
     * Store a newly created proposal with multiple product packages.
     */
    public function store(Request $request)
    {
        $rules = \App\Models\LeadSetting::applyStaticFieldRules('proposal', [
            'customer_name'          => ['required', 'string', 'max:255'],
            'customer_type'          => ['nullable', 'string', 'max:50'],
            'customer_mobile'        => ['required', 'string', 'max:20'],
            'customer_email'         => ['nullable', 'string', 'email', 'max:255'],
            'email'                  => ['nullable', 'string', 'email', 'max:255'],
            'customer_id'            => ['nullable', 'exists:customers,customer_id'],
            'lead_requirement_id'    => ['nullable'],
            'lead_requirement_ids'   => ['nullable', 'array'],
            'sales_manager_id'       => ['nullable', 'exists:users,id'],
            'sales_manager_name'     => ['nullable', 'string', 'max:255'],
            'sales_manager_mobile'   => ['nullable', 'string', 'max:20'],
            'notes'                  => ['nullable', 'string'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.package'               => ['nullable', 'numeric', 'min:0'],
            'items.*.product_package'       => ['nullable'],
            'items.*.lead_requirement_id'   => ['nullable', 'integer'],
            'items.*.lead_requirement_name' => ['nullable', 'string', 'max:255'],
            'items.*.price'                 => ['required', 'numeric', 'min:0'],
            'items.*.subtotal'       => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percentage' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount'     => ['nullable', 'numeric', 'min:0'],
            'items.*.amount'         => ['nullable', 'numeric', 'min:0'],
            'custom_fields'          => ['nullable', 'array'],
        ]);
        foreach (\App\Models\ProposalCustomField::where('status', 1)->where('is_required', 'Yes')->get() as $cf) {
            $rules["custom_fields.{$cf->field_name}"] = ['required'];
        }
        $validated = $request->validate($rules);

        DB::beginTransaction();
        try {
            $user = Auth::user();

            // Resolve Lead Requirement Name(s) and Primary ID
            $rawReqIds = $request->input('lead_requirement_id');
            if (!is_array($rawReqIds)) {
                $rawReqIds = $rawReqIds ? [$rawReqIds] : [];
            }
            if (empty($rawReqIds) && $request->filled('lead_requirement_ids')) {
                $rawReqIds = (array) $request->input('lead_requirement_ids');
            }
            $cleanReqIds = array_values(array_filter($rawReqIds));
            $primaryReqId = !empty($cleanReqIds) ? (int)$cleanReqIds[0] : null;

            $leadRequirementName = null;
            if (!empty($cleanReqIds)) {
                $names = LeadRequirement::whereIn('lead_requirements_id', $cleanReqIds)->pluck('name')->toArray();
                $leadRequirementName = implode(', ', $names);
            }

            // Resolve Sales Manager Name & Mobile
            $salesManagerId = !empty($validated['sales_manager_id']) ? (int) $validated['sales_manager_id'] : null;
            $salesManagerName = $validated['sales_manager_name'] ?? null;
            $salesManagerMobile = $validated['sales_manager_mobile'] ?? null;

            if (!empty($salesManagerId)) {
                $sm = User::find($salesManagerId);
                if ($sm) {
                    $salesManagerName = $sm->name;
                    $salesManagerMobile = $salesManagerMobile ?: $sm->mobile_number;
                }
            } elseif (!empty($salesManagerName)) {
                $sm = User::where('name', $salesManagerName)->first();
                if ($sm) {
                    $salesManagerId = $sm->id;
                    $salesManagerMobile = $salesManagerMobile ?: $sm->mobile_number;
                }
            }

            $computed = Proposal::prepareItemsAndTotals($validated['items']);

            // Unique proposal number generation
            $proposalNumber = $this->generateProposalNumber();

            $customerEmail = $validated['customer_email'] ?? $validated['email'] ?? null;
            $customerType = !empty($validated['customer_type']) ? strtolower($validated['customer_type']) : 'user';

            $proposal = Proposal::create([
                'proposal_number'        => $proposalNumber,
                'customer_id'            => $validated['customer_id'] ?? null,
                'customer_name'          => $validated['customer_name'],
                'customer_type'          => $customerType,
                'customer_mobile'        => $validated['customer_mobile'],
                'customer_email'         => $customerEmail,
                'lead_requirement_id'    => $primaryReqId,
                'lead_requirement_name'  => $leadRequirementName,
                'sales_manager_id'       => $salesManagerId,
                'sales_manager_name'     => $salesManagerName,
                'sales_manager_mobile'   => $salesManagerMobile,
                'notes'                  => $validated['notes'] ?? null,
                'custom_fields'          => $request->input('custom_fields', []),
                'subtotal'               => $computed['subtotal'],
                'total_tax'              => $computed['total_tax'],
                'total_amount'           => $computed['total_amount'],
                'status'                 => 'Active',
                'created_by'             => $user?->id,
            ]);

            // Save individual items
            foreach ($computed['items'] as $itemRow) {
                ProposalItem::create(array_merge(['proposal_id' => $proposal->proposal_id], $itemRow));
            }

            AuditLogger::log(
                event: 'create',
                module: 'Proposal',
                description: "Proposal '{$proposal->proposal_number}' created for customer '{$proposal->customer_name}' with amount ₹{$proposal->total_amount}.",
                auditable: $proposal,
                userId: $user?->id
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Proposal created successfully.',
                'data'    => $proposal->load(['items', 'customer', 'leadRequirement', 'salesManager']),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to create proposal: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'status'  => false,
                'message' => 'Failed to create proposal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show proposal details (used for View Modal & Detail retrieval).
     */
    public function show($id)
    {
        $proposal = Proposal::with([
            'items',
            'customer:customer_id,name,mobile,email',
            'leadRequirement:lead_requirements_id,name',
            'salesManager:id,name,mobile_number,email',
            'creator:id,name,email',
        ])->find($id);

        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        $proposal->resolveItemRequirements();

        return response()->json([
            'status' => true,
            'data'   => $proposal,
        ]);
    }

    /**
     * Get proposal for editing.
     */
    public function edit($id)
    {
        $proposal = Proposal::with('items')->find($id);

        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        // Auto-link sales_manager_id and mobile if missing on legacy/existing records
        if (empty($proposal->sales_manager_id) && !empty($proposal->sales_manager_name)) {
            $sm = User::where('name', $proposal->sales_manager_name)->first();
            if ($sm) {
                $proposal->sales_manager_id = $sm->id;
                if (empty($proposal->sales_manager_mobile)) {
                    $proposal->sales_manager_mobile = $sm->mobile_number;
                }
                $proposal->save();
            }
        }

        // Resolve lead requirement IDs if multiple or single
        $reqIds = [];
        if (!empty($proposal->lead_requirement_name)) {
            $reqNames = array_map('trim', explode(',', $proposal->lead_requirement_name));
            $reqIds = LeadRequirement::whereIn('name', $reqNames)->pluck('lead_requirements_id')->toArray();
        }
        if (empty($reqIds) && !empty($proposal->lead_requirement_id)) {
            $reqIds = [(int)$proposal->lead_requirement_id];
        }
        $proposal->lead_requirement_ids = $reqIds;

        return response()->json([
            'status' => true,
            'data'   => $proposal,
        ]);
    }

    /**
     * Update an existing proposal.
     */
    public function update(Request $request, $id)
    {
        $proposal = Proposal::find($id);
        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        $rules = \App\Models\LeadSetting::applyStaticFieldRules('proposal', [
            'customer_name'          => ['required', 'string', 'max:255'],
            'customer_type'          => ['nullable', 'string', 'max:50'],
            'customer_mobile'        => ['required', 'string', 'max:20'],
            'customer_email'         => ['nullable', 'string', 'email', 'max:255'],
            'email'                  => ['nullable', 'string', 'email', 'max:255'],
            'customer_id'            => ['nullable', 'exists:customers,customer_id'],
            'lead_requirement_id'    => ['nullable'],
            'lead_requirement_ids'   => ['nullable', 'array'],
            'sales_manager_id'       => ['nullable', 'exists:users,id'],
            'sales_manager_name'     => ['nullable', 'string', 'max:255'],
            'sales_manager_mobile'   => ['nullable', 'string', 'max:20'],
            'notes'                  => ['nullable', 'string'],
            'status'                 => ['nullable', 'string', 'max:30'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.package'               => ['nullable', 'numeric', 'min:0'],
            'items.*.product_package'       => ['nullable'],
            'items.*.lead_requirement_id'   => ['nullable', 'integer'],
            'items.*.lead_requirement_name' => ['nullable', 'string', 'max:255'],
            'items.*.price'                 => ['required', 'numeric', 'min:0'],
            'items.*.subtotal'       => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percentage' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount'     => ['nullable', 'numeric', 'min:0'],
            'items.*.amount'         => ['nullable', 'numeric', 'min:0'],
            'custom_fields'          => ['nullable', 'array'],
        ]);
        foreach (\App\Models\ProposalCustomField::where('status', 1)->where('is_required', 'Yes')->get() as $cf) {
            $rules["custom_fields.{$cf->field_name}"] = ['required'];
        }
        $validated = $request->validate($rules);

        DB::beginTransaction();
        try {
            $user = Auth::user();

            // Resolve Lead Requirement Name(s) and Primary ID
            $rawReqIds = $request->input('lead_requirement_id');
            if (!is_array($rawReqIds)) {
                $rawReqIds = $rawReqIds ? [$rawReqIds] : [];
            }
            if (empty($rawReqIds) && $request->filled('lead_requirement_ids')) {
                $rawReqIds = (array) $request->input('lead_requirement_ids');
            }
            $cleanReqIds = array_values(array_filter($rawReqIds));
            $primaryReqId = !empty($cleanReqIds) ? (int)$cleanReqIds[0] : null;

            $leadRequirementName = null;
            if (!empty($cleanReqIds)) {
                $names = LeadRequirement::whereIn('lead_requirements_id', $cleanReqIds)->pluck('name')->toArray();
                $leadRequirementName = implode(', ', $names);
            }

            $salesManagerId = !empty($validated['sales_manager_id']) ? (int) $validated['sales_manager_id'] : null;
            $salesManagerName = $validated['sales_manager_name'] ?? null;
            $salesManagerMobile = $validated['sales_manager_mobile'] ?? null;

            if (!empty($salesManagerId)) {
                $sm = User::find($salesManagerId);
                if ($sm) {
                    $salesManagerName = $sm->name;
                    $salesManagerMobile = $sm->mobile_number;
                }
            } elseif (!empty($salesManagerName)) {
                $sm = User::where('name', $salesManagerName)->first();
                if ($sm) {
                    $salesManagerId = $sm->id;
                    $salesManagerMobile = $salesManagerMobile ?: $sm->mobile_number;
                }
            }

            $computed = Proposal::prepareItemsAndTotals($validated['items']);

            $customerEmail = $validated['customer_email'] ?? $validated['email'] ?? $proposal->customer_email;
            $customerType = !empty($validated['customer_type']) ? strtolower($validated['customer_type']) : ($proposal->customer_type ?: 'user');

            $proposal->update([
                'customer_id'            => $validated['customer_id'] ?? null,
                'customer_name'          => $validated['customer_name'],
                'customer_type'          => $customerType,
                'customer_mobile'        => $validated['customer_mobile'],
                'customer_email'         => $customerEmail,
                'lead_requirement_id'    => $primaryReqId,
                'lead_requirement_name'  => $leadRequirementName,
                'sales_manager_id'       => $salesManagerId,
                'sales_manager_name'     => $salesManagerName,
                'sales_manager_mobile'   => $salesManagerMobile,
                'notes'                  => $validated['notes'] ?? null,
                'custom_fields'          => $request->input('custom_fields', []),
                'status'                 => $validated['status'] ?? $proposal->status,
                'subtotal'               => $computed['subtotal'],
                'total_tax'              => $computed['total_tax'],
                'total_amount'           => $computed['total_amount'],
            ]);

            // Replace items
            $proposal->items()->delete();
            foreach ($computed['items'] as $itemRow) {
                ProposalItem::create(array_merge(['proposal_id' => $proposal->proposal_id], $itemRow));
            }

            AuditLogger::log(
                event: 'update',
                module: 'Proposal',
                description: "Proposal '{$proposal->proposal_number}' updated.",
                auditable: $proposal,
                userId: $user?->id
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Proposal updated successfully.',
                'data'    => $proposal->load(['items', 'customer', 'leadRequirement', 'salesManager']),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to update proposal: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'status'  => false,
                'message' => 'Failed to update proposal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete proposal.
     */
    public function destroy($id)
    {
        $proposal = Proposal::find($id);
        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        $proposalNumber = $proposal->proposal_number;
        DB::beginTransaction();
        try {
            $proposal->items()->delete();
            $proposal->delete();

            AuditLogger::log(
                event: 'delete',
                module: 'Proposal',
                description: "Proposal '{$proposalNumber}' deleted.",
                auditable: $proposal,
                userId: Auth::id()
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Proposal deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to delete proposal: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Failed to delete proposal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Print-friendly proposal view.
     */
    public function print($id)
    {
        $proposal = Proposal::with([
            'items',
            'customer',
            'leadRequirement',
            'salesManager',
            'creator',
        ])->findOrFail($id);

        $proposal->resolveItemRequirements();

        return view('proposals.print', compact('proposal'));
    }

    /**
     * Helper to generate unique sequential proposal number.
     */
    private function generateProposalNumber(): string
    {
        $prefix = 'PROP-' . date('Ym') . '-';
        $last = Proposal::withTrashed()
            ->where('proposal_number', 'like', "{$prefix}%")
            ->orderBy('proposal_id', 'desc')
            ->first();

        if ($last) {
            $lastNum = (int) substr($last->proposal_number, -4);
            $nextNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $nextNum = '0001';
        }

        return $prefix . $nextNum;
    }
}
