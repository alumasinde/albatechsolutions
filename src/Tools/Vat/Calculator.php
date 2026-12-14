<?php
declare(strict_types=1);

namespace App\Tools\Vat;

/**
 * Kenyan invoice arithmetic: 16% VAT added or extracted, 2% withholding VAT
 * (deducted by appointed agents on the taxable value) and income-tax
 * withholding at the resident rate for the kind of service.
 */
final class Calculator
{
    public const VAT_RATE = 0.16;
    public const WITHHOLDING_VAT_RATE = 0.02;

    /** Resident withholding income tax rates (Income Tax Act, Third Schedule). */
    public const WHT = [
        'none' => ['label' => 'None / not applicable', 'rate' => 0.0],
        'professional' => ['label' => 'Professional, management or training fees (5%)', 'rate' => 0.05],
        'contractual' => ['label' => 'Contractual fees, e.g. construction (3%)', 'rate' => 0.03],
        'marketing' => ['label' => 'Sales promotion, marketing, advertising (5%)', 'rate' => 0.05],
        'digital' => ['label' => 'Digital content monetisation (5%)', 'rate' => 0.05],
        'rent_commercial' => ['label' => 'Commercial rent (10%)', 'rate' => 0.10],
        'rent_residential' => ['label' => 'Residential rent via appointed agent (7.5%)', 'rate' => 0.075],
    ];

    /** @return array<string,mixed> */
    public function compute(float $amount, string $mode, bool $vatable, bool $withholdingVat, string $wht): array
    {
        $amount = max(0.0, $amount);
        $rate = $vatable ? self::VAT_RATE : 0.0;
        if ($mode === 'remove') {
            $net = $amount / (1 + $rate);
            $gross = $amount;
        } else {
            $net = $amount;
            $gross = $amount * (1 + $rate);
        }
        $vat = $gross - $net;
        $wvat = $vatable && $withholdingVat ? $net * self::WITHHOLDING_VAT_RATE : 0.0;
        $whtKey = isset(self::WHT[$wht]) ? $wht : 'none';
        $whtAmount = $net * self::WHT[$whtKey]['rate'];

        return [
            'amount' => $amount,
            'mode' => $mode,
            'vatable' => $vatable,
            'net' => $net,
            'vat' => $vat,
            'gross' => $gross,
            'withholding_vat' => $wvat,
            'vat_to_remit' => $vat - $wvat,
            'wht_key' => $whtKey,
            'wht_label' => self::WHT[$whtKey]['label'],
            'wht_rate' => self::WHT[$whtKey]['rate'],
            'wht' => $whtAmount,
            'cash_received' => $gross - $wvat - $whtAmount,
        ];
    }
}
