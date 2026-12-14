<?php
declare(strict_types=1);

namespace App\Tools;

/**
 * Turns the Admin → Tools & rates form back into a data set, driven by the
 * schema in config/tool-admin.php. Posted values mirror the data's shape
 * (d[bands][0][2] etc.), so this only coerces types, drops deleted or empty
 * rows and checks the result still makes sense for the calculator.
 */
final class ToolDataForm
{
    public function __construct(private readonly array $schema)
    {
    }

    public static function schemaFor(string $key): ?array
    {
        $all = require BASE_PATH . '/config/tool-admin.php';
        return $all[$key] ?? null;
    }

    /**
     * @param array $original current data (unknown keys are kept)
     * @param array $posted   the d[] array from the form
     * @return array{0:array,1:array<string,string>} data, errors keyed by field path
     */
    public function apply(array $original, array $posted): array
    {
        $errors = [];
        if (!empty($this->schema['repeat'])) {
            $out = [];
            foreach (array_values($original) as $i => $record) {
                $p = $posted[$i] ?? null;
                if (!is_array($p)) {
                    $out[] = $record; // not on the form, keep as is
                    continue;
                }
                if (!empty($p['_delete'])) {
                    continue;
                }
                [$rec, $errs] = $this->applyRecord($record, $p, "$i.");
                $out[] = $rec;
                $errors += $errs;
            }
            if ($out === []) {
                $errors['_'] = 'Keep at least one ruleset.';
            }
            return [$out, $errors];
        }
        return $this->applyRecord($original, $posted, '');
    }

