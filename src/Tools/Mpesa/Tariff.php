<?php
declare(strict_types=1);

namespace App\Tools\Mpesa;

/**
 * M-Pesa customer tariff lookup. Pure band lookup over config/mpesa-rates.php —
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
        $max = (float) $this->config['max_transaction'];
        $result = [
            'amount' => $amount,
            'send' => null,
            'withdraw' => null,
            'atm' => null,
            'note' => null,
            'over_limit' => $amount > $max,
            'transactions_needed' => $amount > $max ? (int) ceil($amount / $max) : 1,
        ];

        if ($amount <= 0) {
            return $result;
        }

        $bandAmount = min($amount, $max); // fees apply per transaction, capped at the max
        foreach ($this->config['bands'] as [$min, $bMax, $send, $withdraw]) {
            if ($bandAmount >= $min && $bandAmount <= $bMax) {
                $result['send'] = $send;
                $result['withdraw'] = $withdraw;
                break;
            }
        }
        foreach ($this->config['atm'] as [$min, $bMax, $fee]) {
            if ($bandAmount >= $min && $bandAmount <= $bMax) {
                $result['atm'] = $fee;
                break;
            }
        }

        if ($result['over_limit']) {
            $result['note'] = sprintf(
                'M-Pesa caps a single transaction at KES %s — you\'d need %d transactions (fees apply to each).',
                number_format($max),
                $result['transactions_needed']
            );
        } elseif ($amount < (float) $this->config['min_withdrawal']) {
            $result['note'] = 'You can\'t withdraw less than KES ' . number_format((float) $this->config['min_withdrawal']) . ' at an agent.';
        } elseif ($amount < 200) {
            $result['note'] = 'ATM withdrawals start at KES 200 — below that, use an M-Pesa agent.';
        } elseif ($amount > 35000) {
            $result['note'] = 'ATM withdrawals cap at KES 35,000 — use an agent for this amount.';
        }

        return $result;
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
