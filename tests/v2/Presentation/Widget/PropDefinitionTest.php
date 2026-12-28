<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\PropDefinition;

#[CoversClass(PropDefinition::class)]
final class PropDefinitionTest extends TestCase
{
    #[Test]
    public function constructionStoresAllFields(): void
    {
        $def = new PropDefinition(
            name: 'limit',
            type: 'int',
            default: 10,
            label: 'Item Limit',
            description: 'Maximum number of items to show.',
            min: 1,
            max: 100,
            minLength: 0,
            maxLength: 3,
            options: ['10', '25', '50'],
        );

        self::assertSame('limit', $def->name);
        self::assertSame('int', $def->type);
        self::assertSame(10, $def->default);
        self::assertSame('Item Limit', $def->label);
        self::assertSame('Maximum number of items to show.', $def->description);
        self::assertSame(1, $def->min);
        self::assertSame(100, $def->max);
        self::assertSame(0, $def->minLength);
        self::assertSame(3, $def->maxLength);
        self::assertSame(['10', '25', '50'], $def->options);
    }

    #[Test]
    public function defaultValuesForOptionalParams(): void
    {
        $def = new PropDefinition(name: 'title');

        self::assertSame('title', $def->name);
        self::assertSame('string', $def->type);
        self::assertNull($def->default);
        self::assertSame('', $def->label);
        self::assertSame('', $def->description);
        self::assertNull($def->min);
        self::assertNull($def->max);
        self::assertNull($def->minLength);
        self::assertNull($def->maxLength);
        self::assertSame([], $def->options);
    }

    #[Test]
    public function withAllConstraintsFilled(): void
    {
        $def = new PropDefinition(
            name: 'slug',
            type: 'string',
            default: 'default-slug',
            min: 0,
            max: 255,
            minLength: 3,
            maxLength: 100,
            options: ['alpha', 'beta', 'gamma'],
        );

        self::assertSame(0, $def->min);
        self::assertSame(255, $def->max);
        self::assertSame(3, $def->minLength);
        self::assertSame(100, $def->maxLength);
        self::assertCount(3, $def->options);
    }
}
