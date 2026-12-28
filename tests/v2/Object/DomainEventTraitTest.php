<?php

declare(strict_types=1);

namespace Xmf\Test\Object;

use PHPUnit\Framework\TestCase;
use Xmf\Object\DomainEventAwareInterface;
use Xmf\Object\DomainEventTrait;

final class DomainEventTraitTest extends TestCase
{
    private DomainEventAwareInterface $entity;

    protected function setUp(): void
    {
        $this->entity = new class extends \XoopsObject implements DomainEventAwareInterface {
            use DomainEventTrait;

            public function __construct()
            {
                $this->initVar('id', XOBJ_DTYPE_INT, 0);
            }
        };
    }

    public function testRecordAndReleaseEvents(): void
    {
        $event1 = new \stdClass();
        $event2 = new \stdClass();

        $this->entity->recordEvent($event1);
        $this->entity->recordEvent($event2);

        $released = $this->entity->releaseEvents();

        $this->assertCount(2, $released);
        $this->assertSame($event1, $released[0]);
        $this->assertSame($event2, $released[1]);
    }

    public function testReleaseEventsClearsBuffer(): void
    {
        $this->entity->recordEvent(new \stdClass());
        $this->entity->releaseEvents();

        $this->assertSame([], $this->entity->releaseEvents());
    }

    public function testClearEventsDiscardsWithoutReturning(): void
    {
        $this->entity->recordEvent(new \stdClass());
        $this->entity->recordEvent(new \stdClass());

        $this->entity->clearEvents();

        $this->assertSame([], $this->entity->releaseEvents());
    }

    public function testReleaseEventsOnEmptyBuffer(): void
    {
        $this->assertSame([], $this->entity->releaseEvents());
    }

    public function testEventOrderIsPreserved(): void
    {
        $events = [];
        for ($i = 0; $i < 5; $i++) {
            $e = (object) ['order' => $i];
            $events[] = $e;
            $this->entity->recordEvent($e);
        }

        $released = $this->entity->releaseEvents();

        for ($i = 0; $i < 5; $i++) {
            $this->assertSame($events[$i], $released[$i]);
        }
    }
}
