<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Env;
use App\Core\Phone;
use App\Services\Audit;
use App\Services\SettingsService;
use App\Services\WhatsAppService;

final class SettingsController extends Controller
{
    public function edit(): void
    {
        $this->authorize('settings.manage');
        $s = SettingsService::instance();
        $values = [];
        foreach (array_keys(SettingsService::DEFAULTS) as $k) {
            $values[$k] = in_array($k, SettingsService::SECRET_KEYS, true) ? '' : $s->get($k, '');
        }
        $this->view('admin/settings.twig', [
            'v' => $values,
            'secrets_set' => ['wa_access_token' => $s->hasSecret('wa_access_token'), 'wa_app_secret' => $s->hasSecret('wa_app_secret')],
            'webhook_url' => rtrim((string) Env::get('APP_URL'), '/') . '/webhooks/whatsapp',
            'wa_ready' => (new WhatsAppService())->isConfigured(),
            'wa_last' => \App\Repositories\SettingRepository::lastWebhookAt(),
            'open_now' => \App\Services\InboxService::isBusinessOpen(),
            'notify_templates' => array_reduce((new \App\Repositories\WaTemplateRepository())->usable(), static fn(array $c, array $t) => $c + [$t['id'] => $t['name'] . ' (' . $t['language'] . ')'], [0 => 'None']),
            'from_env' => array_keys(array_filter(array_map(static fn($k) => $s->fromEnv($k), array_combine(array_keys(SettingsService::ENV_FALLBACK), array_keys(SettingsService::ENV_FALLBACK))))),
        ]);
    }

    public function update(): void
    {
        $this->authorize('settings.manage');
        $data = $this->validate([
            'site_name' => 'required|max:100',
            'whatsapp_number' => 'required|max:20',
            'email_public' => 'required|email',
            'notify_email' => 'email',
            'facebook_url' => 'url',
            'instagram_url' => 'url',
            'linkedin_url' => 'url',
            'tiktok_url' => 'url',
            'gbp_url' => 'url',
            'address_street' => 'max:150',
            'postal_code' => 'max:20',
            'founder_name' => 'max:100',
            'default_meta_title' => 'max:70',
            'default_meta_description' => 'max:170',
            'auto_reply_message' => 'max:1000',
        ], '/admin/settings');
        unset($data['wa_last_webhook_at']);
        $data['auto_reply_enabled'] = !empty($data['auto_reply_enabled']) ? '1' : '0';
        $days = array_values(array_intersect(['1', '2', '3', '4', '5', '6', '7'], array_map('strval', (array) ($data['hours_days'] ?? []))));
        $data['hours_days'] = implode(',', $days);
        foreach (['hours_open' => '08:00', 'hours_close' => '19:00'] as $k => $fallback) {
            $data[$k] = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($data[$k] ?? '')) ? $data[$k] : $fallback;
        }
        foreach (['geo_lat' => 90, 'geo_lng' => 180] as $k => $limit) {
            $val = trim((string) ($data[$k] ?? ''));
            $data[$k] = is_numeric($val) && abs((float) $val) <= $limit ? $val : '';
        }
        if (isset($data['wa_business_account_id'])) {
            $data['wa_business_account_id'] = preg_replace('/\D+/', '', (string) $data['wa_business_account_id']);
        }
        $data['show_prices'] = !empty($data['show_prices']) ? '1' : '0';
        $data['whatsapp_number'] = Phone::normalize((string) $data['whatsapp_number']) ?? Phone::digits((string) $data['whatsapp_number']);
        $data['notify_whatsapp'] = Phone::normalize((string) ($data['notify_whatsapp'] ?? '')) ?? Phone::digits((string) ($data['notify_whatsapp'] ?? ''));
        $data['notify_wa_template'] = (string) max(0, (int) ($data['notify_wa_template'] ?? 0));
        $data['ga4_id'] = preg_match('/^G-[A-Z0-9]+$/i', (string) ($data['ga4_id'] ?? '')) ? strtoupper($data['ga4_id']) : '';
        // Accept either the bare token or the whole <meta> tag pasted from Search Console
        if (!empty($data['google_site_verification']) && preg_match('/content="([^"]+)"/', $data['google_site_verification'], $m)) {
            $data['google_site_verification'] = $m[1];
        }
        SettingsService::instance()->saveMany($data);
        Audit::log('settings.update', count($data) . ' keys');
        $this->flash('success', 'Settings saved.');
        $this->redirect('/admin/settings');
    }

    public function testWhatsApp(): void
    {
        $this->authorize('settings.manage');
        $to = \App\Core\Phone::normalize((string) $this->request->input('test_to', '')) ?? '';
        if (!$to) {
            $this->flash('error', 'Enter the phone number to send the test to.');
            $this->redirect('/admin/settings#whatsapp');
        }
        try {
            (new WhatsAppService())->sendText($to, 'Test message from your AlbaTech admin. WhatsApp replies are working ✅');
            $this->flash('success', 'Test message sent to ' . Phone::pretty($to) . '. (Only works if that number messaged your business in the last 24h, or is a test number in Meta.)');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/admin/settings#whatsapp');
    }
}
