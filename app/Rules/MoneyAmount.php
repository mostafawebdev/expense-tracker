<?php

namespace App\Rules;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MoneyAmount implements ValidationRule
{
    public function __construct(private bool $allowNegative = false)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('Enter the :attribute as a number, for example 250.00.');

            return;
        }

        try {
            $cents = Money::toCents((string) $value);
        } catch (\InvalidArgumentException) {
            $fail('Enter the :attribute as a number with at most two decimals.');

            return;
        }

        if (! $this->allowNegative && $cents < 0) {
            $fail('The :attribute cannot be negative.');
        }

        if ($cents > 999_999_999_99) {
            $fail('The :attribute is larger than this app is built to handle.');
        }
    }
}
