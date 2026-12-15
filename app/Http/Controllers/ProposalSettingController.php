<?php

namespace App\Http\Controllers;

use App\Models\LeadSetting;
use App\Models\ProposalCustomField;
use App\Traits\ManagesModuleCustomFields;
use Illuminate\Http\Request;

class ProposalSettingController extends Controller
{
    use ManagesModuleCustomFields;

    protected function customFieldModel(): string
    {
        return ProposalCustomField::class;
    }

    public function index()
    {
        $setting = LeadSetting::getSettings();
        $customFields = ProposalCustomField::orderBy('id', 'asc')->get();

        $availableColumns = [
            'proposal_number'  => 'Proposal No',
            'customer_details' => 'Customer Details',
            'lead_requirement' => 'Lead Requirement',
            'product_packages' => 'Product Packages',
            'sales_manager'    => 'Sales Manager',
            'status'           => 'Status',
        ];
        foreach ($customFields as $cf) {
            $availableColumns[$cf->field_name] = $cf->field_label;
        }

        $savedColumns = $setting->proposal_list_columns;
        if (empty($savedColumns) || !is_array($savedColumns)) {
            $savedColumns = array_keys($availableColumns);
        } else {
            $savedColumns = array_values(array_filter($savedColumns, fn ($k) => isset($availableColumns[$k])));
        }

        $staticFields = LeadSetting::getModuleFieldConfig('proposal');

        return view('settings.proposal', compact('setting', 'customFields', 'availableColumns', 'savedColumns', 'staticFields'));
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
        $setting->proposal_list_columns = array_values($columns);
        $setting->save();

        return response()->json([
            'status'  => true,
            'message' => 'Proposal list columns saved successfully.',
        ]);
    }

    /**
     * Shared endpoint to save Create/Edit static field visibility & required config for any module.
     */
    public function saveStaticFields(Request $request)
    {
        $module = (string) $request->input('module', '');
        $defaults = LeadSetting::getModuleStaticFields($module);
        if (empty($defaults)) {
            return response()->json(['status' => false, 'message' => 'Invalid module specified.'], 422);
        }

        $submitted = $request->input('fields', []);
        $moduleConfig = [];
        foreach ($defaults as $field => $def) {
            $row = is_array($submitted[$field] ?? null) ? $submitted[$field] : [];
            $visible = !empty($row['visible']) && in_array($row['visible'], [1, '1', true, 'true', 'on'], true);
            $required = $visible && !empty($row['required']) && in_array($row['required'], [1, '1', true, 'true', 'on'], true);
            $moduleConfig[$field] = [
                'visible'  => $visible,
                'required' => $required,
            ];
        }

        $setting = LeadSetting::getSettings();
        $allConfig = is_array($setting->form_fields_config) ? $setting->form_fields_config : [];
        $allConfig[$module] = $moduleConfig;
        $setting->form_fields_config = $allConfig;
        $setting->save();

        return response()->json([
            'status'  => true,
            'message' => 'Create & Edit static field settings saved successfully.',
        ]);
    }
}
