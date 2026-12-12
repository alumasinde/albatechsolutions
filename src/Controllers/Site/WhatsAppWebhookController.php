<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Log;
use App\Core\Response;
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
            Log::write('whatsapp', $wa->hasAppSecret()
                ? 'Rejected webhook: signature mismatch (check App Secret in Settings matches Meta App settings → Basic)'
                : 'Rejected webhook: App Secret is empty — save it under Settings → WhatsApp or deliveries can never be accepted');
            Response::text('Invalid signature', 'text/plain', 401);
        }
        try {
            (new \App\Repositories\SettingRepository())->set('wa_last_webhook_at', date('Y-m-d H:i:s'));
        } catch (\Throwable) {
            // Non-critical — never let a bookkeeping write block message processing
        }
        $payload = json_decode($raw, true);
        if (is_array($payload)) {
            try {
                (new InboxService())->handleWhatsAppPayload($payload);
            } catch (\Throwable $e) {
                // 500 → Meta retries the delivery (wamid dedup keeps retries safe); 200 here would lose the message forever.
                Log::write('whatsapp', 'Webhook processing failed: ' . $e->getMessage());
                Response::text('Processing failed', 'text/plain', 500);
            }
        } else {
            Log::write('whatsapp', 'Signed webhook body was not valid JSON');
        }
        Response::text('OK');
    }
}
