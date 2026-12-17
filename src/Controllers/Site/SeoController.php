<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Env;
use App\Core\Response;
use App\Repositories\GuideRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ServiceRepository;

final class SeoController extends Controller
{
    /** Every public path the sitemap lists — shared with IndexNow. */
    public static function urlRows(): array
    {
        $tools = $services = $projects = $guides = [];
        foreach (array_keys(ToolController::registry()) as $slug) {
            $tools[] = ['/tools/' . $slug, self::toolModified($slug), '0.8'];
        }
        $serviceRepo = new ServiceRepository();
        foreach ($serviceRepo->sitemapRows() as $r) {
            $services[] = ['/services/' . $r['slug'], $r['updated_at'], '0.8'];
        }
        foreach ((new ProjectRepository())->sitemapRows() as $r) {
            $projects[] = ['/work/' . $r['slug'], $r['updated_at'], '0.6'];
        }
        foreach ((new GuideRepository())->sitemapRows() as $r) {
            $guides[] = ['/guides/' . $r['slug'], $r['updated_at'], '0.7'];
        }

        // Hub pages list other content, so each one's lastmod is the newest
        // date of what it shows. Without it Google can't tell they changed.
        $byCategory = $serviceRepo->lastModifiedByCategory();
        $allServices = self::newest(array_values($byCategory));
        $allProjects = self::newest(array_column($projects, 1));

        // Industry pages live in config/industries.php and list services and projects.
        $industriesModified = self::newest([
            is_file($f = dirname(__DIR__, 3) . '/config/industries.php') ? date('Y-m-d H:i:s', (int) filemtime($f)) : null,
            $allServices, $allProjects,
        ]);
        $industries = [];
        foreach (array_keys(IndustryController::registry()) as $slug) {
            $industries[] = ['/industries/' . $slug, $industriesModified, '0.8'];
        }

        $hubs = [
            ['/', self::newest([$allServices, $allProjects]), '1.0'],
            ['/services', $allServices, '0.9'],
            ['/it-support', $byCategory['it'] ?? null, '0.9'],
            ['/website-design', $byCategory['website'] ?? null, '0.9'],
            ['/business-systems', $byCategory['system'] ?? null, '0.9'],
            ['/kra-services', $byCategory['compliance'] ?? null, '0.9'],
            ['/industries', $industriesModified, '0.8'],
            ['/work', $allProjects, '0.7'],
            ['/guides', self::newest(array_column($guides, 1)), '0.7'],
            ['/tools', self::newest(array_column($tools, 1)), '0.8'],
            ['/about', null, '0.5'],
            ['/contact', null, '0.6'],
        ];
        return array_merge($hubs, $industries, $tools, $services, $projects, $guides);
    }

    /** The latest of a list of dates (any strtotime() format), or null if there are none. */
    private static function newest(array $dates): ?string
    {
        $best = null;
        foreach ($dates as $d) {
            if ($d && ($best === null || strtotime((string) $d) > strtotime($best))) {
                $best = (string) $d;
            }
        }
        return $best;
    }

    /**
     * A tool's lastmod is when its rate file last changed, so search engines
     * recrawl a calculator after its rates are updated.
     */
    private static function toolModified(string $slug): ?string
    {
        $keys = [
            'paye-calculator' => 'paye-rates', 'zero-paye-calculator' => 'paye-proposals',
            'mpesa-charges' => 'mpesa-rates', 'fuliza-calculator' => 'fuliza-rates',
            'kra-penalty-calculator' => 'kra-penalties', 'ev-vs-petrol-calculator' => 'energy-prices',
            'website-cost-calculator' => 'website-cost',
        ];
        return \App\Tools\ToolData::modified($keys[$slug] ?? 'tools');
    }

    /** Path-only variant for IndexNow submissions. */
    public static function urlPaths(): array
    {
        return array_map(static fn (array $r) => $r[0], self::urlRows());
    }

