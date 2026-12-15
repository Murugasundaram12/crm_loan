<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\LeadRequirement;
use App\Models\LeadRequirementPrice;
use App\Models\LeadSetting;
use App\Models\Proposal;
use App\Models\ProposalCustomField;
use App\Models\ProposalItem;
use App\Models\User;
use App\Services\AuditLogger;
use App\Traits\HasApiPermissionCheck;
use App\Traits\NormalizesApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProposalApiController extends Controller
{
    use HasApiPermissionCheck, NormalizesApiPayload;

    /**
     * Get Sales Manager / Staff dropdown options formatted for mobile API.
     */
    private function getSalesManagerDropdownOptions()
    {
        $salesManagers = User::getSalesManagersForDropdown();

        return $salesManagers->map(function ($sm) {
            $mobileSuffix = !empty($sm->mobile_number) ? " ({$sm->mobile_number})" : "";
            return [
                'id'            => $sm->id,
                'value'         => $sm->id,
                'name'          => $sm->name,
                'mobile_number' => $sm->mobile_number,
                'email'         => $sm->email,
                'label'         => $sm->name . $mobileSuffix,
            ];
        })->values();
    }

    /**
     * Format price slabs ordered by customer_type priority ('user'/'reseller' -> 'all' -> others) then quantity.
     */
    private function formatSortedSlabs($prices, ?string $preferredType = null): array
    {
        $pref = $preferredType ? strtolower(trim($preferredType)) : null;

        return $prices->sort(function ($a, $b) use ($pref) {
            if ($pref) {
                $pa = $a->customer_type === $pref ? 1 : ($a->customer_type === 'all' ? 2 : 3);
                $pb = $b->customer_type === $pref ? 1 : ($b->customer_type === 'all' ? 2 : 3);
                if ($pa !== $pb) {
                    return $pa <=> $pb;
                }
            }
            return ((float) $a->quantity) <=> ((float) $b->quantity);
        })->map(function ($slab) {
            return [
                'id'               => (int) $slab->id,
                'customer_type'    => $slab->customer_type,
                'package_name'     => $slab->package_name,
                'quantity'         => (float) $slab->quantity,
                'unit_price_paisa' => (float) $slab->unit_price_paisa,
                'subtotal'         => (float) $slab->subtotal,
                'tax_percentage'   => (float) $slab->tax_percentage,
                'tax_amount'       => (float) $slab->tax_amount,
                'total_amount'     => (float) $slab->total_amount,
            ];
        })->values()->all();
    }

    /**
     * Dedicated endpoint returning all form metadata, options, and defaults for Add/Edit Proposal in mobile app.
     * Accessible via GET api/v1/proposals/form-data
     */
    public function getFormData(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.view')
            && !$this->hasPermission($currentUser, 'proposals.create')
            && !$this->hasPermission($currentUser, 'proposals.edit')
        ) {
            return $this->permissionDeniedResponse('Proposal module');
        }

        $preferredType = $request->query('customer_type');

        // Active user-scoped customers for searchable customer dropdown & auto-fill (matches Admin Panel)
        $customers = Customer::forUser($currentUser)
            ->where('status', 1)
            ->orderBy('name', 'asc')
            ->get(['customer_id', 'name', 'mobile', 'email', 'customer_type'])
            ->map(function ($c) {
                $cType = strtolower($c->customer_type ?? 'user');
                $mobileSuffix = !empty($c->mobile) ? " ({$c->mobile})" : "";
                return [
                    'id'            => (int) $c->customer_id,
                    'value'         => (int) $c->customer_id,
                    'customer_id'   => (int) $c->customer_id,
                    'name'          => $c->name,
                    'mobile'        => $c->mobile,
                    'email'         => $c->email,
                    'customer_type' => $cType,
                    'label'         => "{$c->name}{$mobileSuffix} [" . ucfirst($cType) . "]",
                ];
            })->values();

        // Active lead requirements with pre-configured pricing slabs (filtered by customer_type when provided)
        $normalizedPrefType = $preferredType ? strtolower(trim((string) $preferredType)) : null;

        $leadRequirementsQuery = LeadRequirement::with(['prices' => function ($q) {
                $q->where('status', 1)->orderBy('quantity', 'asc');
            }])
            ->where('status', 1)
            ->orderBy('name', 'asc')
            ->get(['lead_requirements_id', 'name', 'pricing_type']);

        if ($normalizedPrefType && in_array($normalizedPrefType, ['user', 'reseller'], true)) {
            $leadRequirementsQuery = $leadRequirementsQuery->filter(function ($req) use ($normalizedPrefType) {
                $priceTypes = $req->prices->pluck('customer_type')
                    ->filter()
                    ->map(fn ($t) => strtolower(trim((string) $t)))
                    ->unique()
                    ->values()
                    ->all();

                if (!empty($priceTypes)) {
                    return in_array($normalizedPrefType, $priceTypes, true) || in_array('all', $priceTypes, true);
                }

                $lowName = strtolower((string) $req->name);
                if ($normalizedPrefType === 'reseller') {
                    return str_contains($lowName, 'reseller') || !str_contains($lowName, 'user');
                }
                return str_contains($lowName, 'user') || !str_contains($lowName, 'reseller');
            });
        }

        $leadRequirements = $leadRequirementsQuery->map(function ($req) use ($normalizedPrefType) {
                $pricesToFormat = $req->prices;
                if ($normalizedPrefType && in_array($normalizedPrefType, ['user', 'reseller'], true)) {
                    $filteredPrices = $req->prices->filter(function ($p) use ($normalizedPrefType) {
                        $pt = strtolower(trim((string) $p->customer_type));
                        return $pt === $normalizedPrefType || $pt === 'all';
                    });
                    if ($filteredPrices->isNotEmpty()) {
                        $pricesToFormat = $filteredPrices;
                    }
                }

                $customerTypes = $req->prices->pluck('customer_type')
                    ->filter()
                    ->map(fn ($t) => strtolower(trim((string) $t)))
                    ->unique()
                    ->values()
                    ->all();

                return [
                    'id'             => (int) $req->lead_requirements_id,
                    'value'          => (int) $req->lead_requirements_id,
                    'name'           => $req->name,
                    'label'          => $req->name,
                    'pricing_type'   => $req->pricing_type ?? 'slab',
                    'customer_types' => $customerTypes,
                    'prices'         => $this->formatSortedSlabs($pricesToFormat, $normalizedPrefType),
                ];
            })->values();

        $salesManagers = $this->getSalesManagerDropdownOptions();

        return response()->json([
            'status'  => true,
            'message' => 'Proposal form data retrieved successfully.',
            'data'    => [
                'customer_types' => [
                    ['value' => 'user', 'label' => 'User'],
                    ['value' => 'reseller', 'label' => 'Reseller'],
                ],
                'customer_options'         => $customers,
                'lead_requirement_options' => $leadRequirements,
                'sales_manager_options'    => $salesManagers,
                'statuses' => [
                    ['value' => 'Active', 'label' => 'Active'],
                    ['value' => 'Inactive', 'label' => 'Inactive'],
                    ['value' => 'Converted', 'label' => 'Converted'],
                    ['value' => 'Cancelled', 'label' => 'Cancelled'],
                ],
                'custom_fields' => ProposalCustomField::where('status', 1)->orderBy('sort_order')->orderBy('id')->get(),
                'static_fields' => LeadSetting::getModuleFieldConfig('proposal'),
                'proposal_company_name' => proposal_company_name(),
                'defaults' => [
                    'customer_type'    => 'user',
                    'sales_manager_id' => $currentUser->id,
                    'status'           => 'Active',
                    'created_by'       => $currentUser->id,
                    'created_by_name'  => $currentUser->name,
                ],
            ],
        ]);
    }

    /**
     * Retrieve pre-configured pricing slabs for single or multiple lead requirements.
     * Accessible via GET api/v1/lead-requirements/{id}/prices or GET api/v1/proposals/requirement-prices
     */
    public function getRequirementPrices(Request $request, $id = null)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.view')
            && !$this->hasPermission($currentUser, 'proposals.create')
            && !$this->hasPermission($currentUser, 'proposals.edit')
        ) {
            return $this->permissionDeniedResponse('Proposal module');
        }

        $customerType = $request->query('customer_type');

        // Single requirement route: /api/v1/lead-requirements/{id}/prices
        if ($id !== null) {
            $requirement = LeadRequirement::find($id);
            $query = LeadRequirementPrice::where('lead_requirement_id', $id)->where('status', 1);
            if ($request->boolean('strict') && !empty($customerType)) {
                $query->forCustomerType($customerType);
            }
            $slabs = $this->formatSortedSlabs($query->orderBy('quantity', 'asc')->get(), $customerType);

            return response()->json([
                'status'           => true,
                'message'          => 'Requirement pricing slabs retrieved successfully.',
                'pricing_type'     => $requirement?->pricing_type ?? 'slab',
                'requirement_name' => $requirement?->name ?? '',
                'data'             => $slabs,
            ]);
        }

        // Multiple requirements query: /api/v1/proposals/requirement-prices?lead_requirement_id=5,6
        $reqIds = $this->parseRequirementIdsInput(
            $request->input('lead_requirement_id'),
            $request->input('lead_requirement_ids')
        );

        if (empty($reqIds)) {
            return response()->json([
                'status'  => true,
                'message' => 'No requirements selected.',
                'data'    => [],
            ]);
        }

        $requirements = LeadRequirement::with(['prices' => function ($q) {
                $q->where('status', 1)->orderBy('quantity', 'asc');
            }])
            ->whereIn('lead_requirements_id', $reqIds)
            ->get();

        $grouped = $requirements->map(function ($req) use ($customerType) {
            return [
                'lead_requirement_id'   => (int) $req->lead_requirements_id,
                'lead_requirement_name' => $req->name,
                'pricing_type'          => $req->pricing_type ?? 'slab',
                'slabs'                 => $this->formatSortedSlabs($req->prices, $customerType),
            ];
        })->values();

        return response()->json([
            'status'  => true,
            'message' => 'Requirement pricing slabs retrieved successfully.',
            'data'    => $grouped,
        ]);
    }

    /**
     * Search proposals by keyword.
     * Accessible via GET api/v1/proposals/search
     */
    public function search(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.view')
            && !$this->hasPermission($currentUser, 'proposals.create')
            && !$this->hasPermission($currentUser, 'proposals.edit')
        ) {
            return $this->permissionDeniedResponse('Proposal module');
        }

        $search = trim((string) ($request->input('search') ?? $request->input('q') ?? ''));
        $query = Proposal::forUser($currentUser)->with(['items', 'customer', 'leadRequirement', 'salesManager']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('proposal_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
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

        $perPage = (int) $request->input('per_page', 20);
        $proposals = $query->orderBy('proposal_id', 'desc')->paginate($perPage);
        $proposals->getCollection()->each(function (Proposal $proposal) {
            $proposal->makeHidden(['subtotal', 'total_tax', 'total_amount']);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Proposals search results.',
            'data'    => $proposals,
        ]);
    }

    /**
     * List proposals with pagination & filtering.
     * Accessible via GET api/v1/proposals
     */
    public function index(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.view')
            && !$this->hasPermission($currentUser, 'proposals.create')
            && !$this->hasPermission($currentUser, 'proposals.edit')
        ) {
            return $this->permissionDeniedResponse('Proposal module');
        }

        $query = Proposal::forUser($currentUser)->with([
            'items',
            'customer:customer_id,name,mobile,email',
            'leadRequirement:lead_requirements_id,name',
            'salesManager:id,name,mobile_number,email',
            'creator:id,name,email',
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

        // Filter by customer_type
        if ($request->filled('customer_type')) {
            $query->where('customer_type', strtolower(trim((string) $request->input('customer_type'))));
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by Lead Requirement (matches primary ID or comma-separated requirement names)
        if ($request->filled('lead_requirement_id')) {
            $reqIds = $this->parseRequirementIdsInput($request->input('lead_requirement_id'));
            if (!empty($reqIds)) {
                $reqNames = LeadRequirement::whereIn('lead_requirements_id', $reqIds)->pluck('name')->toArray();
                $query->where(function ($rq) use ($reqIds, $reqNames) {
                    $rq->whereIn('lead_requirement_id', $reqIds);
                    foreach ($reqNames as $name) {
                        $rq->orWhere('lead_requirement_name', 'like', "%{$name}%");
                    }
                });
            }
        }

        // Filter by Sales Manager (users.id)
        if ($request->filled('sales_manager_id')) {
            $query->where('sales_manager_id', (int) $request->input('sales_manager_id'));
        }

        // Filter by Customer ID
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        // Date period & Range filtering (from_date / to_date)
        $filterType = $request->input('filter_type');
        $singleDate = $request->input('date');
        $month      = $request->input('month');
        $fromDate   = $request->input('from_date') ?? $request->input('start_date');
        $toDate     = $request->input('to_date') ?? $request->input('end_date');

        if (!empty($fromDate) || !empty($toDate)) {
            if (!empty($fromDate) && !empty($toDate)) {
                if ($fromDate > $toDate) {
                    [$fromDate, $toDate] = [$toDate, $fromDate];
                }
                $query->whereBetween('created_at', [
                    $fromDate . ' 00:00:00',
                    $toDate . ' 23:59:59',
                ]);
            } elseif (!empty($fromDate)) {
                $query->where('created_at', '>=', $fromDate . ' 00:00:00');
            } elseif (!empty($toDate)) {
                $query->where('created_at', '<=', $toDate . ' 23:59:59');
            }
        } elseif ($filterType === 'daily' && !empty($singleDate)) {
            $query->whereDate('created_at', $singleDate);
        } elseif (!empty($singleDate)) {
            $query->whereDate('created_at', $singleDate);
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

        $perPage = (int) $request->input('per_page', 20);
        $proposals = $query->orderBy('proposal_id', 'desc')->paginate($perPage);
        $proposals->getCollection()->each(function (Proposal $proposal) {
            $proposal->makeHidden(['subtotal', 'total_tax', 'total_amount']);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Proposals retrieved successfully.',
            'data'    => $proposals,
        ]);
    }

    /**
     * Parse requirement IDs from array, JSON string, comma-separated string, or single ID.
     */
    private function parseRequirementIdsInput($rawReqIds, $fallbackIds = null): array
    {
        $input = !empty($rawReqIds) ? $rawReqIds : $fallbackIds;
        if (empty($input)) {
            return [];
        }

        if (is_string($input)) {
            $trimmed = trim($input);
            $decoded = json_decode($trimmed, true);
            $list = is_array($decoded) ? $decoded : explode(',', $trimmed);
        } elseif (is_array($input)) {
            $list = $input;
        } else {
            $list = [$input];
        }

        return array_values(array_unique(array_filter(array_map(function ($v) {
            return is_numeric(trim((string) $v)) ? (int) trim((string) $v) : null;
        }, $list))));
    }

    /**
     * Resolve primary requirement ID and comma-separated requirement names (matches Admin Panel).
     */
    private function resolveRequirementsMetadata(Request $request): array
    {
        $cleanReqIds = $this->parseRequirementIdsInput(
            $request->input('lead_requirement_id'),
            $request->input('lead_requirement_ids')
        );

        if (empty($cleanReqIds)) {
            return ['primary_id' => null, 'names' => null, 'ids' => []];
        }

        $requirements = LeadRequirement::whereIn('lead_requirements_id', $cleanReqIds)
            ->pluck('name', 'lead_requirements_id');

        $orderedNames = [];
        $validIds = [];
        foreach ($cleanReqIds as $id) {
            if (isset($requirements[$id])) {
                $validIds[] = (int) $id;
                $orderedNames[] = $requirements[$id];
            }
        }

        return [
            'primary_id' => $validIds[0] ?? null,
            'names'      => !empty($orderedNames) ? implode(', ', $orderedNames) : null,
            'ids'        => $validIds,
        ];
    }

    /**
     * Attach parsed `lead_requirement_ids` array and auto-link missing sales manager data.
     */
    private function hydrateProposalResponse(Proposal $proposal, bool $autoLinkSalesManager = false): Proposal
    {
        if ($autoLinkSalesManager && empty($proposal->sales_manager_id) && !empty($proposal->sales_manager_name)) {
            $sm = User::where('name', $proposal->sales_manager_name)->first();
            if ($sm) {
                $proposal->sales_manager_id = $sm->id;
                if (empty($proposal->sales_manager_mobile)) {
                    $proposal->sales_manager_mobile = $sm->mobile_number;
                }
                $proposal->save();
            }
        }

        $requirements = collect();
        if (!empty($proposal->lead_requirement_name)) {
            $reqNames = array_map('trim', explode(',', $proposal->lead_requirement_name));
            $requirementsByName = LeadRequirement::whereIn('name', $reqNames)
                ->get(['lead_requirements_id', 'name'])
                ->keyBy('name');
            $requirements = collect($reqNames)
                ->map(fn($name) => $requirementsByName->get($name))
                ->filter()
                ->values();
        }

        if ($requirements->isEmpty() && !empty($proposal->lead_requirement_id)) {
            $requirement = LeadRequirement::where('lead_requirements_id', $proposal->lead_requirement_id)
                ->first(['lead_requirements_id', 'name']);
            if ($requirement) {
                $requirements->push($requirement);
            }
        }

        $reqIds = $requirements->pluck('lead_requirements_id')->map(fn($id) => (int) $id)->all();
        if (empty($reqIds) && !empty($proposal->lead_requirement_id)) {
            $reqIds = [(int) $proposal->lead_requirement_id];
        }

        $proposal->lead_requirement_ids = $reqIds;
        $proposal->lead_requirements = $requirements->map(function (LeadRequirement $requirement) {
            return [
                'lead_requirements_id' => (int) $requirement->lead_requirements_id,
                'name' => $requirement->name,
            ];
        })->all();

        return $proposal;
    }

    /**
     * Validate store/update proposal input and normalize items array.
     */
    private function validateProposalInput(Request $request)
    {
        $payload = $request->all();
        $itemsInput = $payload['items'] ?? [];
        if (is_string($itemsInput)) {
            $decoded = json_decode($itemsInput, true);
            $itemsInput = is_array($decoded) ? $decoded : [];
        } elseif (!is_array($itemsInput)) {
            $itemsInput = [];
        }

        foreach ($itemsInput as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            foreach (['package', 'product_package', 'price', 'subtotal', 'tax_percentage', 'tax_amount', 'amount'] as $numKey) {
                if (array_key_exists($numKey, $item) && is_string($item[$numKey])) {
                    $cleaned = trim(str_replace(',', '', $item[$numKey]));
                    $itemsInput[$idx][$numKey] = ($cleaned === '' || strtolower($cleaned) === 'null') ? null : $cleaned;
                }
            }
        }
        $payload['items'] = $itemsInput;

        $this->normalizeNullableFkIds($payload, ['customer_id', 'sales_manager_id', 'lead_requirement_id']);
        $this->normalizeNullableScalars($payload, [
            'customer_name',
            'customer_mobile',
            'customer_email',
            'email',
            'sales_manager_name',
            'sales_manager_mobile',
            'notes',
        ]);
        $this->normalizeCaseInsensitiveEnum($payload, 'customer_type', [
            'user'     => 'user',
            'customer' => 'user',
            'reseller' => 'reseller',
            'partner'  => 'reseller',
            'company'  => 'reseller',
        ]);
        $this->normalizeCaseInsensitiveEnum($payload, 'status', [
            'active'    => 'Active',
            'open'      => 'Active',
            '1'         => 'Active',
            'inactive'  => 'Inactive',
            'closed'    => 'Inactive',
            '0'         => 'Inactive',
            'converted' => 'Converted',
            'cancelled' => 'Cancelled',
            'canceled'  => 'Cancelled',
        ]);

        $rules = LeadSetting::applyStaticFieldRules('proposal', [
            'customer_name'           => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'customer_type'           => ['nullable', 'string', 'in:user,reseller'],
            'customer_mobile'         => ['required_without:customer_id', 'nullable', 'string', 'max:20'],
            'customer_email'          => ['nullable', 'email', 'max:255'],
            'email'                   => ['nullable', 'email', 'max:255'],
            'customer_id'             => ['nullable', 'exists:customers,customer_id'],
            'lead_requirement_id'     => ['nullable'],
            'lead_requirement_ids'    => ['nullable'],
            'sales_manager_id'        => ['nullable', 'exists:users,id'],
            'sales_manager_name'      => ['nullable', 'string', 'max:255'],
            'sales_manager_mobile'    => ['nullable', 'string', 'max:20'],
            'notes'                   => ['nullable', 'string'],
            'status'                  => ['nullable', 'string', 'in:Active,Inactive,Converted,Cancelled'],
            'custom_fields'           => ['nullable', 'array'],
            'items'                   => ['required', 'array', 'min:1'],
            'items.*.package'         => ['nullable', 'numeric', 'min:0'],
            'items.*.product_package' => ['nullable'],
            'items.*.price'           => ['required', 'numeric', 'min:0'],
            'items.*.subtotal'        => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percentage'  => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_amount'      => ['nullable', 'numeric', 'min:0'],
            'items.*.amount'          => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach (ProposalCustomField::where('status', 1)->where('is_required', 'Yes')->get() as $cf) {
            $rules["custom_fields.{$cf->field_name}"] = ['required'];
        }

        return Validator::make($payload, $rules);
    }

    /**
     * Resolve customer details (auto-fills from Customer model when customer_id is given)
     * and sales manager details (resolves by ID or Name).
     */
    private function resolvePartyDetails(array $validated, ?Proposal $existing = null): array
    {
        $customerId = !empty($validated['customer_id']) ? (int) $validated['customer_id'] : null;
        $customerRecord = $customerId ? Customer::find($customerId) : null;

        $customerName = !empty($validated['customer_name'])
            ? trim((string) $validated['customer_name'])
            : ($customerRecord?->name ?? $existing?->customer_name ?? '');
        $customerMobile = !empty($validated['customer_mobile'])
            ? trim((string) $validated['customer_mobile'])
            : ($customerRecord?->mobile ?? $existing?->customer_mobile ?? '');
        $customerEmail = $validated['customer_email']
            ?? $validated['email']
            ?? ($customerRecord?->email ?? $existing?->customer_email);
        $customerType = $customerRecord
            ? strtolower(trim((string) ($customerRecord->customer_type ?? 'user')))
            : (!empty($validated['customer_type'])
                ? strtolower(trim((string) $validated['customer_type']))
                : strtolower(trim((string) ($existing?->customer_type ?? 'user'))));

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

        return [
            'customer_id'          => $customerId,
            'customer_name'        => $customerName,
            'customer_type'        => $customerType ?: 'user',
            'customer_mobile'      => $customerMobile,
            'customer_email'       => $customerEmail,
            'sales_manager_id'     => $salesManagerId,
            'sales_manager_name'   => $salesManagerName,
            'sales_manager_mobile' => $salesManagerMobile,
        ];
    }

    /**
     * Normalize line items and compute aggregate proposal totals via shared Proposal helper.
     */
    private function prepareItemsAndTotals(array $rawItems): array
    {
        return Proposal::prepareItemsAndTotals($rawItems);
    }

    /**
     * Persist proposal line items, optionally replacing existing items.
     */
    private function persistProposalItems(Proposal $proposal, array $normalizedItems, bool $replace = false): void
    {
        if ($replace) {
            $proposal->items()->delete();
        }
        foreach ($normalizedItems as $itemRow) {
            ProposalItem::create(array_merge(['proposal_id' => $proposal->proposal_id], $itemRow));
        }
    }

    /**
     * Store a new proposal with product package items.
     * Accessible via POST api/v1/proposals
     */
    public function store(Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.create')) {
            return $this->permissionDeniedResponse('create Proposal');
        }

        $validator = $this->validateProposalInput($request);
        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $party = $this->resolvePartyDetails($validated);
        if (empty($party['customer_name']) || empty($party['customer_mobile'])) {
            return response()->json([
                'status'  => false,
                'message' => 'Customer name and mobile number are required.',
            ], 422);
        }

        $reqMeta = $this->resolveRequirementsMetadata($request);
        $computed = $this->prepareItemsAndTotals($validated['items']);

        DB::beginTransaction();
        try {
            $proposal = Proposal::create([
                'proposal_number'        => $this->generateProposalNumber(),
                'customer_id'            => $party['customer_id'],
                'customer_name'          => $party['customer_name'],
                'customer_type'          => $party['customer_type'],
                'customer_mobile'        => $party['customer_mobile'],
                'customer_email'         => $party['customer_email'],
                'lead_requirement_id'    => $reqMeta['primary_id'],
                'lead_requirement_name'  => $reqMeta['names'],
                'sales_manager_id'       => $party['sales_manager_id'],
                'sales_manager_name'     => $party['sales_manager_name'],
                'sales_manager_mobile'   => $party['sales_manager_mobile'],
                'notes'                  => $validated['notes'] ?? null,
                'custom_fields'          => $request->input('custom_fields', []),
                'subtotal'               => $computed['subtotal'],
                'total_tax'              => $computed['total_tax'],
                'total_amount'           => $computed['total_amount'],
                'status'                 => $validated['status'] ?? 'Active',
                'created_by'             => $currentUser?->id,
            ]);

            $this->persistProposalItems($proposal, $computed['items']);

            AuditLogger::log(
                event: 'create',
                module: 'Proposal',
                description: "Proposal '{$proposal->proposal_number}' created for customer '{$proposal->customer_name}'.",
                auditable: $proposal,
                userId: $currentUser?->id
            );

            DB::commit();

            $proposal->load(['items', 'customer', 'leadRequirement', 'salesManager']);
            $this->hydrateProposalResponse($proposal);

            return response()->json([
                'status'  => true,
                'message' => 'Proposal created successfully.',
                'data'    => $proposal,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('API Proposal create error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'status'  => false,
                'message' => 'Failed to create proposal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show proposal details.
     * Accessible via GET api/v1/proposals/{id}
     */
    public function show($id, Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.view')
            && !$this->hasPermission($currentUser, 'proposals.create')
            && !$this->hasPermission($currentUser, 'proposals.edit')
        ) {
            return $this->permissionDeniedResponse('Proposal module');
        }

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

        $this->hydrateProposalResponse($proposal);
        $proposal->makeHidden(['subtotal', 'total_tax', 'total_amount']);

        return response()->json([
            'status'  => true,
            'message' => 'Proposal details retrieved successfully.',
            'data'    => $proposal,
        ]);
    }

    /**
     * Get proposal for editing.
     * Accessible via GET api/v1/proposals/edit/{id}
     */
    public function edit($id, Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.edit')) {
            return $this->permissionDeniedResponse('edit Proposal');
        }

        $proposal = Proposal::with('items')->find($id);
        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        $this->hydrateProposalResponse($proposal, true);

        return response()->json([
            'status'  => true,
            'message' => 'Proposal edit data retrieved.',
            'data'    => $proposal,
        ]);
    }

    /**
     * Update an existing proposal.
     * Accessible via POST api/v1/proposals/update/{id}
     */
    public function update(Request $request, $id)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.edit')) {
            return $this->permissionDeniedResponse('edit Proposal');
        }

        $proposal = Proposal::forUser($currentUser)->find($id);
        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        $validator = $this->validateProposalInput($request);
        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $party = $this->resolvePartyDetails($validated, $proposal);
        if (empty($party['customer_name']) || empty($party['customer_mobile'])) {
            return response()->json([
                'status'  => false,
                'message' => 'Customer name and mobile number are required.',
            ], 422);
        }

        $hasRequirements = $request->has('lead_requirement_id') || $request->has('lead_requirement_ids');
        $reqMeta = $hasRequirements
            ? $this->resolveRequirementsMetadata($request)
            : [
                'primary_id' => $proposal->lead_requirement_id,
                'names'      => $proposal->lead_requirement_name,
            ];
        $computed = $this->prepareItemsAndTotals($validated['items']);

        DB::beginTransaction();
        try {
            $proposal->update([
                'customer_id'            => $party['customer_id'],
                'customer_name'          => $party['customer_name'],
                'customer_type'          => $party['customer_type'],
                'customer_mobile'        => $party['customer_mobile'],
                'customer_email'         => $party['customer_email'],
                'lead_requirement_id'    => $reqMeta['primary_id'],
                'lead_requirement_name'  => $reqMeta['names'],
                'sales_manager_id'       => $party['sales_manager_id'],
                'sales_manager_name'     => $party['sales_manager_name'],
                'sales_manager_mobile'   => $party['sales_manager_mobile'],
                'notes'                  => $request->has('notes') ? ($validated['notes'] ?? null) : $proposal->notes,
                'custom_fields'          => $request->has('custom_fields') ? ($request->input('custom_fields', []) ?? []) : $proposal->custom_fields,
                'status'                 => !empty($validated['status']) ? $validated['status'] : $proposal->status,
                'subtotal'               => $computed['subtotal'],
                'total_tax'              => $computed['total_tax'],
                'total_amount'           => $computed['total_amount'],
            ]);

            $this->persistProposalItems($proposal, $computed['items'], true);

            AuditLogger::log(
                event: 'update',
                module: 'Proposal',
                description: "Proposal '{$proposal->proposal_number}' updated.",
                auditable: $proposal,
                userId: $currentUser?->id
            );

            DB::commit();

            $proposal->load(['items', 'customer', 'leadRequirement', 'salesManager']);
            $this->hydrateProposalResponse($proposal);

            return response()->json([
                'status'  => true,
                'message' => 'Proposal updated successfully.',
                'data'    => $proposal,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('API Proposal update error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'status'  => false,
                'message' => 'Failed to update proposal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete proposal (soft delete).
     * Accessible via DELETE api/v1/proposals/delete/{id} or DELETE api/v1/proposals/{id}
     */
    public function destroy($id, Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.delete')) {
            return $this->permissionDeniedResponse('delete Proposal');
        }

        $proposal = Proposal::find($id);
        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        $proposalNumber = $proposal->proposal_number;

        DB::beginTransaction();
        try {
            // Soft delete child items so deleted_at is updated on proposal_items
            $proposal->items()->delete();
            $proposal->delete();

            AuditLogger::log(
                event: 'delete',
                module: 'Proposal',
                description: "Proposal '{$proposalNumber}' deleted.",
                auditable: $proposal,
                userId: $currentUser?->id
            );

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Proposal deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('API Proposal delete error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Failed to delete proposal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate / Export Proposal PDF.
     * Accessible via GET api/v1/proposals/{id}/pdf or GET api/v1/proposals/pdf/{id}
     */
    public function exportPdf($id, Request $request)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser && $request->filled('token')) {
            $token = $request->query('token');
            $tokenObj = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
            if ($tokenObj) {
                $currentUser = $tokenObj->tokenable;
                Auth::setUser($currentUser);
            }
        }

        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }

        if (!$this->hasPermission($currentUser, 'proposals.view')) {
            return $this->permissionDeniedResponse('view / export Proposal PDF');
        }

        $proposal = Proposal::with([
            'items',
            'customer',
            'leadRequirement',
            'salesManager',
            'creator',
        ])->find($id);

        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        $proposal->resolveItemRequirements();

        // Ensure DomPDF wrapper is registered
        if (!app()->bound('dompdf.wrapper')) {
            (new \Barryvdh\DomPDF\ServiceProvider(app()))->register();
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('proposals.pdf', compact('proposal'))
            ->setPaper('a4', 'portrait');

        $fileName = 'Proposal_' . str_replace(['/', '\\'], '_', $proposal->proposal_number) . '.pdf';

        // Support JSON response with base64 for mobile apps if requested
        if ($request->input('format') === 'json' || $request->boolean('base64')) {
            $pdfContent = $pdf->output();
            $downloadUrl = url("/api/v1/proposals/{$proposal->proposal_id}/pdf?token=" . ($request->query('token') ?? ''));

            return response()->json([
                'status'          => true,
                'message'         => 'Proposal PDF generated successfully.',
                'proposal_id'     => $proposal->proposal_id,
                'proposal_number' => $proposal->proposal_number,
                'filename'        => $fileName,
                'download_url'    => $downloadUrl,
                'pdf_base64'      => base64_encode($pdfContent),
            ]);
        }

        // Stream or download
        if ($request->input('action') === 'stream' || $request->boolean('stream') || $request->input('view') === '1') {
            return $pdf->stream($fileName);
        }

        return $pdf->download($fileName);
    }

    /**
     * Change proposal status.
     * Accessible via POST api/v1/proposals/change-status/{id}
     */
    public function changeStatus(Request $request, $id)
    {
        $currentUser = $request->user() ?? Auth::user() ?? auth('sanctum')->user();
        if (!$currentUser) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
        }
        if (!$this->hasPermission($currentUser, 'proposals.edit')) {
            return $this->permissionDeniedResponse('edit Proposal');
        }

        $proposal = Proposal::find($id);
        if (!$proposal) {
            return response()->json(['status' => false, 'message' => 'Proposal not found.'], 404);
        }

        $status = trim((string) $request->input('status', 'Active'));
        $proposal->status = $status;
        $proposal->save();

        return response()->json([
            'status'  => true,
            'message' => 'Proposal status updated successfully.',
            'data'    => [
                'proposal_id' => $proposal->proposal_id,
                'status'      => $proposal->status,
            ],
        ]);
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
