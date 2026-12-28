<?php

declare(strict_types=1);

namespace Xmf\Test\Routing;

use PHPUnit\Framework\TestCase;
use Xmf\Routing\Support\ReservedPathRegistry;

final class ReservedPathRegistryTest extends TestCase
{
    public function testDetectsReservedPrefixes(): void
    {
        $registry = new ReservedPathRegistry();

        $this->assertTrue($registry->isReserved('/modules/xmfportal/front.php'));
        $this->assertTrue($registry->isReserved('/admin'));
    }

    public function testDetectsReservedExactPaths(): void
    {
        $registry = new ReservedPathRegistry();

        $this->assertTrue($registry->isReserved('/search.php'));
        $this->assertFalse($registry->isReserved('/blog-integration'));
    }
}
