<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Tests\Database;

use Ephraitech\Platform\Libraries\Navigation;
use Ephraitech\Platform\Tests\Support\PlatformTestCase;
use ReflectionMethod;

/**
 * Menu entries that belong inside a workspace, or only with none selected.
 */
final class MenuPlacesTest extends PlatformTestCase
{
    protected string $tenancy = 'multi';

    public function testEntriesShowWhereTheyBelong(): void
    {
        service('tenancy')->create('acme', 'Acme Ltd', 'pro');

        $here = new ReflectionMethod(Navigation::class, 'here');
        $at   = static fn (string $where): bool => $here->invoke(null, ['where' => $where]);

        // No workspace selected (central).
        $this->assertSame([true, false, true], [$at('any'), $at('workspace'), $at('central')]);

        // Inside a workspace.
        $this->assertSame([true, true, false], service('tenancy')->runAs('acme', static fn (): array => [$at('any'), $at('workspace'), $at('central')]));
    }
}
