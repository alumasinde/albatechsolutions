<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Services\SeoService;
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
}
