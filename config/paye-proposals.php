<?php
declare(strict_types=1);

/*
 * Proposed PAYE schedules that are NOT law yet, priced side by side with
 * the current rules. Each entry overrides only the 'paye' block; NSSF, SHIF
 * and the Housing Levy come from the current ruleset.
 *
 * zero-paye: Treasury's draft (Nov 2026) to exempt monthly taxable pay up
 * to KES 32,333 and drop the KES 2,400 personal relief. Parliament was
 * expected to debate it from February 2027. Remove or mark 'enacted' once
 * it passes and add it to paye-rates.php with its effective date.
 */
return [
    'zero-paye' => [
        'label' => 'Proposed Zero-PAYE Bill (KES 32,333 tax-free)',
        'status' => 'Proposal, not yet law (checked 14 December 2026)',
        'paye' => [
            'bands' => [
                ['up_to' => 32333, 'rate' => 0.0],
                ['up_to' => 500000, 'rate' => 0.30],
                ['up_to' => 800000, 'rate' => 0.325],
                ['up_to' => null, 'rate' => 0.35],
            ],
            'personal_relief_monthly' => 0,
            'non_cash_benefit_threshold_monthly' => 5000,
        ],
    ],
];
