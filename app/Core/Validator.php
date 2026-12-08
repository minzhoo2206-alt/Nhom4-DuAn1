<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

final class Validator
{
    private array $errors = [];

    private const SUPPORTED_RULES = [
        'required',
        'nullable',
        'string',
        'email',
        'min',
        'max',
        'integer',
        'numeric',
        'gte',
        'lte',
        'phone',
        'confirmed',
        'same',
        'in',
        'regex',
    ];

    public function __construct(
        private array $data,
        private array $rules,
        private array $messages = [],
        private array $attributes = []
    ) {
        $this->validate();
    }

    /**
     * Create a validator instance.
     */
    public static function make(
        array $data,
        array $rules,
        array $messages = [],
        array $attributes = []
    ): self {
        return new self(
            $data,
            $rules,
            $messages,
            $attributes
        );
    }

    /**
     * Run validation rules.
     */
    private function validate(): void
    {
        foreach ($this->rules as $field => $rules) {
            $rules = is_string($rules)
                ? explode('|', $rules)
                : $rules;

            if (!is_array($rules)) {
                throw new InvalidArgumentException(
                    'Invalid validation rules.'
                );
            }

            $parsedRules = [];

            foreach ($rules as $rule) {
                if (!is_string($rule)) {
                    throw new InvalidArgumentException(
                        'Validation rule must be a string.'
                    );
                }

                [$name, $parameter] = array_pad(
                    explode(':', $rule, 2),
                    2,
                    null
                );

                $this->validateRuleDefinition(
                    $name,
                    $parameter
                );

                $parsedRules[] = [$name, $parameter];
            }

            $value = $this->data[$field] ?? null;

            $ruleNames = array_column($parsedRules, 0);

            $required = in_array(
                'required',
                $ruleNames,
                true
            );

            $nullable = in_array(
                'nullable',
                $ruleNames,
                true
            );

            if ($this->isEmpty($value)) {
                if ($required) {
                    $this->addError($field, 'required');
                    continue;
                }

                if ($nullable) {
                    continue;
                }
            }

            foreach ($parsedRules as [$name, $parameter]) {
                if ($name === 'nullable') {
                    continue;
                }

                if (!$this->checkRule(
                    $field,
                    $value,
                    $name,
                    $parameter
                )) {
                    $this->addError(
                        $field,
                        $name,
                        $parameter
                    );

                    // Stop after the first error per field.
                    break;
                }
            }
        }
    }

    /**
     * Validate rule names and parameters.
     */
    private function validateRuleDefinition(
        string $rule,
        ?string $parameter
    ): void {
        if (!in_array(
            $rule,
            self::SUPPORTED_RULES,
            true
        )) {
            throw new InvalidArgumentException(
                'Unsupported validation rule: ' . $rule
            );
        }

        if (in_array($rule, ['min', 'max'], true)) {
            if (
                $parameter === null
                || !ctype_digit($parameter)
                || filter_var(
                    $parameter,
                    FILTER_VALIDATE_INT
                ) === false
            ) {
                throw new InvalidArgumentException(
                    'Invalid length rule parameter.'
                );
            }
        }

        if (in_array($rule, ['gte', 'lte'], true)) {
            if (!$this->isNumeric($parameter)) {
                throw new InvalidArgumentException(
                    'Invalid numeric rule parameter.'
                );
            }
        }

        if (in_array(
            $rule,
            ['same', 'in', 'regex'],
            true
        )) {
            if ($parameter === null || $parameter === '') {
                throw new InvalidArgumentException(
                    'Missing parameter for rule: ' . $rule
                );
            }
        }

        if (
            $rule === 'regex'
            && @preg_match($parameter, '') === false
        ) {
            throw new InvalidArgumentException(
                'Invalid regular expression.'
            );
        }
    }

