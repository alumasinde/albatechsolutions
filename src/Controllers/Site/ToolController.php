<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Services\SeoService;
use App\Tools\Mpesa\Tariff;
use App\Tools\Paye\Calculator;
use App\Tools\Paye\RateSet;

final class ToolController extends Controller
{
    public function index(): void
    {
        $seo = new SeoService();
        $this->view('site/tools/index.twig', [
            'seo' => $seo->page('/tools', 'Free Business Tools — PAYE Calculator, M-Pesa & More', 'Free tools for Kenyan businesses: PAYE/net salary calculator, M-Pesa charges, VAT, and more — built by AlbaTech Solutions.', [
                $seo->breadcrumbs(['Home' => '/', 'Free tools' => '/tools']),
            ]),
        ]);
    }

    /**
     * Gross → net (or net → gross) Kenyan payslip. GET form: results are
     * shareable URLs and page-cacheable; ?partial=1 returns the result
     * fragment for the JS live-recalc path.
     */
    public function paye(): void
    {
        $rates = RateSet::fromFile(BASE_PATH . '/config/paye-rates.php');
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
            $options[$k] = max(0.0, (float) $r->query($k, 0));
        }

        $result = null;
        $employer = null;
        $solution = null;
        if ($mode === 'net') {
            $target = (float) $r->query('target_net', 0);
            if ($target > 0) {
                $solution = $calc->solveGrossForNet($target, $rules, $options);
                $result = $calc->payslip($solution['gross'], $rules, $options);
                $employer = $calc->employerCost($solution['gross'], $rules);
            }
        } else {
            $gross = (float) $r->query('gross', 0);
            if ($gross > 0) {
                $result = $calc->payslip($gross, $rules, $options);
                $employer = $calc->employerCost($gross, $rules);
            }
        }

        $data = [
            'mode' => $mode, 'periods' => $periods, 'year' => $year, 'month' => $month,
            'rules' => $rules, 'options' => $options, 'result' => $result,
            'employer' => $employer, 'solution' => $solution,
            'gross' => (float) $r->query('gross', 0), 'target_net' => (float) $r->query('target_net', 0),
        ];

        if ($r->query('partial')) {
            header('Content-Type: text/html; charset=utf-8');
            echo \App\Core\View::render('site/tools/_paye_result.twig', $data);
            return;
        }

