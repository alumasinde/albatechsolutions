<?php
declare(strict_types=1);

/*
 * Defaults for the electric vs petrol calculator. Visitors can edit every
 * number; these only prefill the form. Update after each EPRA review
 * (the 14th of every month).
 *
 * Fuel: EPRA Nairobi pump prices, 15 Nov to 14 Dec 2026.
 * Electricity: Kenya Power e-mobility tariff energy charges (KES 16 peak /
 * KES 8 off-peak per kWh) and domestic DC3 (KES 18.57) plus an estimate for
 * pass-through charges, levies and 16% VAT. Rounded, indicative.
 */
return [
    'fuel_period' => '15 November to 14 December 2026',
    'petrol' => 226.96,
    'diesel' => 227.76,
    // Kenya Power e-mobility tariff energy charges (before pass-throughs, levies and VAT).
    'em_tariff' => ['peak' => 16, 'offpeak' => 8],
    'power' => [
        'home' => ['label' => 'Home meter (domestic, all-in)', 'price' => 28.0],
        'em_offpeak' => ['label' => 'E-mobility tariff, off-peak (all-in)', 'price' => 14.5],
        'em_peak' => ['label' => 'E-mobility tariff, peak (all-in)', 'price' => 24.0],
    ],
    'vehicles' => [
        'boda' => ['label' => 'Boda boda (motorbike)', 'km_per_litre' => 40.0, 'kwh_per_km' => 0.04, 'km_per_day' => 120, 'premium' => 0],
        'car' => ['label' => 'Saloon car', 'km_per_litre' => 12.0, 'kwh_per_km' => 0.16, 'km_per_day' => 50, 'premium' => 0],
        'van' => ['label' => 'Delivery van / matatu', 'km_per_litre' => 8.0, 'kwh_per_km' => 0.25, 'km_per_day' => 150, 'premium' => 0],
    ],
];
