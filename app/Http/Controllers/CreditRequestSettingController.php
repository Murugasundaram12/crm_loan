<?php

namespace App\Http\Controllers;

use App\Models\LeadSetting;
use App\Models\CreditRequestCustomField;
use App\Traits\ManagesModuleCustomFields;
use Illuminate\Http\Request;

class CreditRequestSettingController extends Controller
{
    use ManagesModuleCustomFields;

    protected function customFieldModel(): string
    {
        return CreditRequestCustomField::class;
    }
    public function index()
    {
        $setting = LeadSetting::getSettings();
        $customFields = CreditRequestCustomField::orderBy('id', 'asc')->get();

        $standardFields = [
            'customer_info'    => 'Customer / User',
            'contact_info'     => 'Phone / Email',
            'lead_source'      => 'Lead Source',
            'lead_stage'       => 'Lead Stages',
            'lead_requirement' => 'Lead Requirements',
            'lost_reason'      => 'Lost Reason',
            'credit_amount'    => 'Credit Amount',
            'is_estimate'      => 'Type',
            'status'           => 'Status',
            'requested_by'     => 'Requested By',
            'created_at'       => 'Date',
        ];

        $allAvailableFields = [];
        foreach ($standardFields as $key => $label) {
            $allAvailableFields[$key] = [
                'key'   => $key,
                'label' => $label,
                'type'  => 'standard',
            ];
        }

        foreach ($customFields as $cf) {
            $allAvailableFields[$cf->field_name] = [
                'key'   => $cf->field_name,
                'label' => $cf->field_label,
                'type'  => 'custom',
                'field' => $cf,
            ];
        }

        $savedColumns = $setting->credit_request_list_columns;
        if (empty($savedColumns) || !is_array($savedColumns)) {
            $savedColumns = array_keys($allAvailableFields);
        } else {
            $savedColumns = array_values(array_filter($savedColumns, function ($key) use ($allAvailableFields) {
                return isset($allAvailableFields[$key]);
            }));
        }

        $data['setting']            = $setting;
        $data['customFields']       = $customFields;
        $data['allAvailableFields'] = $allAvailableFields;
        $data['selectedColumns']    = $savedColumns;

        return view('settings.credit_request', $data);
    }

    public function saveCreditRequestListColumns(Request $request)
    {
        return $this->handleSaveListColumns(
            $request,
            'credit_request_list_columns',
            'Credit Request List customization saved successfully.'
        );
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
}
