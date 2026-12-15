<?php

namespace App\Http\Controllers;

use App\Models\LeadSetting;
use App\Models\DemoProcessCustomField;
use App\Traits\ManagesModuleCustomFields;
use Illuminate\Http\Request;

class DemoProcessSettingController extends Controller
{
    use ManagesModuleCustomFields;

    protected function customFieldModel(): string
    {
        return DemoProcessCustomField::class;
    }
    public function index()
    {
        $setting = LeadSetting::getSettings();
        $customFields = DemoProcessCustomField::orderBy('id', 'asc')->get();

        $standardFields = [
            'customer_name'   => 'Customer Name',
            'customer_phone'  => 'Phone Number',
            'lead_source'     => 'Lead Source',
            'lead_stage'      => 'Lead Stages',
            'lead_requirement'=> 'Lead Requirements',
            'lost_reason'     => 'Lost Reason',
            'demo_date'       => 'Demo Date',
            'demo_time'       => 'Demo Timing',
            'customer_type'   => 'Customer Type',
            'created_by'      => 'Created By (Sales)',
            'assigned_by'     => 'Assigned By (PM)',
            'sub_assigned_by' => 'Sub Assigned By (Support)',
            'status'          => 'Status',
            'remarks'         => 'Remarks',
            'created_at'      => 'Created Date',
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

        $savedColumns = $setting->demo_process_list_columns;
        if (empty($savedColumns) || !is_array($savedColumns)) {
            $savedColumns = array_keys($allAvailableFields);
        } else {
            // Keep only keys that exist in allAvailableFields
            $savedColumns = array_values(array_filter($savedColumns, function ($key) use ($allAvailableFields) {
                return isset($allAvailableFields[$key]);
            }));
        }

        $data['setting']            = $setting;
        $data['customFields']       = $customFields;
        $data['allAvailableFields'] = $allAvailableFields;
        $data['selectedColumns']    = $savedColumns;

        return view('settings.demo_process', $data);
    }

    public function saveDemoProcessListColumns(Request $request)
    {
        return $this->handleSaveListColumns(
            $request,
            'demo_process_list_columns',
            'Demo Process List customization saved successfully.'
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
