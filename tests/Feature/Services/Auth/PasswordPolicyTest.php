<?php

namespace Tests\Feature\Services\Auth;

use App\Models\User;
use App\Services\Auth\PasswordPolicy;
use App\Services\Settings\OperationalSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_policy_requires_twelve_characters_and_all_character_classes(): void
    {
        $validator = Validator::make(['password' => 'short'], ['password' => [new PasswordPolicy]]);

        $this->assertTrue($validator->fails());
        $message = $validator->errors()->first('password');
        $this->assertStringContainsString('at least 12 characters', $message);
        $this->assertStringContainsString('uppercase letter', $message);
        $this->assertStringContainsString('a number', $message);
        $this->assertStringContainsString('a symbol', $message);

        $tooShort = Validator::make(['password' => 'StrongPas1!'], ['password' => [new PasswordPolicy]]);
        $this->assertTrue($tooShort->fails());
        $this->assertStringContainsString('at least 12 characters', $tooShort->errors()->first('password'));

        $valid = Validator::make(['password' => 'StrongPass1!'], ['password' => [new PasswordPolicy]]);
        $this->assertFalse($valid->fails());
    }

    public function test_runtime_operational_settings_change_enforced_password_rules(): void
    {
        $actor = User::factory()->create();

        $this->app->make(OperationalSettings::class)->update([
            'session_timeout_minutes' => 120,
            'idle_warning_seconds' => 60,
            'password_min_length' => 8,
            'password_require_mixed_case' => false,
            'password_require_number' => true,
            'password_require_symbol' => false,
            'maintenance_message' => null,
        ], $actor);

        $valid = Validator::make(['password' => 'abcdefg1'], ['password' => [new PasswordPolicy]]);
        $this->assertFalse($valid->fails());

        $missingNumber = Validator::make(['password' => 'abcdefgh'], ['password' => [new PasswordPolicy]]);
        $this->assertTrue($missingNumber->fails());
        $message = $missingNumber->errors()->first('password');
        $this->assertStringContainsString('a number', $message);
        $this->assertStringNotContainsString('uppercase letter', $message);
        $this->assertStringNotContainsString('a symbol', $message);

        $tooShort = Validator::make(['password' => 'abc1'], ['password' => [new PasswordPolicy]]);
        $this->assertTrue($tooShort->fails());
        $this->assertStringContainsString('at least 8 characters', $tooShort->errors()->first('password'));
    }
}
