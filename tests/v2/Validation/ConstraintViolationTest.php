<?php

declare(strict_types=1);

namespace Xmf\Test\Validation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Validation\ConstraintViolation;

#[CoversClass(ConstraintViolation::class)]
final class ConstraintViolationTest extends TestCase
{
    #[Test]
    public function constructionStoresAllProperties(): void
    {
        $violation = new ConstraintViolation(
            field: 'email',
            message: 'Invalid email',
            rule: 'email',
            invalidValue: 'not-an-email',
        );

        self::assertSame('email', $violation->field);
        self::assertSame('Invalid email', $violation->message);
        self::assertSame('email', $violation->rule);
        self::assertSame('not-an-email', $violation->invalidValue);
    }

    #[Test]
    public function invalidValueDefaultsToNull(): void
    {
        $violation = new ConstraintViolation(
            field: 'title',
            message: 'Required',
            rule: 'required',
        );

        self::assertNull($violation->invalidValue);
    }

    #[Test]
    public function jsonSerializeReturnsAllFields(): void
    {
        $violation = new ConstraintViolation(
            field: 'name',
            message: 'Too short',
            rule: 'min_length',
            invalidValue: 'ab',
        );

        self::assertSame([
            'field' => 'name',
            'message' => 'Too short',
            'rule' => 'min_length',
            'invalidValue' => 'ab',
        ], $violation->jsonSerialize());
    }

    #[Test]
    public function jsonEncodeProducesValidJson(): void
    {
        $violation = new ConstraintViolation('f', 'm', 'r', 42);
        $encoded = json_encode($violation);

        self::assertIsString($encoded);
        self::assertTrue(json_validate($encoded));
    }

    #[Test]
    public function classIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(ConstraintViolation::class);
        self::assertTrue($ref->isFinal());
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function implementsJsonSerializable(): void
    {
        $ref = new \ReflectionClass(ConstraintViolation::class);
        self::assertTrue($ref->implementsInterface(\JsonSerializable::class));
    }
}
