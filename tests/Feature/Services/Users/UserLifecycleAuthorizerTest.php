<?php

namespace Tests\Feature\Services\Users;

use App\Models\System;
use App\Models\User;
use App\Models\UserLevel;
use App\Models\UserLevelAssignment;
use App\Models\UserLevelPermission;
use App\Services\Authorization\Allow;
use App\Services\Users\UserLifecycleAuthorizer;
use Database\Seeders\UacFoundationSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLifecycleAuthorizerTest extends TestCase
{
    use RefreshDatabase;

    private int $levelSequence = 4000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(UacFoundationSeeder::class);
    }

    public function test_password_management_requires_permission_rejects_self_and_protects_administrators(): void
    {
        $authorizer = $this->app->make(UserLifecycleAuthorizer::class);

        $actor = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value]);
        $ordinary = User::factory()->create();
        $adminTarget = $this->makeUser([], UserLevel::ADMIN_ID);
        $otherAdmin = $this->makeUser([], UserLevel::ADMIN_ID);
        $unprivileged = User::factory()->create();
        $denied = $this->makeUser(['UserPasswords.php' => Allow::EDIT->value | Allow::DENY->value]);

        $authorizer->assertCanManagePassword($actor, $ordinary);

        $this->assertDenied(fn () => $authorizer->assertCanManagePassword($actor, $actor));
        $this->assertDenied(fn () => $authorizer->assertCanManagePassword($actor, $adminTarget));
        $this->assertDenied(fn () => $authorizer->assertCanManagePassword($unprivileged, $ordinary));
        $this->assertDenied(fn () => $authorizer->assertCanManagePassword($denied, $ordinary));

        $adminActor = $this->makeUser([], UserLevel::ADMIN_ID);
        $authorizer->assertCanManagePassword($adminActor, $adminTarget);
        $authorizer->assertCanManagePassword($adminActor, $otherAdmin);
        $authorizer->assertCanManagePassword($adminActor, $ordinary);
    }

    public function test_email_change_management_requires_permission_rejects_self_and_protects_administrators(): void
    {
        $authorizer = $this->app->make(UserLifecycleAuthorizer::class);

        $actor = $this->makeUser(['UserEmailChange.php' => Allow::EDIT->value]);
        $ordinary = User::factory()->create();
        $adminTarget = $this->makeUser([], UserLevel::ADMIN_ID);
        $otherAdmin = $this->makeUser([], UserLevel::ADMIN_ID);
        $unprivileged = User::factory()->create();
        $denied = $this->makeUser(['UserEmailChange.php' => Allow::EDIT->value | Allow::DENY->value]);

        $authorizer->assertCanManageEmailChange($actor, $ordinary);

        $this->assertDenied(fn () => $authorizer->assertCanManageEmailChange($actor, $actor));
        $this->assertDenied(fn () => $authorizer->assertCanManageEmailChange($actor, $adminTarget));
        $this->assertDenied(fn () => $authorizer->assertCanManageEmailChange($unprivileged, $ordinary));
        $this->assertDenied(fn () => $authorizer->assertCanManageEmailChange($denied, $ordinary));

        $adminActor = $this->makeUser([], UserLevel::ADMIN_ID);
        $authorizer->assertCanManageEmailChange($adminActor, $adminTarget);
        $authorizer->assertCanManageEmailChange($adminActor, $otherAdmin);
        $authorizer->assertCanManageEmailChange($adminActor, $ordinary);
    }

    public function test_profile_edit_requires_users_edit_permission_rejects_self_and_protects_administrators(): void
    {
        $authorizer = $this->app->make(UserLifecycleAuthorizer::class);

        $actor = $this->makeUser(['users' => Allow::EDIT->value]);
        $ordinary = User::factory()->create();
        $adminTarget = $this->makeUser([], UserLevel::ADMIN_ID);
        $self = User::factory()->create();
        $denied = $this->makeUser(['users' => Allow::EDIT->value | Allow::DENY->value]);

        $authorizer->assertCanUpdateProfile($actor, $ordinary);

        $this->assertDenied(fn () => $authorizer->assertCanUpdateProfile($actor, $actor));
        $this->assertDenied(fn () => $authorizer->assertCanUpdateProfile($self, $self));
        $this->assertDenied(fn () => $authorizer->assertCanUpdateProfile($self, $ordinary));
        $this->assertDenied(fn () => $authorizer->assertCanUpdateProfile($actor, $adminTarget));
        $this->assertDenied(fn () => $authorizer->assertCanUpdateProfile($denied, $ordinary));

        $adminActor = $this->makeUser([], UserLevel::ADMIN_ID);
        $authorizer->assertCanUpdateProfile($adminActor, $adminTarget);
        $authorizer->assertCanUpdateProfile($adminActor, $ordinary);
    }

    private function assertDenied(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected an AuthorizationException.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    /**
     * @param  array<string, int>  $permissions
     */
    private function makeUser(array $permissions = [], ?int $levelId = null): User
    {
        $user = User::factory()->create();

        if ($levelId === null) {
            $levelId = $this->levelSequence++;
            $system = System::query()->where('system_code', 'UAC')->firstOrFail();

            UserLevel::factory()->create([
                'user_level_id' => $levelId,
                'system_id' => $system->system_id,
            ]);

            foreach ($permissions as $table => $mask) {
                UserLevelPermission::factory()->create([
                    'user_level_id' => $levelId,
                    'table_name' => '{UAC}'.$table,
                    'permission' => $mask,
                ]);
            }
        }

        $level = UserLevel::query()->findOrFail($levelId);

        UserLevelAssignment::query()->create([
            'system_id' => $level->system_id,
            'user_id' => $user->getKey(),
            'user_level_id' => $levelId,
            'assigned_by' => $user->getKey(),
        ]);

        return $user;
    }
}
