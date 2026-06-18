<?php

namespace App\Validators;

/**
 * BaseValidator
 *
 * Foundation class for all EduERP server-side validators.
 *
 * Design goals:
 *  - Zero framework dependency (no CI4 Service calls, no static methods)
 *  - Composable: each rule method returns $this so rules can be chained
 *  - Accumulating: all failures collected before returning, never stops at first
 *  - Stateless per-call: reset() wipes state so one instance can validate
 *    multiple payloads in a request lifecycle (useful in loops / bulk ops)
 *  - Returnable: validate() returns bool; errors() returns flat string array
 *    → controllers call one method and forward the array to jsonError()
 *
 * Usage pattern (in a controller):
 *
 *   $v = (new StudentValidator())->load($this->request->getPost());
 *   if (! $v->validateForCreate()) {
 *       return $this->jsonErrors($v->errors());
 *   }
 *
 * File: app/Validators/BaseValidator.php
 */
abstract class BaseValidator
{
    /** @var array<string, mixed>  The raw payload under validation */
    protected array $data = [];

    /** @var string[]  Accumulated error messages */
    private array $errors = [];

    // =========================================================================
    //  LIFECYCLE
    // =========================================================================

    /**
     * Load a payload and reset error state.
     * Always call this before any validate*() method.
     *
     * @param array<string, mixed> $data  Typically $request->getPost() or $request->getJSON(true)
     */
    public function load(array $data): static
    {
        $this->data   = $data;
        $this->errors = [];
        return $this;
    }

    /**
     * Wipe accumulated errors without replacing the payload.
     * Useful when re-running a partial validation on the same data.
     */
    public function reset(): static
    {
        $this->errors = [];
        return $this;
    }

    /**
     * Return all accumulated error messages.
     *
     * @return string[]
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Return the first error message, or an empty string if none.
     * Convenience for controllers that only surface one message at a time.
     */
    public function firstError(): string
    {
        return $this->errors[0] ?? '';
    }

    /**
     * True when no errors have been recorded.
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * True when at least one error has been recorded.
     */
    public function fails(): bool
    {
        return ! empty($this->errors);
    }

    // =========================================================================
    //  CHILD INTERFACE  — subclasses define scenario methods
    // =========================================================================

    /**
     * Validate payload for a CREATE (insert) operation.
     * Subclasses must implement this; they call the rule methods below and
     * return $this->passes() at the end.
     */
    abstract public function validateForCreate(): bool;

    /**
     * Validate payload for an UPDATE operation.
     * Subclasses must implement this. By default they can call
     * validateForCreate() or apply a lighter rule set.
     */
    abstract public function validateForUpdate(): bool;

    // =========================================================================
    //  RULE HELPERS  — protected, called by subclasses
    // =========================================================================

    /**
     * Add an error message unconditionally.
     */
    protected function addError(string $message): static
    {
        $this->errors[] = $message;
        return $this;
    }

    // ── Presence ─────────────────────────────────────────────────────────────

    /**
     * Fail if the field is missing, null, or an empty string after trimming.
     */
    protected function required(string $field, string $label): static
    {
        $value = $this->get($field);
        if ($value === null || trim((string) $value) === '') {
            $this->errors[] = "{$label} is required.";
        }
        return $this;
    }

    /**
     * Fail if the integer value of a field is less than or equal to zero.
     * Useful for FK ids: class_id, section_id, student_id, etc.
     */
    protected function requiredId(string $field, string $label): static
    {
        if ((int) ($this->data[$field] ?? 0) <= 0) {
            $this->errors[] = "{$label} is required.";
        }
        return $this;
    }

    // ── Length ────────────────────────────────────────────────────────────────