    /** Serves the IndexNow verification key file at /{key}.txt */
    public function indexNowKey(): void
    {
        Response::text(\App\Services\IndexNow::key());
    }

    public function sitemap(): void
    {
        $base = rtrim((string) Env::get('APP_URL'), '/');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (self::urlRows() as [$path, $mod, $prio]) {
            $xml .= '  <url><loc>' . htmlspecialchars($base . $path, ENT_XML1) . '</loc>'
                . ($mod ? '<lastmod>' . date('Y-m-d', strtotime($mod)) . '</lastmod>' : '')
                . '<priority>' . $prio . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>';
        header('Cache-Control: public, max-age=3600');
        Response::text($xml, 'application/xml');
    }

    public function robots(): void
    {
        $base = rtrim((string) Env::get('APP_URL'), '/');
        $body = Env::bool('APP_NOINDEX')
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /webhooks\n\n"
                . "# AI search & citation bots (explicitly welcomed; covered by Allow: / above too)\n"
                . "User-agent: OAI-SearchBot\nAllow: /\n\n"
                . "User-agent: Claude-SearchBot\nAllow: /\n\n"
                . "User-agent: PerplexityBot\nAllow: /\n\n"
                . "User-agent: Perplexity-User\nAllow: /\n\n"
                . "User-agent: meta-externalagent\nAllow: /\n\n"
                . "Sitemap: $base/sitemap.xml\n";
        Response::text($body);
    }

    /** llms.txt, a markdown index of the site for AI crawlers (llmstxt.org). */
    public function llms(): void
    {
        $base = rtrim((string) Env::get('APP_URL'), '/');
        $s = \App\Services\SettingsService::instance();
        $lines = [
            '# ' . $s->get('site_name'),
            '',
            '> ' . $s->get('default_meta_description'),
            '',
            'Nairobi-based IT support and software team for Kenyan small businesses: IT support (website maintenance, business email, data backup, IT health checks), business systems (booking, rentals, POS, WhatsApp automation, helpdesk, custom software), websites, and KRA/eTIMS help. Contact on WhatsApp: +' . $s->get('whatsapp_number') . ' or ' . $s->get('email_public') . '.',
            '',
            '## Main pages',
        ];
        foreach (ServiceController::hubs() as $h) {
            $lines[] = '- [' . $h['title'] . '](' . $base . $h['path'] . ')';
        }
        $lines[] = '';
        $lines[] = '## Industries';
        foreach (IndustryController::registry() as $slug => $i) {
            $lines[] = '- [' . $i['name'] . '](' . $base . '/industries/' . $slug . '): ' . $i['blurb'];
        }
        $lines[] = '';
        $lines[] = '## Services';
        foreach ((new ServiceRepository())->sitemapRows() as $r) {
            $lines[] = '- [' . $r['title'] . '](' . $base . '/services/' . $r['slug'] . ')';
        }
        $guides = (new GuideRepository())->sitemapRows();
        if ($guides) {
            $lines[] = '';
            $lines[] = '## Guides';
            foreach ($guides as $r) {
                $lines[] = '- [' . $r['title'] . '](' . $base . '/guides/' . $r['slug'] . ')';
            }
        }
        $lines[] = '';
        $lines[] = '## Free tools';
        foreach (ToolController::registry() as $slug => $t) {
            $lines[] = '- [' . $t['name'] . '](' . $base . '/tools/' . $slug . '): ' . $t['blurb'];
        }
        $lines[] = '';
        $lines[] = '## Pages';
        foreach (['/about' => 'About', '/work' => 'Portfolio', '/contact' => 'Contact', '/privacy' => 'Privacy policy', '/terms' => 'Terms'] as $path => $name) {
            $lines[] = "- [$name]($base$path)";
        }
        header('Cache-Control: public, max-age=3600');
        Response::text(implode("\n", $lines) . "\n", 'text/plain; charset=utf-8');
    }
}
