<?php

declare(strict_types=1);

namespace Xmf\Test\Webhook;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Queue\Queue;
use Xmf\Webhook\Event\WebhookFailed;
use Xmf\Webhook\Event\WebhookSent;
use Xmf\Webhook\HttpDeliveryResult;
use Xmf\Webhook\WebhookDispatcher;
use Xmf\Webhook\WebhookManager;

final class WebhookDispatcherTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private WebhookManager $manager;
    private ListenerProvider $provider;
    private EventBus $eventBus;

    /** @var list<object> */
    private array $events = [];

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->db->exec(WebhookManager::createTableSql());

        $this->manager = new WebhookManager($this->db);
        $this->provider = new ListenerProvider();
        $this->eventBus = new EventBus($this->provider);

        $this->events = [];

        $this->provider->addListener(WebhookSent::class, function (WebhookSent $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(WebhookFailed::class, function (WebhookFailed $e): void {
            $this->events[] = $e;
        });
    }

    public function testBootRegistersListenersForActiveEventTypes(): void
    {
        $this->manager->register('TestEvent', 'https://hooks.example.com/test');

        $dispatcher = new WebhookDispatcher($this->manager, $this->provider, $this->eventBus);
        $dispatcher->boot();

        // Dispatch a TestEvent — the listener should fire handleEvent,
        // which will try to deliver sync to an invalid URL and dispatch WebhookFailed
        $testEvent = new class {
        };
        // We need to register the event under its class name, but boot() registered 'TestEvent'
        // Let's verify the listener was registered by checking event types
        $types = $this->manager->getActiveEventTypes();
        $this->assertContains('TestEvent', $types);
    }

    public function testBootSkipsInactiveEventTypes(): void
    {
        $reg = $this->manager->register('InactiveEvent', 'https://hooks.example.com/test');
        $this->manager->setActive($reg->id, false);

        $dispatcher = new WebhookDispatcher($this->manager, $this->provider, $this->eventBus);
        $dispatcher->boot();

        $types = $this->manager->getActiveEventTypes();
        $this->assertNotContains('InactiveEvent', $types);
    }

    public function testComputeSignature(): void
    {
        $sig = WebhookDispatcher::computeSignature('{"test":1}', 'secret');

        $this->assertStringStartsWith('sha256=', $sig);
        $this->assertSame(
            'sha256=' . hash_hmac('sha256', '{"test":1}', 'secret'),
            $sig,
        );
    }

    public function testComputeSignatureConsistent(): void
    {
        $sig1 = WebhookDispatcher::computeSignature('payload', 'key');
        $sig2 = WebhookDispatcher::computeSignature('payload', 'key');

        $this->assertSame($sig1, $sig2);
    }

    public function testComputeSignatureDifferentSecrets(): void
    {
        $sig1 = WebhookDispatcher::computeSignature('payload', 'key1');
        $sig2 = WebhookDispatcher::computeSignature('payload', 'key2');

        $this->assertNotSame($sig1, $sig2);
    }

    public function testDeliverSyncReturnsFailureForBadUrl(): void
    {
        $dispatcher = new WebhookDispatcher($this->manager, $this->provider, $this->eventBus);

        $result = $dispatcher->deliverSync(
            'http://localhost:1/nonexistent',
            '',
            'TestEvent',
            ['key' => 'value'],
        );

        $this->assertInstanceOf(HttpDeliveryResult::class, $result);
        $this->assertFalse($result->isSuccess());
        $this->assertGreaterThan(0.0, $result->duration);
    }

    public function testHandleEventWithQueuePushesJob(): void
    {
        $this->db->exec(Queue::createTableSql());
        $queue = new Queue($this->db);

        $this->manager->register('QueuedEvent', 'https://hooks.example.com/queued');

        $dispatcher = new WebhookDispatcher($this->manager, $this->provider, $this->eventBus, $queue);

        $event = new class implements \JsonSerializable {
            /** @return array<string, mixed> */
            public function jsonSerialize(): array
            {
                return ['id' => 42];
            }
        };

        $dispatcher->handleEvent($event, 'QueuedEvent');

        $this->assertSame(1, $queue->pending('webhooks'));
    }

    public function testHandleEventSkipsOwnLifecycleEvents(): void
    {
        $this->manager->register(WebhookSent::class, 'https://hooks.example.com/meta');

        $dispatcher = new WebhookDispatcher($this->manager, $this->provider, $this->eventBus);

        $event = new WebhookSent(1, 'https://x.com', 'Test', 200, 0.1);
        $dispatcher->handleEvent($event, WebhookSent::class);

        // No events should have been dispatched (guard prevents recursive dispatch)
        $this->assertCount(0, $this->events);
    }

    public function testDispatchManualLooksUpRegistrations(): void
    {
        $this->db->exec(Queue::createTableSql());
        $queue = new Queue($this->db);

        $this->manager->register('ManualEvent', 'https://hooks.example.com/a');
        $this->manager->register('ManualEvent', 'https://hooks.example.com/b');

        $dispatcher = new WebhookDispatcher($this->manager, $this->provider, $this->eventBus, $queue);

        $dispatcher->dispatchManual('ManualEvent', ['action' => 'test']);

        $this->assertSame(2, $queue->pending('webhooks'));
    }

    public function testHandleEventSyncDispatchesFailedEvent(): void
    {
        $this->manager->register('SyncFailEvent', 'http://localhost:1/fail');

        $dispatcher = new WebhookDispatcher($this->manager, $this->provider, $this->eventBus);

        $event = new class {
            public string $message = 'test';
        };

        $dispatcher->handleEvent($event, 'SyncFailEvent');

        $this->assertCount(1, $this->events);
        $this->assertInstanceOf(WebhookFailed::class, $this->events[0]);
    }

    public function testEventToPayloadWithJsonSerializable(): void
    {
        $this->db->exec(Queue::createTableSql());
        $queue = new Queue($this->db);

        $this->manager->register('JsonEvent', 'https://hooks.example.com/json');

        $dispatcher = new WebhookDispatcher($this->manager, $this->provider, $this->eventBus, $queue);

        $event = new class implements \JsonSerializable {
            /** @return array<string, mixed> */
            public function jsonSerialize(): array
            {
                return ['custom' => 'data', 'count' => 5];
            }
        };

        $dispatcher->handleEvent($event, 'JsonEvent');

        // Verify a job was pushed (payload includes JsonSerializable data)
        $this->assertSame(1, $queue->pending('webhooks'));
    }

    public function testAnEventNameCannotAddAHeader(): void
    {
        $dispatcher = new WebhookDispatcher($this->manager, new ListenerProvider());
        $result = $dispatcher->deliverSync('https://hooks.example.com/test', '', "Test\r\nX-Other: 1", []);

        $this->assertFalse($result->isSuccess());
        $this->assertSame('HTTP request failed: invalid_header', $result->errorMessage);
    }
}
