<?php
declare(strict_types=1);

namespace App\Tools\Fuliza;

/**
 * Cost of a Fuliza overdraft held for N days: 1% access fee once, a daily
 * maintenance fee banded on the outstanding balance, excise on the fees.
 * Pure arithmetic over config/fuliza-rates.php.
 */
final class Calculator
{
    public function __construct(private readonly array $config)
    {
    }

    public static function fromFile(string $path): self
    {
        return new self(require $path);
    }

    /** @return array<string,mixed> */
    public function cost(float $amount, int $days): array
    {
        $amount = round(max(0.0, min($amount, (float) $this->config['max_limit'])));
        $days = max(0, min($days, 365));
        $excise = (float) $this->config['excise_rate'];

        $access = $amount * (float) $this->config['access_fee_rate'];
        $daily = $this->dailyFee($amount);
        $freeDays = $amount <= (float) $this->config['free_days_max_amount'] ? (int) $this->config['free_days'] : 0;
        $chargedDays = max(0, $days - $freeDays);
        $dailyTotal = $daily * $chargedDays;

        $fees = $access + $dailyTotal;
        $exciseTotal = $fees * $excise;
        $total = $fees + $exciseTotal;

        return [
            'amount' => $amount,
            'days' => $days,
            'access_fee' => $access,
            'daily_fee' => $daily,
            'daily_fee_with_excise' => $daily * (1 + $excise),
            'free_days' => $freeDays,
            'charged_days' => $chargedDays,
            'daily_total' => $dailyTotal,
            'excise' => $exciseTotal,
            'total_cost' => $total,
            'repay' => $amount + $total,
            'cost_pct' => $amount > 0 ? $total / $amount * 100 : 0.0,
            // Simple annualised rate, so it compares with a bank loan's APR.
            'apr' => $amount > 0 && $days > 0 ? $total / $amount * 365 / $days * 100 : 0.0,
        ];
    }

    /**
     * The same overdraft priced for a few common repayment windows.
     *
     * @return list<array<string,mixed>>
     */
    public function schedule(float $amount): array
    {
        return array_map(fn (int $d) => $this->cost($amount, $d), [1, 3, 7, 14, 30]);
    }

    public function dailyFee(float $outstanding): float
    {
        foreach ($this->config['daily'] as [$min, $max, $fee]) {
            if ($outstanding >= $min && $outstanding <= $max) {
                return (float) $fee;
            }
        }
        return 0.0;
    }

    public function bands(): array
    {
        return $this->config['daily'];
    }

    public function config(): array
    {
        return $this->config;
    }
}
