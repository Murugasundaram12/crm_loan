<?php

namespace App\Http\Controllers;

use App\Models\FinanceBank;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanceBankController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $this->listData();
        }

        return view('finance_banks.view');
    }

    public function listData()
    {
        $banks = FinanceBank::orderBy('id', 'DESC')->get();

        return response()->json([
            'status' => true,
            'data'   => $banks,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'   => ['required', 'string', 'max:150', Rule::unique('finance_banks', 'name')->withoutTrashed()],
            'status' => ['required', 'in:0,1'],
        ]);

        $bank = FinanceBank::create([
            'name'   => trim($validated['name']),
            'status' => (int) $validated['status'],
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Finance / Bank created successfully.',
            'data'    => $bank,
        ]);
    }

    public function edit($id)
    {
        $bank = FinanceBank::find($id);
        if (!$bank) {
            return response()->json([
                'status'  => false,
                'message' => 'Finance / Bank not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $bank,
        ]);
    }

    public function update(Request $request, $id)
    {
        $bank = FinanceBank::find($id);
        if (!$bank) {
            return response()->json([
                'status'  => false,
                'message' => 'Finance / Bank not found.',
            ], 404);
        }

        $validated = $request->validate([
            'name'   => ['required', 'string', 'max:150', Rule::unique('finance_banks', 'name')->ignore($bank->id)->withoutTrashed()],
            'status' => ['required', 'in:0,1'],
        ]);

        $bank->update([
            'name'   => trim($validated['name']),
            'status' => (int) $validated['status'],
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Finance / Bank updated successfully.',
            'data'    => $bank,
        ]);
    }

    public function destroy($id)
    {
        $bank = FinanceBank::find($id);
        if (!$bank) {
            return response()->json([
                'status'  => false,
                'message' => 'Finance / Bank not found.',
            ], 404);
        }

        $bank->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Finance / Bank deleted successfully.',
        ]);
    }

    public function changeStatus($id)
    {
        $bank = FinanceBank::find($id);
        if (!$bank) {
            return response()->json([
                'status'  => false,
                'message' => 'Finance / Bank not found.',
            ], 404);
        }

        $bank->status = $bank->status == 1 ? 0 : 1;
        $bank->save();

        return response()->json([
            'status'     => true,
            'message'    => 'Finance / Bank status updated successfully.',
            'new_status' => $bank->status,
        ]);
    }
}
