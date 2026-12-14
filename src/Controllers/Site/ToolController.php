<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Repositories\ServiceRepository;
use App\Services\SeoService;
use App\Core\View;
use App\Tools\Energy\RunningCost;
use App\Tools\Fuliza\Calculator as FulizaCalculator;
use App\Tools\Kra\PenaltyCalculator;
use App\Tools\Kuccps\ClusterCalculator;
use App\Tools\Mpesa\Tariff;
use App\Tools\ToolData;
use App\Tools\Vat\Calculator as VatCalculator;
use App\Tools\Paye\Calculator;
use App\Tools\Paye\RateSet;

final class ToolController extends Controller
{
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
            'seo' => $seo->page('/tools', 'Free Kenyan Calculators: PAYE, M-Pesa, Fuliza, KRA, VAT & More', 'Free calculators for Kenya: PAYE and net salary, Zero-PAYE savings, M-Pesa and Fuliza charges, KRA penalties and amnesty, VAT, KUCCPS cluster points and EV vs petrol costs.', [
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
        return array_filter(ToolData::get('tools'), static fn (array $t): bool => empty($t['hidden']));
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

    /**
     * Gross → net (or net → gross) Kenyan payslip. GET form: results are
     * shareable URLs; ?partial=1 returns the result fragment for the JS
     * live-recalc path.
     */
    public function paye(): void
    {
        $this->guard('paye-calculator');
        $rates = new RateSet(array_values(ToolData::get('paye-rates')));
        $calc = new Calculator();
        $r = $this->request;

        $mode = $r->query('mode') === 'net' ? 'net' : 'gross';
        $periods = $rates->periods();
        $def = $rates->todayPeriod();
        $year = (int) $r->query('year', $def['year']);
        $month = (int) $r->query('month', $def['month']);
        if (!$rates->hasPeriod($year, $month)) {
            [$year, $month] = [$def['year'], $def['month']];
        }
        $rules = $rates->forPeriod($year, $month);

        $optionKeys = ['pension', 'mortgage_interest', 'insurance_premium', 'benefits_in_kind', 'helb', 'sacco'];
        $options = [];
        foreach ($optionKeys as $k) {
            $options[$k] = self::money($r->query($k, 0));
        }

        $result = null;
        $employer = null;
        $solution = null;
        if ($mode === 'net') {
            $target = self::money($r->query('target_net', 0));
            if ($target > 0) {
                $solution = $calc->solveGrossForNet($target, $rules, $options);
                $result = $calc->payslip($solution['gross'], $rules, $options);
                $employer = $calc->employerCost($solution['gross'], $rules);
            }
        } else {
            $gross = self::money($r->query('gross', 0));
            if ($gross > 0) {
                $result = $calc->payslip($gross, $rules, $options);
                $employer = $calc->employerCost($gross, $rules);
            }
        }

        // What the same payslip looks like under the pending Zero-PAYE Bill.
        $proposal = null;
        if ($result !== null) {
            $proposed = self::proposalRules('zero-paye', $rules);
            $alt = $calc->payslip($result['gross'], $proposed, $options);
            $proposal = ['net' => $alt['net'], 'gain' => $alt['net'] - $result['net']];
        }

        $data = [
            'mode' => $mode, 'periods' => $periods, 'year' => $year, 'month' => $month,
            'rules' => $rules, 'options' => $options, 'result' => $result,
            'employer' => $employer, 'solution' => $solution, 'proposal' => $proposal,
            'gross' => self::money($r->query('gross', 0)), 'target_net' => self::money($r->query('target_net', 0)),
        ];

        if ($r->query('partial')) {
            $this->partial('site/tools/_paye_result.twig', $data);
            return;
        }

        $todayRules = $rates->forPeriod(...array_values($rates->todayPeriod()));
        $previous = null;
        foreach ($rates->all() as $set) {
            if ($set['effective_from'] < $todayRules['effective_from']) {
                $previous = $set;
            }
        }
        $proposals = ToolData::get('paye-proposals');
        $this->view('site/tools/paye.twig', $data + [
            'now' => $todayRules,
            'previous' => $previous,
            'example' => $calc->payslip(100000, $todayRules),
            'exampleEmployer' => $calc->employerCost(100000, $todayRules),
            'zeroThreshold' => self::zeroBand($proposals['zero-paye']['paye']['bands'] ?? []),
            'related' => self::related('paye-calculator'),
            'service' => self::service('paye-calculator'),
            'seo' => $this->toolSeo('paye-calculator', 'PAYE Calculator Kenya 2026: Gross to Net Salary', 'Free PAYE calculator for Kenya: gross salary to net pay with NSSF, SHIF, Housing Levy and PAYE bands, the February 2026 NSSF limits, and your saving under the Zero-PAYE Bill.', 'PAYE calculator'),
        ]);
    }

    /**
     * Current payslip vs the proposed Zero-PAYE schedule, side by side, so
     * people can see their gain before the Bill is debated.
     */
    public function zeroPaye(): void
    {
        $this->guard('zero-paye-calculator');
        $rates = new RateSet(array_values(ToolData::get('paye-rates')));
        $calc = new Calculator();
        $r = $this->request;
        $current = $rates->current();
        $proposedRules = self::proposalRules('zero-paye', $current);
        $proposals = ToolData::get('paye-proposals');

        $gross = self::money($r->query('gross', 0));
        $now = $gross > 0 ? $calc->payslip($gross, $current) : null;
        $then = $gross > 0 ? $calc->payslip($gross, $proposedRules) : null;

        $examples = [];
        foreach ([20000, 30000, 35000, 50000, 75000, 100000, 200000] as $g) {
            $a = $calc->payslip((float) $g, $current);
            $b = $calc->payslip((float) $g, $proposedRules);
            $examples[] = ['gross' => $g, 'paye_now' => $a['paye'], 'paye_then' => $b['paye'], 'gain' => $b['net'] - $a['net']];
        }

        $data = [
            'gross' => $gross, 'now' => $now, 'then' => $then,
            'proposal' => $proposals['zero-paye'], 'current' => $current,
        ];
        if ($r->query('partial')) {
            $this->partial('site/tools/_zero_paye_result.twig', $data);
            return;
        }
        $this->view('site/tools/zero-paye.twig', $data + [
            'examples' => $examples,
            'proposedRules' => $proposedRules,
            'zeroThreshold' => self::zeroBand($proposedRules['paye']['bands']),
            'related' => self::related('zero-paye-calculator'),
            'service' => self::service('zero-paye-calculator'),
            'seo' => $this->toolSeo('zero-paye-calculator', 'Zero-PAYE Calculator: Your Take-Home Under the Bill', 'How much more would you take home if pay up to KES 32,333 became PAYE-free? Enter your salary and compare today\'s payslip with the proposed Zero-PAYE Bill.', 'Zero-PAYE calculator'),
        ]);
    }

    /**
     * M-Pesa tariff lookup, send, agent withdrawal and ATM fees for an
     * amount. GET form, same shareable pattern as the PAYE tool.
     */
    public function mpesa(): void
    {
        $this->guard('mpesa-charges');
        $tariff = new Tariff(ToolData::get('mpesa-rates'));
        $r = $this->request;

        $amount = self::money($r->query('amount', 0));
        $result = $amount > 0 ? $tariff->lookup($amount) : null;

        $data = [
            'amount' => $amount, 'result' => $result,
            'bands' => $tariff->bands(), 'atmBands' => $tariff->atmBands(),
        ];

        if ($r->query('partial')) {
            $this->partial('site/tools/_mpesa_result.twig', $data);
            return;
        }

        $mcfg = ToolData::get('mpesa-rates');
        $freeUpTo = 0;
        foreach ($tariff->bands() as $b) {
            if ((float) $b[2] === 0.0) {
                $freeUpTo = max($freeUpTo, $b[1]);
            }
        }
        $this->view('site/tools/mpesa.twig', $data + [
            'limits' => [
                'max' => $mcfg['max_transaction'], 'daily' => $mcfg['daily_limit'], 'min_withdrawal' => $mcfg['min_withdrawal'],
                'atm_min' => $tariff->atmBands()[0][0] ?? null, 'atm_max' => end($mcfg['atm'])[1] ?? null, 'free_up_to' => $freeUpTo,
            ],
            'example' => $tariff->lookup(5000),
            'related' => self::related('mpesa-charges'),
            'service' => self::service('mpesa-charges'),
            'seo' => $this->toolSeo('mpesa-charges', 'M-Pesa Charges 2026: Send & Withdrawal Fee Calculator', 'Current M-Pesa charges: enter an amount and see the exact fee to send money or withdraw at an agent or ATM, with the full Safaricom tariff table.', 'M-Pesa charges'),
        ]);
    }

    /** Fuliza overdraft cost for an amount held for N days. */
    public function fuliza(): void
    {
        $this->guard('fuliza-calculator');
        $calc = new FulizaCalculator(ToolData::get('fuliza-rates'));
        $r = $this->request;
        $amount = self::money($r->query('amount', 0));
        $days = max(1, min(365, (int) $r->query('days', 7)));
        $result = $amount > 0 ? $calc->cost($amount, $days) : null;

        $data = [
            'amount' => $amount, 'days' => $days, 'result' => $result,
            'schedule' => $amount > 0 ? $calc->schedule($amount) : [],
            'config' => $calc->config(),
        ];
        if ($r->query('partial')) {
            $this->partial('site/tools/_fuliza_result.twig', $data);
            return;
        }
        $this->view('site/tools/fuliza.twig', $data + [
            'bands' => $calc->bands(),
            'example' => ['amount' => 3000, 'fee' => $calc->dailyFee(3000), 'yearly' => $calc->dailyFee(3000) * 365 / 3000 * 100],
            'related' => self::related('fuliza-calculator'),
            'service' => self::service('fuliza-calculator'),
            'seo' => $this->toolSeo('fuliza-calculator', 'Fuliza Charges Calculator 2026: Daily Fees & True Cost', 'Fuliza calculator: enter the amount and days until you repay to see the 1% access fee, daily charges, excise duty and the yearly interest rate Fuliza works out to.', 'Fuliza calculator'),
        ]);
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

    /** KCSE grades → KUCCPS weighted cluster points. */
    public function kuccps(): void
    {
        $this->guard('kuccps-cluster-points-calculator');
        $calc = new ClusterCalculator();
        $r = $this->request;
        $grades = [];
        for ($i = 1; $i <= 4; $i++) {
            $g = strtoupper(trim((string) $r->query('s' . $i, '')));
            $grades[] = isset(ClusterCalculator::GRADES[$g]) ? $g : '';
        }
        $aggregate = (int) $r->query('aggregate', 0);
        $result = !in_array('', $grades, true) && $aggregate > 0 ? $calc->compute($grades, $aggregate) : null;

        $data = [
            'grades' => $grades, 'aggregate' => $aggregate ?: null, 'result' => $result,
            'gradeList' => ClusterCalculator::GRADES,
            'invalidAggregate' => $aggregate !== 0 && ($aggregate < 7 || $aggregate > 84),
        ];
        if ($r->query('partial')) {
            $this->partial('site/tools/_kuccps_result.twig', $data);
            return;
        }
        $this->view('site/tools/kuccps.twig', $data + [
            'related' => self::related('kuccps-cluster-points-calculator'),
            'service' => self::service('kuccps-cluster-points-calculator'),
            'seo' => $this->toolSeo('kuccps-cluster-points-calculator', 'KUCCPS Cluster Points Calculator (KCSE 2026)', 'Calculate your KUCCPS weighted cluster points from KCSE grades: pick your four cluster subject grades and your aggregate, and see the exact points KUCCPS compares with cut-offs.', 'KUCCPS cluster points', 'EducationalApplication'),
        ]);
    }

    /** Electric vs petrol running cost for a boda, car or van. */
    public function evVsPetrol(): void
    {
        $this->guard('ev-vs-petrol-calculator');
        $cfg = ToolData::get('energy-prices');
        $r = $this->request;
        $vehicle = (string) $r->query('vehicle', 'boda');
        $vehicle = isset($cfg['vehicles'][$vehicle]) ? $vehicle : 'boda';
        $v = $cfg['vehicles'][$vehicle];
        $num = static fn (string $k, float $def): float => ($x = $r->query($k)) !== null && $x !== '' ? max(0.0, (float) $x) : $def;

        $inputs = [
            'km_per_day' => $num('km_per_day', (float) $v['km_per_day']),
            'days' => (int) $num('days', 26),
            'fuel_price' => $num('fuel_price', (float) $cfg['petrol']),
            'km_per_litre' => $num('km_per_litre', (float) $v['km_per_litre']),
            'power_price' => $num('power_price', (float) $cfg['power']['home']['price']),
            'kwh_per_km' => $num('kwh_per_km', (float) $v['kwh_per_km']),
            'premium' => $num('premium', (float) $v['premium']),
        ];
        $result = (new RunningCost())->compare(
            $inputs['km_per_day'], $inputs['days'], $inputs['fuel_price'], $inputs['km_per_litre'],
            $inputs['power_price'], $inputs['kwh_per_km'], $inputs['premium']
        );
        $data = ['cfg' => $cfg, 'vehicle' => $vehicle, 'inputs' => $inputs, 'result' => $result];
        if ($r->query('partial')) {
            $this->partial('site/tools/_ev_result.twig', $data);
            return;
        }
        $this->view('site/tools/ev-vs-petrol.twig', $data + [
            'related' => self::related('ev-vs-petrol-calculator'),
            'service' => self::service('ev-vs-petrol-calculator'),
            'seo' => $this->toolSeo('ev-vs-petrol-calculator', 'Electric vs Petrol Cost Calculator Kenya (Boda & Car)', 'Is an electric boda boda or car cheaper to run in Kenya? Compare cost per km, per month and per year using current EPRA pump prices and Kenya Power e-mobility tariffs.', 'EV vs petrol calculator'),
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

    /** Upper edge of a 0% bottom band (the tax-free threshold), or null if there isn't one. */
    private static function zeroBand(array $bands): ?float
    {
        $first = $bands[0] ?? null;
        return $first !== null && (float) $first['rate'] === 0.0 && $first['up_to'] !== null ? (float) $first['up_to'] : null;
    }

    /** Current ruleset with a proposal's PAYE block swapped in. */
    private static function proposalRules(string $key, array $rules): array
    {
        $proposals = ToolData::get('paye-proposals');
        return isset($proposals[$key]['paye']) ? array_replace($rules, ['paye' => $proposals[$key]['paye']]) : $rules;
    }
}
