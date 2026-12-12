<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Crypto;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\MailboxRepository;
use App\Services\Audit;
use App\Services\InboxService;

final class MailboxController extends Controller
{
    private const RULES = [
        'label' => 'required|max:100',
        'email' => 'required|email|max:190',
        'imap_host' => 'required|max:190',
        'imap_port' => 'required|int',
        'imap_encryption' => 'required|in:ssl,tls,none',
        'smtp_host' => 'required|max:190',
        'smtp_port' => 'required|int',
        'smtp_encryption' => 'required|in:ssl,tls,none',
        'username' => 'required|max:190',
    ];

    /** Presets so adding Gmail is one click. */
    public const PRESETS = [
        'gmail' => ['label' => 'Gmail / Google Workspace', 'imap_host' => 'imap.gmail.com', 'imap_port' => 993, 'imap_encryption' => 'ssl', 'smtp_host' => 'smtp.gmail.com', 'smtp_port' => 465, 'smtp_encryption' => 'ssl'],
        'cpanel' => ['label' => 'cPanel / hosting email', 'imap_host' => 'mail.albatechsolutions.co.ke', 'imap_port' => 993, 'imap_encryption' => 'ssl', 'smtp_host' => 'mail.albatechsolutions.co.ke', 'smtp_port' => 465, 'smtp_encryption' => 'ssl'],
        'zoho' => ['label' => 'Zoho Mail', 'imap_host' => 'imap.zoho.com', 'imap_port' => 993, 'imap_encryption' => 'ssl', 'smtp_host' => 'smtp.zoho.com', 'smtp_port' => 465, 'smtp_encryption' => 'ssl'],
        'outlook' => ['label' => 'Outlook / Microsoft 365', 'imap_host' => 'outlook.office365.com', 'imap_port' => 993, 'imap_encryption' => 'ssl', 'smtp_host' => 'smtp.office365.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls'],
    ];

    public function index(): void
    {
        $this->authorize('mailboxes.manage');
        $this->view('admin/mailboxes/index.twig', ['rows' => (new MailboxRepository())->all()]);
    }

    public function create(): void
    {
        $this->authorize('mailboxes.manage');
        $preset = self::PRESETS[$this->request->query('preset', 'gmail')] ?? self::PRESETS['gmail'];
        $this->view('admin/mailboxes/form.twig', ['item' => $preset + ['is_active' => 1, 'imap_folder' => 'INBOX'], 'presets' => self::PRESETS]);
    }

    public function store(): void
    {
        $this->authorize('mailboxes.manage');
        $data = $this->validate(self::RULES, '/admin/mailboxes/create');
        if (empty($_POST['password'])) {
            Session::withOld($data, ['password' => 'Password / App Password is required.']);
            $this->redirect('/admin/mailboxes/create');
        }
        $repo = new MailboxRepository();
        $id = $repo->insert($this->clean($data) + ['password_enc' => Crypto::encrypt((string) $_POST['password'])]);
        $this->afterSave($repo, $id, $data);
        Audit::log('mailbox.create', $data['email'] ?? "mailbox #$id");
        $problems = (new InboxService())->testMailbox($repo->find($id));
        $this->flash($problems ? 'error' : 'success', $problems ? 'Saved, but the connection test failed: ' . implode(' | ', $problems) : 'Mailbox connected. New email will appear in the inbox.');
        $this->redirect('/admin/mailboxes');
    }

    public function edit(string $id): void
    {
        $this->authorize('mailboxes.manage');
        $item = (new MailboxRepository())->find((int) $id);
        if (!$item) {
            Response::abort(404);
        }
        unset($item['password_enc']);
        $this->view('admin/mailboxes/form.twig', ['item' => $item, 'presets' => self::PRESETS]);
    }

    public function update(string $id): void
    {
        $this->authorize('mailboxes.manage');
        $repo = new MailboxRepository();
        if (!$repo->find((int) $id)) {
            Response::abort(404);
        }
        $data = $this->validate(self::RULES, "/admin/mailboxes/$id/edit");
        $patch = $this->clean($data);
        if (!empty($_POST['password'])) {
            $patch['password_enc'] = Crypto::encrypt((string) $_POST['password']);
        }
        $repo->update((int) $id, $patch);
        $this->afterSave($repo, (int) $id, $data);
        Audit::log('mailbox.update', $data['email'] ?? "mailbox #$id");
        $this->flash('success', 'Mailbox saved.');
        $this->redirect('/admin/mailboxes');
    }

    public function test(string $id): void
    {
        $this->authorize('mailboxes.manage');
        $mb = (new MailboxRepository())->find((int) $id);
        if (!$mb) {
            Response::abort(404);
        }
        $problems = (new InboxService())->testMailbox($mb);
        $this->flash($problems ? 'error' : 'success', $problems ? implode(' | ', $problems) : 'Receiving and sending both work.');
        $this->redirect('/admin/mailboxes');
    }

    public function destroy(string $id): void
    {
        $this->authorize('mailboxes.manage');
        (new MailboxRepository())->softDelete((int) $id);
        Audit::log('mailbox.delete', "mailbox #$id");
        $this->flash('success', 'Mailbox removed. Existing conversations are kept.');
        $this->redirect('/admin/mailboxes');
    }

    private function clean(array $d): array
    {
        return [
            'label' => $d['label'],
            'email' => strtolower($d['email']),
            'imap_host' => $d['imap_host'],
            'imap_port' => (int) $d['imap_port'],
            'imap_encryption' => $d['imap_encryption'],
            'imap_folder' => ($d['imap_folder'] ?? '') ?: 'INBOX',
            'smtp_host' => $d['smtp_host'],
            'smtp_port' => (int) $d['smtp_port'],
            'smtp_encryption' => $d['smtp_encryption'],
            'username' => $d['username'],
            'is_active' => !empty($d['is_active']) ? 1 : 0,
            'is_default_sender' => !empty($d['is_default_sender']) ? 1 : 0,
        ];
    }

    private function afterSave(MailboxRepository $repo, int $id, array $data): void
    {
        if (!empty($data['is_default_sender'])) {
            $repo->clearDefaultSender($id);
        }
    }
}
