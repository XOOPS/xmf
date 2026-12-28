<?php

declare(strict_types=1);

namespace Xmf\Test\Rating\Event;

use PHPUnit\Framework\TestCase;
use Xmf\Rating\Event\RatingChanged;
use Xmf\Rating\Event\RatingRecorded;
use Xmf\Rating\Event\RatingRemoved;

final class RatingEventTest extends TestCase
{
    public function testRatingRecorded(): void
    {
        $e = new RatingRecorded('xmfportal', 'page', 42, 5, '+1');
        self::assertSame('xmfportal', $e->module);
        self::assertSame('page', $e->entityType);
        self::assertSame(42, $e->entityId);
        self::assertSame(5, $e->uid);
        self::assertSame('+1', $e->value);
    }

    public function testRatingChanged(): void
    {
        $e = new RatingChanged('xmfportal', 'page', 42, 5, '3', '5');
        self::assertSame('xmfportal', $e->module);
        self::assertSame('page', $e->entityType);
        self::assertSame(42, $e->entityId);
        self::assertSame(5, $e->uid);
        self::assertSame('3', $e->oldValue);
        self::assertSame('5', $e->newValue);
    }

    public function testRatingRemoved(): void
    {
        $e = new RatingRemoved('xmfportal', 'page', 42, 5);
        self::assertSame('xmfportal', $e->module);
        self::assertSame('page', $e->entityType);
        self::assertSame(42, $e->entityId);
        self::assertSame(5, $e->uid);
    }

    public function testEventsAreReadonly(): void
    {
        $e = new RatingRecorded('mod', 'post', 1, 2, '+1');
        $ref = new \ReflectionClass($e);
        self::assertTrue($ref->isReadOnly());
        self::assertTrue($ref->isFinal());
    }
}
