<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Repositories\SettingRepository;

final class SettingsService
{
    private static ?self $instance = null;
    private ?array $values = null;
    private array $secretKeys = [];
    private array $envKeys = [];

    /** Keys never exposed to templates. */
    public const SECRET_KEYS = ['wa_access_token', 'wa_app_secret'];

    /** .env fallbacks (same names as the previous site). A value saved in Admin → Settings wins. */
    public const ENV_FALLBACK = [
        'wa_access_token' => 'WHATSAPP_ACCESS_TOKEN',
        'wa_app_secret' => 'WHATSAPP_APP_SECRET',
        'wa_phone_number_id' => 'WHATSAPP_PHONE_NUMBER_ID',
        'wa_verify_token' => 'WHATSAPP_VERIFY_TOKEN',
        'wa_api_version' => 'WHATSAPP_GRAPH_VERSION',
        'wa_business_account_id' => 'WHATSAPP_BUSINESS_ACCOUNT_ID',
    ];
    private const PRIVATE_PREFIXES = ['wa_'];

    public const DEFAULTS = [
        'site_name' => 'AlbaTech Solutions',
        'tagline' => 'IT support, business systems & websites for Kenyan businesses',
        'phone_display' => '0792 159 806',
        'whatsapp_number' => '254792159806',
        'email_public' => 'info@albatechsolutions.co.ke',
        'address_locality' => 'Nairobi',
        // Local SEO: filled in by the owner in Admin → Settings; left out of the schema while empty
        'address_street' => '',
        'postal_code' => '',
        'geo_lat' => '',
        'geo_lng' => '',
        'gbp_url' => '',
        'founder_name' => '',
        'service_area' => 'Kenya',
        'business_hours' => 'Mon–Sat, 8:00am – 7:00pm',
        'show_prices' => '1',
        'quote_label' => 'Get a free quote',
        'default_meta_title' => 'IT Support & Business Systems in Nairobi | AlbaTech',
        'default_meta_description' => 'IT support, business systems and websites for Kenyan small businesses: backups, email, booking, POS and rental systems with M-Pesa, plus KRA and eTIMS help.',
        'og_image' => 'assets/brand/og-cover.png',
        'google_site_verification' => '',
        'ga4_id' => '',
        'notify_email' => '',
        'notify_whatsapp' => '',
        'notify_wa_template' => '',
        'facebook_url' => '',
        'instagram_url' => '',
        'linkedin_url' => '',
        'tiktok_url' => '',
        'x_url' => '',
        'youtube_url' => '',
        'fb_pixel_id' => '',
        'wa_api_version' => 'v23.0',
        'wa_phone_number_id' => '',
        'wa_verify_token' => '',
        'wa_access_token' => '',
        'wa_app_secret' => '',
        'wa_business_account_id' => '',
        'wa_last_webhook_at' => '',
        'auto_reply_enabled' => '0',
        'auto_reply_message' => "Hi {first_name}, thanks for messaging {business}. We've received your message and will reply as soon as we open ({hours}).",
        'hours_days' => '1,2,3,4,5,6',
        'hours_open' => '08:00',
        'hours_close' => '19:00',
    ];

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    private function load(): array
    {
        if ($this->values === null) {
            $this->values = self::DEFAULTS;
            foreach (self::ENV_FALLBACK as $key => $envKey) {
                $env = \App\Core\Env::get($envKey);
                if ($env !== null && $env !== '') {
                    $this->values[$key] = $env;
                    $this->envKeys[$key] = true;
                }
            }
            try {
                foreach ((new SettingRepository())->all() as $row) {
                    if (isset(self::ENV_FALLBACK[$row['setting_key']]) && ($row['setting_value'] === null || $row['setting_value'] === '')) {
                        continue; // empty DB value never hides a .env value
                    }
                    unset($this->envKeys[$row['setting_key']]);
                    $this->values[$row['setting_key']] = $row['setting_value'];
                    if ($row['is_secret']) {
                        $this->secretKeys[$row['setting_key']] = true;
                    }
                }
            } catch (\PDOException) {
                // DB not migrated yet: run on defaults
            }
        }
        return $this->values;
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $v = $this->load()[$key] ?? null;
        if (isset($this->secretKeys[$key]) && !isset($this->envKeys[$key])) {
            $v = Crypto::decrypt($v);
        }
        return ($v === null || $v === '') ? $default : (string) $v;
    }

    /** True when the current value comes from .env rather than the admin. */
    public function fromEnv(string $key): bool
    {
        $this->load();
        return isset($this->envKeys[$key]);
    }

    public function hasSecret(string $key): bool
    {
        return ($this->load()[$key] ?? '') !== '';
    }

    public function publicAll(): array
    {
        $out = [];
        foreach ($this->load() as $k => $v) {
            foreach (self::PRIVATE_PREFIXES as $p) {
                if (str_starts_with($k, $p)) {
                    continue 2;
                }
            }
            $out[$k] = $v;
        }
        return $out;
    }

    /** Persist values; secret keys are encrypted, and left unchanged when submitted blank. */
    public function saveMany(array $values): void
    {
        $repo = new SettingRepository();
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, self::DEFAULTS)) {
                continue;
            }
            $value = is_string($value) ? trim($value) : $value;
            if (in_array($key, self::SECRET_KEYS, true)) {
                if ($value === '' || $value === null) {
                    continue;
                }
                $repo->set($key, Crypto::encrypt((string) $value), true);
                continue;
            }
            $repo->set($key, $value === null ? null : (string) $value);
        }
        $this->values = null;
        $this->secretKeys = [];
        $this->envKeys = [];
    }
}
