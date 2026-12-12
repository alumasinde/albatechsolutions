<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\GuideRepository;
use App\Repositories\MediaRepository;
use App\Repositories\ServiceRepository;
use App\Services\CatalogService;
use App\Services\SeoService;

final class GuideAdminController extends Controller
{
    private const RULES = [
        'title' => 'required|max:160',
        'slug' => 'slug|max:170',
        'excerpt' => 'required|max:300',
        'meta_title' => 'max:70',
        'meta_description' => 'max:170',
    ];

    public function index(): void
    {
        $this->authorize('content.manage');
        $rows = (new GuideRepository())->adminList();
        foreach ($rows as &$r) {
            $audit = SeoService::audit($r + ['name' => $r['title'], 'summary' => $r['excerpt']]);
            $r['seo_score'] = (int) round(count(array_filter($audit, static fn($a) => $a['ok'])) / count($audit) * 100);
        }
        $this->view('admin/guides/index.twig', ['rows' => $rows]);
    }

    public function create(): void
    {
        $this->authorize('content.manage');
        $this->view('admin/guides/form.twig', ['item' => ['is_published' => 1, 'slug' => (string) $this->request->query('slug', '')], 'service_options' => $this->serviceOptions(), 'image' => null, 'audit' => []]);
    }

    public function store(): void
    {
        $this->authorize('content.manage');
        $data = $this->validate(self::RULES, '/admin/guides/create');
        try {
            $id = (new CatalogService())->saveGuide($data, $this->request->file('image'));
        } catch (\RuntimeException $e) {
            Session::withOld($data, ['image' => $e->getMessage()]);
            $this->flash('error', $e->getMessage());
            $this->redirect('/admin/guides/create');
        }
        $this->flash('success', 'Guide published.');
        $this->redirect("/admin/guides/$id/edit");
    }

    public function edit(string $id): void
    {
        $this->authorize('content.manage');
        $item = (new GuideRepository())->find((int) $id);
        if (!$item) {
            Response::abort(404);
        }
        $media = $item['image_id'] ? ((new MediaRepository())->findMany([$item['image_id']])[$item['image_id']] ?? null) : null;
        $this->view('admin/guides/form.twig', [
            'item' => $item, 'service_options' => $this->serviceOptions(), 'image' => $media,
            'audit' => SeoService::audit($item + ['name' => $item['title'], 'summary' => $item['excerpt']]),
        ]);
    }

    public function update(string $id): void
    {
        $this->authorize('content.manage');
        if (!(new GuideRepository())->find((int) $id)) {
            Response::abort(404);
        }
        $data = $this->validate(self::RULES, "/admin/guides/$id/edit");
        try {
            (new CatalogService())->saveGuide($data, $this->request->file('image'), (int) $id);
        } catch (\RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect("/admin/guides/$id/edit");
        }
        $this->flash('success', 'Saved.');
        $this->redirect("/admin/guides/$id/edit");
    }

    public function destroy(string $id): void
    {
        $this->authorize('content.manage');
        (new GuideRepository())->softDelete((int) $id);
        $this->flash('success', 'Guide deleted. Add a redirect if it had search traffic.');
        $this->redirect('/admin/guides');
    }

    private function serviceOptions(): array
    {
        $opts = ['' => ', None, '];
        foreach ((new ServiceRepository())->forSelect() as $s) {
            $opts[$s['id']] = $s['name'];
        }
        return $opts;
    }
}
