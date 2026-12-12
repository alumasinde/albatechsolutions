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

    /** WhatsApp-style "new chat": opens (or starts) this contact's WhatsApp conversation. */
    public function whatsapp(string $id): void
    {
        $this->authorize('inbox.reply');
        $contact = (new ContactRepository())->find((int) $id);
        if (!$contact || !$contact['phone']) {
            $this->flash('error', 'That contact has no phone number.');
            $this->redirect('/admin/contacts');
        }
        $convs = new ConversationRepository();
        $wa = $convs->latestFor((int) $id, 'whatsapp');
        if ($wa) {
            if ($wa['status'] === 'closed') {
                $convs->setStatus((int) $wa['id'], 'open');
            }
            $convId = (int) $wa['id'];
        } else {
            $convId = $convs->insert([
                'contact_id' => (int) $id,
                'channel' => 'whatsapp',
                'subject' => 'WhatsApp chat',
            ]);
        }
        $this->redirect("/admin/inbox/$convId");
    }
}
