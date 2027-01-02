<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'proposal_company_name',
        'logo',
        'proposal_logo',
        'favicon',
        'whatsapp_no',
        'instantalerts_api_key',
        'instantalerts_sender_id',
        'sms_auto_missed_call',
        'ai_quality_enabled',
        'openai_api_key',
        'openai_model',
        'ai_min_call_duration',
        'ai_quality_prompt',
        'ai_dealer_quality_prompt',
        'ai_daily_report_time',
        'theme_color',
        'salary',
    ];

    protected $casts = [
        'salary'               => 'integer',
        'sms_auto_missed_call' => 'boolean',
        'ai_quality_enabled'   => 'boolean',
        'ai_min_call_duration' => 'integer',
    ];

    /**
     * Cache static settings instance in memory per-request
     */
    protected static $cachedSettings = null;

    /**
     * Get single setting record or create default instance
     */
    public static function getSettings()
    {
        if (static::$cachedSettings !== null) {
            return static::$cachedSettings;
        }

        try {
            $setting = static::first();
            if (!$setting) {
                $setting = static::create([
                    'company_name' => 'Erixon CRM',
                    'logo' => null,
                    'favicon' => null,
                    'whatsapp_no' => null,
                    'theme_color' => '#00b2a9',
                    'salary' => 0,
                ]);
            }
            static::$cachedSettings = $setting;
            return $setting;
        } catch (\Throwable $e) {
            return new static([
                'company_name' => 'Erixon CRM',
                'logo' => null,
                'favicon' => null,
                'whatsapp_no' => null,
                'theme_color' => '#00b2a9',
            ]);
        }
    }

    /**
     * Clear cached setting instance
     */
    public static function clearCache()
    {
        static::$cachedSettings = null;
    }
}
