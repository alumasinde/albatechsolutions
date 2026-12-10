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
    public function sitemap(): void
    {
        $base = rtrim((string) Env::get('APP_URL'), '/');
        $urls = [
            ['/', null, '1.0'],
            ['/services', null, '0.9'],
            ['/website-design', null, '0.9'],
            ['/business-systems', null, '0.9'],
            ['/kra-services', null, '0.9'],
            ['/work', null, '0.7'],
            ['/guides', null, '0.7'],
            ['/about', null, '0.5'],
            ['/contact', null, '0.6'],
        ];
        foreach ((new ServiceRepository())->sitemapRows() as $r) {
            $urls[] = ['/services/' . $r['slug'], $r['updated_at'], '0.8'];
        }
        foreach ((new ProjectRepository())->sitemapRows() as $r) {
            $urls[] = ['/work/' . $r['slug'], $r['updated_at'], '0.6'];
        }
        foreach ((new GuideRepository())->sitemapRows() as $r) {
            $urls[] = ['/guides/' . $r['slug'], $r['updated_at'], '0.7'];
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$path, $mod, $prio]) {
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
            : "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /webhooks\n\nSitemap: $base/sitemap.xml\n";
        Response::text($body);
    }
}
