<?php
declare(strict_types=1);

namespace App\Tools\Energy;

/** Petrol vs electric running cost per km, month and year, with payback on any price premium. */
final class RunningCost
{
    /** @return array<string,mixed>|null */
    public function compare(float $kmPerDay, int $daysPerMonth, float $fuelPrice, float $kmPerLitre, float $powerPrice, float $kwhPerKm, float $premium = 0.0): ?array
    {
        if ($kmPerDay <= 0 || $daysPerMonth <= 0 || $fuelPrice <= 0 || $kmPerLitre <= 0 || $powerPrice <= 0 || $kwhPerKm <= 0) {
            return null;
        }
        $daysPerMonth = min($daysPerMonth, 31);
        $kmMonth = $kmPerDay * $daysPerMonth;
        $fuelPerKm = $fuelPrice / $kmPerLitre;
        $powerPerKm = $powerPrice * $kwhPerKm;
        $fuelMonth = $fuelPerKm * $kmMonth;
        $powerMonth = $powerPerKm * $kmMonth;
        $saving = $fuelMonth - $powerMonth;

        return [
            'km_month' => $kmMonth,
            'fuel_per_km' => $fuelPerKm,
            'power_per_km' => $powerPerKm,
            'litres_month' => $kmMonth / $kmPerLitre,
            'kwh_month' => $kmMonth * $kwhPerKm,
            'fuel_day' => $fuelPerKm * $kmPerDay,
            'power_day' => $powerPerKm * $kmPerDay,
            'fuel_month' => $fuelMonth,
            'power_month' => $powerMonth,
            'saving_month' => $saving,
            'saving_year' => $saving * 12,
            'saving_pct' => $fuelMonth > 0 ? $saving / $fuelMonth * 100 : 0.0,
            'premium' => max(0.0, $premium),
            'payback_months' => $premium > 0 && $saving > 0 ? $premium / $saving : null,
            // Pump price at which petrol would cost the same per km.
            'breakeven_fuel_price' => $powerPerKm * $kmPerLitre,
        ];
    }
}
