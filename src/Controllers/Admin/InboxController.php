<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Repositories\ConversationRepository;
use App\Repositories\MailboxRepository;
use App\Repositories\MessageRepository;
use App\Repositories\SettingRepository;
use App\Services\InboxService;
use App\Services\WhatsAppService;

final class InboxController extends Controller
{
    public function index(): void
    {
        $this->authorize('inbox.view');
        $filters = [
            'channel' => in_array($this->request->query('channel'), ['web', 'email', 'whatsapp'], true) ? $this->request->query('channel') : null,
            'status' => in_array($this->request->query('status'), ['open', 'pending', 'closed'], true) ? $this->request->query('status') : null,
            'unread' => (bool) $this->request->query('unread'),
            'q' => mb_substr((string) $this->request->query('q', ''), 0, 100),
        ];
        $page = max(1, (int) $this->request->query('page', 1));
        $this->view('admin/inbox/index.twig', [
            'list' => (new ConversationRepository())->list($filters, $page),
            'filters' => $filters,
            'mailboxes' => (new MailboxRepository())->active(),
            'wa_last' => SettingRepository::lastWebhookAt(),
        ]);
    }

    public function show(string $id): void
    {
        $this->authorize('inbox.view');
        $convRepo = new ConversationRepository();
        $conv = $convRepo->findWithContact((int) $id);
        if (!$conv) {
            Response::abort(404);
        }
        $convRepo->markRead((int) $id);
        $msgRepo = new MessageRepository();
        $messages = $msgRepo->forConversation((int) $id);
        // Lazy media retry: webhook-time downloads that failed (or predate the feature)
        // are fetched here while Meta still holds the file (~30 days).
        $inbox = new InboxService();
        $attempts = 0;
        foreach ($messages as $mm) {
            $meta = json_decode((string) ($mm['meta'] ?? ''), true) ?: [];
            if (!empty($meta['media']['id']) && empty($meta['media']['path']) && $attempts < 3) {
                $attempts++;
                try {
                    $inbox->attachMedia((int) $mm['id'], $meta['media']);
                } catch (\Throwable) {
                }
            }
        }
        if ($attempts) {
            $messages = $msgRepo->forConversation((int) $id);
        }
        foreach ($messages as &$mm) {
            $mm['meta_d'] = json_decode((string) ($mm['meta'] ?? ''), true) ?: [];
        }
        unset($mm);
        $hoursSinceInbound = $conv['last_inbound_at'] ? (time() - strtotime($conv['last_inbound_at'])) / 3600 : null;
        $this->view('admin/inbox/show.twig', [
            'conv' => $conv,
            'messages' => $messages,
            'others' => $convRepo->otherForContact((int) $conv['contact_id'], (int) $id),
            'wa_ready' => (new WhatsAppService())->isConfigured(),
            'wa_window_open' => $hoursSinceInbound !== null && $hoursSinceInbound < 24 && $conv['channel'] === 'whatsapp',
            'has_mailbox' => (bool) (new MailboxRepository())->defaultSender(),
        ]);
    }

    public function reply(string $id): void
    {
        $this->authorize('inbox.reply');
        $body = trim((string) $this->request->input('body', ''));
        if ($body === '') {
            $this->flash('error', 'Write a message first.');
            $this->redirect("/admin/inbox/$id");
        }
        $via = in_array($this->request->input('via'), ['auto', 'email', 'whatsapp', 'note'], true) ? $this->request->input('via') : 'auto';
        $result = (new InboxService())->reply((int) $id, mb_substr($body, 0, 4000), (int) Auth::id(), $via);
        if (!empty($this->request->input('close')) && $result['ok']) {
            (new ConversationRepository())->setStatus((int) $id, 'closed');
        }
        $this->flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect("/admin/inbox/$id#reply");
    }

    public function status(string $id): void
    {
        $this->authorize('inbox.reply');
        $status = (string) $this->request->input('status');
        if (in_array($status, ['open', 'pending', 'closed'], true)) {
            (new ConversationRepository())->setStatus((int) $id, $status);
            $this->flash('success', 'Marked as ' . $status . '.');
        }
        $this->redirect($status === 'closed' ? '/admin/inbox' : "/admin/inbox/$id");
    }

    public function destroy(string $id): void
    {
        $this->authorize('inbox.delete');
        (new ConversationRepository())->softDelete((int) $id);
        $this->flash('success', 'Conversation deleted.');
        $this->redirect('/admin/inbox');
    }

    public function fetchMail(): void
    {
        $this->authorize('inbox.view');
        set_time_limit(120);
        $results = (new InboxService())->fetchAllMailboxes();
        if (!$results) {
            $this->flash('error', 'No active mailboxes. Add one under Mailboxes.');
        } else {
            $msg = implode(' · ', array_map(static fn($k, $v) => "$k: $v", array_keys($results), $results));
            $this->flash(str_contains($msg, 'error') ? 'error' : 'success', $msg);
        }
        $this->redirect('/admin/inbox');
    }

    public function unreadCount(): void
    {
        Response::json(['unread' => (new ConversationRepository())->unreadTotal()]);
    }

    /** Streams a stored WhatsApp media file to logged-in staff only. */
    public function media(string $id): void
    {
        $this->authorize('inbox.view');
        $m = (new MessageRepository())->find((int) $id);
        $meta = $m ? (json_decode((string) ($m['meta'] ?? ''), true) ?: []) : [];
        $base = realpath(BASE_PATH . '/storage/whatsapp-media');
        $path = !empty($meta['media']['path']) ? realpath(BASE_PATH . '/storage/' . $meta['media']['path']) : null;
        if (!$path || !$base || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            Response::abort(404);
        }
        $mime = $meta['media']['mime'] ?? 'application/octet-stream';
        $inline = (bool) preg_match('#^(image|audio|video)/#', $mime);
        $name = preg_replace('/[^\w.\-]+/', '_', (string) ($meta['media']['filename'] ?? basename($path))) ?: 'file';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"');
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
    }

    public function checkWhatsApp(): void
    {
        $this->authorize('inbox.view');
        $r = (new WhatsAppService())->checkConnection();
        $this->flash($r['ok'] ? 'success' : 'error', $r['message']);
        $this->redirect('/admin/inbox');
    }
}
