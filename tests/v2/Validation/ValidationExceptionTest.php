<?php

declare(strict_types=1);

namespace Xmf\Test\Validation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Validation\ConstraintViolation;
use Xmf\Validation\ValidationException;
use Xmf\Validation\ValidationResult;

#[CoversClass(ValidationException::class)]
final class ValidationExceptionTest extends TestCase
{
    #[Test]
    public function carriesValidationResult(): void
    {
        $result = new ValidationResult([
            new ConstraintViolation('title', 'Required', 'required'),
        ]);

        $exception = new ValidationException($result);

        self::assertSame($result, $exception->result);
        self::assertTrue($exception->result->failed());
    }

    #[Test]
    public function messageIncludesFirstViolation(): void
    {
        $result = new ValidationResult([
            new ConstraintViolation('title', 'Title is required', 'required'),
        ]);

        $exception = new ValidationException($result);

        self::assertStringContainsString('Title is required', $exception->getMessage());
    }

    #[Test]
    public function messageIncludesRemainingCount(): void
    {
        $result = new ValidationResult([
            new ConstraintViolation('title', 'Title is required', 'required'),
            new ConstraintViolation('email', 'Invalid email', 'email'),
            new ConstraintViolation('name', 'Too short', 'min_length'),
        ]);

        $exception = new ValidationException($result);

        self::assertStringContainsString('Title is required', $exception->getMessage());
        self::assertStringContainsString('+2 more', $exception->getMessage());
    }

    #[Test]
    public function emptyResultUsesDefaultMessage(): void
    {
        $result = new ValidationResult();
        $exception = new ValidationException($result);

        self::assertSame('Validation failed', $exception->getMessage());
    }

    #[Test]
    public function extendsInvalidArgumentException(): void
    {
        $exception = new ValidationException(new ValidationResult());

        self::assertInstanceOf(\InvalidArgumentException::class, $exception);
    }

    #[Test]
    public function classIsFinal(): void
    {
        $ref = new \ReflectionClass(ValidationException::class);
        self::assertTrue($ref->isFinal());
    }
}
