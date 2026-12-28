<?php

declare(strict_types=1);

namespace Xmf\Test\Validation;

use PHPUnit\Framework\TestCase;
use Xmf\Validation\Attribute\Validate;
use Xmf\Validation\Rule\MaxLength;
use Xmf\Validation\Rule\MinLength;
use Xmf\Validation\Rule\Required;

final class ValidateAttributeTest extends TestCase
{
    public function testConstructorStoresRules(): void
    {
        $attr = new Validate(new Required(), new MinLength(3));

        self::assertCount(2, $attr->rules);
        self::assertInstanceOf(Required::class, $attr->rules[0]);
        self::assertInstanceOf(MinLength::class, $attr->rules[1]);
    }

    public function testEmptyRules(): void
    {
        $attr = new Validate();
        self::assertCount(0, $attr->rules);
    }

    public function testThreeRules(): void
    {
        $attr = new Validate(new Required(), new MinLength(3), new MaxLength(255));
        self::assertCount(3, $attr->rules);
    }

    public function testIsReadonly(): void
    {
        $attr = new Validate(new Required());
        $ref = new \ReflectionClass($attr);
        self::assertTrue($ref->isReadonly());
    }

    public function testIsAttribute(): void
    {
        $ref = new \ReflectionClass(Validate::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        self::assertCount(1, $attrs);
    }

    public function testTargetIsProperty(): void
    {
        $ref = new \ReflectionClass(Validate::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        $instance = $attrs[0]->newInstance();
        self::assertSame(\Attribute::TARGET_PROPERTY, $instance->flags);
    }
}
