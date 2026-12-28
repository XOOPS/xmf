<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\PropBag;

#[CoversClass(PropBag::class)]
final class PropBagTest extends TestCase
{
    #[Test]
    public function getReturnsStoredValue(): void
    {
        $bag = new PropBag(['color' => 'blue']);

        self::assertSame('blue', $bag->get('color'));
    }

    #[Test]
    public function getReturnsDefaultWhenKeyMissing(): void
    {
        $bag = new PropBag([]);

        self::assertNull($bag->get('missing'));
        self::assertSame('fallback', $bag->get('missing', 'fallback'));
    }

    #[Test]
    public function setAddsNewKey(): void
    {
        $bag = new PropBag([]);
        $bag->set('size', 'large');

        self::assertSame('large', $bag->get('size'));
    }

    #[Test]
    public function setOverwritesExistingKey(): void
    {
        $bag = new PropBag(['count' => 5]);
        $bag->set('count', 10);

        self::assertSame(10, $bag->get('count'));
    }

    #[Test]
    public function hasReturnsTrueForExistingKey(): void
    {
        $bag = new PropBag(['active' => true]);

        self::assertTrue($bag->has('active'));
    }

    #[Test]
    public function hasReturnsFalseForMissingKey(): void
    {
        $bag = new PropBag([]);

        self::assertFalse($bag->has('nonexistent'));
    }

    #[Test]
    public function allReturnsFullArray(): void
    {
        $props = ['a' => 1, 'b' => 'two', 'c' => null];
        $bag = new PropBag($props);

        self::assertSame($props, $bag->all());
    }

    #[Test]
    public function mutabilitySetThenGetReflectsChange(): void
    {
        $bag = new PropBag(['x' => 'original']);

        self::assertSame('original', $bag->get('x'));

        $bag->set('x', 'modified');

        self::assertSame('modified', $bag->get('x'));
        self::assertSame(['x' => 'modified'], $bag->all());
    }
}
