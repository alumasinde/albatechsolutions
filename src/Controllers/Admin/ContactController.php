<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Repositories\ContactRepository;
use App\Repositories\ConversationRepository;

/** Your contact book: everyone who ever messaged, emailed or filled in the site form. */
final class ContactController extends Controller
{
    public function index(): void
    {
        $this->authorize('inbox.view');
        $q = mb_substr((string) $this->request->query('q', ''), 0, 100);
        $page = max(1, (int) $this->request->query('page', 1));
        $this->view('admin/contacts.twig', [
            'list' => (new ContactRepository())->list(['q' => $q], $page),
            'q' => $q,
        ]);
    }

    /** Save a new contact (or enrich an existing one — deduped by phone/email). */
    public function store(): void
    {
        $this->authorize('inbox.reply');
        $name = mb_substr(trim((string) $this->request->input('name', '')), 0, 150);
        $phone = \App\Core\Phone::normalize((string) $this->request->input('phone', '')) ?? \App\Core\Phone::digits((string) $this->request->input('phone', ''));
        $email = mb_substr(strtolower(trim((string) $this->request->input('email', ''))), 0, 190);
        if ($name === '' || (!$phone && !$email)) {
            $this->flash('error', 'Give at least a name and either a phone number or an email.');
            $this->redirect('/admin/contacts');
        }
        (new ContactRepository())->resolve($name ?: null, $email ?: null, $phone ?: null);
        $this->flash('success', 'Contact saved.');
        $this->redirect('/admin/contacts');
    }

    /** "Message a new number": resolve the number, then open/start the WhatsApp chat. */
    public function chat(): void
    {
        $this->authorize('inbox.reply');
        $phone = \App\Core\Phone::normalize((string) $this->request->input('phone', '')) ?? \App\Core\Phone::digits((string) $this->request->input('phone', ''));
        if (!$phone) {
            $this->flash('error', 'Enter a phone number — e.g. 0792 159 806 or +254792159806.');
            $this->redirect('/admin/contacts');
        }
        $name = mb_substr(trim((string) $this->request->input('name', '')), 0, 150);
        $contactId = (new ContactRepository())->resolve($name ?: null, null, $phone);
        $this->openWhatsAppChat($contactId);
    }

    /** WhatsApp-style "new chat": opens (or starts) this contact's WhatsApp conversation. */
    public function whatsapp(string $id): void
    {
        $this->authorize('inbox.reply');
        $contact = (new ContactRepository())->find((int) $id);
        if (!$contact || !$contact['phone']) {
            $this->flash('error', 'That contact has no phone number.');
            $this->redirect('/admin/contacts');
        }
        $this->openWhatsAppChat((int) $id);
    }

    private function openWhatsAppChat(int $contactId): void
    {
        $convs = new ConversationRepository();
        $wa = $convs->latestFor($contactId, 'whatsapp');
        if ($wa) {
            if ($wa['status'] === 'closed') {
                $convs->setStatus((int) $wa['id'], 'open');
            }
            $convId = (int) $wa['id'];
        } else {
            $convId = $convs->insert([
                'contact_id' => $contactId,
                'channel' => 'whatsapp',
                'subject' => 'WhatsApp chat',
            ]);
        }
        $this->redirect("/admin/inbox/$convId");
    }
}
