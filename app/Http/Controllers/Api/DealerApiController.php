<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dealer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DealerApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user() ?? Auth::user();
        $query = Dealer::forUser($user)->with('branch:id,name,code')->withCount('leads');

        if ($request->filled('dealer_type')) {
            $query->where('dealer_type', $request->input('dealer_type'));
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('dealers', 'is_quality_dealer') && $request->boolean('is_quality_dealer')) {
            $query->where('is_quality_dealer', true);
        }
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('owner_name', 'like', "%{$term}%")
                  ->orWhere('mobile', 'like', "%{$term}%")
                  ->orWhere('city', 'like', "%{$term}%");
            });
        }

        $dealers = $query->orderByRaw("CASE WHEN dealer_type = 'prime_dealer' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate((int) $request->input('per_page', 30));

        return response()->json([
            'status'  => true,
            'message' => 'Dealers fetched successfully.',
            'data'    => $dealers,
        ]);
    }

    public function dropdown(Request $request)
    {
        $user = $request->user() ?? Auth::user();
        $term = trim((string) $request->input('search', $request->input('q', '')));

        $dealers = Dealer::forUser($user)
            ->where('status', 1)
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('mobile', 'like', "%{$term}%")
                        ->orWhere('city', 'like', "%{$term}%");
                });
            })
            ->orderByRaw("CASE WHEN dealer_type = 'prime_dealer' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'owner_name', 'mobile', 'city', 'dealer_type']);

        return response()->json([
            'status' => true,
            'data'   => $dealers,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user() ?? Auth::user();
        $validated = $request->validate([
            'name'                => ['required', 'string', 'max:255'],
            'owner_name'          => ['nullable', 'string', 'max:255'],
            'mobile'              => ['nullable', 'string', 'max:25'],
            'email'               => ['nullable', 'email', 'max:191'],
            'city'                => ['nullable', 'string', 'max:120'],
            'address'             => ['nullable', 'string', 'max:1000'],
            'branch_id'           => ['nullable', 'exists:branches,id'],
            'monthly_case_target' => ['nullable', 'integer', 'min:0'],
        ]);

        // Always create as normal dealer; only Super Admin can promote to Prime Dealer
        $validated['dealer_type'] = Dealer::TYPE_DEALER;
        $validated['monthly_case_target'] = (int) ($validated['monthly_case_target'] ?? 0);
        $validated['status'] = 1;
        $validated['created_by'] = $user?->id;

        $dealer = Dealer::create($validated);

        return response()->json([
            'status'  => true,
            'message' => 'Dealer created successfully.',
            'data'    => $dealer,
        ], 201);
    }

    public function togglePrime(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user();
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
            'status'  => true,
            'message' => 'Dealer type updated.',
            'data'    => $dealer,
        ]);
    }

    public function toggleQuality(Request $request, $id)
    {
        $user = $request->user() ?? Auth::user();
        $dealer = Dealer::forUser($user)->find($id);
        if (!$dealer) {
            return response()->json(['status' => false, 'message' => 'Dealer not found.'], 404);
        }

        $dealer->is_quality_dealer = !$dealer->is_quality_dealer;
        $dealer->save();

        return response()->json([
            'status'            => true,
            'message'           => $dealer->is_quality_dealer ? 'Marked as Quality Dealer.' : 'Removed from Quality Dealers.',
            'is_quality_dealer' => (bool) $dealer->is_quality_dealer,
            'data'              => $dealer,
        ]);
    }
}
