<?php
declare(strict_types=1);

/*
 * Fuliza M-Pesa overdraft charges (Safaricom / NCBA / KCB).
 * Checked December 2026 against Safaricom's published tariff and the
 * October 2022 restructure (3-day daily-fee waiver up to KES 1,000).
 *
 * daily: [min_outstanding, max_outstanding, fee_per_day]
 * excise_rate applies to the fees (Excise Duty Act, fees charged by
 * financial institutions).
 */
return [
    'checked_on' => '2026-12-14',
    'access_fee_rate' => 0.01,
    'excise_rate' => 0.20,
    'max_limit' => 70000,
    'free_days' => 3,
    'free_days_max_amount' => 1000,
    'daily' => [
        [1, 100, 0.0],
        [101, 500, 2.5],
        [501, 1000, 5.0],
        [1001, 1500, 18.0],
        [1501, 2500, 20.0],
        [2501, 70000, 25.0],
    ],
];
