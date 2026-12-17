<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Repositories\ServiceRepository;
use App\Services\SeoService;
use App\Core\View;
use App\Tools\Kra\PenaltyCalculator;
use App\Tools\ToolData;
use App\Tools\Vat\Calculator as VatCalculator;

final class ToolController extends Controller
{
    /**
     * Tools that have a page here. An older admin edit of the listing may still
     * name calculators that moved to Budget254, so anything else is left out.
     */
    private const BUILT = ['kra-penalty-calculator', 'vat-calculator', 'website-cost-calculator', 'whatsapp-link-generator'];

    public function index(): void
    {
        $tools = self::registry();
        $base = rtrim((string) \App\Core\Env::get('APP_URL'), '/');
        $items = [];
        $i = 1;
        foreach ($tools as $slug => $t) {
            $items[] = ['@type' => 'ListItem', 'position' => $i++, 'url' => $base . '/tools/' . $slug, 'name' => $t['name']];
        }
        $seo = new SeoService();
        $this->view('site/tools/index.twig', [
            'tools' => $tools,
            'seo' => $seo->page('/tools', 'Free Business Tools for Kenya: KRA, VAT, Website Cost', 'Free tools for Kenyan businesses: KRA penalty and amnesty calculator, VAT and withholding tax calculator, website cost estimator and WhatsApp link generator.', [
                $seo->breadcrumbs(['Home' => '/', 'Free tools' => '/tools']),
                ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Free tools for Kenya', 'itemListElement' => $items],
            ]),
        ]);
    }

    /**
     * Tools shown on the site (hidden ones left out), in admin order.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function registry(): array
    {
        return array_filter(
            ToolData::get('tools'),
            static fn (array $t, string $slug): bool => empty($t['hidden']) && in_array($slug, self::BUILT, true),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /** 404 for a tool the admin has hidden. */
    private function guard(string $slug): void
    {
        if (!isset(self::registry()[$slug])) {
            \App\Core\Response::abort(404);
        }
    }

