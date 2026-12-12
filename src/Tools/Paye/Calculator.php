<?php
declare(strict_types=1);

namespace App\Tools\Paye;

/**
 * Kenyan payslip arithmetic in statutory order:
 *   NSSF + SHIF + Housing Levy off the top → taxable pay → PAYE bands minus
 *   personal + insurance relief → post-tax deductions (HELB, SACCO) → net.
 * Verified against the engine test suite ported from the original tool.
 */
final class Calculator
{
    /**
     * @param array<string,mixed> $rules
     * @param array<string,mixed> $options pension, mortgage_interest,
     *        insurance_premium, benefits_in_kind, helb, sacco
     * @return array<string,mixed>
     */
    public function payslip(float $gross, array $rules, array $options = []): array
    {
        $gross = max(0.0, $gross);
        $opt = static fn (string $k): float => max(0.0, (float) ($options[$k] ?? 0));

        // NSSF: Tier I up to the lower ceiling, Tier II to the upper limit.
        $nssfConf = $rules['nssf'];
        $tier1 = $nssfConf['employee_rate'] * min($gross, (float) $nssfConf['tier1_pay_ceiling']);
        $tier2 = $nssfConf['employee_rate'] * max(0.0, min($gross, (float) $nssfConf['upper_earnings_limit']) - (float) $nssfConf['tier1_pay_ceiling']);
        $nssfTotal = $tier1 + $tier2;

        // SHIF: percentage of gross with a statutory monthly floor (0 when there is no pay).
        $shif = $gross > 0 ? max($rules['shif']['employee_rate'] * $gross, (float) $rules['shif']['minimum_monthly']) : 0.0;
        $housingLevy = $rules['housing_levy']['employee_rate'] * $gross;

        // Pre-tax reliefs and allowances.
        $reliefs = $rules['reliefs'];
        $pension = min($opt('pension'), (float) $reliefs['pension_cap_monthly']);
        $mortgage = min($opt('mortgage_interest'), (float) $reliefs['mortgage_interest_cap_monthly']);
        $insurancePremium = $opt('insurance_premium');
        $bik = $opt('benefits_in_kind') > (float) $rules['paye']['non_cash_benefit_threshold_monthly'] ? $opt('benefits_in_kind') : 0.0;

        $taxable = max(0.0, $gross - $nssfTotal - $shif - $housingLevy - $pension - $mortgage) + $bik;

        // Walk the PAYE bands.
        $bands = [];
        $tax = 0.0;
        $prevCeiling = 0.0;
        foreach ($rules['paye']['bands'] as $band) {
            $ceiling = $band['up_to'] === null ? INF : (float) $band['up_to'];
            $inBand = max(0.0, min($taxable, $ceiling) - $prevCeiling);
            $bandTax = $inBand * (float) $band['rate'];
            $tax += $bandTax;
            $bands[] = [
                'up_to' => $band['up_to'],
                'rate' => (float) $band['rate'],
                'taxable_in_band' => $inBand,
                'tax' => $bandTax,
                'cumulative_tax' => $tax,
            ];
            $prevCeiling = $ceiling;
            if ($taxable <= $prevCeiling) {
                break;
            }
        }

        $insuranceRelief = min($reliefs['insurance_relief_rate'] * $insurancePremium, (float) $reliefs['insurance_relief_cap_monthly']);
        $paye = max(0.0, $tax - (float) $rules['paye']['personal_relief_monthly'] - $insuranceRelief);

        // Post-tax payroll deductions, each capped at what is left.
        $remaining = $gross - $nssfTotal - $shif - $housingLevy - $paye - $pension - $mortgage - $insurancePremium;
        $helb = min($opt('helb'), max(0.0, $remaining));
        $remaining -= $helb;
        $sacco = min($opt('sacco'), max(0.0, $remaining));
        $net = max(0.0, $remaining - $sacco);

        return [
            'gross' => $gross,
            'nssf' => ['tier1' => $tier1, 'tier2' => $tier2, 'total' => $nssfTotal],
            'shif' => $shif,
            'housing_levy' => $housingLevy,
            'pension' => $pension,
            'mortgage_interest' => $mortgage,
            'insurance_premium' => $insurancePremium,
            'insurance_relief' => $insuranceRelief,
            'benefits_in_kind' => $bik,
            'taxable_pay' => $taxable,
            'bands' => $bands,
            'tax_before_relief' => $tax,
            'personal_relief' => (float) $rules['paye']['personal_relief_monthly'],
            'paye' => $paye,
            'helb' => $helb,
            'sacco' => $sacco,
            'total_deductions' => $gross - $net,
            'net' => $net,
        ];
    }

    /**
     * Smallest whole-shilling gross whose payslip clears the target take-home.
     *
     * @param array<string,mixed> $rules
     * @return array{gross:float,net:float}|null
     */
    public function solveGrossForNet(float $targetNet, array $rules, array $options = []): ?array
    {
        if ($targetNet <= 0) {
            return ['gross' => 0.0, 'net' => 0.0];
        }
        $hi = 100_000.0;
        while ($this->payslip($hi, $rules, $options)['net'] < $targetNet - 1e-6 && $hi < 50_000_000) {
            $hi *= 2;
        }
        $lo = 0.0;
        // Net rises with gross, so binary search for the first gross that clears it.
        // 1e-6 epsilon: net is summed floats, and the target was typed in whole cents.
        while ($hi - $lo > 1) {
            $mid = floor(($lo + $hi) / 2);
            $this->payslip($mid, $rules, $options)['net'] >= $targetNet - 1e-6 ? $hi = $mid : $lo = $mid;
        }
        $slip = $this->payslip($hi, $rules, $options);
        return ['gross' => $hi, 'net' => $slip['net']] + $slip;
    }

    /**
     * Employer-side statutory cost on top of gross.
     *
     * @param array<string,mixed> $rules
     * @return array<string,mixed>
     */
    public function employerCost(float $gross, array $rules): array
    {
        if ($gross <= 0) {
            return ['nssf' => 0.0, 'housing_levy' => 0.0, 'nita' => 0.0, 'total_cost' => 0.0];
        }
        $nssfConf = $rules['nssf'];
        $nssf = $nssfConf['employer_rate'] * min($gross, (float) $nssfConf['tier1_pay_ceiling'])
            + $nssfConf['employer_rate'] * max(0.0, min($gross, (float) $nssfConf['upper_earnings_limit']) - (float) $nssfConf['tier1_pay_ceiling']);
        $levy = $rules['housing_levy']['employer_rate'] * $gross;
        $nita = (float) $rules['nita']['employer_monthly'];
        return [
            'nssf' => $nssf,
            'housing_levy' => $levy,
            'nita' => $nita,
            'total_cost' => $gross + $nssf + $levy + $nita,
        ];
    }
}