    /** @return array{0:array,1:array<string,string>} */
    private function applyRecord(array $data, array $posted, string $prefix): array
    {
        $errors = [];
        foreach ($this->schema['fields'] ?? [] as $path => $def) {
            [$value, $err] = self::coerce($def[1], self::get($posted, $path));
            if ($err !== null) {
                $errors[$prefix . $path] = $def[0] . ': ' . $err;
                continue;
            }
            $data = self::set($data, $path, $value);
        }
        foreach ($this->schema['tables'] ?? [] as $path => $def) {
            [$label, $mode, $columns] = $def;
            $rowsIn = self::get($posted, $path);
            $rowsIn = is_array($rowsIn) ? $rowsIn : [];
            $current = $path === '' ? $data : (self::get($data, $path) ?? []);
            $rows = [];
            foreach ($rowsIn as $rowKey => $cells) {
                if (!is_array($cells) || !empty($cells['_delete'])) {
                    continue;
                }
                $isNew = str_starts_with((string) $rowKey, '_new');
                $blank = true;
                foreach ($columns as $col => $_) {
                    if (trim((string) ($cells[$col] ?? '')) !== '' && ($cells[$col] ?? '') !== '0') {
                        $blank = false;
                    }
                }
                if ($isNew && $blank) {
                    continue; // the spare empty row
                }
                $row = $isNew ? [] : (is_array($current[$rowKey] ?? null) ? $current[$rowKey] : []);
                foreach ($columns as $col => $cdef) {
                    [$value, $err] = self::coerce($cdef[1], $cells[$col] ?? null);
                    if ($err !== null) {
                        $errors[$prefix . $path . '.' . $rowKey . '.' . $col] = "$label, {$cdef[0]}: $err";
                    }
                    $row[$col] = $value;
                }
                if (is_int(array_key_first($columns))) {
                    ksort($row);
                    $row = array_values($row);
                }
                if ($mode === 'list') {
                    $rows[] = $row;
                } elseif ($isNew && $mode === 'keyed+') {
                    $newKey = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) ($row['label'] ?? ''))), '-') ?: 'item';
                    while (isset($rows[$newKey]) || isset($current[$newKey])) {
                        $newKey .= '-2';
                    }
                    $rows[$newKey] = $row;
                } elseif (!$isNew && array_key_exists($rowKey, $current)) {
                    $rows[$rowKey] = $row;
                }
            }
            if ($mode === 'keyed') {
                // Fixed rows can't be removed; keep any the form left out.
                $rows += $current;
            }
            if ($mode === 'list') {
                // Bands are looked up in order; sort by their first column.
                $first = array_key_first($columns);
                usort($rows, static fn ($a, $b) => ($a[$first] ?? INF) <=> ($b[$first] ?? INF));
                if ($rows === []) {
                    $errors[$prefix . $path] = "$label: add at least one row.";
                }
            }
            $data = $path === '' ? $rows : self::set($data, $path, $rows);
        }
        return [$data, $errors];
    }

    /** @return array{0:mixed,1:?string} value, error */
    public static function coerce(string $type, mixed $raw): array
    {
        $nullable = str_ends_with($type, '?');
        $type = rtrim($type, '?');
        $raw = is_string($raw) ? trim($raw) : $raw;

        if ($type === 'bool') {
            return [!empty($raw), null];
        }
        if ($raw === null || $raw === '') {
            if ($nullable) {
                return [null, null];
            }
            return in_array($type, ['text', 'longtext'], true) ? ['', 'required'] : [null, 'required'];
        }
        $raw = (string) $raw;
        switch (true) {
            case $type === 'text':
                return [mb_substr(strip_tags($raw), 0, 200), null];
            case $type === 'longtext':
                return [mb_substr(strip_tags($raw), 0, 600), null];
            case $type === 'date':
                $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
                return $d && $d->format('Y-m-d') === $raw ? [$raw, null] : [null, 'use a valid date'];
            case $type === 'int':
                return ctype_digit($raw) ? [(int) $raw, null] : [null, 'whole number'];
            case $type === 'number':
            case $type === 'percent':
                $n = str_replace([',', ' ', '%'], '', $raw);
                if (!is_numeric($n) || (float) $n < 0) {
                    return [null, 'must be a number, 0 or more'];
                }
                $v = (float) $n;
                if ($type === 'percent') {
                    return $v > 100 ? [null, 'at most 100%'] : [round($v / 100, 6), null];
                }
                return [floor($v) === $v && abs($v) < PHP_INT_MAX ? (int) $v : $v, null];
            case str_starts_with($type, 'select:'):
                $options = explode('|', substr($type, 7));
                return in_array($raw, $options, true) ? [$raw, null] : [null, 'pick an option'];
        }
        return [null, 'unknown field type'];
    }

    /** Value for display in the form (percent shown as 16, not 0.16). */
    public static function display(string $type, mixed $value): string
    {
        $type = rtrim($type, '?');
        if ($value === null) {
            return '';
        }
        if ($type === 'percent') {
            return rtrim(rtrim(number_format((float) $value * 100, 4, '.', ''), '0'), '.');
        }
        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
        }
        return is_bool($value) ? ($value ? '1' : '') : (string) $value;
    }

    public static function get(array $data, string $path): mixed
    {
        if ($path === '') {
            return $data;
        }
        foreach (explode('.', $path) as $seg) {
            if (!is_array($data) || !array_key_exists($seg, $data)) {
                return null;
            }
            $data = $data[$seg];
        }
        return $data;
    }

    public static function set(array $data, string $path, mixed $value): array
    {
        $segs = explode('.', $path);
        $ref = &$data;
        foreach ($segs as $seg) {
            if (!isset($ref[$seg]) || !is_array($ref[$seg])) {
                $ref[$seg] = $ref[$seg] ?? [];
            }
            $ref = &$ref[$seg];
        }
        $ref = $value;
        return $data;
    }

    /** Form field name for a dotted path: "a.b" + prefix "0." → d[0][a][b]. */
    public static function name(string $path): string
    {
        return 'd' . implode('', array_map(static fn ($s) => '[' . $s . ']', array_filter(explode('.', $path), static fn ($s) => $s !== '')));
    }
}
