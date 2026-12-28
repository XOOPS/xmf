<?php

declare(strict_types=1);

namespace Xmf\Test\Module\Discovery;

use PHPUnit\Framework\TestCase;
use Xmf\Module\Discovery\BootOrder;

final class BootOrderTest extends TestCase
{
    public function testSimpleLinearDependency(): void
    {
        $order = BootOrder::resolve([
            'b' => ['a'],
            'a' => [],
        ]);

        self::assertSame(['a', 'b'], $order);
    }

    public function testNoDependencies(): void
    {
        $order = BootOrder::resolve([
            'x' => [],
            'y' => [],
            'z' => [],
        ]);

        // All returned, order matches input
        self::assertCount(3, $order);
        self::assertContains('x', $order);
        self::assertContains('y', $order);
        self::assertContains('z', $order);
    }

    public function testDiamondDependency(): void
    {
        $order = BootOrder::resolve([
            'd' => ['b', 'c'],
            'b' => ['a'],
            'c' => ['a'],
            'a' => [],
        ]);

        // 'a' must come before 'b' and 'c', which must come before 'd'
        $posA = array_search('a', $order, true);
        $posB = array_search('b', $order, true);
        $posC = array_search('c', $order, true);
        $posD = array_search('d', $order, true);

        self::assertLessThan($posB, $posA);
        self::assertLessThan($posC, $posA);
        self::assertLessThan($posD, $posB);
        self::assertLessThan($posD, $posC);
    }

    public function testCircularDependencyThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Circular dependency');

        BootOrder::resolve([
            'a' => ['b'],
            'b' => ['a'],
        ]);
    }

    public function testSelfDependencyThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Circular dependency');

        BootOrder::resolve([
            'a' => ['a'],
        ]);
    }

    public function testThreeNodeCycleThrows(): void
    {
        $this->expectException(\RuntimeException::class);

        BootOrder::resolve([
            'a' => ['c'],
            'b' => ['a'],
            'c' => ['b'],
        ]);
    }

    public function testEmptyInput(): void
    {
        $order = BootOrder::resolve([]);
        self::assertSame([], $order);
    }

    public function testRealisticModuleDeps(): void
    {
        $order = BootOrder::resolve([
            'siminvoice' => ['simantz'],
            'simantz' => [],
            'simbiz' => ['simantz'],
            'salon' => ['simantz', 'bpartner'],
            'bpartner' => ['simantz'],
        ]);

        // simantz must be first (no deps)
        self::assertSame('simantz', $order[0]);

        // Everything depends on simantz — check order
        $posSimantz = array_search('simantz', $order, true);
        $posBpartner = array_search('bpartner', $order, true);
        $posSalon = array_search('salon', $order, true);

        self::assertLessThan($posBpartner, $posSimantz);
        self::assertLessThan($posSalon, $posBpartner);
    }

    public function testUnknownDependencyResolved(): void
    {
        // 'a' depends on 'unknown' which is not in the graph
        // It should still resolve — unknown gets visited with empty deps
        $order = BootOrder::resolve([
            'a' => ['unknown'],
        ]);

        self::assertCount(2, $order);
        $posUnknown = array_search('unknown', $order, true);
        $posA = array_search('a', $order, true);
        self::assertLessThan($posA, $posUnknown);
    }
}
