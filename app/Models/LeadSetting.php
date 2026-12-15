<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadSetting extends Model
{
    use HasFactory;

    protected $table = 'referral_settings';

    protected $fillable = [
        'referral_points',
        'lead_list_columns',
        'customer_list_columns',
        'followup_list_columns',
        'credit_request_list_columns',
        'demo_process_list_columns',
        'proposal_list_columns',
        'payment_list_columns',
        'form_fields_config',
    ];

    protected $casts = [
        'lead_list_columns'           => 'array',
        'customer_list_columns'       => 'array',
        'followup_list_columns'       => 'array',
        'credit_request_list_columns' => 'array',
        'demo_process_list_columns'   => 'array',
        'proposal_list_columns'       => 'array',
        'payment_list_columns'        => 'array',
        'form_fields_config'          => 'array',
    ];

    /**
     * Get single lead setting record or create default instance
     */
    public static function getSettings()
    {
        return self::firstOrCreate(
            ['id' => 1],
            [
                'referral_points' => 100,
            ]
        );
    }

    /**
     * Default Create/Edit static fields per module.
     */
    public static function getModuleStaticFields(string $module): array
    {
        $map = [
            'lead' => [
                'customer_type'      => ['label' => 'Customer Type', 'visible' => true, 'required' => true],
                'email'              => ['label' => 'Email', 'visible' => true, 'required' => false],
                'branch_ids'         => ['label' => 'Branch(es)', 'visible' => true, 'required' => false],
                'team_ids'           => ['label' => 'Team(s)', 'visible' => true, 'required' => false],
                'lead_source_id'     => ['label' => 'Lead Source', 'visible' => true, 'required' => false],
                'lead_stage_id'      => ['label' => 'Lead Stage', 'visible' => true, 'required' => false],
                'lead_requirement_id'=> ['label' => 'Lead Requirement', 'visible' => true, 'required' => false],
                'assigned_to'        => ['label' => 'Assigned Staff', 'visible' => true, 'required' => false],
                'priority'           => ['label' => 'Priority', 'visible' => true, 'required' => true],
                'expected_amount'    => ['label' => 'Expected Amount', 'visible' => true, 'required' => false],
                'next_followup_date' => ['label' => 'Next Follow-up Date', 'visible' => true, 'required' => false],
                'lost_reason_id'     => ['label' => 'Lost Reason', 'visible' => true, 'required' => false],
                'description'        => ['label' => 'Description', 'visible' => true, 'required' => false],
                'status'             => ['label' => 'Status', 'visible' => true, 'required' => true],
            ],
            'customer' => [
                'customer_type'      => ['label' => 'Customer Type', 'visible' => true, 'required' => true],
                'company_name'       => ['label' => 'Company Name', 'visible' => true, 'required' => false],
                'email'              => ['label' => 'Email', 'visible' => true, 'required' => false],
                'alternate_mobile'   => ['label' => 'Alternate Mobile', 'visible' => true, 'required' => false],
                'address'            => ['label' => 'Address', 'visible' => true, 'required' => false],
                'city'               => ['label' => 'City', 'visible' => true, 'required' => false],
                'state'              => ['label' => 'State', 'visible' => true, 'required' => false],
                'country'            => ['label' => 'Country', 'visible' => true, 'required' => false],
                'pincode'            => ['label' => 'Pincode', 'visible' => true, 'required' => false],
                'branch_ids'         => ['label' => 'Branch(es)', 'visible' => true, 'required' => false],
                'team_ids'           => ['label' => 'Team(s)', 'visible' => true, 'required' => false],
                'owner_by'           => ['label' => 'Owner / Staff', 'visible' => true, 'required' => false],
                'lead_stage_id'      => ['label' => 'Lead Stage', 'visible' => true, 'required' => false],
                'lead_requirement_id'=> ['label' => 'Lead Requirement', 'visible' => true, 'required' => false],
                'status'             => ['label' => 'Status', 'visible' => true, 'required' => true],
            ],
            'demo_process' => [
                'customer_phone'     => ['label' => 'Customer Phone', 'visible' => true, 'required' => true],
                'lead_requirement_id'=> ['label' => 'Product Name (Lead Requirement)', 'visible' => true, 'required' => false],
                'lead_source_id'     => ['label' => 'Lead Source', 'visible' => true, 'required' => false],
                'demo_date'          => ['label' => 'Demo Date', 'visible' => true, 'required' => true],
                'demo_time'          => ['label' => 'Demo Timing', 'visible' => true, 'required' => true],
                'customer_type'      => ['label' => 'Customer Type', 'visible' => true, 'required' => false],
                'assigned_by'        => ['label' => 'Assigned By (PM)', 'visible' => true, 'required' => false],
                'sub_assigned_by'    => ['label' => 'Sub Assigned By (Support)', 'visible' => true, 'required' => false],
                'remarks'            => ['label' => 'Remarks / Comments', 'visible' => true, 'required' => false],
            ],
            'followup' => [
                'lead_id'            => ['label' => 'Lead', 'visible' => true, 'required' => false],
                'customer_id'        => ['label' => 'Customer', 'visible' => true, 'required' => false],
                'followup_type'      => ['label' => 'Follow-up Type', 'visible' => true, 'required' => true],
                'duration'           => ['label' => 'Duration', 'visible' => true, 'required' => false],
                'next_followup_date' => ['label' => 'Next Follow-up Date', 'visible' => true, 'required' => false],
                'followup_status'    => ['label' => 'Follow-up Status', 'visible' => true, 'required' => true],
                'forward_to'         => ['label' => 'Forward To (Staff)', 'visible' => true, 'required' => false],
                'remarks'            => ['label' => 'Remarks / Notes', 'visible' => true, 'required' => false],
            ],
            'credit_request' => [
                'lead_source_id'     => ['label' => 'Lead Source', 'visible' => true, 'required' => false],
                'lead_requirement_id'=> ['label' => 'Lead Requirement', 'visible' => true, 'required' => false],
                'credit_amount'      => ['label' => 'Credit Amount (₹)', 'visible' => true, 'required' => true],
            ],
            'proposal' => [
                'customer_email'     => ['label' => 'Customer Email', 'visible' => true, 'required' => false],
                'lead_requirement_id'=> ['label' => 'Lead Requirement(s)', 'visible' => true, 'required' => false],
                'sales_manager_id'   => ['label' => 'Sales Manager', 'visible' => true, 'required' => false],
                'notes'              => ['label' => 'Notes / Terms', 'visible' => true, 'required' => false],
            ],
            'payment' => [
                'lead_requirement_id'=> ['label' => 'Lead Requirement', 'visible' => true, 'required' => false],
                'tax_percentage'     => ['label' => 'Tax (%)', 'visible' => true, 'required' => true],
                'tax_number'         => ['label' => 'Tax / GST Number', 'visible' => true, 'required' => false],
                'payment_method'     => ['label' => 'Payment Method', 'visible' => true, 'required' => true],
                'payment_date'       => ['label' => 'Payment Date', 'visible' => true, 'required' => true],
            ],
        ];

        return $map[$module] ?? [];
    }

    /**
     * Merged Create/Edit static field configuration for a module.
     */
    public static function getModuleFieldConfig(string $module): array
    {
        $defaults = self::getModuleStaticFields($module);
        if (empty($defaults)) {
            return [];
        }

        try {
            $setting = self::getSettings();
            $saved = is_array($setting->form_fields_config) ? ($setting->form_fields_config[$module] ?? []) : [];
        } catch (\Throwable $e) {
            $saved = [];
        }

        $result = [];
        foreach ($defaults as $field => $def) {
            $cfg = $saved[$field] ?? [];
            $visible = isset($cfg['visible']) ? (bool) $cfg['visible'] : (bool) $def['visible'];
            $required = $visible && (isset($cfg['required']) ? (bool) $cfg['required'] : (bool) $def['required']);
            $result[$field] = [
                'label'    => $def['label'],
                'visible'  => $visible,
                'required' => $required,
            ];
        }

        return $result;
    }

    public static function isFieldVisible(string $module, string $field): bool
    {
        $cfg = self::getModuleFieldConfig($module);
        return $cfg[$field]['visible'] ?? true;
    }

    public static function isFieldRequired(string $module, string $field): bool
    {
        $cfg = self::getModuleFieldConfig($module);
        return ($cfg[$field]['visible'] ?? true) && ($cfg[$field]['required'] ?? false);
    }

    /**
     * Adjust validation rules array based on configured static field visibility/requiredness.
     */
    public static function applyStaticFieldRules(string $module, array $rules): array
    {
        $config = self::getModuleFieldConfig($module);
        foreach ($config as $fieldKey => $cfg) {
            if (!array_key_exists($fieldKey, $rules)) {
                continue;
            }
            $ruleList = is_array($rules[$fieldKey])
                ? $rules[$fieldKey]
                : explode('|', (string) $rules[$fieldKey]);

            $ruleList = array_values(array_filter($ruleList, function ($r) {
                return !in_array($r, ['required', 'nullable'], true);
            }));

            $prefix = ($cfg['visible'] && $cfg['required']) ? 'required' : 'nullable';
            array_unshift($ruleList, $prefix);
            $rules[$fieldKey] = $ruleList;
        }

        return $rules;
    }
}
