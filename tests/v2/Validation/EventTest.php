<?php

declare(strict_types=1);

namespace Xmf\Test\Validation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Validation\Event\ValidationFailed;
use Xmf\Validation\Event\ValidationPassed;

#[CoversClass(ValidationPassed::class)]
#[CoversClass(ValidationFailed::class)]
final class EventTest extends TestCase
{
    #[Test]
    public function validationPassedStoresFields(): void
    {
        $event = new ValidationPassed(fields: ['title', 'email']);

        self::assertSame(['title', 'email'], $event->fields);
    }

    #[Test]
    public function validationPassedIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(ValidationPassed::class);
        self::assertTrue($ref->isFinal());
        self::assertTrue($ref->isReadOnly());
    }

    #[Test]
    public function validationFailedStoresAllProperties(): void
    {
        $event = new ValidationFailed(
            fields: ['title', 'email'],
            violationCount: 3,
            firstMessage: 'Title is required',
        );

        self::assertSame(['title', 'email'], $event->fields);
        self::assertSame(3, $event->violationCount);
        self::assertSame('Title is required', $event->firstMessage);
    }

    #[Test]
    public function validationFailedIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(ValidationFailed::class);
        self::assertTrue($ref->isFinal());
        self::assertTrue($ref->isReadOnly());
    }
}
