<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Log;
use App\Core\Response;
use App\Repositories\SettingRepository;
use App\Services\InboxService;
use App\Services\WhatsAppService;

final class WhatsAppWebhookController extends Controller
{
    /** Meta calls this once when you save the webhook URL. */
    public function verify(): void
    {
        $mode = $_GET['hub_mode'] ?? '';
        $token = $_GET['hub_verify_token'] ?? '';
        $challenge = $_GET['hub_challenge'] ?? '';
        if ($mode === 'subscribe' && (new WhatsAppService())->verifyToken((string) $token)) {
            Response::text((string) $challenge);
        }
        Response::text('Forbidden', 'text/plain', 403);
    }

    public function receive(): void
    {
        $raw = $this->request->body();
        $wa = new WhatsAppService();
        if (!$wa->verifySignature($raw, $this->request->header('X-Hub-Signature-256'))) {
            Log::write('whatsapp', 'Rejected webhook: bad signature (check App Secret in Settings)');
            Response::text('Invalid signature', 'text/plain', 401);
        }
        (new SettingRepository())->set('wa_last_webhook_at', date('Y-m-d H:i:s'));
        $payload = json_decode($raw, true);
        $inbox = new InboxService();
        if (is_array($payload)) {
            try {
                $inbox->handleWhatsAppPayload($payload);
            } catch (\Throwable $e) {
                Log::write('whatsapp', 'Webhook processing failed: ' . $e->getMessage());
            }
        }
        // Answer Meta straight away (slow answers make it retry and eventually disable the webhook),
        // then download media and send any auto-reply.
        http_response_code(200);
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Length: 2');
        header('Connection: close');
        echo 'OK';
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } else {
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }
        ignore_user_abort(true);
        set_time_limit(120);
        $inbox->runDeferred();
        exit;
    }
}
