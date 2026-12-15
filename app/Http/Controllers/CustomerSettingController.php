<?php

namespace App\Http\Controllers;

use App\Models\LeadSetting;
use App\Models\CustomerCustomField;
use App\Traits\ManagesModuleCustomFields;
use Illuminate\Http\Request;

class CustomerSettingController extends Controller
{
    use ManagesModuleCustomFields;

    protected function customFieldModel(): string
    {
        return CustomerCustomField::class;
    }
    public function index()
    {
        $setting = LeadSetting::getSettings();
        $customFields = CustomerCustomField::orderBy('id', 'asc')->get();

        $standardFields = [
            'customer_type'    => 'Type',
            'name'             => 'Name',
            'company_name'     => 'Company Name',
            'mobile'           => 'Mobile',
            'email'            => 'Email',
            'alternate_mobile' => 'Alternate Mobile',
            'address'          => 'Address',
            'city'             => 'City',
            'state'            => 'State',
            'country'          => 'Country',
            'pincode'          => 'Pincode',
            'lead_source'      => 'Lead Source',
            'lead_stage'       => 'Lead Stages',
            'lead_requirement' => 'Lead Requirements',
            'lost_reason'      => 'Lost Reason',
            'created_at'       => 'Created At',
            'created_by'       => 'Created By',
            'status'           => 'Status',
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

        $savedColumns = $setting->customer_list_columns;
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

        return view('settings.customer', $data);
    }

    public function saveCustomerListColumns(Request $request)
    {
        return $this->handleSaveListColumns(
            $request,
            'customer_list_columns',
            'Customer List customization saved successfully.'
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