    /**
     * Check a single validation rule.
     */
    private function checkRule(
        string $field,
        mixed $value,
        string $rule,
        ?string $parameter
    ): bool {
        return match ($rule) {
            'required' => !$this->isEmpty($value),

            'string' => is_string($value),

            'email' => is_string($value)
                && filter_var(
                    $value,
                    FILTER_VALIDATE_EMAIL
                ) !== false,

            'min' => is_string($value)
                && mb_strlen($value, 'UTF-8')
                    >= (int) $parameter,

            'max' => is_string($value)
                && mb_strlen($value, 'UTF-8')
                    <= (int) $parameter,

            'integer' => $this->isInteger($value),

            'numeric' => $this->isNumeric($value),

            'gte' => $this->isNumeric($value)
                && $value >= $parameter,

            'lte' => $this->isNumeric($value)
                && $value <= $parameter,

            'phone' => is_string($value)
                && preg_match(
                    '/\A(?:0|\+84)[35789][0-9]{8}\z/',
                    $value
                ) === 1,

            'confirmed' => array_key_exists(
                $field . '_confirmation',
                $this->data
            ) && $value ===
                $this->data[$field . '_confirmation'],

            'same' => array_key_exists(
                $parameter,
                $this->data
            ) && $value === $this->data[$parameter],

            'in' => (
                is_string($value)
                || is_int($value)
            ) && in_array(
                (string) $value,
                explode(',', $parameter),
                true
            ),

            'regex' => is_string($value)
                && preg_match(
                    $parameter,
                    $value
                ) === 1,

            default => throw new InvalidArgumentException(
                'Unsupported validation rule: ' . $rule
            ),
        };
    }

    /**
     * Check whether a value is empty.
     */
    private function isEmpty(mixed $value): bool
    {
        return $value === null
            || (is_string($value) && trim($value) === '')
            || $value === [];
    }

    /**
     * Check integer values safely.
     */
    private function isInteger(mixed $value): bool
    {
        if (!is_int($value) && !is_string($value)) {
            return false;
        }

        return filter_var(
            $value,
            FILTER_VALIDATE_INT
        ) !== false;
    }

    /**
     * Check finite numeric values.
     */
    private function isNumeric(mixed $value): bool
    {
        return (
            is_int($value)
            || is_float($value)
            || is_string($value)
        )
            && is_numeric($value)
            && is_finite((float) $value);
    }

    /**
     * Add a validation error.
     */
    private function addError(
        string $field,
        string $rule,
        ?string $parameter = null
    ): void {
        $defaults = [
            'required' => ':attribute không được để trống.',
            'string' => ':attribute phải là chuỗi ký tự.',
            'email' => ':attribute không đúng định dạng email.',
            'min' => ':attribute phải có ít nhất :value ký tự.',
            'max' => ':attribute không được vượt quá :value ký tự.',
            'integer' => ':attribute phải là số nguyên.',
            'numeric' => ':attribute phải là số hợp lệ.',
            'gte' => ':attribute phải lớn hơn hoặc bằng :value.',
            'lte' => ':attribute phải nhỏ hơn hoặc bằng :value.',
            'phone' => ':attribute không đúng định dạng số điện thoại.',
            'confirmed' => ':attribute xác nhận không khớp.',
            'same' => ':attribute phải giống :other.',
            'in' => ':attribute không thuộc danh sách cho phép.',
            'regex' => ':attribute không đúng định dạng.',
        ];

        $message = $this->messages[$field . '.' . $rule]
            ?? $this->messages[$rule]
            ?? $defaults[$rule]
            ?? ':attribute không hợp lệ.';

        $attribute = $this->attributes[$field] ?? $field;

        $other = $parameter === null
            ? ''
            : ($this->attributes[$parameter] ?? $parameter);

        $this->errors[$field][] = strtr(
            $message,
            [
                ':attribute' => $attribute,
                ':value' => $parameter ?? '',
                ':other' => $other,
            ]
        );
    }

    /**
     * Check whether validation passed.
     */
    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * Check whether validation failed.
     */
    public function fails(): bool
    {
        return !$this->passes();
    }

    /**
     * Get all validation errors.
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Get the first error for a field.
     */
    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    /**
     * Check whether a field has an error.
     */
    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    /**
     * Return only fields covered by validation rules.
     */
    public function validated(): array
    {
        if ($this->fails()) {
            throw new \RuntimeException(
                'Cannot retrieve invalid data.'
            );
        }

        return array_intersect_key(
            $this->data,
            $this->rules
        );
    }
}