        $seo = new SeoService();
        $this->view('site/tools/paye.twig', $data + [
            'seo' => $seo->page('/tools/paye-calculator', 'PAYE Calculator Kenya (2026) — Gross to Net Salary', 'Free PAYE calculator for Kenya: enter gross salary, get net pay with NSSF, SHIF, Housing Levy and PAYE bands — including the February 2026 NSSF tier changes.', [
                $seo->breadcrumbs(['Home' => '/', 'Free tools' => '/tools', 'PAYE calculator' => '/tools/paye-calculator']),
                [
                    '@context' => 'https://schema.org', '@type' => 'WebApplication',
                    'name' => 'PAYE Calculator Kenya — AlbaTech Solutions',
                    'url' => rtrim((string) \App\Core\Env::get('APP_URL'), '/') . '/tools/paye-calculator',
                    'applicationCategory' => 'FinanceApplication', 'operatingSystem' => 'Web',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'KES'],
                ],
            ]),
        ]);
    }

    /**
     * M-Pesa tariff lookup — send, agent withdrawal and ATM fees for an
     * amount. GET form, same shareable/cached pattern as the PAYE tool.
     */
    public function mpesa(): void
    {
        $tariff = Tariff::fromFile(BASE_PATH . '/config/mpesa-rates.php');
        $r = $this->request;

        $amount = (float) $r->query('amount', 0);
        $result = $amount > 0 ? $tariff->lookup($amount) : null;

        $data = [
            'amount' => $amount, 'result' => $result,
            'bands' => $tariff->bands(), 'atmBands' => $tariff->atmBands(),
        ];

        if ($r->query('partial')) {
            header('Content-Type: text/html; charset=utf-8');
            echo \App\Core\View::render('site/tools/_mpesa_result.twig', $data);
            return;
        }

        $seo = new SeoService();
        $this->view('site/tools/mpesa.twig', $data + [
            'seo' => $seo->page('/tools/mpesa-charges', 'M-Pesa Charges Calculator — Send & Withdrawal Fees', 'Current M-Pesa charges: enter an amount and see the exact fee to send money or withdraw at an agent or ATM — full 2025 tariff table included.', [
                $seo->breadcrumbs(['Home' => '/', 'Free tools' => '/tools', 'M-Pesa charges' => '/tools/mpesa-charges']),
                [
                    '@context' => 'https://schema.org', '@type' => 'WebApplication',
                    'name' => 'M-Pesa Charges Calculator — AlbaTech Solutions',
                    'url' => rtrim((string) \App\Core\Env::get('APP_URL'), '/') . '/tools/mpesa-charges',
                    'applicationCategory' => 'FinanceApplication', 'operatingSystem' => 'Web',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'KES'],
                ],
            ]),
        ]);
    }

    /**
     * Website cost estimator — base site type + optional add-ons, priced from
     * the published services in config/website-cost.php. GET form; the result
     * fragment carries a prefilled WhatsApp CTA.
     */
    public function websiteCost(): void
    {
        $config = require BASE_PATH . '/config/website-cost.php';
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
            . ($oneOff > 0 ? ' — estimated from KES ' . number_format($oneOff) : '')
            . '. Can we talk?';

        $data = [
            'types' => $config['types'], 'addons' => $config['addons'],
            'type' => $type, 'picked' => $picked, 'lines' => $lines,
            'oneOff' => $oneOff, 'recurring' => $recurring, 'waText' => $waText,
        ];

        if ($r->query('partial')) {
            header('Content-Type: text/html; charset=utf-8');
            echo \App\Core\View::render('site/tools/_cost_result.twig', $data);
            return;
        }

        $seo = new SeoService();
        $this->view('site/tools/website-cost.twig', $data + [
            'seo' => $seo->page('/tools/website-cost-calculator', 'Website Cost Calculator Kenya — Instant Estimate', 'How much does a website cost in Kenya? Pick a site type and add-ons for an instant estimate in KES — landing pages, business sites and M-Pesa online shops.', [
                $seo->breadcrumbs(['Home' => '/', 'Free tools' => '/tools', 'Website cost calculator' => '/tools/website-cost-calculator']),
                [
                    '@context' => 'https://schema.org', '@type' => 'WebApplication',
                    'name' => 'Website Cost Calculator — AlbaTech Solutions',
                    'url' => rtrim((string) \App\Core\Env::get('APP_URL'), '/') . '/tools/website-cost-calculator',
                    'applicationCategory' => 'FinanceApplication', 'operatingSystem' => 'Web',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'KES'],
                ],
            ]),
        ]);
    }

    /**
     * wa.me link + QR generator. Phone normalised server-side (07/01/+254 →
     * 254) so shared URLs are correct; the QR renders client-side so it
     * updates live as you type.
     */
    public function whatsappLink(): void
    {
        $r = $this->request;

        $raw = (string) $r->query('phone', '');
        $message = (string) $r->query('message', '');
        $phone = self::normalizeKePhone($raw);
        $link = null;
        if ($phone !== null) {
            $link = 'https://wa.me/' . $phone . ($message !== '' ? '?text=' . rawurlencode($message) : '');
        }

        $seo = new SeoService();
        $this->view('site/tools/whatsapp-link.twig', [
            'rawPhone' => $raw, 'message' => $message, 'phone' => $phone, 'link' => $link,
            'invalid' => $raw !== '' && $phone === null,
            'seo' => $seo->page('/tools/whatsapp-link-generator', 'WhatsApp Link Generator — wa.me Links & QR Codes', 'Create a click-to-chat WhatsApp link with a prefilled message, plus a downloadable QR code — free, for Kenyan businesses.', [
                $seo->breadcrumbs(['Home' => '/', 'Free tools' => '/tools', 'WhatsApp link generator' => '/tools/whatsapp-link-generator']),
                [
                    '@context' => 'https://schema.org', '@type' => 'WebApplication',
                    'name' => 'WhatsApp Link Generator — AlbaTech Solutions',
                    'url' => rtrim((string) \App\Core\Env::get('APP_URL'), '/') . '/tools/whatsapp-link-generator',
                    'applicationCategory' => 'UtilitiesApplication', 'operatingSystem' => 'Web',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'KES'],
                ],
            ]),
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
}
