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
        $grouped = ['it' => [], 'system' => [], 'website' => [], 'compliance' => [], 'bundle' => [], 'addon' => []];
        foreach ($all as $s) {
            $grouped[$s['category']][] = $s;
        }
        // Featured projects first, then the rest, for the auto-advancing showcase
        $projectRepo = new ProjectRepository();
        $featured = $projectRepo->published(8, true);
        $ids = array_column($featured, 'id');
        $projects = array_slice([...$featured, ...array_filter($projectRepo->published(12), static fn($p) => !in_array($p['id'], $ids, true))], 0, 8);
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
            'hubs' => ServiceController::hubs(),
            'industries' => IndustryController::cards(),
        ]);
    }
}
