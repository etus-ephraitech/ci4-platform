<?php

declare(strict_types=1);

namespace Ephraitech\Platform\Tests\Database;

use Ephraitech\Platform\Libraries\Navigation;
use Ephraitech\Platform\Tests\Support\PlatformTestCase;
use ReflectionMethod;

/**
 * A single install is both a workspace and central: everything shows.
 */
final class MenuPlacesSingleTest extends PlatformTestCase
{
    public function testASingleInstallShowsEverything(): void
    {
        $here = new ReflectionMethod(Navigation::class, 'here');

        $this->assertTrue($here->invoke(null, ['where' => 'workspace']));
        $this->assertTrue($here->invoke(null, ['where' => 'central']));
    }
}
