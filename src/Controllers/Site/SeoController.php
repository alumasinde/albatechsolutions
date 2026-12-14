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
        $urls = [
            ['/', null, '1.0'],
            ['/services', null, '0.9'],
            ['/website-design', null, '0.9'],
            ['/business-systems', null, '0.9'],
            ['/kra-services', null, '0.9'],
            ['/work', null, '0.7'],
            ['/guides', null, '0.7'],
            ['/tools', null, '0.8'],
            ['/about', null, '0.5'],
            ['/contact', null, '0.6'],
        ];
        foreach (array_keys(ToolController::registry()) as $slug) {
            $urls[] = ['/tools/' . $slug, self::toolModified($slug), '0.8'];
        }
        foreach ((new ServiceRepository())->sitemapRows() as $r) {
            $urls[] = ['/services/' . $r['slug'], $r['updated_at'], '0.8'];
        }
        foreach ((new ProjectRepository())->sitemapRows() as $r) {
            $urls[] = ['/work/' . $r['slug'], $r['updated_at'], '0.6'];
        }
        foreach ((new GuideRepository())->sitemapRows() as $r) {
            $urls[] = ['/guides/' . $r['slug'], $r['updated_at'], '0.7'];
        }
        return $urls;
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
            'Nairobi-based team building websites, business systems (booking, rentals, POS, custom software) and handling KRA/eTIMS/eCitizen compliance for Kenyan SMEs. Contact on WhatsApp: +' . $s->get('whatsapp_number') . ' or ' . $s->get('email_public') . '.',
            '',
            '## Services',
        ];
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
