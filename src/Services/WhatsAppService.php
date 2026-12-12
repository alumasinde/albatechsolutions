<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Http;

/** WhatsApp Business Cloud API (Meta). Receive via webhook, reply with text inside the 24-hour window. */
final class WhatsAppService
{
    private SettingsService $s;

    public function __construct()
    {
        $this->s = SettingsService::instance();
    }

    public function isConfigured(): bool
    {
        if (!\App\Core\Env::bool('WHATSAPP_ENABLED', true)) {
            return false;
        }
        return $this->s->get('wa_phone_number_id') && $this->s->hasSecret('wa_access_token');
    }

    /** @return string wamid of the sent message */
    public function sendText(string $to, string $body): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Cloud API is not configured (Settings → WhatsApp).');
        }
        $url = sprintf('https://graph.facebook.com/%s/%s/messages', $this->s->get('wa_api_version', 'v23.0'), $this->s->get('wa_phone_number_id'));
        $res = Http::request('POST', $url, ['Authorization' => 'Bearer ' . $this->s->get('wa_access_token')], [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => preg_replace('/\D+/', '', $to),
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => mb_substr($body, 0, 4096)],
        ]);
        $wamid = $res['json']['messages'][0]['id'] ?? null;
        if ($res['status'] >= 200 && $res['status'] < 300 && $wamid) {
            return $wamid;
        }
        $err = $res['json']['error'] ?? [];
        $code = (int) ($err['code'] ?? 0);
        $msg = $err['error_data']['details'] ?? $err['message'] ?? $res['error'] ?? ('HTTP ' . $res['status']);
        if ($code === 131047) {
            $msg = 'More than 24 hours since this customer last messaged. WhatsApp only allows approved template messages now — use "Open in WhatsApp" instead.';
        }
        throw new \RuntimeException('WhatsApp: ' . $msg);
    }

    public function verifyToken(string $token): bool
    {
        $expected = (string) $this->s->get('wa_verify_token');
        return $expected !== '' && hash_equals($expected, $token);
    }

    public function hasAppSecret(): bool
    {
        return $this->s->hasSecret('wa_app_secret');
    }

    /**
     * Downloads a webhook-referenced media file. Two Graph calls: media-ID →
     * temporary URL, then the URL itself (Bearer-authenticated).
     * @return array{data:string, mime:string}
     */
    public function downloadMedia(string $mediaId): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Cloud API is not configured (Settings → WhatsApp).');
        }
        $auth = ['Authorization' => 'Bearer ' . $this->s->get('wa_access_token')];
        $base = 'https://graph.facebook.com/' . $this->s->get('wa_api_version', 'v23.0');
        $meta = Http::request('GET', "$base/$mediaId", $auth);
        $url = $meta['json']['url'] ?? null;
        if (!$url) {
            throw new \RuntimeException('Media lookup failed: ' . ($meta['json']['error']['message'] ?? 'no url returned'));
        }
        $res = Http::request('GET', $url, $auth, null, 60);
        if ($res['status'] !== 200 || $res['body'] === '') {
            throw new \RuntimeException('Media download failed (HTTP ' . $res['status'] . ')');
        }
        return ['data' => $res['body'], 'mime' => (string) ($meta['json']['mime_type'] ?? 'application/octet-stream')];
    }

    /**
     * Read-only Graph API check: verifies the access token works and the
     * configured phone-number ID resolves to a registered, connected number.
     * @return array{ok:bool, message:string}
     */
    public function checkConnection(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'Not configured — save Phone number ID and access token under Settings → WhatsApp.'];
        }
        $url = sprintf(
            'https://graph.facebook.com/%s/%s?fields=display_phone_number,verified_name,quality_rating,code_verification_status,name_status',
            $this->s->get('wa_api_version', 'v23.0'),
            $this->s->get('wa_phone_number_id')
        );
        $res = Http::request('GET', $url, ['Authorization' => 'Bearer ' . $this->s->get('wa_access_token')]);
        $j = $res['json'];
        if ($res['status'] >= 200 && $res['status'] < 300 && is_array($j)) {
            $last = \App\Repositories\SettingRepository::lastWebhookAt();
            return ['ok' => true, 'message' => sprintf(
                'Connected: %s (%s) · quality: %s · name status: %s.%s',
                $j['display_phone_number'] ?? '?',
                $j['verified_name'] ?? 'unverified',
                $j['quality_rating'] ?? '?',
                $j['name_status'] ?? '?',
                $last ? ' Last webhook delivery: ' . $last . '.' : ' No webhook delivery received yet — check Meta → Configuration.'
            )];
        }
        $err = $j['error'] ?? [];
        return ['ok' => false, 'message' => 'WhatsApp API error: ' . ($err['message'] ?? $res['error'] ?? ('HTTP ' . $res['status']))];
    }

    public function verifySignature(string $rawBody, ?string $header): bool
    {
        $secret = (string) $this->s->get('wa_app_secret');
        if ($secret === '' || !$header || !str_starts_with($header, 'sha256=')) {
            return false;
        }
        return hash_equals('sha256=' . hash_hmac('sha256', $rawBody, $secret), $header);
    }

    /**
     * Flattens a webhook payload into simple events.
     * @return array{messages: array<int,array>, statuses: array<int,array>}
     */
    public function parse(array $payload): array
    {
        $out = ['messages' => [], 'statuses' => []];
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $v = $change['value'] ?? [];
                $names = [];
                foreach ($v['contacts'] ?? [] as $c) {
                    $names[$c['wa_id'] ?? ''] = $c['profile']['name'] ?? null;
                }
                foreach ($v['messages'] ?? [] as $m) {
                    $type = $m['type'] ?? 'unknown';
                    $media = null;
                    if (in_array($type, ['image', 'video', 'document', 'audio', 'sticker'], true) && !empty($m[$type]['id'])) {
                        $media = [
                            'id' => (string) $m[$type]['id'],
                            'mime' => $m[$type]['mime_type'] ?? null,
                            'filename' => $m['document']['filename'] ?? null,
                        ];
                    }
                    $out['messages'][] = [
                        'wamid' => $m['id'] ?? null,
                        'from' => $m['from'] ?? '',
                        'name' => $names[$m['from'] ?? ''] ?? null,
                        'type' => $type,
                        'body' => $this->messageText($m),
                        'media' => $media,
                        'timestamp' => isset($m['timestamp']) ? date('Y-m-d H:i:s', (int) $m['timestamp']) : null,
                    ];
                }
                foreach ($v['statuses'] ?? [] as $st) {
                    $out['statuses'][] = [
                        'wamid' => $st['id'] ?? null,
                        'status' => $st['status'] ?? null,
                        'error' => $st['errors'][0]['title'] ?? null,
                    ];
                }
            }
        }
        return $out;
    }

    private function messageText(array $m): string
    {
        $type = $m['type'] ?? '';
        return match ($type) {
            'text' => (string) ($m['text']['body'] ?? ''),
            'button' => (string) ($m['button']['text'] ?? ''),
            'interactive' => (string) ($m['interactive']['button_reply']['title'] ?? $m['interactive']['list_reply']['title'] ?? '[Interactive reply]'),
            'image', 'video', 'document', 'audio', 'sticker' => trim((string) ($m[$type]['caption'] ?? '')),
            'location' => '[Location] ' . trim(($m['location']['name'] ?? '') . ' ' . ($m['location']['address'] ?? '')) . ' https://maps.google.com/?q=' . ($m['location']['latitude'] ?? '') . ',' . ($m['location']['longitude'] ?? ''),
            'contacts' => '[Contact card] ' . ($m['contacts'][0]['name']['formatted_name'] ?? ''),
            'reaction' => '[Reacted ' . ($m['reaction']['emoji'] ?? '') . ']',
            default => '[Unsupported message type: ' . $type . ']',
        };
    }
}
