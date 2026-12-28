<?php

declare(strict_types=1);

namespace Xmf\Test\Validation;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\Validation\ConstraintViolation;
use Xmf\Validation\ValidationException;
use Xmf\Validation\ValidationResult;

#[CoversClass(ValidationResult::class)]
final class ValidationResultTest extends TestCase
{
    #[Test]
    public function emptyResultPasses(): void
    {
        $result = new ValidationResult();

        self::assertTrue($result->passed());
        self::assertFalse($result->failed());
        self::assertSame(0, $result->count());
        self::assertSame([], $result->getViolations());
    }

    #[Test]
    public function resultWithViolationsFails(): void
    {
        $v = new ConstraintViolation('f', 'm', 'r');
        $result = new ValidationResult([$v]);

        self::assertFalse($result->passed());
        self::assertTrue($result->failed());
        self::assertSame(1, $result->count());
    }

    #[Test]
    public function getViolationsReturnsAllInOrder(): void
    {
        $v1 = new ConstraintViolation('a', 'msg1', 'r1');
        $v2 = new ConstraintViolation('b', 'msg2', 'r2');
        $result = new ValidationResult([$v1, $v2]);

        $violations = $result->getViolations();
        self::assertCount(2, $violations);
        self::assertSame('a', $violations[0]->field);
        self::assertSame('b', $violations[1]->field);
    }

    #[Test]
    public function getViolationsForFiltersbyField(): void
    {
        $v1 = new ConstraintViolation('title', 'too short', 'min_length');
        $v2 = new ConstraintViolation('email', 'invalid', 'email');
        $v3 = new ConstraintViolation('title', 'required', 'required');
        $result = new ValidationResult([$v1, $v2, $v3]);

        $titleViolations = $result->getViolationsFor('title');
        self::assertCount(2, $titleViolations);
        self::assertSame('too short', $titleViolations[0]->message);
        self::assertSame('required', $titleViolations[1]->message);
    }

    #[Test]
    public function getViolationsForReturnsEmptyForUnknownField(): void
    {
        $result = new ValidationResult([new ConstraintViolation('a', 'm', 'r')]);

        self::assertSame([], $result->getViolationsFor('nonexistent'));
    }

    #[Test]
    public function mergeCombinensTwoResults(): void
    {
        $r1 = new ValidationResult([new ConstraintViolation('a', 'm1', 'r1')]);
        $r2 = new ValidationResult([new ConstraintViolation('b', 'm2', 'r2')]);

        $merged = $r1->merge($r2);

        self::assertSame(2, $merged->count());
        self::assertSame('a', $merged->getViolations()[0]->field);
        self::assertSame('b', $merged->getViolations()[1]->field);
    }

    #[Test]
    public function mergePreservesOriginals(): void
    {
        $r1 = new ValidationResult([new ConstraintViolation('a', 'm', 'r')]);
        $r2 = new ValidationResult();

        $merged = $r1->merge($r2);

        self::assertSame(1, $r1->count());
        self::assertSame(0, $r2->count());
        self::assertSame(1, $merged->count());
    }

    #[Test]
    public function throwOnFailureDoesNothingWhenPassed(): void
    {
        $result = new ValidationResult();
        $result->throwOnFailure();

        self::assertTrue($result->passed());
    }

    #[Test]
    public function throwOnFailureThrowsWhenFailed(): void
    {
        $result = new ValidationResult([new ConstraintViolation('f', 'bad', 'r')]);

        $this->expectException(ValidationException::class);
        $result->throwOnFailure();
    }

    #[Test]
    public function jsonSerializeReturnsStructuredOutput(): void
    {
        $result = new ValidationResult([
            new ConstraintViolation('f', 'msg', 'rule', 'val'),
        ]);

        $json = $result->jsonSerialize();

        self::assertFalse($json['passed']);
        self::assertCount(1, $json['violations']);
        self::assertSame('f', $json['violations'][0]['field']);
    }

    #[Test]
    public function classIsFinalAndReadonly(): void
    {
        $ref = new \ReflectionClass(ValidationResult::class);
        self::assertTrue($ref->isFinal());
        self::assertTrue($ref->isReadOnly());
    }
}
