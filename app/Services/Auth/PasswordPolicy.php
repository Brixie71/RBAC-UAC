<?php

namespace App\Services\Auth;

use App\Services\Settings\OperationalSettings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Account password policy backed by operational settings.
 *
 * Defaults preserve the approved twelve-character rule with mixed case,
 * number, and symbol requirements unless an administrator changes them.
 */
class PasswordPolicy implements ValidationRule
{
    /**
     * Default minimum accepted password length.
     */
    public const MIN_LENGTH = 12;

    public function __construct(
        private ?OperationalSettings $settings = null,
    ) {}

    /**
     * @param  Closure(string):PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $settings = $this->settings ?? app(OperationalSettings::class);
        $password = is_string($value) ? $value : '';
        $missing = [];
        $minLength = $settings->passwordMinLength();

        if (mb_strlen($password) < $minLength) {
            $missing[] = 'be at least '.$minLength.' characters';
        }

        if ($settings->passwordRequiresMixedCase()) {
            if (! preg_match('/[A-Z]/', $password)) {
                $missing[] = 'include an uppercase letter';
            }

            if (! preg_match('/[a-z]/', $password)) {
                $missing[] = 'include a lowercase letter';
            }
        }

        if ($settings->passwordRequiresNumber() && ! preg_match('/[0-9]/', $password)) {
            $missing[] = 'include a number';
        }

        if ($settings->passwordRequiresSymbol() && ! preg_match('/[^A-Za-z0-9]/', $password)) {
            $missing[] = 'include a symbol';
        }

        if ($missing !== []) {
            $fail('The :attribute must '.implode(', ', $missing).'.');
        }
    }
}
