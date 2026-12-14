<?php
declare(strict_types=1);

/*
 * KRA penalties and interest (Tax Procedures Act, Cap 469B, as listed on
 * kra.go.ke "Offences & Penalties", checked December 2026).
 *
 * filing: rate of the tax due, or the minimum, whichever is higher.
 *         filing_per_month: flat amount per month or part of a month (TOT).
 * payment: one-off late payment penalty, rate of unpaid tax.
 * interest: per month or part of a month on the unpaid principal.
 *
 * amnesty: Finance Act 2026, penalties and interest on tax periods up to
 * 31 Dec 2025 are waived if the principal is paid by 31 Dec 2026.
 */
return [
    'interest_monthly' => 0.01,
    'payment_rate' => 0.05,
    'amnesty' => ['periods_up_to' => '2025-12-31', 'pay_by' => '2026-12-31'],
    'types' => [
        'income_individual' => ['label' => 'Income tax: individual (incl. nil returns)', 'filing_rate' => 0.05, 'filing_min' => 2000],
        'income_company' => ['label' => 'Income tax: company or partnership', 'filing_rate' => 0.05, 'filing_min' => 20000],
        'paye' => ['label' => 'PAYE (employer)', 'filing_rate' => 0.25, 'filing_min' => 10000],
        'vat' => ['label' => 'VAT', 'filing_rate' => 0.05, 'filing_min' => 10000],
        'mri_individual' => ['label' => 'Monthly Rental Income: individual', 'filing_rate' => 0.05, 'filing_min' => 2000],
        'mri_company' => ['label' => 'Monthly Rental Income: company', 'filing_rate' => 0.05, 'filing_min' => 20000],
        'tot' => ['label' => 'Turnover Tax (TOT)', 'filing_per_month' => 1000],
        'excise' => ['label' => 'Excise duty', 'filing_rate' => 0.05, 'filing_min' => 10000],
    ],
];
