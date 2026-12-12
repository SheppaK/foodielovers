<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    public function __construct(private array $data, private array $rules)
    {
    }

    public static function make(array $data, array $rules): self
    {
        $validator = new self($data, $rules);
        $validator->validate();
        return $validator;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function validate(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = is_array($ruleString) ? $ruleString : explode('|', (string) $ruleString);
            $value = $this->data[$field] ?? null;
            $string = is_string($value) ? trim($value) : $value;
            foreach ($rules as $rule) {
                $name = $rule;
                $param = null;
                if (str_contains($rule, ':')) {
                    [$name, $param] = explode(':', $rule, 2);
                }
                $message = $this->check($field, $name, $param, $string);
                if ($message !== null) {
                    $this->errors[$field][] = $message;
                    break;
                }
            }
        }
    }

    private function check(string $field, string $rule, ?string $param, mixed $value): ?string
    {
        $label = ucfirst(str_replace('_', ' ', $field));
        $empty = $value === null || $value === '' || $value === [];
        if ($rule === 'required') {
            return $empty ? $label . ' is required.' : null;
        }
        if ($empty) {
            return null;
        }
        return match ($rule) {
            'email' => filter_var((string) $value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
            'min' => mb_strlen((string) $value) >= (int) $param ? null : $label . ' must be at least ' . $param . ' characters.',
            'max' => mb_strlen((string) $value) <= (int) $param ? null : $label . ' must be at most ' . $param . ' characters.',
            'numeric' => is_numeric($value) ? null : $label . ' must be a number.',
            'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : $label . ' must be a whole number.',
            'confirmed' => ((string) $value === (string) ($this->data[$field . '_confirmation'] ?? '')) ? null : $label . ' confirmation does not match.',
            'phone' => preg_match('/^[0-9+\-\s()]{7,20}$/', (string) $value) ? null : 'Enter a valid phone number.',
            'name' => preg_match("/^[\p{L}\s'\-]{1,80}$/u", (string) $value) ? null : $label . ' contains characters that are not allowed.',
            'password' => preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', (string) $value) ? null : 'Use at least 8 characters with a letter and a number.',
            'in' => in_array((string) $value, explode(',', (string) $param), true) ? null : $label . ' is not a valid choice.',
            'url' => filter_var((string) $value, FILTER_VALIDATE_URL) ? null : 'Enter a valid URL.',
            default => null,
        };
    }
}
