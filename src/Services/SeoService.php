<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Str;

/** Builds the `seo` array every public template receives: title, description, canonical, OG, JSON-LD. */
final class SeoService
{
    private SettingsService $settings;
    private string $base;

    public function __construct()
    {
        $this->settings = SettingsService::instance();
        $this->base = rtrim((string) Env::get('APP_URL', ''), '/');
    }

    public function page(string $path, ?string $title = null, ?string $description = null, array $schema = [], ?string $image = null, string $type = 'website'): array
    {
        $siteName = (string) $this->settings->get('site_name');
        // Brand suffix only when it still fits in the ~60 characters Google shows
        $fullTitle = $title ? (mb_strlen("$title | $siteName") <= 60 ? "$title | $siteName" : $title) : (string) $this->settings->get('default_meta_title');
        $image = $image ?: (string) $this->settings->get('og_image');
        return [
            'title' => $fullTitle,
            'description' => Str::excerpt($description ?: (string) $this->settings->get('default_meta_description'), 160),
            'canonical' => $this->base . ($path === '/' ? '/' : $path),
            'image' => str_starts_with($image, 'http') ? $image : $this->base . '/' . ltrim($image, '/'),
            'type' => $type,
            'robots' => 'index, follow, max-image-preview:large',
            'schema' => array_values(array_filter([$this->organization(), ...$schema])),
        ];
    }

    public function organization(): array
    {
        $s = $this->settings;
        $same = array_values(array_filter([$s->get('facebook_url'), $s->get('instagram_url'), $s->get('x_url'), $s->get('linkedin_url'), $s->get('tiktok_url'), $s->get('youtube_url')]));
        $org = [
            '@context' => 'https://schema.org',
            '@type' => 'ProfessionalService',
            '@id' => $this->base . '/#business',
            'name' => $s->get('site_name'),
            'url' => $this->base . '/',
            'logo' => $this->base . '/assets/brand/albatech-logo.png',
            'image' => $this->base . '/' . ltrim((string) $s->get('og_image'), '/'),
            'description' => $s->get('default_meta_description'),
            'telephone' => '+' . $s->get('whatsapp_number'),
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => $s->get('address_locality'), 'addressCountry' => 'KE'],
            'areaServed' => ['@type' => 'Country', 'name' => $s->get('service_area')],
            'priceRange' => 'KES',
        ];
        // Local SEO details, added only once they are filled in under Admin → Settings
        if ($street = trim((string) $s->get('address_street'))) {
            $org['address']['streetAddress'] = $street;
        }
        if ($postal = trim((string) $s->get('postal_code'))) {
            $org['address']['postalCode'] = $postal;
        }
        $lat = trim((string) $s->get('geo_lat'));
        $lng = trim((string) $s->get('geo_lng'));
        if (is_numeric($lat) && is_numeric($lng)) {
            $org['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng];
        }
        if ($gbp = trim((string) $s->get('gbp_url'))) {
            $org['hasMap'] = $gbp;
            $same[] = $gbp;
        }
        if ($hours = $this->openingHours()) {
            $org['openingHoursSpecification'] = $hours;
        }
        if ($founder = trim((string) $s->get('founder_name'))) {
            $org['founder'] = ['@type' => 'Person', 'name' => $founder];
        }
        if ($same) {
            $org['sameAs'] = array_values(array_unique($same));
        }
        return $org;
    }

    /** Opening hours from the same settings that drive the WhatsApp auto-reply. */
    private function openingHours(): array
    {
        $names = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        $days = array_values(array_filter(array_map('intval', explode(',', (string) $this->settings->get('hours_days'))), static fn($d) => isset($names[$d])));
        $open = (string) $this->settings->get('hours_open');
        $close = (string) $this->settings->get('hours_close');
        if (!$days || !preg_match('/^\d{2}:\d{2}$/', $open) || !preg_match('/^\d{2}:\d{2}$/', $close)) {
            return [];
        }
        return [[
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => array_map(static fn($d) => $names[$d], $days),
            'opens' => $open,
            'closes' => $close,
        ]];
    }

