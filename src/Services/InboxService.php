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
     * Sends a reply on the conversation's channel.
     * @param string $via 'auto' | 'email' | 'whatsapp' | 'note'
     * @return array{ok:bool, message:string}
     */
    public function reply(int $conversationId, string $body, int $userId, string $via = 'auto'): array
    {
        $conv = $this->conversations->findWithContact($conversationId);
        if (!$conv) {
            return ['ok' => false, 'message' => 'Conversation not found.'];
        }
        if ($via === 'auto') {
            $via = match ($conv['channel']) {
                'whatsapp' => 'whatsapp',
                'email' => 'email',
                default => $conv['contact_email'] && $this->mailboxes->defaultSender() ? 'email' : 'whatsapp',
            };
        }

        $externalId = null;
        $status = 'sent';
        $error = null;
        try {
            if ($via === 'note') {
                $status = 'read';
            } elseif ($via === 'whatsapp') {
                if (!$conv['contact_phone']) {
                    throw new \RuntimeException('This contact has no phone number.');
                }
                $externalId = (new WhatsAppService())->sendText($conv['contact_phone'], $body);
            } else {
                if (!$conv['contact_email']) {
                    throw new \RuntimeException('This contact has no email address.');
                }
                $mailbox = $conv['mailbox_id'] ? $this->mailboxes->find((int) $conv['mailbox_id']) : null;
                $mailbox ??= $this->mailboxes->defaultSender();
                if (!$mailbox) {
                    throw new \RuntimeException('Add a mailbox under Inbox → Mailboxes to send email.');
                }
                $refs = array_reverse($this->messages->lastExternalIds($conversationId));
                $refs = array_values(array_filter($refs, static fn($r) => str_contains($r, '@')));
                $subject = (string) ($conv['subject'] ?: 'Your enquiry');
                if (!preg_match('/^re:/i', $subject)) {
                    $subject = 'Re: ' . $subject;
                }
                $externalId = $this->smtpFor($mailbox)->send([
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
            'meta' => json_encode(['via' => $via]),
            'sent_by' => $userId,
        ]);
        if ($status !== 'failed' && $via !== 'note') {
            $this->conversations->touchOutbound($conversationId);
        }
        return $status === 'failed'
            ? ['ok' => false, 'message' => $error ?? 'Sending failed.']
            : ['ok' => true, 'message' => $via === 'note' ? 'Note saved.' : 'Reply sent by ' . ($via === 'whatsapp' ? 'WhatsApp.' : 'email.')];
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
        file_put_contents($abs, $dl['data']);
        $this->messages->updateMeta($messageId, ['media' => [
            'path' => $rel,
            'mime' => $mime,
            'size' => strlen($dl['data']),
            'status' => 'stored',
        ]]);
        Log::write('whatsapp', "Media stored for message #$messageId ($mime, " . strlen($dl['data']) . ' bytes)');
        return true;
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
