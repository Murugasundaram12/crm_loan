<?php

namespace App\Http\Controllers;

use App\Models\LeadSetting;
use App\Models\PaymentCustomField;
use App\Traits\ManagesModuleCustomFields;
use Illuminate\Http\Request;

class PaymentSettingController extends Controller
{
    use ManagesModuleCustomFields;

    protected function customFieldModel(): string
    {
        return PaymentCustomField::class;
    }

    public function index()
    {
        $setting = LeadSetting::getSettings();
        $customFields = PaymentCustomField::orderBy('id', 'asc')->get();

        $availableColumns = [
            'customer'         => 'Customer',
            'lead_requirement' => 'Lead Requirement',
            'amount'           => 'Amount',
            'tax_percentage'   => 'Tax (%)',
            'tax_amount'       => 'Tax Amount',
            'total_amount'     => 'Total Amount',
            'payment_method'   => 'Payment Method',
            'payment_date'     => 'Payment Date',
            'tax_number'       => 'Tax / GST Number',
            'created_by'       => 'Created By',
        ];
        foreach ($customFields as $cf) {
            $availableColumns[$cf->field_name] = $cf->field_label;
        }

        $savedColumns = $setting->payment_list_columns;
        if (empty($savedColumns) || !is_array($savedColumns)) {
            $savedColumns = array_keys($availableColumns);
        } else {
            $savedColumns = array_values(array_filter($savedColumns, fn ($k) => isset($availableColumns[$k])));
        }

        $staticFields = LeadSetting::getModuleFieldConfig('payment');

        return view('settings.payment', compact('setting', 'customFields', 'availableColumns', 'savedColumns', 'staticFields'));
    }

    public function storeCustomField(Request $request)
    {
        return $this->handleStoreCustomField($request);
    }

    public function editCustomField($id)
    {
        return $this->handleEditCustomField($id);
    }

    public function updateCustomField(Request $request, $id)
    {
        return $this->handleUpdateCustomField($request, $id);
    }

    public function destroyCustomField($id)
    {
        return $this->handleDestroyCustomField($id);
    }

    public function saveColumns(Request $request)
    {
        $columns = $request->input('columns', []);
        if (!is_array($columns)) {
            $columns = [];
        }

        $setting = LeadSetting::getSettings();
        $setting->payment_list_columns = array_values($columns);
        $setting->save();

        return response()->json([
            'status'  => true,
            'message' => 'Payment list columns saved successfully.',
        ]);
    }
}
