<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Repositories\ConversationRepository;
use App\Repositories\MailboxRepository;
use App\Repositories\MessageRepository;
use App\Repositories\SavedReplyRepository;
use App\Repositories\SettingRepository;
use App\Repositories\WaTemplateRepository;
use App\Services\Audit;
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
        $wa = new WhatsAppService();
        $msgRepo = new MessageRepository();
        // Blue ticks for the customer when you open a WhatsApp chat with unread messages
        if ((int) $conv['unread_count'] > 0 && $conv['channel'] === 'whatsapp' && $wa->isConfigured()) {
            $wamid = $msgRepo->lastInboundWamid((int) $id);
            if ($wamid) {
                $wa->markRead($wamid);
            }
        }
        $convRepo->markRead((int) $id);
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
        $lastWa = $msgRepo->lastWhatsAppInboundAt((int) $conv['contact_id']);
        $windowEnds = $lastWa ? strtotime($lastWa) + 24 * 3600 : null;
        $this->view('admin/inbox/show.twig', [
            'conv' => $conv,
            'messages' => $messages,
            'others' => $convRepo->otherForContact((int) $conv['contact_id'], (int) $id),
            'wa_ready' => $wa->isConfigured(),
            'wa_window_open' => $windowEnds !== null && $windowEnds > time(),
            'wa_window_left' => $windowEnds !== null && $windowEnds > time() ? $windowEnds - time() : null,
            'wa_templates' => $wa->isConfigured() ? (new WaTemplateRepository())->usable() : [],
            'saved_replies' => (new SavedReplyRepository())->all(),
            'merge_candidates' => (new \App\Repositories\ContactRepository())->mergeCandidates((int) $conv['contact_id']),
            'has_mailbox' => (bool) (new MailboxRepository())->defaultSender(),
        ]);
    }

    /** Sends an approved WhatsApp template — the only message that works outside the 24-hour window. */
    public function template(string $id): void
    {
        $this->authorize('inbox.reply');
        $values = $this->request->input('params');
        $result = (new InboxService())->sendTemplate((int) $id, (int) $this->request->input('template_id', 0), is_array($values) ? $values : [], (int) Auth::id());
        $this->flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('/admin/inbox/' . $result['conversation_id']);
    }

    /** Re-sends a failed outgoing message (typed reply, media, template or email). */
    public function retryMessage(string $id): void
    {
        $this->authorize('inbox.reply');
        $m = (new MessageRepository())->find((int) $id);
        if (!$m) {
            $this->flash('error', 'Message not found.');
            $this->redirect('/admin/inbox');
        }
        $result = (new InboxService())->retryMessage((int) $id);
        $this->flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect('/admin/inbox/' . (int) $m['conversation_id']);
    }

    /** Folds this conversation's contact into another one (all their chats move over). */
    public function mergeContact(string $id): void
    {
        $this->authorize('inbox.reply');
        $convRepo = new ConversationRepository();
        $conv = $convRepo->find((int) $id);
        $into = (int) $this->request->input('into', 0);
        if (!$conv || !$into || $into === (int) $conv['contact_id']) {
            $this->flash('error', 'Pick a different contact to merge into.');
            $this->redirect("/admin/inbox/$id");
        }
        try {
            (new \App\Repositories\ContactRepository())->mergeInto($into, (int) $conv['contact_id']);
            Audit::log('contact.merge', "contact {$conv['contact_id']} -> $into");
            $this->flash('success', 'Contacts merged — all conversations moved.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Merge failed: ' . $e->getMessage());
        }
        $this->redirect("/admin/inbox/$id");
    }

    public function reply(string $id): void
    {
        $this->authorize('inbox.reply');
        $body = trim((string) $this->request->input('body', ''));
        $file = $this->request->file('attachment');
        if ($body === '' && !$file) {
            $this->flash('error', 'Write a message first.');
            $this->redirect("/admin/inbox/$id");
        }
        $via = in_array($this->request->input('via'), ['auto', 'email', 'whatsapp', 'note'], true) ? $this->request->input('via') : 'auto';
        $result = (new InboxService())->reply((int) $id, mb_substr($body, 0, 4000), (int) Auth::id(), $via, $file);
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
        Audit::log('inbox.delete', "conversation #$id");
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

    /**
     * Polled every ~2s by the open conversation page. Returns only the message
     * bubbles newer than ?after= so the page can append them without a reload.
     * Delivering inbound here counts as "viewed": marks the conversation read
     * and sends the customer a blue tick.
     */
    public function tail(string $id): void
    {
        $this->authorize('inbox.view');
        $convRepo = new ConversationRepository();
        $conv = $convRepo->findWithContact((int) $id);
        if (!$conv) {
            Response::json(['error' => 'Conversation not found.'], 404);
        }
        $after = max(0, (int) $this->request->query('after', 0));
        $msgRepo = new MessageRepository();
        $new = $msgRepo->since((int) $id, $after);

        // Same lazy media retry as show() for files still inside Meta's 30-day window
        $inbox = new InboxService();
        $attempts = 0;
        foreach ($new as $mm) {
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
            $new = $msgRepo->since((int) $id, $after);
        }

        $hasInbound = false;
        foreach ($new as &$mm) {
            $mm['meta_d'] = json_decode((string) ($mm['meta'] ?? ''), true) ?: [];
            $hasInbound = $hasInbound || $mm['direction'] === 'in';
        }
        unset($mm);
        if ($hasInbound) {
            $convRepo->markRead((int) $id);
            $wa = new WhatsAppService();
            if ($conv['channel'] === 'whatsapp' && $wa->isConfigured()) {
                $wamid = $msgRepo->lastInboundWamid((int) $id);
                if ($wamid) {
                    $wa->markRead($wamid);
                }
            }
        }

        $html = '';
        $preview = null;
        foreach ($new as $mm) {
            $html .= \App\Core\View::partial('admin/inbox/_message.twig', ['m' => $mm]);
            if ($mm['direction'] === 'in') {
                $preview = ($conv['contact_name'] ?: 'Customer') . ': ' . mb_substr((string) $mm['body'], 0, 90);
            }
        }
        Response::json([
            'html' => $html,
            'last' => $new ? (int) end($new)['id'] : $after,
            'unread' => $convRepo->unreadTotal(),
            'preview' => $preview,
        ]);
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
        // Whitelist renderable media — anything else (incl. SVG/HTML) downloads as
        // an attachment so it can never execute script in the admin origin.
        $inline = (bool) preg_match('#\A(?:image/(?:jpe?g|png|webp|gif)|audio/(?:ogg|mpeg|mp4|aac|wav|amr|webm)|video/(?:mp4|3gpp|webm))\z#', $mime);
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
