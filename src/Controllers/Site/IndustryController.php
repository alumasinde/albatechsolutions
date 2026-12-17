<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Response;
use App\Repositories\MediaRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ServiceRepository;
use App\Services\SeoService;

/** /industries and /industries/{slug}, driven by config/industries.php. */
final class IndustryController extends Controller
{
    public static function registry(): array
    {
        static $list = null;
        return $list ??= require BASE_PATH . '/config/industries.php';
    }

    /** Short cards (slug, name, icon, blurb) for hubs, the home page and the footer. */
    public static function cards(): array
    {
        $out = [];
        foreach (self::registry() as $slug => $i) {
            $out[] = ['slug' => $slug, 'name' => $i['name'], 'icon' => $i['icon'], 'blurb' => $i['blurb']];
        }
        return $out;
    }

    public function index(): void
    {
        $seo = new SeoService();
        $this->view('site/industries/index.twig', [
            'seo' => $seo->page(
                '/industries',
                'Industries We Support: Hotels, Property, Retail',
                'IT support and business systems for Kenyan hotels and restaurants, property managers and retail shops: POS, rent tracking, bookings, WhatsApp and backups.',
                [$seo->breadcrumbs(['Home' => '/', 'Industries' => '/industries'])]
            ),
            'industries' => self::cards(),
        ]);
    }

    public function show(string $slug): void
    {
        $industry = self::registry()[$slug] ?? null;
        if (!$industry) {
            Response::abort(404);
        }
        $services = (new ServiceRepository())->publishedBySlugs($industry['services'] ?? []);
        $projects = (new ProjectRepository())->forIndustries($industry['project_industries'] ?? []);
        $faqs = array_map(static fn(array $f) => ['question' => $f[0], 'answer' => $f[1]], $industry['faqs'] ?? []);
        $path = '/industries/' . $slug;
        $seo = new SeoService();
        $this->view('site/industries/show.twig', [
            'seo' => $seo->page($path, $industry['title'], $industry['description'], [
                $seo->breadcrumbs(['Home' => '/', 'Industries' => '/industries', $industry['name'] => $path]),
                $seo->faq($faqs),
            ]),
            'slug' => $slug,
            'industry' => $industry,
            'services' => $services,
            'projects' => $projects,
            'media' => (new MediaRepository())->findMany(array_column($projects, 'image_id')),
            'faqs' => $faqs,
            'others' => array_values(array_filter(self::cards(), static fn($c) => $c['slug'] !== $slug)),
        ]);
    }
}
