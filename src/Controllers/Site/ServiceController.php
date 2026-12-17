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
    /** Category landing pages (hubs): each targets one search intent. Order = site order. */
    private const CATEGORIES = [
        'it' => [
            'path' => '/it-support',
            'title' => 'IT Support in Nairobi for Small Businesses',
            'h1' => 'IT support in Nairobi for small businesses',
            'intro' => 'Website maintenance, business email, backups and an honest IT health check, from a team that has supported offices and hotels day to day and also builds the systems they run on. One WhatsApp number when something stops working.',
            'description' => 'IT support in Nairobi for small businesses: website maintenance, business email setup, data backup and IT health checks. Practical help, plain answers, one WhatsApp number.',
            'eyebrow' => 'IT support',
            'cta' => 'Book an IT health check',
            'cta_message' => "Hi AlbaTech, I'd like to book an IT health check.",
            'problems' => [
                ['No backups', 'Years of invoices and customer records sit on one computer, and nobody has checked whether a backup exists.'],
                ['Email on Gmail', 'Staff use personal addresses, mail lands in spam, and when someone leaves their mailbox leaves with them.'],
                ['Website left alone', 'Nobody updates it, the domain renewal is a surprise, and the contact form may not be reaching you.'],
                ['Nobody to call', 'When the Wi-Fi, printer or email stops working, you lose half a day finding someone who can help.'],
            ],
        ],
        'system' => [
            'path' => '/business-systems',
            'title' => 'Business Software in Kenya: Booking, POS, Rental & WhatsApp',
            'h1' => 'Business software in Kenya that runs your operations for you',
            'intro' => 'Booking, rental management, POS, WhatsApp automation, helpdesk and custom systems, built for how Kenyan businesses work, with M-Pesa STK Push, WhatsApp alerts and simple reports built in.',
            'description' => 'Business software for Kenyan SMEs: booking systems, rental management, POS, WhatsApp Business automation, helpdesk and custom systems with M-Pesa and reports. Book a demo.',
            'eyebrow' => 'Business systems',
            'cta' => 'Book a demo',
            'cta_message' => "Hi AlbaTech, I'd like a demo of a business system for: ",
            'problems' => [
                ['Stock going missing', 'Sales, stock and cash never quite match at the end of the day, and you cannot tell where the gap is.'],
                ['Rent not tracked', 'Tenants pay by M-Pesa at different times and someone matches payments to units by hand every month.'],
                ['Bookings on paper', 'Double bookings, no-shows and a diary only one person can read.'],
                ['Enquiries lost in WhatsApp', 'Customers message one phone, replies come late and nobody knows what was promised.'],
            ],
        ],
        'website' => [
            'path' => '/website-design',
            'title' => 'Web Design Company in Nairobi: Fast Business Websites',
            'h1' => 'Web design company in Nairobi for small businesses',
            'intro' => 'Landing pages, business websites and online shops with M-Pesa checkout, built to load fast on mobile data, show up on Google and turn visitors into WhatsApp enquiries. Clear prices, live previews, and you own everything.',
            'description' => 'Web design company in Nairobi building fast, mobile-first business websites, landing pages and online shops with M-Pesa and WhatsApp, plus rescue and redesign of old sites.',
            'eyebrow' => 'Websites',
            'cta' => 'Get a fixed quote',
            'cta_message' => "Hi AlbaTech, I'd like a quote for a website: ",
            'problems' => [
                ['Slow on phones', 'The site takes ages to open on mobile data, so most visitors leave before they see anything.'],
                ['Not on Google', 'People search for what you sell and find your competitors instead of you.'],
                ['No enquiries', 'There is no WhatsApp button, or the contact form quietly stopped working months ago.'],
            ],
        ],
        'compliance' => [
            'path' => '/kra-services',
            'title' => 'KRA, eTIMS & Business Registration Services in Kenya',
            'h1' => 'KRA, eTIMS and business registration, sorted from your phone',
            'intro' => 'KRA returns filing, KRA PIN registration, eTIMS setup, business name registration, company annual returns and eCitizen applications. Fixed fees, M-Pesa payment, confirmations sent to you on WhatsApp.',
            'description' => 'Fixed-fee KRA returns filing, KRA PIN, eTIMS registration, business name registration and eCitizen help in Kenya. Send details on WhatsApp, pay by M-Pesa, get confirmation.',
            'eyebrow' => 'KRA & eTIMS',
            'cta' => 'Ask on WhatsApp',
            'cta_message' => 'Hi AlbaTech, I need help with KRA or eTIMS: ',
            'problems' => [],
        ],
    ];

    /** Hub metadata for other controllers (home page, footer, sitemap). */
    public static function hubs(): array
    {
        return self::CATEGORIES;
    }

    public function index(): void
    {
        $repo = new ServiceRepository();
        $seo = new SeoService();
        $this->view('site/services/index.twig', [
            'seo' => $seo->page('/services', 'All Services: IT Support, Systems, Websites, KRA', 'Every AlbaTech service in one place: IT support, business systems with M-Pesa, website design and maintenance, and KRA, eTIMS and business registration help in Kenya.', [
                $seo->breadcrumbs(['Home' => '/', 'Services' => '/services']),
            ]),
            'groups' => array_values(array_filter(array_map(
                static fn(string $key) => ['key' => $key, 'meta' => self::CATEGORIES[$key], 'items' => $repo->published($key)],
                array_keys(self::CATEGORIES)
            ), static fn(array $g) => $g['items'] !== [])),
            'bundle' => $repo->published('bundle')[0] ?? null,
            'addons' => $repo->published('addon'),
        ]);
    }

    public function itSupport(): void
    {
        $this->category('it');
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
        $projects = $key === 'compliance' ? [] : (new ProjectRepository())->published(6);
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
            'projects' => $projects,
            'media' => (new MediaRepository())->findMany(array_column($projects, 'image_id')),
            'industries' => IndustryController::cards(),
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
