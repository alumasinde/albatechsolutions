<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    /** @param array<string,string> $rules e.g. ['email' => 'required|email|max:190'] */
    public function __construct(private array $data, array $rules)
    {
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $rulesList = explode('|', $ruleString);
            $required = in_array('required', $rulesList, true);
            if (!$required && ($value === null || $value === '')) {
                continue;
            }
            foreach ($rulesList as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = $this->check($name, $arg, $value, $field);
                if ($error) {
                    $this->errors[$field] = $error;
                    break;
                }
            }
        }
    }

    private function check(string $rule, ?string $arg, mixed $value, string $field): ?string
    {
        $label = ucfirst(str_replace('_', ' ', $field));
        return match ($rule) {
            'required' => ($value === null || $value === '' || $value === []) ? "$label is required." : null,
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
            'max' => mb_strlen((string) $value) > (int) $arg ? "$label must be at most $arg characters." : null,
            'min' => mb_strlen((string) $value) < (int) $arg ? "$label must be at least $arg characters." : null,
            'money' => preg_match('/^\d[\d,\s]*$/', (string) $value) ? null : "$label must be a number, e.g. 35,000.",
            'int' => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
            'in' => in_array((string) $value, explode(',', (string) $arg), true) ? null : "$label is not a valid option.",
            'slug' => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $value) ? null : 'Use lowercase letters, numbers and dashes only.',
            'phone_ke' => Phone::normalize((string) $value) ? null : 'Enter a valid Kenyan phone number, e.g. 0712 345 678.',
            'url' => filter_var($value, FILTER_VALIDATE_URL) ? null : 'Enter a valid URL starting with https://',
            'same' => $value === ($this->data[$arg] ?? null) ? null : "$label does not match.",
            default => null,
        };
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
