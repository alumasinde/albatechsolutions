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
            Log::write('whatsapp', 'Rejected webhook: bad signature (check App Secret in Settings)');
            Response::text('Invalid signature', 'text/plain', 401);
        }
        $payload = json_decode($raw, true);
        if (is_array($payload)) {
            try {
                (new InboxService())->handleWhatsAppPayload($payload);
            } catch (\Throwable $e) {
                Log::write('whatsapp', 'Webhook processing failed: ' . $e->getMessage());
            }
        }
        // Always 200 quickly so Meta doesn't retry and disable the webhook
        Response::text('OK');
    }
}
