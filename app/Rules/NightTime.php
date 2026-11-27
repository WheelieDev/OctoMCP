<?php

namespace App\Rules;

use App\Energy\NightWindow;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A time on the hour or half hour, like 00:30, as Economy 7 night hours are.
 */
class NightTime implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! NightWindow::isValidTime($value)) {
            $fail('Choose a time on the hour or half hour, like 00:30.');
        }
    }
}
