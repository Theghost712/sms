<?php
/**
 * Input Validator
 * Provides comprehensive validation for all user inputs
 */

declare(strict_types=1);

namespace App\Utils;

use InvalidArgumentException;

class Validator
{
    private array $errors = [];
    private array $data = [];

    /**
     * Validate required fields
     */
    public function required(string $field, mixed $value, string $message = null): self
    {
        if (empty(trim((string)$value))) {
            $this->errors[$field] = $message ?? "{$field} is required.";
        }
        return $this;
    }

    /**
     * Validate email format
     */
    public function email(string $field, string $value, string $message = null): self
    {
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $message ?? "Invalid email format.";
        }
        return $this;
    }

    /**
     * Validate minimum length
     */
    public function minLength(string $field, string $value, int $min, string $message = null): self
    {
        if (strlen($value) < $min) {
            $this->errors[$field] = $message ?? "{$field} must be at least {$min} characters.";
        }
        return $this;
    }

    /**
     * Validate maximum length
     */
    public function maxLength(string $field, string $value, int $max, string $message = null): self
    {
        if (strlen($value) > $max) {
            $this->errors[$field] = $message ?? "{$field} must not exceed {$max} characters.";
        }
        return $this;
    }

    /**
     * Validate numeric value
     */
    public function numeric(string $field, mixed $value, string $message = null): self
    {
        if (!is_numeric($value)) {
            $this->errors[$field] = $message ?? "{$field} must be a number.";
        }
        return $this;
    }

    /**
     * Validate value is in allowed list
     */
    public function inList(string $field, string $value, array $allowed, string $message = null): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = $message ?? "Invalid {$field} value.";
        }
        return $this;
    }

    /**
     * Validate grade range (0-100)
     */
    public function grade(string $field, mixed $value, string $message = null): self
    {
        if (!is_numeric($value) || $value < 0 || $value > 100) {
            $this->errors[$field] = $message ?? "Grade must be between 0 and 100.";
        }
        return $this;
    }

    /**
     * Custom validation rule
     */
    public function custom(string $field, callable $callback, string $message): self
    {
        if (!$callback()) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    /**
     * Check if validation passed
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Get validation errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get first error message
     */
    public function getFirstError(): ?string
    {
        return !empty($this->errors) ? reset($this->errors) : null;
    }
}
