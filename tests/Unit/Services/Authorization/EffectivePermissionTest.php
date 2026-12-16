<?php

namespace Tests\Unit\Services\Authorization;

use App\Services\Authorization\Allow;
use App\Services\Authorization\EffectivePermission;
use PHPUnit\Framework\TestCase;

class EffectivePermissionTest extends TestCase
{
    public function test_allow_bits_are_granted_when_not_denied(): void
    {
        $permission = EffectivePermission::fromMasks(Allow::ALL->value, Allow::EXPORT->value);

        $this->assertTrue($permission->canAdd());
        $this->assertTrue($permission->canView());
        $this->assertTrue($permission->canAdmin());
        $this->assertFalse($permission->canExport());
        $this->assertSame(Allow::ALL->value & ~Allow::EXPORT->value, $permission->value());
    }

    public function test_deny_takes_precedence_over_allow_for_every_verb(): void
    {
        $verbs = [
            [Allow::ADD, 'canAdd'],
            [Allow::DELETE, 'canDelete'],
            [Allow::EDIT, 'canEdit'],
            [Allow::LIST, 'canList'],
            [Allow::ADMIN, 'canAdmin'],
            [Allow::VIEW, 'canView'],
            [Allow::SEARCH, 'canSearch'],
            [Allow::IMPORT, 'canImport'],
            [Allow::LOOKUP, 'canLookup'],
            [Allow::PUSH, 'canPush'],
            [Allow::EXPORT, 'canExport'],
        ];

        foreach ($verbs as [$verb, $method]) {
            $permission = EffectivePermission::fromMasks(Allow::ALL->value, $verb->value);

            $this->assertFalse($permission->{$method}(), $verb->name.' should be denied.');
            $this->assertSame(Allow::ALL->value & ~$verb->value, $permission->value());
        }
    }

    public function test_deny_mask_alone_never_grants_a_permission(): void
    {
        $permission = EffectivePermission::fromMasks(0, Allow::ALL->value);

        $this->assertSame(0, $permission->value());
        $this->assertFalse($permission->canView());
        $this->assertFalse($permission->allows(Allow::VIEW));
    }

    public function test_allows_accepts_an_enum_case(): void
    {
        $permission = EffectivePermission::fromMasks(Allow::VIEW->value, 0);

        $this->assertTrue($permission->allows(Allow::VIEW));
        $this->assertFalse($permission->allows(Allow::EDIT));
    }

    public function test_admin_bypass_grants_every_allow_bit(): void
    {
        $permission = EffectivePermission::admin();

        $this->assertSame(Allow::ALL->value, $permission->value());
        $this->assertTrue($permission->canAdmin());
        $this->assertTrue($permission->canExport());
        $this->assertTrue($permission->allows(Allow::ALL));
    }
}
