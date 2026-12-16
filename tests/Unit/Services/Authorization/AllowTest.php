<?php

namespace Tests\Unit\Services\Authorization;

use App\Services\Authorization\Allow;
use PHPUnit\Framework\TestCase;

class AllowTest extends TestCase
{
    public function test_privilege_lookup_resolves_names_cases_and_integers(): void
    {
        $this->assertSame(1, Allow::getPrivilege('add'));
        $this->assertSame(32, Allow::getPrivilege('VIEW'));
        $this->assertSame(1024, Allow::getPrivilege(Allow::EXPORT));
        $this->assertSame(2040, Allow::getPrivilege(2040));
    }

    public function test_unknown_privilege_name_returns_zero(): void
    {
        $this->assertSame(0, Allow::getPrivilege('NOT_A_PERMISSION'));
        $this->assertSame(0, Allow::getPrivilege(''));
    }

    public function test_allow_cases_hold_the_expected_bit_values(): void
    {
        $this->assertSame(1, Allow::ADD->value);
        $this->assertSame(2, Allow::DELETE->value);
        $this->assertSame(4, Allow::EDIT->value);
        $this->assertSame(8, Allow::LIST->value);
        $this->assertSame(16, Allow::ADMIN->value);
        $this->assertSame(32, Allow::VIEW->value);
        $this->assertSame(64, Allow::SEARCH->value);
        $this->assertSame(128, Allow::IMPORT->value);
        $this->assertSame(256, Allow::LOOKUP->value);
        $this->assertSame(512, Allow::PUSH->value);
        $this->assertSame(1024, Allow::EXPORT->value);
        $this->assertSame(2047, Allow::ALL->value);
        $this->assertSame(2048, Allow::DENY->value);
    }

    public function test_all_is_the_union_of_every_allow_bit(): void
    {
        $union = 0;

        foreach (Allow::cases() as $case) {
            if (in_array($case, [Allow::ALL, Allow::DENY], true)) {
                continue;
            }

            $union |= $case->value;
        }

        $this->assertSame(Allow::ALL->value, $union);
    }
}
