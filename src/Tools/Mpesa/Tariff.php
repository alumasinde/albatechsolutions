<?php
declare(strict_types=1);

namespace App\Tools\Mpesa;

/**
 * M-Pesa customer tariff lookup. Pure band lookup over config/mpesa-rates.php, 
 * no DB, no external calls.
 */
final class Tariff
{
    public function __construct(private readonly array $config)
    {
    }

    public static function fromFile(string $path): self
    {
        return new self(require $path);
    }

    /**
     * Fees for transacting $amount KES.
     *
     * @return array{
     *     amount: float, send: ?int, withdraw: ?int, atm: ?int,
     *     note: ?string, over_limit: bool, transactions_needed: int
     * }
     */
    public function lookup(float $amount): array
    {
        // M-Pesa moves whole shillings only; 100.50 typed in would otherwise
        // fall between the 50-100 and 101-500 bands and price as nothing.
        $amount = round($amount);
        $max = (float) $this->config['max_transaction'];
        $result = [
            'amount' => $amount,
            'send' => null,
            'withdraw' => null,
            'atm' => null,
            'note' => null,
            'over_limit' => $amount > $max,
            'over_daily' => $amount > (float) $this->config['daily_limit'],
            'transactions_needed' => $amount > $max ? (int) ceil($amount / $max) : 1,
            'send_total' => null,
            'withdraw_total' => null,
        ];

        if ($amount <= 0) {
            return $result;
        }

        // Fees are per transaction: price the first (capped) chunk for the
        // headline, then every chunk of a split amount for the totals, the
        // last chunk is smaller and often lands in a cheaper band.
        [$result['send'], $result['withdraw']] = $this->band(min($amount, $max));
        $result['atm'] = $this->atm(min($amount, $max));

        $sendTotal = 0;
        $withdrawTotal = 0;
        $left = $amount;
        while ($left > 0) {
            $chunk = min($left, $max);
            [$send, $withdraw] = $this->band($chunk);
            $sendTotal = $send === null ? null : ($sendTotal === null ? null : $sendTotal + $send);
            $withdrawTotal = $withdraw === null ? null : ($withdrawTotal === null ? null : $withdrawTotal + $withdraw);
            $left -= $chunk;
        }
        $result['send_total'] = $sendTotal;
        $result['withdraw_total'] = $withdrawTotal;

        if ($result['over_daily']) {
            $result['note'] = sprintf(
                'That is above the KES %s daily M-Pesa limit, so it has to be spread over more than one day. Each transaction is capped at KES %s and charged separately.',
                number_format((float) $this->config['daily_limit']),
                number_format($max)
            );
        } elseif ($result['over_limit']) {
            $result['note'] = sprintf(
                'M-Pesa caps a single transaction at KES %s, so this takes %d transactions. The totals add up the fee on each one.',
                number_format($max),
                $result['transactions_needed']
            );
        } elseif ($amount < (float) $this->config['min_withdrawal']) {
            $result['note'] = 'The minimum agent withdrawal is KES ' . number_format((float) $this->config['min_withdrawal']) . '.';
        } elseif ($amount < 200) {
            $result['note'] = 'ATM withdrawals start at KES 200. Below that, use an M-Pesa agent.';
        } elseif ($amount > 35000) {
            $result['note'] = 'ATM withdrawals are capped at KES 35,000. Use an agent for this amount.';
        }

        return $result;
    }

    /** @return array{0:?int,1:?int} send fee, agent withdrawal fee */
    private function band(float $amount): array
    {
        foreach ($this->config['bands'] as [$min, $bMax, $send, $withdraw]) {
            if ($amount >= $min && $amount <= $bMax) {
                return [$send, $withdraw];
            }
        }
        return [null, null];
    }

    private function atm(float $amount): ?int
    {
        foreach ($this->config['atm'] as [$min, $bMax, $fee]) {
            if ($amount >= $min && $amount <= $bMax) {
                return $fee;
            }
        }
        return null;
    }

    public function bands(): array
    {
        return $this->config['bands'];
    }

    public function atmBands(): array
    {
        return $this->config['atm'];
    }
}
