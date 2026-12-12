<?php
declare(strict_types=1);

/*
 * M-Pesa customer tariffs — harmonised rates in effect since 2023
 * (Safaricom consumer tariffs, verified January 2025: send fees are the
 * same to M-Pesa users and other registered mobile money networks).
 *
 * bands: [min, max, send_fee, agent_withdraw_fee] — withdraw null = not allowed
 * atm:   [min, max, atm_withdraw_fee]
 *
 * Update this file when Safaricom publishes new tariffs.
 */
return [
    'max_transaction' => 250000,
    'daily_limit' => 500000,
    'min_withdrawal' => 50,
    'bands' => [
        [1, 49, 0, null],
        [50, 100, 0, 11],
        [101, 500, 7, 29],
        [501, 1000, 13, 29],
        [1001, 1500, 23, 29],
        [1501, 2500, 33, 29],
        [2501, 3500, 53, 52],
        [3501, 5000, 57, 69],
        [5001, 7500, 78, 87],
        [7501, 10000, 90, 115],
        [10001, 15000, 100, 167],
        [15001, 20000, 105, 185],
        [20001, 35000, 108, 197],
        [35001, 50000, 108, 278],
        [50001, 250000, 108, 309],
    ],
    'atm' => [
        [200, 2500, 35],
        [2501, 5000, 69],
        [5001, 10000, 115],
        [10001, 35000, 203],
    ],
];
