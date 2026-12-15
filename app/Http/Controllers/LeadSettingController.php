<?php

namespace App\Http\Controllers;

use App\Models\LeadSetting;
use App\Models\LeadCustomField;
use App\Traits\ManagesModuleCustomFields;
use Illuminate\Http\Request;

class LeadSettingController extends Controller
{
    use ManagesModuleCustomFields;

    protected function customFieldModel(): string
    {
        return LeadCustomField::class;
    }
    public function index()
    {
        $setting = LeadSetting::getSettings();
        $customFields = LeadCustomField::orderBy('id', 'asc')->get();

        $standardFields = [
            'lead_title'         => 'Lead Title',
            'customer'           => 'Customer',
            'lead_source'        => 'Lead Source',
            'lead_stage'         => 'Lead Stages',
            'lead_requirement'   => 'Lead Requirements',
            'lost_reason'        => 'Lost Reason',
            'priority'           => 'Priority',
            'expected_amount'    => 'Expected Amount',
            'assigned_to'        => 'Assigned To',
            'next_followup_date' => 'Next Follow-up',
            'created_at'         => 'Created At',
            'created_by'         => 'Created By',
            'status'             => 'Status',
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

        $savedColumns = $setting->lead_list_columns;
        if (empty($savedColumns) || !is_array($savedColumns)) {
            $savedColumns = array_keys($allAvailableFields);
        } else {
            // Keep only keys that exist in allAvailableFields
            $savedColumns = array_values(array_filter($savedColumns, function ($key) use ($allAvailableFields) {
                return isset($allAvailableFields[$key]);
            }));
            if (!in_array('lead_title', $savedColumns)) {
                $custIndex = array_search('customer', $savedColumns);
                if ($custIndex !== false) {
                    array_splice($savedColumns, $custIndex, 0, 'lead_title');
                } else {
                    array_unshift($savedColumns, 'lead_title');
                }
            }
        }

        $data['setting']            = $setting;
        $data['customFields']       = $customFields;
        $data['allAvailableFields'] = $allAvailableFields;
        $data['selectedColumns']    = $savedColumns;

        return view('settings.lead', $data);
    }

    public function update(Request $request)
    {
        $setting = LeadSetting::getSettings();

        $validated = $request->validate([
            'referral_points' => ['required', 'integer', 'min:0'],
        ]);

        $setting->referral_points = $validated['referral_points'];
        $setting->save();

        session()->flash('success', 'Lead settings saved successfully.');
        return redirect()->back();
    }

    public function saveLeadListColumns(Request $request)
    {
        return $this->handleSaveListColumns(
            $request,
            'lead_list_columns',
            'Lead List customization saved successfully.'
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
