<?php

declare(strict_types=1);

namespace Xmf\Test\ImportExport;

use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\FieldMap;

final class FieldMapTest extends TestCase
{
    public function testBasicMapping(): void
    {
        $map = new FieldMap();
        $map->addMapping('full_name', 'name');

        $result = $map->apply(['full_name' => 'Alice', 'age' => 30]);

        self::assertSame('Alice', $result['name']);
        self::assertSame(30, $result['age']); // unmapped passthrough
        self::assertArrayNotHasKey('full_name', $result);
    }

    public function testMappingWithTransform(): void
    {
        $map = new FieldMap();
        $map->addMapping('email', 'email', static fn(mixed $v): string => strtolower((string) $v));

        $result = $map->apply(['email' => 'ALICE@TEST.COM']);

        self::assertSame('alice@test.com', $result['email']);
    }

    public function testDefaults(): void
    {
        $map = new FieldMap();
        $map->addDefault('status', 'active');
        $map->addDefault('role', 'user');

        $result = $map->apply(['name' => 'Alice']);

        self::assertSame('active', $result['status']);
        self::assertSame('user', $result['role']);
        self::assertSame('Alice', $result['name']);
    }

    public function testDefaultNotOverrideExisting(): void
    {
        $map = new FieldMap();
        $map->addDefault('status', 'active');

        $result = $map->apply(['status' => 'inactive']);

        self::assertSame('inactive', $result['status']);
    }

    public function testMultipleMappings(): void
    {
        $map = new FieldMap();
        $map->addMapping('first', 'firstName')
            ->addMapping('last', 'lastName');

        $result = $map->apply(['first' => 'Alice', 'last' => 'Smith']);

        self::assertSame('Alice', $result['firstName']);
        self::assertSame('Smith', $result['lastName']);
    }

    public function testGetTargetFields(): void
    {
        $map = new FieldMap();
        $map->addMapping('a', 'alpha')
            ->addMapping('b', 'beta');

        self::assertSame(['alpha', 'beta'], $map->getTargetFields());
    }

    public function testMissingSourcColumnSkipped(): void
    {
        $map = new FieldMap();
        $map->addMapping('missing', 'target');

        $result = $map->apply(['other' => 'value']);

        self::assertSame('value', $result['other']);
        self::assertArrayNotHasKey('target', $result);
    }

    public function testChainability(): void
    {
        $map = new FieldMap();
        $fluent = $map
            ->addMapping('a', 'b')
            ->addDefault('c', 'd');

        self::assertSame($map, $fluent);
    }
}
