<?php
declare(strict_types=1);

namespace App\Tools\Kra;

/**
 * KRA late filing / late payment penalties and interest for one return,
 * plus what the Finance Act 2026 amnesty would waive. Month counts follow
 * the Tax Procedures Act wording "per month or part thereof".
 */
final class PenaltyCalculator
{
    public function __construct(private readonly array $config)
    {
    }

    public static function fromFile(string $path): self
    {
        return new self(require $path);
    }

    public function types(): array
    {
        return $this->config['types'];
    }

    public function config(): array
    {
        return $this->config;
    }

    /**
     * @param string $dueDate     Y-m-d the return/payment was due
     * @param string $paidOn      Y-m-d the tax is (or will be) paid and filed
     * @param bool   $filedLate   whether the return itself is late (not just the payment)
     * @return array<string,mixed>|null null when inputs are unusable
     */
    public function compute(string $type, float $tax, string $dueDate, string $paidOn, bool $filedLate = true): ?array
    {
        $rules = $this->config['types'][$type] ?? null;
        $due = \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
        $paid = \DateTimeImmutable::createFromFormat('!Y-m-d', $paidOn);
        if ($rules === null || $due === false || $paid === false) {
            return null;
        }
        $tax = max(0.0, $tax);
        $months = self::monthsLate($due, $paid);

        $filing = 0.0;
        if ($filedLate && $months > 0) {
            $filing = isset($rules['filing_per_month'])
                ? (float) $rules['filing_per_month'] * $months
                : max($tax * (float) $rules['filing_rate'], (float) $rules['filing_min']);
        }
        $payment = $months > 0 ? $tax * (float) $this->config['payment_rate'] : 0.0;
        $interest = $tax * (float) $this->config['interest_monthly'] * $months;
        $extras = $filing + $payment + $interest;

        $amnesty = $this->config['amnesty'];
        $coveredPeriod = $dueDate <= $amnesty['periods_up_to'];
        $amnestyOpen = date('Y-m-d') <= $amnesty['pay_by'];
        $paidInTime = $paidOn <= $amnesty['pay_by'];

        return [
            'type' => $type,
            'label' => $rules['label'],
            'tax' => $tax,
            'due' => $due,
            'paid' => $paid,
            'months' => $months,
            'days' => $paid > $due ? (int) $due->diff($paid)->days : 0,
            'filed_late' => $filedLate,
            'filing_penalty' => $filing,
            'payment_penalty' => $payment,
            'interest' => $interest,
            'penalties_total' => $extras,
            'total' => $tax + $extras,
            'amnesty_eligible' => $coveredPeriod && $amnestyOpen && $paidInTime && $extras > 0,
            'amnesty_period_covered' => $coveredPeriod,
            'amnesty_open' => $amnestyOpen,
            'amnesty_pay_by' => $amnesty['pay_by'],
            'amnesty_saving' => $coveredPeriod && $amnestyOpen ? $extras : 0.0,
        ];
    }

    /** Whole months late, rounding any part month up; 0 if on time. */
    public static function monthsLate(\DateTimeImmutable $due, \DateTimeImmutable $paid): int
    {
        if ($paid <= $due) {
            return 0;
        }
        $diff = $due->diff($paid);
        $months = $diff->y * 12 + $diff->m;
        return $diff->d > 0 ? $months + 1 : max(1, $months);
    }
}
