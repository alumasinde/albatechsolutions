<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;
use App\Core\Log;
use App\Core\Phone;
use App\Repositories\ContactRepository;
use App\Repositories\ConversationRepository;
use App\Repositories\MailboxRepository;
use App\Repositories\MessageRepository;
use App\Repositories\WaTemplateRepository;
use App\Services\Mail\ImapClient;
use App\Services\Mail\MimeParser;
use App\Services\Mail\SmtpClient;

/** One inbox for website enquiries, email (any IMAP mailbox incl. Gmail) and WhatsApp. */
final class InboxService
{
    private ContactRepository $contacts;
    private ConversationRepository $conversations;
    private MessageRepository $messages;
    private MailboxRepository $mailboxes;

    private const FIRST_SYNC_DAYS = 7;
    private const MAX_PER_RUN = 50;
    private const AUTO_REPLY_GAP_HOURS = 12;

    public function __construct()
    {
        $this->contacts = new ContactRepository();
        $this->conversations = new ConversationRepository();
        $this->messages = new MessageRepository();
        $this->mailboxes = new MailboxRepository();
    }

    /**
     * Stores an inbound message, creating contact + conversation as needed.
     * @return int|null conversation id (null when it was a duplicate)
     */
    public function recordInbound(string $channel, array $contact, string $body, array $opts = []): ?int
    {
        $externalId = $opts['external_id'] ?? null;
        if ($externalId && $this->messages->externalExists($externalId)) {
            return null;
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $contactId = $this->contacts->resolve($contact['name'] ?? null, $contact['email'] ?? null, $contact['phone'] ?? null);
            $conversationId = $opts['conversation_id'] ?? null;
            if (!$conversationId && $channel !== 'web') {
                $open = $this->conversations->findOpenFor($contactId, $channel, $opts['mailbox_id'] ?? null);
                $conversationId = $open['id'] ?? null;
            }
            $isNew = false;
            if (!$conversationId) {
                $isNew = true;
                $conversationId = $this->conversations->insert([
                    'contact_id' => $contactId,
                    'channel' => $channel,
                    'mailbox_id' => $opts['mailbox_id'] ?? null,
                    'subject' => isset($opts['subject']) ? mb_substr($opts['subject'], 0, 255) : null,
                    'topic' => isset($opts['topic']) ? mb_substr($opts['topic'], 0, 100) : null,
                ]);
            }
            $msg = [
                'conversation_id' => $conversationId,
                'direction' => 'in',
                'body' => mb_substr($body !== '' ? $body : '(empty message)', 0, 60000),
                'body_html' => $opts['body_html'] ?? null,
                'external_id' => $externalId,
                'status' => 'received',
                'meta' => isset($opts['meta']) ? json_encode($opts['meta']) : null,
            ];
            if (!empty($opts['created_at'])) {
                $msg['created_at'] = $opts['created_at'];
            }
            $this->messages->insert($msg);
            $this->conversations->touchInbound((int) $conversationId);
            $db->commit();
            // The API number can't be opened in the WhatsApp app, so alert the team by email
            // whenever a new WhatsApp chat starts (follow-ups in the same chat don't re-alert).
            if ($isNew && $channel === 'whatsapp') {
                $who = trim(($contact['name'] ?? '') . ' ' . \App\Core\Phone::pretty($contact['phone'] ?? null));
                $this->notifyTeam(
                    'New WhatsApp chat from ' . ($who ?: 'a customer'),
                    "$who wrote on WhatsApp:\n\n" . mb_substr($body, 0, 1000) . "\n\nReply here (within 24 hours): " . rtrim((string) \App\Core\Env::get('APP_URL'), '/') . "/admin/inbox/$conversationId"
                );
            }
            return (int) $conversationId;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /** Website contact form. Also emails a notification if a sender mailbox + notify address exist. */
    public function webEnquiry(string $name, string $phone, ?string $email, string $topic, string $message, array $meta = []): int
    {
        $name = trim(preg_replace('/[\r\n\t\0]+/', ' ', $name) ?? '');
        $msisdn = Phone::normalize($phone) ?? Phone::digits($phone);
        $body = $message !== '' ? $message : "Requested a call back about: $topic";
        $id = (int) $this->recordInbound('web', ['name' => $name, 'phone' => $msisdn, 'email' => $email ?: null], $body, [
            'subject' => "Website enquiry: $topic",
            'topic' => $topic,
            'meta' => $meta,
        ]);
        $this->notifyTeam("New enquiry from $name — $topic", "Name: $name\nPhone: " . Phone::pretty($msisdn) . "\nEmail: " . ($email ?: '-') . "\nTopic: $topic\n\n$body\n\nOpen in admin: " . rtrim((string) \App\Core\Env::get('APP_URL'), '/') . "/admin/inbox/$id");
        $this->notifyAdminWhatsApp(['name' => $name, 'phone' => $msisdn], "Website enquiry — $topic\n$body", $id);
        return $id;
    }

    private function notifyTeam(string $subject, string $text): void
    {
        $to = SettingsService::instance()->get('notify_email');
        $sender = $this->mailboxes->defaultSender();
        if (!$to || !$sender) {
            return;
        }
        try {
            $this->smtpFor($sender)->send([
                'from_email' => $sender['email'], 'from_name' => SettingsService::instance()->get('site_name', 'Website'),
                'to' => $to, 'subject' => $subject, 'text' => $text,
            ]);
        } catch (\Throwable $e) {
            Log::write('mail', 'Notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Pings the admin's personal WhatsApp when a message lands in the inbox.
     * Free-form text while the admin number's own 24h window is open (free);
     * otherwise the approved template picked in Settings (Meta bills per send).
     */
    private function notifyAdminWhatsApp(array $contact, string $body, int $conversationId): void
    {
        $s = SettingsService::instance();
        $to = Phone::normalize((string) $s->get('notify_whatsapp', '')) ?? '';
        if ($to === '' || $to === (string) ($contact['phone'] ?? '')) {
            return; // unset, or the sender IS the admin number
        }
        $wa = new WhatsAppService();
        if (!$wa->isConfigured()) {
            return;
        }
        $who = trim(($contact['name'] ?? '') . ' ' . Phone::pretty($contact['phone'] ?? null)) ?: 'A customer';
        $preview = mb_substr(trim($body), 0, 300);
        try {
            $owner = $this->contacts->findByPhone($to);
            if ($owner && $this->whatsAppWindowOpen((int) $owner['id'])) {
                $wa->sendText($to, "🔔 New message — " . $s->get('site_name', 'AlbaTech') . " inbox\n$who:\n$preview\n\nReply in the inbox: " . rtrim((string) \App\Core\Env::get('APP_URL'), '/') . "/admin/inbox/$conversationId");
            } elseif (($tpl = (new WaTemplateRepository())->find((int) $s->get('notify_wa_template'))) !== null) {
                // Named variables ({{name}}, {{phone}}, {{message}}) map by meaning;
                // anything unrecognized (incl. positional {{1}} {{2}} {{3}}) falls
                // back to name → phone → preview in declaration order.
                $byName = [
                    'name' => (string) ($contact['name'] ?? ''), 'customer' => (string) ($contact['name'] ?? ''),
                    'sender' => (string) ($contact['name'] ?? ''), 'first_name' => strtok((string) ($contact['name'] ?? ''), ' ') ?: '',
                    'phone' => (string) ($contact['phone'] ?? ''), 'number' => (string) ($contact['phone'] ?? ''),
                    'wa_id' => (string) ($contact['phone'] ?? ''), 'msisdn' => (string) ($contact['phone'] ?? ''),
                    'message' => $preview, 'preview' => $preview, 'body' => $preview, 'text' => $preview, 'topic' => $preview,
                ];
                $positional = [(string) ($contact['name'] ?? ''), (string) ($contact['phone'] ?? ''), $preview];
                $values = [];
                foreach ($tpl['params'] as $i => $p) {
                    $values[$p] = $byName[mb_strtolower($p)] ?? ($positional[$i] ?? $preview);
                }
                $wa->sendTemplate($to, $tpl, $values);
            } else {
                Log::write('whatsapp', "Admin WhatsApp notify skipped for #$conversationId — your window is closed and no notification template is picked (Settings → Notifications)");
                return;
            }
            Log::write('whatsapp', "Admin notified on WhatsApp for conversation #$conversationId");
        } catch (\Throwable $e) {
            Log::write('whatsapp', "Admin WhatsApp notification failed for conversation #$conversationId: " . $e->getMessage());
        }
    }

    /**
     * Sends a reply on the conversation's channel.
     * @param string $via 'auto' | 'email' | 'whatsapp' | 'note'
     * @param ?array $file a $_FILES-style upload (WhatsApp only)
     * @return array{ok:bool, message:string}
     */
    public function reply(int $conversationId, string $body, int $userId, string $via = 'auto', ?array $file = null): array
    {
        $conv = $this->conversations->findWithContact($conversationId);
        if (!$conv) {
            return ['ok' => false, 'message' => 'Conversation not found.'];
        }
        if ($via === 'auto') {
            $via = match ($conv['channel']) {
                'whatsapp' => 'whatsapp',
                'email' => 'email',
                default => $conv['contact_email'] && $this->mailboxes->defaultSender() ? 'email'
                    : ($this->whatsAppWindowOpen((int) $conv['contact_id']) ? 'whatsapp' : 'note'),
            };
        }

        $externalId = null;
        $status = 'sent';
        $error = null;
        $meta = ['via' => $via];
        try {
            if ($via === 'note') {
                $status = 'read';
            } elseif ($via === 'whatsapp') {
                if (!$conv['contact_phone']) {
                    throw new \RuntimeException('This contact has no phone number.');
                }
                if (!$this->whatsAppWindowOpen((int) $conv['contact_id'])) {
                    throw new \RuntimeException(WhatsAppService::WINDOW_CLOSED);
                }
                if ($file) {
                    $meta['media'] = $this->storeOutboundMedia($file);
                    $externalId = (new WhatsAppService())->sendMedia(
                        $conv['contact_phone'], $meta['media']['wa_type'], BASE_PATH . '/storage/' . $meta['media']['path'],
                        $meta['media']['mime'], $meta['media']['filename'], $body !== '' ? $body : null
                    );
                } else {
                    $externalId = (new WhatsAppService())->sendText($conv['contact_phone'], $body);
                }
            } else {
                if ($file) {
                    throw new \RuntimeException('Email replies can\'t carry attachments here — send the file on WhatsApp or attach it from your mail app.');
                }
                $externalId = $this->deliverEmail($conv, $body);
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = $e->getMessage();
            Log::write('inbox', "Reply failed on #$conversationId via $via: $error");
        }

        $this->messages->insert([
            'conversation_id' => $conversationId,
            'direction' => $via === 'note' ? 'note' : 'out',
            'body' => $body,
            'external_id' => $externalId,
            'status' => $status,
            'error' => $error ? mb_substr($error, 0, 500) : null,
            'meta' => json_encode($meta),
            'sent_by' => $userId,
        ]);
        if ($status !== 'failed' && $via !== 'note') {
            $this->conversations->touchOutbound($conversationId);
        }
        return $status === 'failed'
            ? ['ok' => false, 'message' => $error ?? 'Sending failed.']
            : ['ok' => true, 'message' => $via === 'note' ? 'Note saved.' : 'Reply sent by ' . ($via === 'whatsapp' ? 'WhatsApp.' : 'email.')];
    }

    /** Whitelisted upload types → WhatsApp media kind (16 MB cap covers all of them). */
    private const OUT_MIME_TO_WA = [
        'image/jpeg' => 'image', 'image/png' => 'image', 'image/webp' => 'image', 'image/gif' => 'image',
        'audio/ogg' => 'audio', 'audio/mpeg' => 'audio', 'audio/mp4' => 'audio', 'audio/aac' => 'audio',
        'audio/wav' => 'audio', 'audio/amr' => 'audio', 'audio/opus' => 'audio',
        'video/mp4' => 'video', 'video/3gpp' => 'video',
        'application/pdf' => 'document', 'application/msword' => 'document',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'document',
        'application/vnd.ms-excel' => 'document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'document',
        'application/vnd.ms-powerpoint' => 'document',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'document',
        'text/plain' => 'document', 'text/csv' => 'document',
    ];
    private const OUT_MEDIA_MAX = 16 * 1024 * 1024;

    /** Validates an upload and stores it in storage/whatsapp-media/out/ for display + retries. */
    private function storeOutboundMedia(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('The file did not upload — try again.');
        }
        if (($file['size'] ?? 0) === 0 || ($file['size'] ?? 0) > self::OUT_MEDIA_MAX) {
            throw new \RuntimeException('Files up to 16 MB can be sent on WhatsApp.');
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            throw new \RuntimeException('Invalid upload.');
        }
        $mime = strtolower((string) strtok((string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp), ';'));
        $waType = self::OUT_MIME_TO_WA[$mime] ?? null;
        if (!$waType) {
            throw new \RuntimeException('That file type can\'t be sent on WhatsApp. Try a JPG, PNG, PDF, MP3 or MP4.');
        }
        $name = mb_substr(preg_replace('/[^\w.\- ]+/', '_', basename((string) $file['name'])) ?: 'file', 0, 255);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $ext = preg_match('/^[a-z0-9]{1,8}$/', $ext) ? $ext : 'bin';
        $rel = 'whatsapp-media/out/' . date('Y/m') . '/' . bin2hex(random_bytes(8)) . '.' . $ext;
        $abs = BASE_PATH . '/storage/' . $rel;
        if (!is_dir(dirname($abs))) {
            mkdir(dirname($abs), 0775, true);
        }
        if (!move_uploaded_file($tmp, $abs)) {
            throw new \RuntimeException('Could not store the uploaded file.');
        }
        return ['path' => $rel, 'mime' => $mime, 'size' => (int) $file['size'], 'filename' => $name, 'wa_type' => $waType];
    }

    /** Shared SMTP delivery for reply() and retryMessage(). @return string Message-ID */
    private function deliverEmail(array $conv, string $body): string
    {
        if (!$conv['contact_email']) {
            throw new \RuntimeException('This contact has no email address.');
        }
        $mailbox = $conv['mailbox_id'] ? $this->mailboxes->find((int) $conv['mailbox_id']) : null;
        $mailbox ??= $this->mailboxes->defaultSender();
        if (!$mailbox) {
            throw new \RuntimeException('Add a mailbox under Inbox → Mailboxes to send email.');
        }
        $refs = array_reverse($this->messages->lastExternalIds((int) $conv['id']));
        $refs = array_values(array_filter($refs, static fn($r) => str_contains($r, '@')));
        $subject = (string) ($conv['subject'] ?: 'Your enquiry');
        if (!preg_match('/^re:/i', $subject)) {
            $subject = 'Re: ' . $subject;
        }
        return $this->smtpFor($mailbox)->send([
            'from_email' => $mailbox['email'],
            'from_name' => SettingsService::instance()->get('site_name', 'AlbaTech Solutions'),
            'to' => $conv['contact_email'],
            'to_name' => $conv['contact_name'],
            'subject' => $subject,
            'text' => $body,
            'in_reply_to' => $refs ? end($refs) : null,
            'references' => $refs,
        ]);
    }

    /**
     * Re-sends a failed outgoing message in place — typed WhatsApp/media reply,
     * stored template (by template_id + values) or email.
     * @return array{ok:bool, message:string}
     */
    public function retryMessage(int $messageId): array
    {
        $m = $this->messages->find($messageId);
        if (!$m || $m['direction'] !== 'out' || $m['status'] !== 'failed') {
            return ['ok' => false, 'message' => 'Only a failed outgoing message can be resent.'];
        }
        $conv = $this->conversations->findWithContact((int) $m['conversation_id']);
        if (!$conv) {
            return ['ok' => false, 'message' => 'Conversation not found.'];
        }
        $meta = json_decode((string) ($m['meta'] ?? ''), true) ?: [];
        $via = (string) ($meta['via'] ?? $conv['channel']);
        $externalId = null;
        $status = 'sent';
        $error = null;
        try {
            if (!empty($meta['template_id'])) {
                if (!$conv['contact_phone']) {
                    throw new \RuntimeException('This contact has no phone number.');
                }
                $template = (new WaTemplateRepository())->find((int) $meta['template_id']);
                if (!$template || $template['status'] !== 'APPROVED') {
                    throw new \RuntimeException('That template is no longer usable — sync templates and send it again from the form.');
                }
                $externalId = (new WhatsAppService())->sendTemplate((string) $conv['contact_phone'], $template, (array) ($meta['template_values'] ?? []));
            } elseif ($via === 'whatsapp') {
                if (!$conv['contact_phone']) {
                    throw new \RuntimeException('This contact has no phone number.');
                }
                if (!$this->whatsAppWindowOpen((int) $conv['contact_id'])) {
                    throw new \RuntimeException(WhatsAppService::WINDOW_CLOSED);
                }
                $wa = new WhatsAppService();
                $media = $meta['media'] ?? null;
                if (!empty($media['path']) && !empty($media['wa_type']) && is_file(BASE_PATH . '/storage/' . $media['path'])) {
                    $externalId = $wa->sendMedia((string) $conv['contact_phone'], (string) $media['wa_type'], BASE_PATH . '/storage/' . $media['path'], (string) $media['mime'], (string) ($media['filename'] ?? 'file'), $m['body'] !== '' ? (string) $m['body'] : null);
                } else {
                    $externalId = $wa->sendText((string) $conv['contact_phone'], (string) $m['body']);
                }
            } elseif ($via === 'email') {
                $externalId = $this->deliverEmail($conv, (string) $m['body']);
            } else {
                throw new \RuntimeException('This message type cannot be resent.');
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = $e->getMessage();
            Log::write('inbox', "Retry failed on message #$messageId: $error");
        }
        $this->messages->retried((int) $m['id'], $externalId, $status, $error ? mb_substr($error, 0, 500) : null);
        if ($status === 'sent') {
            $this->conversations->touchOutbound((int) $m['conversation_id']);
        }
        return $status === 'failed'
            ? ['ok' => false, 'message' => (string) $error]
            : ['ok' => true, 'message' => 'Resent.'];
    }

    public function handleWhatsAppPayload(array $payload): void
    {
        $wa = new WhatsAppService();
        $events = $wa->parse($payload);
        foreach ($events['messages'] as $m) {
            if (!$m['wamid'] || !$m['from']) {
                continue;
            }
            $phone = Phone::normalize($m['from']) ?? Phone::digits($m['from']);
            $body = $m['body'] !== '' ? $m['body'] : ($m['media'] ? '[' . ucfirst($m['type']) . ']' : '');
            $conversationId = $this->recordInbound('whatsapp', ['name' => $m['name'], 'phone' => $phone], $body, [
                'external_id' => $m['wamid'],
                'subject' => 'WhatsApp chat',
                'meta' => ['type' => $m['type'], 'media' => $m['media']],
                'created_at' => $m['timestamp'],
            ]);
            Log::write('whatsapp', $conversationId
                ? "WhatsApp in from $phone ($m[type]) → conversation #$conversationId"
                : "Duplicate WhatsApp delivery ignored ({$m['wamid']})");
            if (!empty($m['media']['id'])) {
                $row = $this->messages->findByExternal($m['wamid']);
                $meta = $row ? (json_decode((string) $row['meta'], true) ?: []) : [];
                if ($row && empty($meta['media']['path'])) {
                    try {
                        $this->attachMedia((int) $row['id'], $m['media']);
                    } catch (\Throwable $e) {
                        Log::write('whatsapp', "Media download failed ({$m['wamid']}): " . $e->getMessage());
                    }
                }
            }
            if ($conversationId !== null && $m['type'] !== 'reaction') {
                // Ping the admin's WhatsApp — at most once per conversation per
                // 10 minutes so a burst of messages doesn't spam (or bill) them.
                if ($this->messages->recentInboundCount((int) $conversationId, 600) <= 1) {
                    $this->notifyAdminWhatsApp(['name' => $m['name'], 'phone' => $phone], $body, (int) $conversationId);
                }
            }
            if ($conversationId !== null && $m['type'] !== 'reaction'
                && time() - ($m['timestamp'] ? strtotime($m['timestamp']) : time()) < 15 * 60) {
                try {
                    $this->maybeAutoReply((int) $conversationId);
                } catch (\Throwable $e) {
                    Log::write('whatsapp', "Auto-reply failed on conversation #$conversationId: " . $e->getMessage());
                }
            }
        }
        foreach ($events['statuses'] as $s) {
            if ($s['wamid'] && in_array($s['status'], ['sent', 'delivered', 'read', 'failed'], true)) {
                $this->messages->updateStatusByExternal($s['wamid'], $s['status'], $s['error']);
            }
        }
        if (!$events['messages'] && !$events['statuses']) {
            Log::write('whatsapp', 'Webhook accepted but contained no messages or statuses (Meta test event or non-message field)');
        }
    }

    /**
     * Downloads a webhook-referenced WhatsApp media file into storage/whatsapp-media/
     * and records its path in messages.meta. Served to admins via /admin/media/{id}.
     */
    public function attachMedia(int $messageId, array $media): bool
    {
        if (empty($media['id'])) {
            return false;
        }
        $dl = (new WhatsAppService())->downloadMedia((string) $media['id']);
        $mime = strtolower(strtok((string) $dl['mime'], ';') ?: 'application/octet-stream');
        $ext = [
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
            'audio/ogg' => 'ogg', 'audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'audio/aac' => 'aac', 'audio/amr' => 'amr', 'audio/wav' => 'wav',
            'video/mp4' => 'mp4', 'video/3gpp' => '3gp',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.ms-powerpoint' => 'ppt', 'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'text/plain' => 'txt', 'text/csv' => 'csv',
        ][$mime] ?? null;
        if (!$ext && !empty($media['filename'])) {
            $e = strtolower((string) pathinfo((string) $media['filename'], PATHINFO_EXTENSION));
            $ext = preg_match('/^[a-z0-9]{1,8}$/', $e) ? $e : null;
        }
        $rel = 'whatsapp-media/' . date('Y/m') . '/' . sha1((string) $media['id']) . '.' . ($ext ?: 'bin');
        $abs = BASE_PATH . '/storage/' . $rel;
        if (!is_dir(dirname($abs))) {
            mkdir(dirname($abs), 0775, true);
        }
        file_put_contents($abs, $dl['bytes']);
        $this->messages->updateMeta($messageId, ['media' => [
            'path' => $rel,
            'mime' => $mime,
            'size' => $dl['size'],
            'status' => 'stored',
        ]]);
        Log::write('whatsapp', "Media stored for message #$messageId ($mime, {$dl['size']} bytes)");
        return true;
    }

    /** True while a customer's WhatsApp conversation can still receive a typed reply (24-hour window). */
    public function whatsAppWindowOpen(int $contactId): bool
    {
        $at = $this->messages->lastWhatsAppInboundAt($contactId);
        return $at !== null && (time() - strtotime($at)) < 24 * 3600;
    }

    /** Opening hours from Settings → Auto-reply, in the server's timezone. */
    public static function isBusinessOpen(?int $time = null): bool
    {
        $s = SettingsService::instance();
        $time ??= time();
        $days = array_filter(array_map('intval', explode(',', (string) $s->get('hours_days', '1,2,3,4,5,6'))));
        if (!in_array((int) date('N', $time), $days, true)) {
            return false;
        }
        $now = date('H:i', $time);
        $open = (string) $s->get('hours_open', '08:00');
        $close = (string) $s->get('hours_close', '19:00');
        return $open <= $close ? ($now >= $open && $now < $close) : ($now >= $open || $now < $close);
    }

    /** Sends the out-of-hours auto-reply once per customer per AUTO_REPLY_GAP_HOURS. */
    public function maybeAutoReply(int $conversationId): bool
    {
        $s = SettingsService::instance();
        if ($s->get('auto_reply_enabled') !== '1' || self::isBusinessOpen()) {
            return false;
        }
        $conv = $this->conversations->findWithContact($conversationId);
        if (!$conv || $conv['channel'] !== 'whatsapp' || !$conv['contact_phone']) {
            return false;
        }
        $last = $this->contacts->lastAutoReplyAt((int) $conv['contact_id']);
        if ($last && time() - strtotime($last) < self::AUTO_REPLY_GAP_HOURS * 3600) {
            return false;
        }
        $text = strtr((string) $s->get('auto_reply_message', ''), [
            '{first_name}' => explode(' ', trim((string) $conv['contact_name']))[0] ?: 'there',
            '{name}' => trim((string) $conv['contact_name']) ?: 'there',
            '{business}' => (string) $s->get('site_name', ''),
            '{hours}' => (string) $s->get('business_hours', ''),
        ]);
        if (trim($text) === '') {
            return false;
        }
        $this->contacts->markAutoReplied((int) $conv['contact_id']); // before sending, so a retry storm can't double-send
        $externalId = null;
        $status = 'sent';
        $error = null;
        try {
            $externalId = (new WhatsAppService())->sendText((string) $conv['contact_phone'], $text);
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = mb_substr($e->getMessage(), 0, 500);
        }
        $this->messages->insert([
            'conversation_id' => $conversationId,
            'direction' => 'out',
            'body' => $text,
            'external_id' => $externalId,
            'status' => $status,
            'error' => $error,
            'meta' => json_encode(['via' => 'whatsapp', 'auto' => true]),
        ]);
        return $status === 'sent';
    }

    /**
     * Sends an approved WhatsApp template — the only message that works outside
     * the 24-hour window. @return array{ok:bool, message:string, conversation_id:int}
     */
    public function sendTemplate(int $conversationId, int $templateId, array $values, int $userId): array
    {
        $conv = $this->conversations->findWithContact($conversationId);
        $template = (new WaTemplateRepository())->find($templateId);
        if (!$conv || !$conv['contact_phone']) {
            return ['ok' => false, 'message' => 'This contact has no phone number.', 'conversation_id' => $conversationId];
        }
        if (!$template || $template['status'] !== 'APPROVED' || $template['unsupported_reason']) {
            return ['ok' => false, 'message' => 'That template can\'t be sent from the inbox. Sync templates and pick an approved one.', 'conversation_id' => $conversationId];
        }
        $values = array_map(static fn($v) => trim((string) $v), array_intersect_key($values, array_flip($template['params'])));
        foreach ($template['params'] as $p) {
            if (($values[$p] ?? '') === '') {
                return ['ok' => false, 'message' => 'Fill in every template field ({{' . $p . '}}) before sending.', 'conversation_id' => $conversationId];
            }
        }
        $body = WhatsAppService::renderTemplate($template, $values);

        // The customer's reply arrives in their WhatsApp chat, so the template goes there too.
        $sourceId = $conversationId;
        if ($conv['channel'] !== 'whatsapp') {
            $wa = $this->conversations->findOpenFor((int) $conv['contact_id'], 'whatsapp');
            $conversationId = $wa ? (int) $wa['id'] : $this->conversations->insert([
                'contact_id' => (int) $conv['contact_id'],
                'channel' => 'whatsapp',
                'subject' => 'WhatsApp chat',
                'topic' => $conv['topic'],
            ]);
        }
        $externalId = null;
        $status = 'sent';
        $error = null;
        try {
            $externalId = (new WhatsAppService())->sendTemplate((string) $conv['contact_phone'], $template, $values);
        } catch (\Throwable $e) {
            $status = 'failed';
            $error = $e->getMessage();
            Log::write('inbox', "Template failed on #$conversationId: $error");
        }
        $this->messages->insert([
            'conversation_id' => $conversationId,
            'direction' => 'out',
            'body' => $body,
            'external_id' => $externalId,
            'status' => $status,
            'error' => $error ? mb_substr($error, 0, 500) : null,
            'meta' => json_encode(['via' => 'whatsapp', 'template' => $template['name'], 'template_id' => (int) $template['id'], 'template_values' => $values]),
            'sent_by' => $userId,
        ]);
        if ($status === 'failed') {
            return ['ok' => false, 'message' => (string) $error, 'conversation_id' => $conversationId];
        }
        $this->conversations->touchOutbound($conversationId);
        if ($sourceId !== $conversationId) {
            $this->messages->insert([
                'conversation_id' => $sourceId,
                'direction' => 'note',
                'body' => "WhatsApp template \"{$template['name']}\" sent. The chat continues in conversation #$conversationId.",
                'status' => 'read',
                'meta' => json_encode(['via' => 'note', 'link' => $conversationId]),
                'sent_by' => $userId,
            ]);
            $this->conversations->setStatus($sourceId, 'pending');
        }
        return ['ok' => true, 'message' => 'Template sent. When the customer replies on WhatsApp, you can chat normally from here.', 'conversation_id' => $conversationId];
    }

    /** @return array<string,string> mailbox label => result */
    public function fetchAllMailboxes(): array
    {
        $results = [];
        foreach ($this->mailboxes->active() as $mb) {
            try {
                $n = $this->fetchMailbox($mb);
                $results[$mb['label']] = "$n new";
            } catch (\Throwable $e) {
                $results[$mb['label']] = 'error: ' . $e->getMessage();
            }
        }
        return $results;
    }

    /** @return int number of new messages imported */
    public function fetchMailbox(array $mb): int
    {
        $imap = new ImapClient();
        $lastUid = (int) $mb['last_uid'];
        $validity = $mb['uid_validity'] !== null ? (int) $mb['uid_validity'] : null;
        $imported = 0;
        try {
            $imap->connect($mb['imap_host'], (int) $mb['imap_port'], $mb['imap_encryption']);
            $imap->login($mb['username'], Crypto::decrypt($mb['password_enc']));
            $currentValidity = $imap->select($mb['imap_folder'] ?: 'INBOX');
            if ($validity !== null && $currentValidity !== null && $validity !== $currentValidity) {
                $lastUid = 0; // mailbox was rebuilt; resync recent mail (duplicates are skipped by Message-ID)
            }
            $validity = $currentValidity;

            $uids = $lastUid > 0
                ? $imap->uidSearch('UID ' . ($lastUid + 1) . ':*')
                : $imap->uidSearch('SINCE ' . date('j-M-Y', strtotime('-' . self::FIRST_SYNC_DAYS . ' days')));
            $uids = array_values(array_filter($uids, static fn($u) => $u > $lastUid));
            sort($uids);
            $uids = array_slice($uids, 0, self::MAX_PER_RUN);

            foreach ($uids as $uid) {
                $raw = $imap->fetchRaw($uid);
                $lastUid = max($lastUid, $uid);
                if ($raw === null) {
                    continue;
                }
                if ($this->importEmail($mb, $raw)) {
                    $imported++;
                }
            }
            $imap->logout();
            $this->mailboxes->recordSync((int) $mb['id'], $lastUid, $validity, null);
        } catch (\Throwable $e) {
            $this->mailboxes->recordSync((int) $mb['id'], $lastUid, $validity, $e->getMessage());
            Log::write('mail', "Fetch failed for {$mb['email']}: " . $e->getMessage());
            throw $e;
        }
        return $imported;
    }

    private function importEmail(array $mb, string $raw): bool
    {
        $mail = MimeParser::parse($raw);
        $fromEmail = $mail['reply_to'] ?: $mail['from_email'];
        if (!$fromEmail || $mail['is_automated'] || $this->mailboxes->isOwnAddress($mail['from_email'] ?? '')) {
            return false;
        }
        $externalId = $mail['message_id'] ?: ('nomid-' . sha1($raw));
        $conversationId = $this->messages->conversationIdForExternal(array_merge([$mail['in_reply_to']], $mail['references']));
        $body = $mail['visible_text'];
        if ($mail['attachments']) {
            $body .= "\n\n📎 Attachments: " . implode(', ', array_slice($mail['attachments'], 0, 5)) . ' (open in your mail app to download)';
        }
        return $this->recordInbound('email', ['name' => $mail['from_name'], 'email' => $fromEmail], mb_substr($body, 0, 60000), [
            'external_id' => mb_substr($externalId, 0, 255),
            'mailbox_id' => (int) $mb['id'],
            'subject' => $mail['subject'],
            'conversation_id' => $conversationId,
            'body_html' => $mail['html'] !== '' ? mb_substr($mail['html'], 0, 500000) : null,
        ]) !== null;
    }

    /** Verifies IMAP and SMTP credentials. @return string[] problems (empty = all good) */
    public function testMailbox(array $mb): array
    {
        $problems = [];
        try {
            $imap = new ImapClient();
            $imap->connect($mb['imap_host'], (int) $mb['imap_port'], $mb['imap_encryption']);
            $imap->login($mb['username'], Crypto::decrypt($mb['password_enc']));
            $imap->select($mb['imap_folder'] ?: 'INBOX');
            $imap->logout();
        } catch (\Throwable $e) {
            $problems[] = 'Receiving (IMAP): ' . $e->getMessage();
        }
        try {
            $this->smtpFor($mb)->test();
        } catch (\Throwable $e) {
            $problems[] = 'Sending (SMTP): ' . $e->getMessage();
        }
        return $problems;
    }

    private function smtpFor(array $mb): SmtpClient
    {
        return new SmtpClient($mb['smtp_host'], (int) $mb['smtp_port'], $mb['smtp_encryption'], $mb['username'], Crypto::decrypt($mb['password_enc']));
    }
}
