<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\MediaRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ServiceRepository;
use App\Services\CatalogService;

final class WorkAdminController extends Controller
{
    private const RULES = [
        'title' => 'required|max:150',
        'slug' => 'slug|max:160',
        'summary' => 'required|max:300',
        'live_url' => 'url|max:255',
        'meta_title' => 'max:70',
        'meta_description' => 'max:170',
    ];

    public function index(): void
    {
        $this->authorize('content.manage');
        $rows = (new ProjectRepository())->adminList();
        $this->view('admin/work/index.twig', ['rows' => $rows, 'media' => (new MediaRepository())->findMany(array_column($rows, 'image_id'))]);
    }

    public function create(): void
    {
        $this->authorize('content.manage');
        $this->view('admin/work/form.twig', ['item' => ['is_published' => 1], 'service_options' => $this->serviceOptions(), 'image' => null]);
    }

    public function store(): void
    {
        $this->authorize('content.manage');
        $data = $this->validate(self::RULES, '/admin/work/create');
        try {
            $id = (new CatalogService())->saveProject($data, $this->request->file('image'));
        } catch (\RuntimeException $e) {
            Session::withOld($data, ['image' => $e->getMessage()]);
            $this->flash('error', $e->getMessage());
            $this->redirect('/admin/work/create');
        }
        $this->flash('success', 'Project added to your portfolio.');
        $this->redirect("/admin/work/$id/edit");
    }

    public function edit(string $id): void
    {
        $this->authorize('content.manage');
        $item = (new ProjectRepository())->find((int) $id);
        if (!$item) {
            Response::abort(404);
        }
        $media = $item['image_id'] ? ((new MediaRepository())->findMany([$item['image_id']])[$item['image_id']] ?? null) : null;
        $this->view('admin/work/form.twig', ['item' => $item, 'service_options' => $this->serviceOptions(), 'image' => $media]);
    }

    public function update(string $id): void
    {
        $this->authorize('content.manage');
        if (!(new ProjectRepository())->find((int) $id)) {
            Response::abort(404);
        }
        $data = $this->validate(self::RULES, "/admin/work/$id/edit");
        try {
            (new CatalogService())->saveProject($data, $this->request->file('image'), (int) $id);
        } catch (\RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect("/admin/work/$id/edit");
        }
        $this->flash('success', 'Saved.');
        $this->redirect("/admin/work/$id/edit");
    }

    private function serviceOptions(): array
    {
        $opts = ['' => ', None, '];
        foreach ((new ServiceRepository())->forSelect() as $s) {
            $opts[$s['id']] = $s['name'];
        }
        return $opts;
    }

    public function destroy(string $id): void
    {
        $this->authorize('content.manage');
        (new ProjectRepository())->softDelete((int) $id);
        $this->flash('success', 'Project deleted.');
        $this->redirect('/admin/work');
    }
}
