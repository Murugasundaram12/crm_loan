<?php

namespace App\Http\Controllers;

use App\Models\GeneralSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class GeneralSettingController extends Controller
{
    public function index()
    {
        $data['setting'] = GeneralSetting::getSettings();
        return view('settings.general', $data);
    }

    public function update(Request $request)
    {
        $setting = GeneralSetting::getSettings();

        $validated = $request->validate([
            'company_name'          => ['required', 'string', 'max:100'],
            'proposal_company_name' => ['nullable', 'string', 'max:150'],
            'logo'          => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,svg', 'max:2048'],
            'proposal_logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,svg', 'max:2048'],
            'favicon'       => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,svg,ico,cur', 'max:2048'],
            'whatsapp_no'             => ['nullable', 'string', 'max:20'],
            'instantalerts_api_key'   => ['nullable', 'string', 'max:255'],
            'instantalerts_sender_id' => ['nullable', 'string', 'max:30'],
            'sms_auto_missed_call'    => ['nullable'],
            'ai_quality_enabled'      => ['nullable'],
            'openai_api_key'          => ['nullable', 'string', 'max:500'],
            'openai_model'            => ['nullable', 'string', 'max:80'],
            'ai_min_call_duration'    => ['nullable', 'integer', 'min:0', 'max:3600'],
            'ai_quality_prompt'        => ['nullable', 'string', 'max:5000'],
            'ai_dealer_quality_prompt' => ['nullable', 'string', 'max:5000'],
            'ai_daily_report_time'     => ['nullable', 'string', 'max:10'],
            'theme_color'             => ['required', 'string', 'regex:/^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/i'],
            'salary'                  => ['nullable'],
        ]);

        $setting->company_name = $validated['company_name'];
        $setting->proposal_company_name = $validated['proposal_company_name'] ?? null;
        $setting->whatsapp_no = $validated['whatsapp_no'] ?? null;
        $setting->instantalerts_api_key = $validated['instantalerts_api_key'] ?? null;
        $setting->instantalerts_sender_id = $validated['instantalerts_sender_id'] ?? null;
        $setting->sms_auto_missed_call = ($request->has('sms_auto_missed_call') && in_array($request->input('sms_auto_missed_call'), [1, '1', true, 'true', 'on'], true));
        $setting->ai_quality_enabled = ($request->has('ai_quality_enabled') && in_array($request->input('ai_quality_enabled'), [1, '1', true, 'true', 'on'], true));
        if (!empty($validated['openai_api_key'])) {
            $setting->openai_api_key = trim($validated['openai_api_key']);
        }
        $setting->openai_model = trim((string) ($validated['openai_model'] ?? 'gpt-4o-mini')) ?: 'gpt-4o-mini';
        $setting->ai_min_call_duration = (int) ($validated['ai_min_call_duration'] ?? 15);
        $setting->ai_quality_prompt = $validated['ai_quality_prompt'] ?? null;
        $setting->ai_dealer_quality_prompt = $validated['ai_dealer_quality_prompt'] ?? null;
        $setting->ai_daily_report_time = trim((string) ($validated['ai_daily_report_time'] ?? '18:30')) ?: '18:30';
        $setting->theme_color = strtolower($validated['theme_color']);
        $setting->salary = ($request->has('salary') && in_array($request->input('salary'), [1, '1', true, 'true', 'on'], true)) ? 1 : 0;

        if ($request->hasFile('logo')) {
            $setting->logo = upload_file($request->file('logo'), 'settings', $setting->logo, 'logo');
        }

        if ($request->hasFile('proposal_logo')) {
            $setting->proposal_logo = upload_file($request->file('proposal_logo'), 'settings', $setting->proposal_logo, 'proposal_logo');
        }

        if ($request->hasFile('favicon')) {
            $setting->favicon = upload_file($request->file('favicon'), 'settings', $setting->favicon, 'favicon');
        }

        $setting->save();
        GeneralSetting::clearCache();

        session()->flash('success', 'General settings saved successfully.');
        return redirect()->back();
    }
}
