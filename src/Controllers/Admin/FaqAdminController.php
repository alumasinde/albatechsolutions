<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Repositories\FaqRepository;
use App\Repositories\ServiceRepository;

final class FaqAdminController extends Controller
{
    private const RULES = ['question' => 'required|max:255', 'answer' => 'required|max:2000', 'sort_order' => 'int'];

    public function index(): void
    {
        $this->authorize('content.manage');
        $this->view('admin/faqs/index.twig', ['rows' => (new FaqRepository())->adminList(), 'services' => (new ServiceRepository())->forSelect()]);
    }

    public function store(): void
    {
        $this->authorize('content.manage');
        $d = $this->validate(self::RULES, '/admin/faqs');
        (new FaqRepository())->insert($this->clean($d));
        $this->flash('success', 'FAQ added.');
        $this->redirect('/admin/faqs');
    }

    public function update(string $id): void
    {
        $this->authorize('content.manage');
        $d = $this->validate(self::RULES, '/admin/faqs');
        (new FaqRepository())->update((int) $id, $this->clean($d));
        $this->flash('success', 'FAQ saved.');
        $this->redirect('/admin/faqs#faq-' . (int) $id);
    }

    public function destroy(string $id): void
    {
        $this->authorize('content.manage');
        (new FaqRepository())->softDelete((int) $id);
        $this->flash('success', 'FAQ deleted.');
        $this->redirect('/admin/faqs');
    }

    private function clean(array $d): array
    {
        return [
            'service_id' => ($d['service_id'] ?? '') !== '' ? (int) $d['service_id'] : null,
            'question' => $d['question'],
            'answer' => strip_tags($d['answer']),
            'sort_order' => (int) ($d['sort_order'] ?? 0),
            'is_published' => !empty($d['is_published']) ? 1 : 0,
        ];
    }
}
