<?php

namespace App\Http\Controllers;

use App\Models\LeadSetting;
use App\Models\FollowupCustomField;
use App\Traits\ManagesModuleCustomFields;
use Illuminate\Http\Request;

class FollowupSettingController extends Controller
{
    use ManagesModuleCustomFields;

    protected function customFieldModel(): string
    {
        return FollowupCustomField::class;
    }
    public function index()
    {
        $setting = LeadSetting::getSettings();
        $customFields = FollowupCustomField::orderBy('id', 'asc')->get();

        $standardFields = [
            'lead_info'          => 'Lead Info',
            'lead_source'        => 'Lead Source',
            'lead_stage'         => 'Lead Stages',
            'lead_requirement'   => 'Lead Requirements',
            'lost_reason'        => 'Lost Reason',
            'followup_type'      => 'Type',
            'duration'           => 'Duration',
            'next_followup_date' => 'Next Follow-up Date',
            'status'             => 'Status',
            'forward_to'         => 'Forward To',
            'created_by'         => 'Created By',
            'created_at'         => 'Created At',
            'remarks'            => 'Remarks',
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

        $savedColumns = $setting->followup_list_columns;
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

        return view('settings.followup', $data);
    }

    public function saveFollowupListColumns(Request $request)
    {
        return $this->handleSaveListColumns(
            $request,
            'followup_list_columns',
            'Followup List customization saved successfully.'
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
