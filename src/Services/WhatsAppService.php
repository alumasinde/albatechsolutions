<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Http;

/** WhatsApp Business Cloud API (Meta). Receive via webhook, reply with text inside the 24-hour window, or with an approved template any time. */
final class WhatsAppService
{
    private SettingsService $s;

    /** Largest file we download from a customer (WhatsApp allows up to 100 MB documents). */
    public const MAX_MEDIA_BYTES = 25 * 1024 * 1024;

    public const WINDOW_CLOSED = 'Not sent: this customer has not messaged your WhatsApp business number in the last 24 hours, so WhatsApp will not deliver a typed reply. Use "Open in WhatsApp" to message them from your phone, or reply by email.';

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

    public function canSyncTemplates(): bool
    {
        return $this->isConfigured() && (bool) $this->s->get('wa_business_account_id');
    }

    /** @return string wamid of the sent message */
    public function sendText(string $to, string $body): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Cloud API is not configured (Settings → WhatsApp).');
        }
        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => preg_replace('/\D+/', '', $to),
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => mb_substr($body, 0, 4096)],
        ]);
    }

    /**
     * Uploads a file to Meta then sends it inside the 24-hour window.
     * @param string $type image|document|audio|video (from InboxService's whitelist)
     * @return string wamid
     */
    public function sendMedia(string $to, string $type, string $absPath, string $mime, string $filename, ?string $caption): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Cloud API is not configured (Settings → WhatsApp).');
        }
        $ch = curl_init($this->graph($this->s->get('wa_phone_number_id') . '/media'));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->s->get('wa_access_token')],
            CURLOPT_POSTFIELDS => ['messaging_product' => 'whatsapp', 'file' => new \CURLFile($absPath, $mime, $filename)],
        ]);
        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $json = json_decode((string) $raw, true);
        $mediaId = $json['id'] ?? null;
        if ($status !== 200 || !$mediaId) {
            throw new \RuntimeException('WhatsApp media upload failed: ' . ($json['error']['message'] ?? 'HTTP ' . $status));
        }
        $part = ['id' => $mediaId];
        if ($type === 'document') {
            $part['filename'] = $filename;
        }
        if ($type !== 'audio' && $caption !== null && $caption !== '') {
            $part['caption'] = mb_substr($caption, 0, 1024);
        }
        return $this->postMessage([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => preg_replace('/\D+/', '', $to),
            'type' => $type,
            $type => $part,
        ]);
    }

    /**
     * Sends an approved template. Works any time, even when the 24-hour window is closed.
     * @param array $template row from wa_templates
     * @param array<string,string> $values placeholder => text, e.g. ['1' => 'Albert'] or ['first_name' => 'Albert']
     * @return string wamid
     */
    public function sendTemplate(string $to, array $template, array $values): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Cloud API is not configured (Settings → WhatsApp).');
        }
        $named = ($template['param_format'] ?? '') === 'NAMED';
        $parameters = [];
        foreach ($template['params'] as $p) {
            $text = self::cleanParam((string) ($values[$p] ?? ''));
            if ($text === '') {
                throw new \RuntimeException('Fill in every template field ({{' . $p . '}}).');
            }
            $parameters[] = $named ? ['type' => 'text', 'parameter_name' => $p, 'text' => $text] : ['type' => 'text', 'text' => $text];
        }
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => preg_replace('/\D+/', '', $to),
            'type' => 'template',
            'template' => ['name' => $template['name'], 'language' => ['code' => $template['language']]],
        ];
        if ($parameters) {
            $payload['template']['components'] = [['type' => 'body', 'parameters' => $parameters]];
        }
        return $this->postMessage($payload);
    }

    /** The template text with the customer's values filled in, for the inbox history. */
    public static function renderTemplate(array $template, array $values): string
    {
        $fill = static fn(string $t) => preg_replace_callback('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', static fn($m) => self::cleanParam((string) ($values[$m[1]] ?? $m[0])), $t);
        return trim(implode("\n\n", array_filter([
            $template['header_text'] ? '*' . $fill((string) $template['header_text']) . '*' : null,
            $fill((string) $template['body_text']),
            $template['footer_text'] ? '_' . $template['footer_text'] . '_' : null,
        ])));
    }

    /** WhatsApp rejects template values with new lines, tabs or more than 4 spaces in a row. */
    private static function cleanParam(string $v): string
    {
        return mb_substr(trim(preg_replace(['/[\r\n\t]+/', '/ {4,}/'], [' ', '   '], $v) ?? ''), 0, 1000);
    }

    /** Blue ticks: tells the customer you've read their message. Never throws. */
    public function markRead(string $wamid): void
    {
        if (!$this->isConfigured()) {
            return;
        }
        try {
            Http::request('POST', $this->graph($this->s->get('wa_phone_number_id') . '/messages'), $this->auth(), [
                'messaging_product' => 'whatsapp',
                'status' => 'read',
                'message_id' => $wamid,
            ], 5);
        } catch (\Throwable) {
            // not important enough to bother the user
        }
    }

    /**
     * Downloads a webhook-referenced media file. Two Graph calls: media-ID →
     * temporary URL, then the URL itself (Bearer-authenticated).
     * @return array{bytes:string, mime:string, size:int}
     */
    public function downloadMedia(string $mediaId): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Cloud API is not configured.');
        }
        $info = Http::request('GET', $this->graph(rawurlencode($mediaId)), $this->auth(), null, 15);
        $url = $info['json']['url'] ?? null;
        if (!$url || $info['status'] >= 300) {
            throw new \RuntimeException('WhatsApp media lookup failed: ' . ($info['json']['error']['message'] ?? $info['error'] ?? 'HTTP ' . $info['status']) . '. Media expires 30 days after it was sent.');
        }
        $size = (int) ($info['json']['file_size'] ?? 0);
        if ($size > self::MAX_MEDIA_BYTES) {
            throw new \RuntimeException('File is larger than 25 MB. Ask the customer to email it instead.');
        }
        if (!str_starts_with((string) parse_url($url, PHP_URL_SCHEME), 'https')) {
            throw new \RuntimeException('Unexpected media URL from Meta.');
        }
        // Meta's media host refuses requests without a User-Agent
        $file = Http::request('GET', $url, $this->auth() + ['Accept' => '*/*', 'User-Agent' => 'AlbaTech-Inbox/1.0'], null, 60);
        if ($file['status'] !== 200 || $file['body'] === '') {
            throw new \RuntimeException('WhatsApp media download failed (HTTP ' . $file['status'] . ').');
        }
        if (strlen($file['body']) > self::MAX_MEDIA_BYTES) {
            throw new \RuntimeException('File is larger than 25 MB.');
        }
        return ['bytes' => $file['body'], 'mime' => strtolower((string) ($info['json']['mime_type'] ?? 'application/octet-stream')), 'size' => strlen($file['body'])];
    }

    /**
     * Reads every template from WhatsApp Manager.
     * @return array<int,array> rows ready for WaTemplateRepository::replaceAll()
     */
    public function fetchTemplates(): array
    {
        if (!$this->canSyncTemplates()) {
            throw new \RuntimeException('Add your WhatsApp Business Account ID in Settings → WhatsApp first.');
        }
        $url = $this->graph(rawurlencode((string) $this->s->get('wa_business_account_id')) . '/message_templates?fields=id,name,language,status,category,components,parameter_format&limit=100');
        $out = [];
        for ($page = 0; $url && $page < 20; $page++) {
            $res = Http::request('GET', $url, $this->auth(), null, 20);
            if ($res['status'] !== 200 || !isset($res['json']['data'])) {
                throw new \RuntimeException('Could not read templates from Meta: ' . ($res['json']['error']['message'] ?? $res['error'] ?? 'HTTP ' . $res['status']));
            }
            foreach ($res['json']['data'] as $t) {
                $out[] = self::normalizeTemplate($t);
            }
            $next = $res['json']['paging']['next'] ?? null;
            $url = is_string($next) && str_starts_with($next, 'https://graph.facebook.com/') ? $next : null;
        }
        return $out;
    }

    /** Turns Meta's template JSON into one row, and notes why a template can't be sent from the inbox. */
    public static function normalizeTemplate(array $t): array
    {
        $header = $body = $footer = null;
        $reasons = [];
        foreach ($t['components'] ?? [] as $c) {
            $type = strtoupper((string) ($c['type'] ?? ''));
            if ($type === 'HEADER') {
                if (strtoupper((string) ($c['format'] ?? 'TEXT')) !== 'TEXT') {
                    $f = strtolower((string) $c['format']);
                    $reasons[] = (in_array($f[0] ?? '', ['a', 'e', 'i', 'o', 'u'], true) ? 'has an ' : 'has a ') . $f . ' header';
                } elseif (preg_match('/\{\{/', (string) ($c['text'] ?? ''))) {
                    $reasons[] = 'has a variable in the header';
                } else {
                    $header = (string) ($c['text'] ?? '');
                }
            } elseif ($type === 'BODY') {
                $body = (string) ($c['text'] ?? '');
            } elseif ($type === 'FOOTER') {
                $footer = (string) ($c['text'] ?? '');
            } elseif ($type === 'BUTTONS') {
                foreach ($c['buttons'] ?? [] as $b) {
                    $bt = strtoupper((string) ($b['type'] ?? ''));
                    if (($bt === 'URL' && str_contains((string) ($b['url'] ?? ''), '{{')) || in_array($bt, ['COPY_CODE', 'OTP', 'FLOW', 'CATALOG', 'MPM'], true)) {
                        $reasons[] = 'has a ' . strtolower(str_replace('_', ' ', $bt)) . ' button that needs a value';
                    }
                }
            } elseif (in_array($type, ['CAROUSEL', 'LIMITED_TIME_OFFER'], true)) {
                $reasons[] = 'is a ' . strtolower(str_replace('_', ' ', $type)) . ' template';
            }
        }
        preg_match_all('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', (string) $body, $m);
        $params = array_values(array_unique($m[1]));
        $format = strtoupper((string) ($t['parameter_format'] ?? ''));
        if ($format === '') {
            $format = $params && !ctype_digit($params[0]) ? 'NAMED' : 'POSITIONAL';
        }
        if ($format === 'POSITIONAL') {
            usort($params, static fn($a, $b) => (int) $a <=> (int) $b);
        }
        return [
            'meta_id' => isset($t['id']) ? (string) $t['id'] : null,
            'name' => (string) ($t['name'] ?? ''),
            'language' => (string) ($t['language'] ?? 'en_US'),
            'category' => isset($t['category']) ? strtoupper((string) $t['category']) : null,
            'status' => strtoupper((string) ($t['status'] ?? 'UNKNOWN')),
            'param_format' => $format,
            'header_text' => $header,
            'body_text' => (string) $body,
            'footer_text' => $footer,
            'params' => $params,
            'unsupported_reason' => $reasons ? ucfirst(implode(', ', array_unique($reasons))) : null,
        ];
    }

    /** @return string wamid */
    private function postMessage(array $payload): string
    {
        $res = Http::request('POST', $this->graph($this->s->get('wa_phone_number_id') . '/messages'), $this->auth(), $payload);
        $wamid = $res['json']['messages'][0]['id'] ?? null;
        if ($res['status'] >= 200 && $res['status'] < 300 && $wamid) {
            return $wamid;
        }
        $err = $res['json']['error'] ?? [];
        $code = (int) ($err['code'] ?? 0);
        $msg = $err['error_data']['details'] ?? $err['message'] ?? $res['error'] ?? ('HTTP ' . $res['status']);
        if ($code === 131047) {
            throw new \RuntimeException(self::WINDOW_CLOSED);
        }
        if (in_array($code, [131026, 131030, 131042, 131049, 131050, 132000, 132001, 132012], true)) {
            throw new \RuntimeException(str_replace('Not delivered:', 'Not sent:', (string) self::statusError($err)));
        }
        throw new \RuntimeException('WhatsApp: ' . $msg);
    }

    /**
     * Read-only Graph API check: verifies the access token works and the
     * configured phone-number ID resolves to a registered, connected number.
     * @return array{ok:bool, message:string}
     */
    public function checkConnection(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'Not configured, save Phone number ID and access token under Settings → WhatsApp.'];
        }
        $url = $this->graph(rawurlencode((string) $this->s->get('wa_phone_number_id')) . '?fields=display_phone_number,verified_name,quality_rating,code_verification_status,name_status');
        $res = Http::request('GET', $url, $this->auth());
        $j = $res['json'];
        if ($res['status'] >= 200 && $res['status'] < 300 && is_array($j)) {
            $last = \App\Repositories\SettingRepository::lastWebhookAt();
            return ['ok' => true, 'message' => sprintf(
                'Connected: %s (%s) · quality: %s · name status: %s.%s',
                $j['display_phone_number'] ?? '?',
                $j['verified_name'] ?? 'unverified',
                $j['quality_rating'] ?? '?',
                $j['name_status'] ?? '?',
                $last ? ' Last webhook delivery: ' . $last . '.' : ' No webhook delivery received yet, check Meta → Configuration.'
            )];
        }
        $err = $j['error'] ?? [];
        return ['ok' => false, 'message' => 'WhatsApp API error: ' . ($err['message'] ?? $res['error'] ?? ('HTTP ' . $res['status']))];
    }

    private function graph(string $path): string
    {
        return 'https://graph.facebook.com/' . $this->s->get('wa_api_version', 'v23.0') . '/' . ltrim($path, '/');
    }

    private function auth(): array
    {
        return ['Authorization' => 'Bearer ' . $this->s->get('wa_access_token')];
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
                if (($change['field'] ?? 'messages') !== 'messages') {
                    continue;
                }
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
                            'mime' => isset($m[$type]['mime_type']) ? strtolower(explode(';', (string) $m[$type]['mime_type'])[0]) : null,
                            'filename' => isset($m[$type]['filename']) ? mb_substr(basename((string) $m[$type]['filename']), 0, 255) : null,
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
                        'error' => self::statusError($st['errors'][0] ?? null),
                    ];
                }
            }
        }
        return $out;
    }

    /** Meta reports delivery failures later, on the status webhook. Turn them into plain words. */
    private static function statusError(?array $e): ?string
    {
        if (!$e) {
            return null;
        }
        $code = (int) ($e['code'] ?? 0);
        return match ($code) {
            131047 => 'Not delivered: the customer has not messaged your WhatsApp number in the last 24 hours. Use "Open in WhatsApp" or email.',
            131026 => 'Not delivered: this number is not on WhatsApp, or has not accepted WhatsApp\'s latest terms.',
            131049 => 'Not delivered: WhatsApp held it back to protect the customer from too many business messages. Try again later or use email.',
            131042 => 'Not delivered: there is a payment problem on your Meta business account (template messages are billed). Check WhatsApp Manager → Payment settings.',
            131050 => 'Not delivered: the customer has chosen not to receive marketing messages from businesses. Use a utility template or email.',
            132000, 132012 => 'Not delivered: the template values don\'t match the template. Sync templates and try again.',
            132001 => 'Not delivered: that template does not exist in this language anymore. Sync templates and try again.',
            131030 => 'Not delivered: your Meta app is in development mode and this number is not on its allowed recipient list.',
            default => trim('Not delivered: ' . ($e['error_data']['details'] ?? $e['message'] ?? $e['title'] ?? 'WhatsApp error') . ($code ? " ($code)" : '')),
        };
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
