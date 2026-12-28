<?php

declare(strict_types=1);

namespace Xmf\Test\Testing;

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Xmf\Testing\DomainAssertions;
use Xmf\Testing\FakeEventBus;
use Xmf\Testing\InMemoryRepository;
use Xmf\Testing\RecordingEventBus;
use Xmf\Validation\ConstraintViolation;
use Xmf\Validation\ValidationException;
use Xmf\Validation\ValidationResult;

final class DomainAssertionsTest extends TestCase
{
    use DomainAssertions;

    public function testAssertEventDispatched(): void
    {
        $bus = new FakeEventBus();
        $bus->dispatch(new \stdClass());

        self::assertEventDispatched(\stdClass::class, $bus);
    }

    public function testAssertEventDispatchedFailsWhenNotDispatched(): void
    {
        $bus = new FakeEventBus();

        $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
        self::assertEventDispatched(\stdClass::class, $bus);
    }

    public function testAssertEventNotDispatched(): void
    {
        $bus = new FakeEventBus();

        self::assertEventNotDispatched(\stdClass::class, $bus);
    }

    public function testAssertEventNotDispatchedFailsWhenDispatched(): void
    {
        $bus = new FakeEventBus();
        $bus->dispatch(new \stdClass());

        $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
        self::assertEventNotDispatched(\stdClass::class, $bus);
    }

    public function testAssertEventRecorded(): void
    {
        $bus = new RecordingEventBus();
        $bus->dispatch(new \stdClass());

        self::assertEventRecorded(\stdClass::class, $bus);
    }

    public function testAssertValidationFails(): void
    {
        self::assertValidationFails(function (): void {
            $result = new ValidationResult([
                new ConstraintViolation('name', 'name is required', 'Required'),
            ]);
            throw new ValidationException($result);
        });
    }

    public function testAssertValidationFailsFailsWhenNoException(): void
    {
        $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
        self::assertValidationFails(function (): void {
            // No exception thrown — validation passed
        });
    }

    public function testAssertValidationPasses(): void
    {
        self::assertValidationPasses(function (): void {
            // No exception — validation passed
        });
    }

    public function testAssertValidationPassesFailsWhenExceptionThrown(): void
    {
        $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
        self::assertValidationPasses(function (): void {
            $result = new ValidationResult([
                new ConstraintViolation('name', 'name is required', 'Required'),
            ]);
            throw new ValidationException($result);
        });
    }

    public function testAssertValueObjectEquals(): void
    {
        $a = new class ('hello') {
            public function __construct(private readonly string $value)
            {
            }

            public function equals(object $other): bool
            {
                return $other instanceof self && $other->value === $this->value;
            }

            public function __toString(): string
            {
                return $this->value;
            }
        };

        // Same instance should equal itself
        self::assertValueObjectEquals($a, $a);
    }

    public function testAssertEntityExists(): void
    {
        $repo = new InMemoryRepository('id');
        $entity = new class {
            public int $id = 0;
        };
        $repo->save($entity);

        self::assertEntityExists(1, $repo);
    }

    public function testAssertEntityNotExists(): void
    {
        $repo = new InMemoryRepository('id');

        self::assertEntityNotExists(999, $repo);
    }

    public function testAssertEntityExistsFailsWhenMissing(): void
    {
        $repo = new InMemoryRepository('id');

        $this->expectException(\PHPUnit\Framework\AssertionFailedError::class);
        self::assertEntityExists(1, $repo);
    }
}
