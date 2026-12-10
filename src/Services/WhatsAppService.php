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

    public const WINDOW_CLOSED = 'Not sent: this customer has not messaged your WhatsApp business number in the last 24 hours, so WhatsApp will not deliver a typed reply. Use "Open in WhatsApp" to message them from your phone, or reply by email.';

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
            throw new \RuntimeException(self::WINDOW_CLOSED);
        }
        throw new \RuntimeException('WhatsApp: ' . $msg);
    }

    public function verifyToken(string $token): bool
    {
        $expected = (string) $this->s->get('wa_verify_token');
        return $expected !== '' && hash_equals($expected, $token);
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
                    $out['messages'][] = [
                        'wamid' => $m['id'] ?? null,
                        'from' => $m['from'] ?? '',
                        'name' => $names[$m['from'] ?? ''] ?? null,
                        'type' => $m['type'] ?? 'unknown',
                        'body' => $this->messageText($m),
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
            'image', 'video', 'document' => '[' . ucfirst($type) . ($type === 'document' && !empty($m['document']['filename']) ? ': ' . $m['document']['filename'] : '') . ']' . (!empty($m[$type]['caption']) ? ' ' . $m[$type]['caption'] : '') . ', open WhatsApp to view',
            'audio' => '[Voice note] Open WhatsApp to listen',
            'sticker' => '[Sticker]',
            'location' => '[Location] ' . trim(($m['location']['name'] ?? '') . ' ' . ($m['location']['address'] ?? '')) . ' https://maps.google.com/?q=' . ($m['location']['latitude'] ?? '') . ',' . ($m['location']['longitude'] ?? ''),
            'contacts' => '[Contact card] ' . ($m['contacts'][0]['name']['formatted_name'] ?? ''),
            'reaction' => '[Reacted ' . ($m['reaction']['emoji'] ?? '') . ']',
            default => '[Unsupported message type: ' . $type . ']',
        };
    }
}