    /**
     * Shared SEO block for a tool page: title/description, breadcrumbs and a
     * WebApplication entity.
     */
    private function toolSeo(string $slug, string $title, string $description, string $crumb, string $category = 'FinanceApplication', array $extra = []): array
    {
        $seo = new SeoService();
        $path = '/tools/' . $slug;
        return $seo->page($path, $title, $description, [
            $seo->breadcrumbs(['Home' => '/', 'Free tools' => '/tools', $crumb => $path]),
            [
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => (self::registry()[$slug]['name'] ?? $crumb) . ', AlbaTech Solutions',
                'url' => rtrim((string) \App\Core\Env::get('APP_URL'), '/') . $path,
                'applicationCategory' => $category, 'operatingSystem' => 'Web', 'inLanguage' => 'en-KE',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'KES'],
            ],
            ...$extra,
        ]);
    }

    /** Other tools to cross-link from a tool page, same group first. */
    private static function related(string $slug, int $limit = 3): array
    {
        $all = self::registry();
        $group = $all[$slug]['group'] ?? '';
        $same = $other = [];
        foreach ($all as $k => $t) {
            if ($k === $slug) {
                continue;
            }
            $t['slug'] = $k;
            ($t['group'] === $group ? $same[] = $t : $other[] = $t);
        }
        return array_slice([...$same, ...$other], 0, $limit);
    }

    /**
     * The paid service offered at the foot of a tool (config/service-links.php),
     * or null when the tool has none or the service is unpublished.
     */
    private static function service(string $slug): ?array
    {
        $link = (require BASE_PATH . '/config/service-links.php')['tool_service'][$slug] ?? null;
        if (!$link) {
            return null;
        }
        $service = (new ServiceRepository())->findPublishedBySlug($link['service']);
        return $service ? $service + ['pitch' => $link['pitch']] : null;
    }

    /** Render the ?partial=1 result fragment for live recalculation. */
    private function partial(string $template, array $data): void
    {
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo View::render($template, $data);
    }

    /** KRA late filing / payment penalties and interest, with the 2026 amnesty. */
    public function kraPenalty(): void
    {
        $this->guard('kra-penalty-calculator');
        $calc = new PenaltyCalculator(ToolData::get('kra-penalties'));
        $r = $this->request;
        $types = $calc->types();
        $type = (string) $r->query('type', 'income_individual');
        $type = isset($types[$type]) ? $type : 'income_individual';
        $tax = self::money($r->query('tax', 0));
        $due = self::date((string) $r->query('due', '')) ?? '';
        $paid = self::date((string) $r->query('paid', '')) ?? date('Y-m-d');
        $filedLate = $r->query('filed', 'late') !== 'ontime';

        $result = $due !== '' ? $calc->compute($type, $tax, $due, $paid, $filedLate) : null;
        $data = [
            'types' => $types, 'type' => $type, 'tax' => $tax, 'due' => $due, 'paid' => $paid,
            'filedLate' => $filedLate, 'result' => $result, 'config' => $calc->config(),
        ];
        if ($r->query('partial')) {
            $this->partial('site/tools/_kra_penalty_result.twig', $data);
            return;
        }
        $this->view('site/tools/kra-penalty.twig', $data + [
            'related' => self::related('kra-penalty-calculator'),
            'service' => self::service('kra-penalty-calculator'),
            'seo' => $this->toolSeo('kra-penalty-calculator', 'KRA Penalty Calculator: Late Filing, Interest & Amnesty', 'Work out KRA late filing and late payment penalties plus 1% monthly interest for income tax, PAYE, VAT, MRI and TOT, and how much the 2026 tax amnesty waives.', 'KRA penalty calculator'),
        ]);
    }

    /** Add/remove 16% VAT with withholding VAT and withholding income tax. */
    public function vat(): void
    {
        $this->guard('vat-calculator');
        $calc = new VatCalculator();
        $r = $this->request;
        $amount = self::money($r->query('amount', 0));
        $mode = $r->query('mode') === 'remove' ? 'remove' : 'add';
        // Checkbox defaults: VAT on unless the form was submitted without it.
        $submitted = $r->query('amount') !== null;
        $vatable = $submitted ? (bool) $r->query('vatable') : true;
        $wvat = (bool) $r->query('wvat');
        $wht = (string) $r->query('wht', 'none');

        $result = $amount > 0 ? $calc->compute($amount, $mode, $vatable, $wvat, $wht) : null;
        $data = [
            'amount' => $amount, 'mode' => $mode, 'vatable' => $vatable, 'wvat' => $wvat,
            'wht' => $wht, 'whtTypes' => VatCalculator::WHT, 'result' => $result,
        ];
        if ($r->query('partial')) {
            $this->partial('site/tools/_vat_result.twig', $data);
            return;
        }
        $this->view('site/tools/vat.twig', $data + [
            'related' => self::related('vat-calculator'),
            'service' => self::service('vat-calculator'),
            'seo' => $this->toolSeo('vat-calculator', 'VAT Calculator Kenya (16%) + Withholding Tax', 'Add or remove 16% VAT in one click, then see 2% withholding VAT and withholding tax on professional fees, rent or contracts, and the cash you will actually receive.', 'VAT calculator'),
        ]);
    }

    /**
     * Website cost estimator, base site type + optional add-ons, priced from
     * the published services in config/website-cost.php. GET form; the result
     * fragment carries a prefilled WhatsApp CTA.
     */
    public function websiteCost(): void
    {
        $this->guard('website-cost-calculator');
        $config = ToolData::get('website-cost');
        $r = $this->request;

        $type = (string) $r->query('type', '');
        $type = isset($config['types'][$type]) ? $type : '';
        $picked = array_values(array_intersect(
            array_keys($config['addons']),
            array_map('strval', (array) $r->query('addons', []))
        ));

        $oneOff = 0;
        $recurring = [];
        $lines = [];
        if ($type !== '') {
            $t = $config['types'][$type];
            $oneOff += $t['price'];
            $lines[] = ['label' => $t['label'], 'price' => $t['price'], 'suffix' => ''];
            foreach ($picked as $key) {
                $a = $config['addons'][$key];
                $lines[] = ['label' => $a['label'], 'price' => $a['price'], 'suffix' => $a['suffix'] ?? ''];
                if (str_contains($a['suffix'] ?? '', '/')) {
                    $recurring[] = $a;
                } else {
                    $oneOff += $a['price'];
                }
            }
        }

        $waText = 'Hi AlbaTech, I used your website cost calculator: '
            . ($type !== '' ? $config['types'][$type]['label'] : 'website')
            . ($picked !== [] ? ' + ' . implode(', ', array_map(static fn ($k) => $config['addons'][$k]['label'], $picked)) : '')
            . ($oneOff > 0 ? ', estimated from KES ' . number_format($oneOff) : '')
            . '. Can we talk?';

        $data = [
            'types' => $config['types'], 'addons' => $config['addons'],
            'type' => $type, 'picked' => $picked, 'lines' => $lines,
            'oneOff' => $oneOff, 'recurring' => $recurring, 'waText' => $waText,
        ];

        if ($r->query('partial')) {
            $this->partial('site/tools/_cost_result.twig', $data);
            return;
        }

        $prices = array_column($config['types'], 'price');
        $this->view('site/tools/website-cost.twig', $data + [
            'priceMin' => $prices ? min($prices) : 0,
            'priceMax' => $prices ? max($prices) : 0,
            'related' => self::related('website-cost-calculator'),
            'service' => self::service('website-cost-calculator'),
            'seo' => $this->toolSeo('website-cost-calculator', 'Website Cost Calculator Kenya: Instant Estimate', 'How much does a website cost in Kenya? Pick a site type and add-ons for an instant estimate in KES: landing pages, business sites and M-Pesa online shops.', 'Website cost calculator', 'BusinessApplication'),
        ]);
    }

    /**
     * wa.me link + QR generator. Phone normalised server-side (07/01/+254 →
     * 254) so shared URLs are correct; the QR renders client-side so it
     * updates live as you type.
     */
    public function whatsappLink(): void
    {
        $this->guard('whatsapp-link-generator');
        $r = $this->request;

        $raw = (string) $r->query('phone', '');
        // Trimmed the same way the live JS does, so shared links match.
        $message = trim((string) $r->query('message', ''));
        $phone = self::normalizeKePhone($raw);
        $link = null;
        if ($phone !== null) {
            $link = 'https://wa.me/' . $phone . ($message !== '' ? '?text=' . rawurlencode($message) : '');
        }

        $this->view('site/tools/whatsapp-link.twig', [
            'rawPhone' => $raw, 'message' => $message, 'phone' => $phone, 'link' => $link,
            'invalid' => $raw !== '' && $phone === null,
            'related' => self::related('whatsapp-link-generator'),
            'service' => self::service('whatsapp-link-generator'),
            'seo' => $this->toolSeo('whatsapp-link-generator', 'WhatsApp Link Generator: wa.me Links & QR Codes', 'Create a click-to-chat WhatsApp link with a prefilled message, plus a downloadable QR code: free, for Kenyan businesses.', 'WhatsApp link generator', 'UtilitiesApplication'),
        ]);
    }

    /** Kenyan numbers → 254XXXXXXXXX; returns null for anything unparseable. */
    private static function normalizeKePhone(string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', $raw);
        if (str_starts_with($d, '254')) {
            $d = substr($d, 3);
        } elseif (str_starts_with($d, '0')) {
            $d = substr($d, 1);
        }
        return strlen($d) === 9 && ($d[0] === '7' || $d[0] === '1') ? '254' . $d : null;
    }

    /**
     * A money input: accepts "100,000" or "100 000" as typed on phones,
     * never negative, capped well above any real payslip so absurd values
     * can't make the gross-for-net solver loop for long.
     */
    private static function money(mixed $raw): float
    {
        $clean = preg_replace('/[\s,]+/', '', (string) $raw);
        return is_numeric($clean) ? min(max(0.0, (float) $clean), 1_000_000_000.0) : 0.0;
    }

    private static function date(string $raw): ?string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
        return $d !== false && $d->format('Y-m-d') === $raw ? $raw : null;
    }
}
