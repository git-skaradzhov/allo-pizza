<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A phone number the kitchen can actually dial: digits with the usual
 * separators (spaces, dashes, dots, slashes, brackets) and an optional
 * leading "+", holding 9–15 digits (Bulgarian landline to E.164 maximum).
 */
class PhoneNumber implements ValidationRule
{
    public const MIN_DIGITS = 9;

    public const MAX_DIGITS = 15;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('Въведете валиден телефонен номер, например 0888 123 456.');
        }
    }

    public static function isValid(string $value): bool
    {
        $value = trim($value);

        if (preg_match('/^\+?[0-9\s().\/-]+$/', $value) !== 1) {
            return false;
        }

        $digits = strlen(preg_replace('/\D/', '', $value));

        return $digits >= self::MIN_DIGITS && $digits <= self::MAX_DIGITS;
    }
}
