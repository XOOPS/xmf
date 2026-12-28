<?php

declare(strict_types=1);

namespace Xmf\Test\Convention;

use PHPUnit\Framework\TestCase;
use Xmf\Convention\ConventionRegistry;
use Xmf\Convention\DiscoveryConvention;
use Xmf\Convention\NamingConvention;

final class ConventionRegistryTest extends TestCase
{
    private ConventionRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new ConventionRegistry('/modules');
    }

    public function testRegisterAndIsRegistered(): void
    {
        self::assertFalse($this->registry->isRegistered('xmfblog'));

        $this->registry->register('xmfblog');

        self::assertTrue($this->registry->isRegistered('xmfblog'));
    }

    public function testRegisterNormalizesToLowercase(): void
    {
        $this->registry->register('XmfBlog');

        self::assertTrue($this->registry->isRegistered('xmfblog'));
        self::assertTrue($this->registry->isRegistered('XmfBlog'));
    }

    public function testDuplicateRegistrationIsIgnored(): void
    {
        $this->registry->register('xmfblog');
        $this->registry->register('xmfblog');

        self::assertCount(1, $this->registry->all());
    }

    public function testAll(): void
    {
        $this->registry->register('xmfblog');
        $this->registry->register('simantz');

        self::assertSame(['xmfblog', 'simantz'], $this->registry->all());
    }

    public function testNamingReturnsCachedInstance(): void
    {
        $naming1 = $this->registry->naming('xmfblog');
        $naming2 = $this->registry->naming('xmfblog');

        self::assertInstanceOf(NamingConvention::class, $naming1);
        self::assertSame($naming1, $naming2);
        self::assertSame('xmfblog', $naming1->dirname);
    }

    public function testDiscoveryReturnsCachedInstance(): void
    {
        $discovery1 = $this->registry->discovery('xmfblog');
        $discovery2 = $this->registry->discovery('xmfblog');

        self::assertInstanceOf(DiscoveryConvention::class, $discovery1);
        self::assertSame($discovery1, $discovery2);
        self::assertSame('/modules/xmfblog', $discovery1->modulePath);
    }

    public function testDiscoveryUsesSharedNaming(): void
    {
        $naming = $this->registry->naming('xmfblog');
        $discovery = $this->registry->discovery('xmfblog');

        self::assertSame($naming, $discovery->naming());
    }

    public function testMultipleModules(): void
    {
        $this->registry->register('xmfblog');
        $this->registry->register('simantz');

        $blog = $this->registry->naming('xmfblog');
        $sim = $this->registry->naming('simantz');

        self::assertSame('xmfblog', $blog->dirname);
        self::assertSame('simantz', $sim->dirname);
        self::assertNotSame($blog, $sim);
    }
}
