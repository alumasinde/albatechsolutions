<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceCategoryRepository;
use App\Repositories\ServiceRepository;
use App\Services\CatalogService;
use App\Services\SeoService;

final class ServiceAdminController extends Controller
{
    private const RULES = [
        'category' => 'required|max:20',
        'name' => 'required|max:150',
        'h1' => 'max:150',
        'slug' => 'slug|max:160',
        'summary' => 'required|max:300',
        'meta_title' => 'max:70',
        'meta_description' => 'max:170',
        'price_from' => 'money',
        'price_compare' => 'money',
        'sort_order' => 'int',
    ];

    public function index(): void
    {
        $this->authorize('content.manage');
        $cats = (new ServiceCategoryRepository())->options();
        $cat = $this->request->query('category');
        $cat = is_string($cat) && isset($cats[$cat]) ? $cat : null;
        $rows = (new ServiceRepository())->adminList($cat, (string) $this->request->query('q', ''));
        foreach ($rows as &$r) {
            $audit = SeoService::audit($r);
            $r['seo_score'] = (int) round(count(array_filter($audit, static fn($a) => $a['ok'])) / count($audit) * 100);
        }
        $this->view('admin/services/index.twig', ['rows' => $rows, 'category' => $cat, 'categories' => $cats]);
    }

    public function create(): void
    {
        $this->authorize('content.manage');
        $this->view('admin/services/form.twig', ['item' => ['is_published' => 1, 'category' => $this->request->query('category', 'website')], 'audit' => [], 'image' => null, 'categories' => (new ServiceCategoryRepository())->options()]);
    }

    public function store(): void
    {
        $this->authorize('content.manage');
        $data = $this->validate(self::RULES, '/admin/services/create');
        $this->checkCategory($data, '/admin/services/create');
        try {
            $id = (new CatalogService())->saveService($data, $this->request->file('image'));
        } catch (\RuntimeException $e) {
            Session::withOld($data, ['image' => $e->getMessage()]);
            $this->flash('error', $e->getMessage());
            $this->redirect('/admin/services/create');
        }
        $this->flash('success', 'Service created.');
        $this->redirect("/admin/services/$id/edit");
    }

    public function edit(string $id): void
    {
        $this->authorize('content.manage');
        $item = (new ServiceRepository())->find((int) $id);
        if (!$item) {
            Response::abort(404);
        }
        $media = $item['image_id'] ? ((new MediaRepository())->findMany([$item['image_id']])[$item['image_id']] ?? null) : null;
        $this->view('admin/services/form.twig', ['item' => $item, 'audit' => SeoService::audit($item), 'image' => $media, 'categories' => (new ServiceCategoryRepository())->options()]);
    }

    public function update(string $id): void
    {
        $this->authorize('content.manage');
        if (!(new ServiceRepository())->find((int) $id)) {
            Response::abort(404);
        }
        $data = $this->validate(self::RULES, "/admin/services/$id/edit");
        $this->checkCategory($data, "/admin/services/$id/edit");
        try {
            (new CatalogService())->saveService($data, $this->request->file('image'), (int) $id);
        } catch (\RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect("/admin/services/$id/edit");
        }
        $this->flash('success', 'Saved.');
        $this->redirect("/admin/services/$id/edit");
    }

    public function destroy(string $id): void
    {
        $this->authorize('content.manage');
        (new ServiceRepository())->softDelete((int) $id);
        $this->flash('success', 'Service deleted. If the page had Google traffic, add a redirect under Redirects.');
        $this->redirect('/admin/services');
    }

    /** The category must be a row in the service_categories lookup table. */
    private function checkCategory(array $data, string $back): void
    {
        if (!(new ServiceCategoryRepository())->exists((string) ($data['category'] ?? ''))) {
            Session::withOld($data, ['category' => 'Pick a category from the list.']);
            $this->flash('error', 'Please fix the highlighted fields.');
            $this->redirect($back);
        }
    }
}
