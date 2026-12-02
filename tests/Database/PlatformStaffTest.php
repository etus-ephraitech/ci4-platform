<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Tests\Database;

use Ephraitech\Platform\Tests\Support\PlatformTestCase;
use Ephraitech\Platform\Users\Libraries\StaffService;
use RuntimeException;

/**
 * The platform owner's side (multi-tenant, no workspace selected): only
 * platform roles and permissions are given there, since what is given
 * there holds in every workspace. Workspace roles given platform-wide
 * before are found and taken away.
 *
 * In these tests "admin" is the platform's own staff role
 * ($centralOnlyRoles) and "owner" and "user" are workspace roles.
 */
final class PlatformStaffTest extends PlatformTestCase
{
    protected string $tenancy = 'multi';

    protected function setUp(): void
    {
        parent::setUp();

        $this->platform->centralOnlyRoles    = ['admin'];
        $this->platform->platformPermissions = ['audit.*'];

        service('tenancy')->create('acme', 'Acme Ltd', 'pro');
        service('tenancy')->create('globex', 'Globex', 'pro');
    }

    public function testOnlyPlatformRolesAreOfferedCentrally(): void
    {
        $root  = $this->createUser('root@platform.test', ['superadmin']);
        $staff = new StaffService();

        $this->assertTrue($staff->atCentral());
        $this->assertSame(['superadmin', 'admin'], $staff->platformRoles());
        $this->assertSame(['superadmin', 'admin'], array_keys($staff->assignableRoles($root)));

        // Inside a workspace, its own roles (and never the platform's).
        $inside = service('tenancy')->runAs('acme', static fn (): array => array_keys((new StaffService())->assignableRoles($root)));
        $this->assertContains('owner', $inside);
        $this->assertNotContains('admin', $inside);
        $this->assertNotContains('superadmin', $inside);
    }

    public function testWorkspaceRolesAreNotGivenCentrally(): void
    {
        $root  = $this->createUser('root@platform.test', ['superadmin']);
        $staff = new StaffService();

        try {
            $staff->create(['first_name' => 'Dan', 'last_name' => null, 'job_title' => null], 'dan@acme.test', null, ['owner'], 'generate', $root, '127.0.0.1');
            $this->fail('A workspace role was given platform-wide.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('given inside a workspace', $e->getMessage());
        }

        $made = $staff->create(['first_name' => 'Sue', 'last_name' => null, 'job_title' => null], 'sue@platform.test', null, ['admin'], 'generate', $root, '127.0.0.1');
        $this->assertSame(['admin'], service('authAuthorizer')->rolesFor($made['user'], ''));

        $this->expectException(RuntimeException::class);
        $staff->setRoles($made['user'], ['admin', 'user'], $root);
    }

    public function testAnAccountFromAWorkspaceIsGivenAPlatformRoleWithoutASecondAccount(): void
    {
        $root = $this->createUser('root@platform.test', ['superadmin']);
        $mary = $this->createUser('mary@acme.test', ['owner'], 'acme');

        $result = (new StaffService())->create(['first_name' => 'Mary', 'last_name' => null, 'job_title' => null], 'mary@acme.test', null, ['admin'], 'link', $root, '127.0.0.1');

        $this->assertTrue($result['existing']);
        $this->assertSame((int) $mary->id, (int) $result['user']->id);
        $this->assertSame(['admin'], service('authAuthorizer')->rolesFor($mary, ''));
        $this->assertContains('owner', service('authAuthorizer')->rolesFor($mary, 'acme'));

        $this->expectException(RuntimeException::class);
        (new StaffService())->create(['first_name' => 'Mary', 'last_name' => null, 'job_title' => null], 'mary@acme.test', null, ['admin'], 'link', $root, '127.0.0.1');
    }

    public function testOnlyPlatformPermissionsAreGivenCentrally(): void
    {
        $sue   = $this->createUser('sue@platform.test', ['admin']);
        $staff = new StaffService();

        $staff->grantPermission($sue, 'audit.view');
        $this->assertSame(['audit.view'], $staff->directPermissions((int) $sue->id));

        $this->expectException(RuntimeException::class);
        $staff->grantPermission($sue, 'settings.manage');
    }

    public function testWorkspaceAccessGivenPlatformWideIsFoundAndTakenAway(): void
    {
        $root = $this->createUser('root@platform.test', ['superadmin']);
        $sue  = $this->createUser('sue@platform.test', ['admin']);

        // Given before the platform kept them apart: holds in every workspace.
        $leak = $this->createUser('leak@acme.test', ['owner', 'admin']);
        service('authAuthorizer')->assignRole($leak, 'user', 'acme');
        service('authAuthorizer')->grantPermission($leak, 'crm.manage', '');
        $this->assertContains('owner', service('authAuthorizer')->rolesFor($leak, 'globex'));

        $staff = new StaffService();
        $this->assertSame([(int) $leak->id => ['roles' => ['owner'], 'permissions' => ['crm.manage']]], $staff->misplacedAccess());

        // Taking a workspace role away centrally is allowed; adding one is not.
        $this->assertSame(['from' => ['admin', 'owner'], 'to' => ['admin']], $staff->setRoles($leak, ['admin'], $root));
        service('authAuthorizer')->assignRole($leak, 'owner', '');

        $this->assertSame(['roles' => ['owner'], 'permissions' => ['crm.manage']], $staff->removeMisplacedAccess($leak));
        $this->assertSame([], $staff->misplacedAccess());
        $this->assertSame(['admin'], service('authAuthorizer')->rolesFor($leak, ''), 'the platform role stays');
        $this->assertSame(['admin', 'user'], service('authAuthorizer')->rolesFor($leak, 'acme'), 'the workspace role stays');
        $this->assertSame(['admin'], service('authAuthorizer')->rolesFor($leak, 'globex'), 'no longer an owner everywhere');

        // Every workspace's people, with their roles there.
        $this->assertSame([(int) $leak->id => ['acme' => ['user']]], $staff->workspacesFor([(int) $leak->id, (int) $sue->id]));
    }
}