    public function breadcrumbs(array $items): array
    {
        $list = [];
        $i = 1;
        foreach ($items as $name => $path) {
            $list[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $name, 'item' => $this->base . $path];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    public function faq(array $faqs): ?array
    {
        if (!$faqs) {
            return null;
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn($f) => [
                '@type' => 'Question',
                'name' => $f['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f['answer'])],
            ], $faqs),
        ];
    }

    public function article(array $g, string $path, ?string $image = null): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => mb_substr($g['title'], 0, 110),
            'description' => $g['excerpt'],
            'mainEntityOfPage' => $this->base . $path,
            'datePublished' => date('c', strtotime($g['published_at'] ?? $g['created_at'])),
            'dateModified' => date('c', strtotime($g['updated_at'])),
            'author' => ['@type' => 'Organization', 'name' => $this->settings->get('site_name'), 'url' => $this->base . '/'],
            'publisher' => ['@id' => $this->base . '/#business'],
            'image' => $this->base . '/' . ltrim($image ?: (string) $this->settings->get('og_image'), '/'),
        ];
    }

    public static function pricesVisible(array $s): bool
    {
        return SettingsService::instance()->get('show_prices', '1') !== '0' && empty($s['quote_only']) && !empty($s['price_from']);
    }

    public function service(array $s): array
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $s['name'],
            'serviceType' => $s['focus_keyword'] ?: $s['name'],
            'description' => $s['summary'],
            'provider' => ['@id' => $this->base . '/#business'],
            'areaServed' => ['@type' => 'Country', 'name' => 'Kenya'],
            'url' => $this->base . '/services/' . $s['slug'],
        ];
        if (self::pricesVisible($s)) {
            $data['offers'] = [
                '@type' => 'Offer',
                'priceCurrency' => 'KES',
                'price' => (int) $s['price_from'],
                'priceSpecification' => ['@type' => 'PriceSpecification', 'minPrice' => (int) $s['price_from'], 'priceCurrency' => 'KES'],
            ];
        }
        return $data;
    }

    /**
     * Admin helper: checks a page against its focus keyword.
     * @return array<int,array{ok:bool,label:string}>
     */
    public static function audit(array $s): array
    {
        $kw = mb_strtolower(trim((string) ($s['focus_keyword'] ?? '')));
        $title = (string) ($s['meta_title'] ?: $s['name'] ?? '');
        $desc = (string) ($s['meta_description'] ?: $s['summary'] ?? '');
        $body = strip_tags((string) ($s['body'] ?? ''));
        $words = str_word_count($body);
        // keyword counts as present when every meaningful word appears (order-independent, like Yoast)
        $kwWords = array_filter(preg_split('/\s+/', $kw) ?: [], static fn($w) => mb_strlen($w) > 2);
        $has = static function (string $hay) use ($kw, $kwWords): bool {
            if ($kw === '') {
                return false;
            }
            $hay = mb_strtolower(strip_tags($hay));
            foreach ($kwWords as $w) {
                if (!str_contains($hay, $w)) {
                    return false;
                }
            }
            return true;
        };
        $firstPara = mb_substr($body, 0, 400);
        $kwSlug = Str::slug($kw);
        return [
            ['ok' => $kw !== '', 'label' => 'Focus keyword set'],
            ['ok' => $has($title), 'label' => 'Keyword in SEO title'],
            // without a custom H1 the page shows the name with the focus keyword under it
            ['ok' => $has((string) (($s['h1'] ?? '') ?: (($s['name'] ?? '') . ' ' . ($s['focus_keyword'] ?? '')))), 'label' => 'Keyword in the page heading (H1)'],
            ['ok' => mb_strlen($title) >= 30 && mb_strlen($title) <= 60, 'label' => 'SEO title 30–60 characters (' . mb_strlen($title) . ')'],
            ['ok' => $has($desc), 'label' => 'Keyword in meta description'],
            ['ok' => mb_strlen($desc) >= 120 && mb_strlen($desc) <= 160, 'label' => 'Meta description 120–160 characters (' . mb_strlen($desc) . ')'],
            ['ok' => $kw !== '' && str_contains((string) ($s['slug'] ?? ''), explode('-', $kwSlug)[0]), 'label' => 'Keyword reflected in URL'],
            ['ok' => $has($firstPara), 'label' => 'Keyword in the first paragraph'],
            ['ok' => $words >= 300, 'label' => "Body has 300+ words ($words)"],
            ['ok' => str_contains((string) ($s['body'] ?? ''), '<h2'), 'label' => 'Body uses H2 sub-headings'],
        ];
    }
}
