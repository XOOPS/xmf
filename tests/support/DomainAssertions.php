<?php

declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Testing;

use PHPUnit\Framework\Assert;
use Xmf\Validation\ValidationException;

/**
 * Custom PHPUnit assertions for domain-driven testing.
 *
 * Use as a trait in your test class:
 *
 *   class MyTest extends TestCase
 *   {
 *       use DomainAssertions;
 *
 *       public function testEventFired(): void
 *       {
 *           $bus = new FakeEventBus();
 *           $bus->dispatch(new ArticlePublished(42));
 *           self::assertEventDispatched(ArticlePublished::class, $bus);
 *       }
 *   }
 */
trait DomainAssertions
{
    /**
     * Assert that a specific event class was dispatched on the FakeEventBus.
     *
     * @param class-string $eventClass
     */
    public static function assertEventDispatched(
        string $eventClass,
        FakeEventBus $bus,
        string $message = '',
    ): void {
        Assert::assertTrue(
            $bus->wasDispatched($eventClass),
            $message !== '' ? $message : "Expected event {$eventClass} to be dispatched",
        );
    }

    /**
     * Assert that a specific event class was NOT dispatched on the FakeEventBus.
     *
     * @param class-string $eventClass
     */
    public static function assertEventNotDispatched(
        string $eventClass,
        FakeEventBus $bus,
        string $message = '',
    ): void {
        Assert::assertFalse(
            $bus->wasDispatched($eventClass),
            $message !== '' ? $message : "Expected event {$eventClass} NOT to be dispatched",
        );
    }

    /**
     * Assert that a specific event class was recorded on the RecordingEventBus.
     *
     * @param class-string $eventClass
     */
    public static function assertEventRecorded(
        string $eventClass,
        RecordingEventBus $bus,
        string $message = '',
    ): void {
        Assert::assertTrue(
            $bus->wasDispatched($eventClass),
            $message !== '' ? $message : "Expected event {$eventClass} to be recorded",
        );
    }

    /**
     * Assert that a callable throws a ValidationException.
     */
    public static function assertValidationFails(
        callable $action,
        string $message = '',
    ): void {
        try {
            $action();
            Assert::fail($message !== '' ? $message : 'Expected validation to fail but it passed');
        } catch (ValidationException) {
            Assert::assertTrue(true);
        }
    }

    /**
     * Assert that a callable does NOT throw a ValidationException.
     */
    public static function assertValidationPasses(
        callable $action,
        string $message = '',
    ): void {
        try {
            $action();
            Assert::assertTrue(true);
        } catch (ValidationException $e) {
            Assert::fail(
                $message !== '' ? $message : 'Expected validation to pass but it failed: ' . $e->getMessage(),
            );
        }
    }

    /**
     * Assert two value objects are equal using their equals() method.
     */
    public static function assertValueObjectEquals(
        object $expected,
        object $actual,
        string $message = '',
    ): void {
        Assert::assertTrue(
            method_exists($expected, 'equals') && $expected->equals($actual),
            $message !== '' ? $message : sprintf(
                'Expected %s to equal %s',
                method_exists($expected, '__toString') ? (string) $expected : $expected::class,
                method_exists($actual, '__toString') ? (string) $actual : $actual::class,
            ),
        );
    }

    /**
     * Assert that an entity exists in an InMemoryRepository.
     */
    public static function assertEntityExists(
        int|string $id,
        InMemoryRepository $repo,
        string $message = '',
    ): void {
        Assert::assertTrue(
            $repo->exists($id),
            $message !== '' ? $message : "Expected entity with ID {$id} to exist in repository",
        );
    }

    /**
     * Assert that an entity does NOT exist in an InMemoryRepository.
     */
    public static function assertEntityNotExists(
        int|string $id,
        InMemoryRepository $repo,
        string $message = '',
    ): void {
        Assert::assertFalse(
            $repo->exists($id),
            $message !== '' ? $message : "Expected entity with ID {$id} NOT to exist in repository",
        );
    }
}
