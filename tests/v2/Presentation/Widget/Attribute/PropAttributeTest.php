<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Widget\Attribute;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Widget\Attribute\Prop;

#[CoversClass(Prop::class)]
final class PropAttributeTest extends TestCase
{
    #[Test]
    public function constructionStoresAllProperties(): void
    {
        $prop = new Prop(
            type: 'int',
            default: 10,
            label: 'Post Count',
            description: 'Number of posts to show.',
            min: 1,
            max: 100,
            minLength: null,
            maxLength: null,
            options: ['a' => 'Option A', 'b' => 'Option B'],
        );

        self::assertSame('int', $prop->type);
        self::assertSame(10, $prop->default);
        self::assertSame('Post Count', $prop->label);
        self::assertSame('Number of posts to show.', $prop->description);
        self::assertSame(1, $prop->min);
        self::assertSame(100, $prop->max);
        self::assertNull($prop->minLength);
        self::assertNull($prop->maxLength);
        self::assertSame(['a' => 'Option A', 'b' => 'Option B'], $prop->options);
    }

    #[Test]
    public function defaultValues(): void
    {
        $prop = new Prop();

        self::assertSame('string', $prop->type);
        self::assertNull($prop->default);
        self::assertSame('', $prop->label);
        self::assertSame('', $prop->description);
        self::assertNull($prop->min);
        self::assertNull($prop->max);
        self::assertNull($prop->minLength);
        self::assertNull($prop->maxLength);
        self::assertSame([], $prop->options);
    }

    #[Test]
    public function isReadonlyClass(): void
    {
        $ref = new \ReflectionClass(Prop::class);
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function reflectionConfirmsTargetPropertyNotRepeatable(): void
    {
        $ref = new \ReflectionClass(Prop::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        self::assertNotEmpty($attrs);
        $attr = $attrs[0]->newInstance();
        self::assertSame(\Attribute::TARGET_PROPERTY, $attr->flags);
        self::assertSame(0, $attr->flags & \Attribute::IS_REPEATABLE);
    }
}
