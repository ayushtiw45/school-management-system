<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Settings of the platform owner (not per school). */
class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'company_name' => 'TDS School Management Software',
        'gst_rate' => '18',
        'company_gstin' => '',
        'company_address' => 'Lucknow',
        'company_state' => 'Uttar Pradesh',
        'sac_code' => '997331',
        'invoice_prefix' => 'TDS',
        'contact_phone' => '+91 92660 14409',
        'contact_whatsapp' => '919266014409',
        'contact_email' => 'director@thedigitalstrokes.in',
        'trial_days' => '30',
        'trial_price' => '1',
        'monthly_price' => '599',
        'razorpay_key_id' => '',
        'razorpay_key_secret' => '',
        'razorpay_webhook_secret' => '',
        'help_ai_enabled' => '0',
        'anthropic_api_key' => '',
        'help_model' => 'claude-opus-5-5',
        'help_daily_limit' => '50',
        'sms_provider' => 'off',
        'fast2sms_api_key' => '',
        'sms_sender_id' => '',
        'sms_cost_paise' => '25',
        'sms_templates' => '',
        'sms_packs' => '[{"qty":500,"price":150},{"qty":1000,"price":300},{"qty":5000,"price":1250}]',
        'razorpay_plan_id' => '',
        'razorpay_plan_amount' => '',
        'migrated_version' => '',
    ];

    public static function get(string $key): ?string
    {
        $all = Cache::rememberForever('platform_settings', fn () => Schema::hasTable('platform_settings') ? static::pluck('value', 'key')->all() : []);
        $v = $all[$key] ?? null;

        return ($v === null || $v === '') ? (self::DEFAULTS[$key] ?? null) : $v;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('platform_settings');
    }
}
