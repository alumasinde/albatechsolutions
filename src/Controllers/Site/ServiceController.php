<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Response;
use App\Repositories\FaqRepository;
use App\Repositories\GuideRepository;
use App\Repositories\MediaRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ServiceRepository;
use App\Services\SeoService;

final class ServiceController extends Controller
{
    /** Category landing pages: each targets one search intent. */
    private const CATEGORIES = [
        'website' => [
            'path' => '/website-design',
            'title' => 'Website Design in Kenya: Fast, Mobile-First Websites',
            'h1' => 'Website design in Kenya that brings you customers',
            'intro' => 'Landing pages, business websites and online shops with M-Pesa checkout, built to load fast on mobile data, rank on Google and turn visitors into WhatsApp enquiries. Clear KES prices, live previews, and you own everything.',
            'description' => 'Professional website design in Kenya: mobile-first business websites, landing pages and online shops with M-Pesa and WhatsApp. Nairobi-based, serving all of Kenya.',
            'eyebrow' => 'Website design',
        ],
        'system' => [
            'path' => '/business-systems',
            'title' => 'Business Systems in Kenya: Booking, Rental & POS with M-Pesa',
            'h1' => 'Business systems that run your operations for you',
            'intro' => 'Booking systems, rental management, POS and custom tools built for how Kenyan businesses actually work, with M-Pesa STK Push, WhatsApp and SMS alerts, and simple reports built in.',
            'description' => 'Booking systems, rental management software, POS and custom business systems for Kenyan SMEs. M-Pesa STK Push, WhatsApp alerts and reports built in. Request a demo.',
            'eyebrow' => 'Business systems',
        ],
        'compliance' => [
            'path' => '/kra-services',
            'title' => 'KRA, eTIMS & Business Registration Services in Kenya',
            'h1' => 'KRA, eTIMS and business registration, sorted from your phone',
            'intro' => 'KRA returns filing, KRA PIN registration, eTIMS setup, business name registration, company annual returns and eCitizen applications. Fixed fees, M-Pesa payment, confirmations sent to you on WhatsApp.',
            'description' => 'Fixed-fee KRA returns filing, KRA PIN, eTIMS registration, business name registration and eCitizen help in Kenya. Send details on WhatsApp, pay by M-Pesa, get confirmation.',
            'eyebrow' => 'KRA & registration',
        ],
    ];

    public function index(): void
    {
        $repo = new ServiceRepository();
        $seo = new SeoService();
        $this->view('site/services/index.twig', [
            'seo' => $seo->page('/services', 'All Services & Prices: Websites, Systems, KRA Help', 'Every AlbaTech service with clear KES prices: website design, online shops, booking and rental systems, POS, KRA returns, eTIMS and business registration in Kenya.', [
                $seo->breadcrumbs(['Home' => '/', 'Services' => '/services']),
            ]),
            'groups' => [
                ['key' => 'website', 'meta' => self::CATEGORIES['website'], 'items' => $repo->published('website')],
                ['key' => 'system', 'meta' => self::CATEGORIES['system'], 'items' => $repo->published('system')],
                ['key' => 'compliance', 'meta' => self::CATEGORIES['compliance'], 'items' => $repo->published('compliance')],
            ],
            'bundle' => $repo->published('bundle')[0] ?? null,
            'addons' => $repo->published('addon'),
        ]);
    }

    public function websites(): void
    {
        $this->category('website');
    }

    public function systems(): void
    {
        $this->category('system');
    }

    public function compliance(): void
    {
        $this->category('compliance');
    }

    private function category(string $key): void
    {
        $meta = self::CATEGORIES[$key];
        $repo = new ServiceRepository();
        $items = $repo->published($key);
        $faqs = [];
        foreach ($items as $s) {
            foreach ((new FaqRepository())->published((int) $s['id']) as $f) {
                $faqs[] = $f;
            }
        }
        $faqs = array_slice($faqs, 0, 6);
        $seo = new SeoService();
        $this->view('site/services/category.twig', [
            'seo' => $seo->page($meta['path'], $meta['title'], $meta['description'], [
                $seo->breadcrumbs(['Home' => '/', 'Services' => '/services', $meta['eyebrow'] => $meta['path']]),
                $seo->faq($faqs),
            ]),
            'key' => $key,
            'meta' => $meta,
            'items' => $items,
            'addons' => $key === 'website' ? $repo->published('addon') : [],
            'bundle' => $repo->published('bundle')[0] ?? null,
            'faqs' => $faqs,
        ]);
    }

    /** Free tools linked to a service (config/service-links.php), hidden tools left out. */
    private static function toolsFor(string $slug): array
    {
        $registry = ToolController::registry();
        $out = [];
        foreach ((require BASE_PATH . '/config/service-links.php')['service_tools'][$slug] ?? [] as $toolSlug) {
            if (isset($registry[$toolSlug])) {
                $out[] = $registry[$toolSlug] + ['slug' => $toolSlug];
            }
        }
        return $out;
    }

    public function show(string $slug): void
    {
        $repo = new ServiceRepository();
        $service = $repo->findPublishedBySlug($slug);
        if (!$service) {
            Response::abort(404);
        }
        $faqs = (new FaqRepository())->published((int) $service['id']);
        $projects = (new ProjectRepository())->forService((int) $service['id']);
        $media = (new MediaRepository())->findMany([$service['image_id'], ...array_column($projects, 'image_id')]);
        $cat = self::CATEGORIES[$service['category']] ?? null;
        $seo = new SeoService();
        $crumbs = ['Home' => '/', 'Services' => '/services'];
        if ($cat) {
            $crumbs[$cat['eyebrow']] = $cat['path'];
        }
        $crumbs[$service['name']] = '/services/' . $service['slug'];
        $image = $service['image_id'] && isset($media[$service['image_id']]) ? $media[$service['image_id']]['path'] : null;

        $this->view('site/services/show.twig', [
            'seo' => $seo->page(
                '/services/' . $service['slug'],
                $service['meta_title'] ?: $service['name'],
                $service['meta_description'] ?: $service['summary'],
                [$seo->service($service), $seo->breadcrumbs($crumbs), $seo->faq($faqs)],
                $image
            ),
            'service' => $service,
            'category' => $cat,
            'faqs' => $faqs,
            'projects' => $projects,
            'media' => $media,
            'related' => $repo->related($service),
            'guides' => (new GuideRepository())->forService((int) $service['id']),
            'tools' => self::toolsFor($service['slug']),
            'crumbs' => $crumbs,
        ]);
    }
}