    /**
     * Fail if the field length exceeds $max characters.
     * Skips silently if the field is empty (pair with required() for mandatory fields).
     */
    protected function maxLength(string $field, int $max, string $label): static
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value !== '' && mb_strlen($value) > $max) {
            $this->errors[] = "{$label} must not exceed {$max} characters.";
        }
        return $this;
    }

    /**
     * Fail if a non-empty field is shorter than $min characters.
     */
    protected function minLength(string $field, int $min, string $label): static
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->errors[] = "{$label} must be at least {$min} characters.";
        }
        return $this;
    }

    // ── Format ────────────────────────────────────────────────────────────────

    /**
     * Fail if the field is present and non-empty but fails the regex.
     *
     * @param string $pattern  A full PCRE pattern, e.g. '/^\d{13}$/'
     */
    protected function regex(string $field, string $pattern, string $message): static
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value !== '' && ! preg_match($pattern, $value)) {
            $this->errors[] = $message;
        }
        return $this;
    }

    /**
     * Fail if the field is present and not a valid Y-m-d date string.
     */
    protected function date(string $field, string $label): static
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value === '') return $this;

        $dt = \DateTime::createFromFormat('Y-m-d', $value);
        if (! $dt || $dt->format('Y-m-d') !== $value) {
            $this->errors[] = "{$label} must be a valid date (YYYY-MM-DD).";
        }
        return $this;
    }

    /**
     * Fail if the field is present and is a future date (after today).
     */
    protected function notFutureDate(string $field, string $label): static
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value !== '' && $value > date('Y-m-d')) {
            $this->errors[] = "{$label} cannot be a future date.";
        }
        return $this;
    }

    /**
     * Fail if the field is present and not a valid phone number.
     * Accepts: 03xxxxxxxxx (11 digits), +923xxxxxxxxx (13 chars), or 923xxxxxxxxx (12 digits).
     * Intentionally permissive — international numbers are allowed.
     */
    protected function phone(string $field, string $label): static
    {
        $value = preg_replace('/\s+/', '', (string) ($this->data[$field] ?? ''));
        if ($value === '') return $this;

        $digits = preg_replace('/\D/', '', $value);
        if (strlen($digits) < 10 || strlen($digits) > 15) {
            $this->errors[] = "{$label} must be a valid phone number.";
        }
        return $this;
    }

    /**
     * Fail if the field is present and not a valid Pakistani CNIC
     * (13 digits, optionally formatted as XXXXX-XXXXXXX-X).
     */
    protected function cnic(string $field, string $label): static
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value === '') return $this;

        $digits = preg_replace('/\D/', '', $value);
        if (strlen($digits) !== 13) {
            $this->errors[] = "{$label} must be a valid 13-digit CNIC.";
        }
        return $this;
    }

    // ── Range / Set ───────────────────────────────────────────────────────────

    /**
     * Fail if the field value is not one of the allowed options.
     * Skips silently if the field is empty.
     *
     * @param array<int|string> $options
     */
    protected function inList(string $field, array $options, string $label): static
    {
        $value = $this->data[$field] ?? null;
        if ($value === null || $value === '') return $this;

        if (! in_array($value, $options, true)) {
            $this->errors[] = "{$label} must be one of: " . implode(', ', $options) . '.';
        }
        return $this;
    }

    /**
     * Fail if the numeric value of the field is below $min or above $max.
     * Skips silently if the field is empty.
     */
    protected function numericRange(string $field, float $min, float $max, string $label): static
    {
        $raw = $this->data[$field] ?? '';
        if ($raw === '' || $raw === null) return $this;

        $n = (float) $raw;
        if ($n < $min || $n > $max) {
            $this->errors[] = "{$label} must be between {$min} and {$max}.";
        }
        return $this;
    }

    // ── Conditional ──────────────────────────────────────────────────────────

    /**
     * Run $callback (which receives $this) only when the field has a truthy value.
     * Allows inline conditional rules without breaking the chain.
     *
     * Example:
     *   $this->whenPresent('discount_amount', function() {
     *       $this->numericRange('discount_amount', 0, 100000, 'Discount');
     *   });
     */
    protected function whenPresent(string $field, callable $callback): static
    {
        $value = $this->data[$field] ?? '';
        if ($value !== '' && $value !== null) {
            $callback();
        }
        return $this;
    }

    // =========================================================================
    //  INTERNAL HELPERS
    // =========================================================================

    /**
     * Retrieve a field value, returning null if not present.
     *
     * @return mixed
     */
    protected function get(string $field)
    {
        return $this->data[$field] ?? null;
    }

    /**
     * Retrieve a trimmed string value for a field.
     */
    protected function str(string $field): string
    {
        return trim((string) ($this->data[$field] ?? ''));
    }

    /**
     * Retrieve an integer value for a field.
     */
    protected function int(string $field): int
    {
        return (int) ($this->data[$field] ?? 0);
    }
}