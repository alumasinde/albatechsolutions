<?php
declare(strict_types=1);

namespace App\Tools\Paye;

/** Shape checks for a Kenyan statutory ruleset (PAYE bands, NSSF, SHIF, levies). */
final class Ruleset
{
    /** @param array<string,mixed> $rules */
    public static function assertValid(array $rules): void
    {
        foreach (['id', 'label', 'effective_from', 'paye', 'nssf', 'shif', 'housing_levy', 'nita', 'reliefs'] as $key) {
            if (!isset($rules[$key])) {
                throw new \RuntimeException("Ruleset is missing '$key'");
            }
        }
        $bands = $rules['paye']['bands'] ?? [];
        if (!is_array($bands) || $bands === []) {
            throw new \RuntimeException('Ruleset has no PAYE bands');
        }
        foreach ($bands as $band) {
            if (!isset($band['rate']) || (!isset($band['up_to']) && !array_key_exists('up_to', $band))) {
                throw new \RuntimeException('PAYE band needs rate and up_to (null = top band)');
            }
        }
    }
}
