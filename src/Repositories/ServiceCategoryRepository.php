<?php
declare(strict_types=1);

namespace App\Repositories;

/** Lookup table of service groups (it, system, website, compliance, bundle, addon). */
final class ServiceCategoryRepository extends Repository
{
    protected string $table = 'service_categories';

    /** @return array<string, string> code => name, in site order */
    public function options(): array
    {
        $out = [];
        foreach ($this->many('SELECT code, name FROM service_categories ORDER BY sort_order, code') as $r) {
            $out[$r['code']] = $r['name'];
        }
        return $out;
    }

    public function exists(string $code): bool
    {
        return (bool) $this->scalar('SELECT COUNT(*) FROM service_categories WHERE code = ?', [$code]);
    }
}
