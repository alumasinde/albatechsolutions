<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Repositories\SavedReplyRepository;

/** Ready-made answers (payment details, document checklists) inserted into replies with one click. */
final class SavedReplyController extends Controller
{
    private const RULES = ['title' => 'required|max:80', 'body' => 'required|max:4000', 'sort_order' => 'int'];

    public function index(): void
    {
        $this->authorize('inbox.reply');
        $this->view('admin/saved-replies.twig', ['rows' => (new SavedReplyRepository())->all()]);
    }

    public function store(): void
    {
        $this->authorize('inbox.reply');
        $d = $this->validate(self::RULES, '/admin/saved-replies');
        (new SavedReplyRepository())->insert($this->clean($d));
        $this->flash('success', 'Saved reply added.');
        $this->redirect('/admin/saved-replies');
    }

    public function update(string $id): void
    {
        $this->authorize('inbox.reply');
        $d = $this->validate(self::RULES, '/admin/saved-replies');
        (new SavedReplyRepository())->update((int) $id, $this->clean($d));
        $this->flash('success', 'Saved reply updated.');
        $this->redirect('/admin/saved-replies#reply-' . (int) $id);
    }

    public function destroy(string $id): void
    {
        $this->authorize('inbox.reply');
        (new SavedReplyRepository())->softDelete((int) $id);
        $this->flash('success', 'Saved reply deleted.');
        $this->redirect('/admin/saved-replies');
    }

    private function clean(array $d): array
    {
        return [
            'title' => trim((string) $d['title']),
            'body' => trim(str_replace("\r\n", "\n", (string) $d['body'])),
            'sort_order' => (int) ($d['sort_order'] ?? 100),
        ];
    }
}
