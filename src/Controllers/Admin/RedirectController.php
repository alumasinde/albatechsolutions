<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Repositories\RedirectRepository;

final class RedirectController extends Controller
{
    public function index(): void
    {
        $this->authorize('settings.manage');
        $this->view('admin/redirects.twig', ['rows' => (new RedirectRepository())->all()]);
    }

    public function store(): void
    {
        $this->authorize('settings.manage');
        $d = $this->validate(['from_path' => 'required|max:255', 'to_path' => 'required|max:500'], '/admin/redirects');
        $to = trim((string) $d['to_path']);
        if (!str_starts_with($to, '/') && !preg_match('#^https?://#', $to)) {
            $to = '/' . $to;
        }
        (new RedirectRepository())->upsert((string) $d['from_path'], $to, ($d['note'] ?? '') ?: null);
        $this->flash('success', 'Redirect saved. Visitors and Google will be sent there with a permanent (301) redirect.');
        $this->redirect('/admin/redirects');
    }

    public function destroy(string $id): void
    {
        $this->authorize('settings.manage');
        (new RedirectRepository())->delete((int) $id);
        $this->flash('success', 'Redirect removed.');
        $this->redirect('/admin/redirects');
    }
}
