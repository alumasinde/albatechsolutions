<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Repositories\FaqRepository;
use App\Repositories\MediaRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ServiceRepository;
use App\Services\SeoService;

final class HomeController extends Controller
{
    public function index(): void
    {
        $services = new ServiceRepository();
        $all = $services->published();
        $grouped = ['website' => [], 'system' => [], 'compliance' => [], 'bundle' => [], 'addon' => []];
        foreach ($all as $s) {
            $grouped[$s['category']][] = $s;
        }
        $projects = (new ProjectRepository())->published(3, true) ?: (new ProjectRepository())->published(3);
        $media = (new MediaRepository())->findMany(array_column($projects, 'image_id'));
        $faqs = (new FaqRepository())->published();

        $seo = (new SeoService())->page('/', null, null, [
            (new SeoService())->faq($faqs),
            ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'AlbaTech Solutions', 'url' => rtrim((string) \App\Core\Env::get('APP_URL'), '/') . '/'],
        ]);

        $this->view('site/home.twig', [
            'seo' => $seo,
            'services' => $grouped,
            'bundle' => $grouped['bundle'][0] ?? null,
            'projects' => $projects,
            'media' => $media,
            'faqs' => $faqs,
        ]);
    }
}
