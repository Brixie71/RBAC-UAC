<?php

namespace App\Services\Users;

use App\Models\User;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Server-side authorization for user account lifecycle operations.
 *
 * Reuses UAC's PermissionResolver and enforces the approved User Management
 * restrictions: the actor needs the relevant table permission, users cannot
 * target themselves through administrative lifecycle endpoints, and any
 * account holding the Administrator (-1) level is protected from actors who
 * do not also hold the Administrator level. Self-targeting is always
 * rejected for password and email-change management, so a sole Administrator
 * can only manage their own account through the self-service profile flows.
 */
class UserLifecycleAuthorizer
{
    public function __construct(
        private readonly PermissionResolver $permissions,
    ) {}

    /**
     * Assert that the actor may manage the target user's password.
     *
     * @throws AuthorizationException when the actor is not authorized
     */
    public function assertCanManagePassword(User $actor, User $target): void
    {
        if (! $this->permissions->allows($actor, 'UserPasswords.php', Allow::EDIT)) {
            throw new AuthorizationException(
                'You are not authorized to manage user passwords.',
            );
        }

        if ($actor->is($target)) {
            throw new AuthorizationException(
                'You cannot manage your own password through administrative password management.',
            );
        }

        $this->assertTargetNotProtected($actor, $target);
    }

    /**
     * Assert that the actor may cancel the target user's pending email
     * change.
     *
     * @throws AuthorizationException when the actor is not authorized
     */
    public function assertCanManageEmailChange(User $actor, User $target): void
    {
        if (! $this->permissions->allows($actor, 'UserEmailChange.php', Allow::EDIT)) {
            throw new AuthorizationException(
                'You are not authorized to manage user email changes.',
            );
        }

        if ($actor->is($target)) {
            throw new AuthorizationException(
                'You cannot cancel your own pending email change through administrative management.',
            );
        }

        $this->assertTargetNotProtected($actor, $target);
    }

    /**
     * Assert that the actor may administratively edit the target user's
     * profile fields.
     *
     * Administrative profile editing requires the users EDIT permission,
     * never targets the actor's own account (self edits use the profile
     * page), and respects the protected-target restrictions.
     *
     * @throws AuthorizationException when the actor is not authorized
     */
    public function assertCanUpdateProfile(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw new AuthorizationException(
                'Use your profile page to edit your own details.',
            );
        }

        if (! $this->permissions->allows($actor, 'users', Allow::EDIT)) {
            throw new AuthorizationException(
                'You are not authorized to edit user profiles.',
            );
        }

        $this->assertTargetNotProtected($actor, $target);
    }

    /**
     * @throws AuthorizationException when the target is an Administrator
     *                                and the actor is not
     */
    private function assertTargetNotProtected(User $actor, User $target): void
    {
        if ($this->permissions->holdsAdminLevel($target)
            && ! $this->permissions->holdsAdminLevel($actor)
        ) {
            throw new AuthorizationException(
                'Only an Administrator can manage another Administrator account.',
            );
        }
    }
}
