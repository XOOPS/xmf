<?php

declare(strict_types=1);

namespace Xmf\Test\Notification;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Notification\ChannelInterface;
use Xmf\Notification\Event\NotificationFailed;
use Xmf\Notification\Event\NotificationSent;
use Xmf\Notification\InAppChannel;
use Xmf\Notification\NotificationManager;
use Xmf\Notification\NotificationPayload;
use Xmf\Queue\Queue;

final class NotificationManagerTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private ListenerProvider $provider;
    private EventBus $eventBus;

    /** @var list<object> */
    private array $events = [];

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->db->exec(InAppChannel::createTableSql());

        $this->provider = new ListenerProvider();
        $this->eventBus = new EventBus($this->provider);

        $this->events = [];

        $this->provider->addListener(NotificationSent::class, function (NotificationSent $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(NotificationFailed::class, function (NotificationFailed $e): void {
            $this->events[] = $e;
        });
    }

    private function makeSpyChannel(string $name, bool $shouldFail = false): ChannelInterface
    {
        return new class ($name, $shouldFail) implements ChannelInterface {
            /** @var list<array{userId: int, payload: NotificationPayload}> */
            public array $calls = [];

            public function __construct(
                private readonly string $channelName,
                private readonly bool $shouldFail,
            ) {
            }

            public function name(): string
            {
                return $this->channelName;
            }

            public function send(int $userId, NotificationPayload $payload): void
            {
                $this->calls[] = ['userId' => $userId, 'payload' => $payload];
                if ($this->shouldFail) {
                    throw new \RuntimeException('Channel delivery failed');
                }
            }
        };
    }

    // ─── Channel Registry ─────────────────────────────────────────────

    public function testRegisterChannel(): void
    {
        $manager = new NotificationManager($this->db);
        $manager->registerChannel($this->makeSpyChannel('test'));

        $this->assertTrue($manager->hasChannel('test'));
    }

    public function testHasChannelReturnsFalseForUnregistered(): void
    {
        $manager = new NotificationManager($this->db);
        $this->assertFalse($manager->hasChannel('nonexistent'));
    }

    public function testGetChannelNamesReturnsRegisteredNames(): void
    {
        $manager = new NotificationManager($this->db);
        $manager->registerChannel($this->makeSpyChannel('email'));
        $manager->registerChannel($this->makeSpyChannel('inapp'));

        $names = $manager->getChannelNames();
        $this->assertSame(['email', 'inapp'], $names);
    }

    // ─── Sending ──────────────────────────────────────────────────────

    public function testSendDeliversToAllChannels(): void
    {
        $ch1 = $this->makeSpyChannel('ch1');
        $ch2 = $this->makeSpyChannel('ch2');

        $manager = new NotificationManager($this->db);
        $manager->registerChannel($ch1);
        $manager->registerChannel($ch2);

        $payload = new NotificationPayload(subject: 'Hello', body: 'World');
        $manager->send(42, $payload);

        $this->assertCount(1, $ch1->calls);
        $this->assertCount(1, $ch2->calls);
        $this->assertSame(42, $ch1->calls[0]['userId']);
    }

    public function testSendViaDeliversToSpecificChannels(): void
    {
        $ch1 = $this->makeSpyChannel('ch1');
        $ch2 = $this->makeSpyChannel('ch2');

        $manager = new NotificationManager($this->db);
        $manager->registerChannel($ch1);
        $manager->registerChannel($ch2);

        $manager->sendVia(['ch1'], 7, new NotificationPayload(subject: 'X', body: 'Y'));

        $this->assertCount(1, $ch1->calls);
        $this->assertCount(0, $ch2->calls);
    }

    public function testSendViaSkipsUnregisteredChannels(): void
    {
        $ch1 = $this->makeSpyChannel('ch1');

        $manager = new NotificationManager($this->db);
        $manager->registerChannel($ch1);

        // 'unknown' channel should be skipped without error
        $manager->sendVia(['ch1', 'unknown'], 1, new NotificationPayload(subject: 'X', body: 'Y'));

        $this->assertCount(1, $ch1->calls);
    }

    public function testSendWithQueuePushesJob(): void
    {
        $this->db->exec(Queue::createTableSql());
        $queue = new Queue($this->db);

        $manager = new NotificationManager($this->db, null, $queue);
        $manager->registerChannel($this->makeSpyChannel('ch1'));

        $manager->send(42, new NotificationPayload(subject: 'Queued', body: 'Body'));

        $this->assertSame(1, $queue->pending('notifications'));
    }

    public function testSendViaWithQueuePushesJob(): void
    {
        $this->db->exec(Queue::createTableSql());
        $queue = new Queue($this->db);

        $manager = new NotificationManager($this->db, null, $queue);
        $manager->registerChannel($this->makeSpyChannel('ch1'));
        $manager->registerChannel($this->makeSpyChannel('ch2'));

        $manager->sendVia(['ch1'], 1, new NotificationPayload(subject: 'X', body: 'Y'));

        $this->assertSame(1, $queue->pending('notifications'));
    }

    // ─── Event Dispatch ───────────────────────────────────────────────

    public function testDeliverSyncDispatchesSentEvent(): void
    {
        $manager = new NotificationManager($this->db, $this->eventBus);
        $manager->registerChannel($this->makeSpyChannel('ch1'));

        $payload = new NotificationPayload(subject: 'Test', body: 'Body', type: 'test.type');
        $manager->deliverSync(['ch1'], 42, $payload);

        $this->assertCount(1, $this->events);
        $this->assertInstanceOf(NotificationSent::class, $this->events[0]);
        $this->assertSame(42, $this->events[0]->userId);
        $this->assertSame('ch1', $this->events[0]->channel);
        $this->assertSame('test.type', $this->events[0]->type);
    }

    public function testDeliverSyncDispatchesFailedEvent(): void
    {
        $manager = new NotificationManager($this->db, $this->eventBus);
        $manager->registerChannel($this->makeSpyChannel('bad', shouldFail: true));

        $manager->deliverSync(['bad'], 7, new NotificationPayload(subject: 'X', body: 'Y'));

        $this->assertCount(1, $this->events);
        $this->assertInstanceOf(NotificationFailed::class, $this->events[0]);
        $this->assertSame('Channel delivery failed', $this->events[0]->errorMessage);
    }

    public function testDeliverSyncContinuesAfterFailure(): void
    {
        $good = $this->makeSpyChannel('good');
        $bad = $this->makeSpyChannel('bad', shouldFail: true);

        $manager = new NotificationManager($this->db, $this->eventBus);
        $manager->registerChannel($bad);
        $manager->registerChannel($good);

        $manager->deliverSync(['bad', 'good'], 1, new NotificationPayload(subject: 'X', body: 'Y'));

        // Both channels were attempted
        $this->assertCount(1, $bad->calls);
        $this->assertCount(1, $good->calls);

        // One failed, one sent
        $this->assertCount(2, $this->events);
        $this->assertInstanceOf(NotificationFailed::class, $this->events[0]);
        $this->assertInstanceOf(NotificationSent::class, $this->events[1]);
    }

    public function testDeliverSyncWithNoEventBus(): void
    {
        $ch = $this->makeSpyChannel('ch1');
        $manager = new NotificationManager($this->db);
        $manager->registerChannel($ch);

        // Should not throw even without eventBus
        $manager->deliverSync(['ch1'], 1, new NotificationPayload(subject: 'X', body: 'Y'));
        $this->assertCount(1, $ch->calls);
    }

    // ─── In-App CRUD ──────────────────────────────────────────────────

    private function insertNotification(int $userId, string $type, string $subject, string $body, bool $read = false, ?int $createdAt = null): void
    {
        $table = 'xoops_xmf_notifications';
        $now = $createdAt ?? time();
        $isRead = $read ? 1 : 0;
        $readAt = $read ? $now + 100 : 'NULL';

        $sql = "INSERT INTO `{$table}` (`user_id`, `type`, `subject`, `body`, `is_read`, `created_at`, `read_at`) "
             . "VALUES ({$userId}, '{$type}', '{$subject}', '{$body}', {$isRead}, {$now}, {$readAt})";
        $this->db->exec($sql);
    }

    public function testGetUnreadReturnsOnlyUnread(): void
    {
        $this->insertNotification(42, 'test', 'Unread 1', 'Body');
        $this->insertNotification(42, 'test', 'Read 1', 'Body', read: true);
        $this->insertNotification(42, 'test', 'Unread 2', 'Body');

        $manager = new NotificationManager($this->db);
        $unread = $manager->getUnread(42);

        $this->assertCount(2, $unread);
        foreach ($unread as $notif) {
            $this->assertFalse($notif->read);
        }
    }

    public function testGetUnreadRespectsLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->insertNotification(42, 'test', "Notif {$i}", 'Body');
        }

        $manager = new NotificationManager($this->db);
        $unread = $manager->getUnread(42, limit: 3);

        $this->assertCount(3, $unread);
    }

    public function testGetUnreadReturnsEmptyForNoNotifications(): void
    {
        $manager = new NotificationManager($this->db);
        $this->assertSame([], $manager->getUnread(999));
    }

    public function testGetAllReturnsBothReadAndUnread(): void
    {
        $this->insertNotification(42, 'test', 'Unread', 'Body');
        $this->insertNotification(42, 'test', 'Read', 'Body', read: true);

        $manager = new NotificationManager($this->db);
        $all = $manager->getAll(42);

        $this->assertCount(2, $all);
    }

    public function testCountUnread(): void
    {
        $this->insertNotification(42, 'test', 'Unread 1', 'Body');
        $this->insertNotification(42, 'test', 'Unread 2', 'Body');
        $this->insertNotification(42, 'test', 'Read', 'Body', read: true);

        $manager = new NotificationManager($this->db);
        $this->assertSame(2, $manager->countUnread(42));
    }

    public function testCountUnreadReturnsZeroForNoNotifications(): void
    {
        $manager = new NotificationManager($this->db);
        $this->assertSame(0, $manager->countUnread(999));
    }

    public function testMarkRead(): void
    {
        $this->insertNotification(42, 'test', 'To Read', 'Body');

        $manager = new NotificationManager($this->db);
        $result = $manager->markRead(42, 1);

        $this->assertTrue($result);
        $this->assertSame(0, $manager->countUnread(42));

        // Verify read_at is set
        $all = $manager->getAll(42);
        $this->assertCount(1, $all);
        $this->assertTrue($all[0]->read);
        $this->assertNotNull($all[0]->readAt);
    }

    public function testMarkReadReturnsFalseForWrongUser(): void
    {
        $this->insertNotification(42, 'test', 'Notif', 'Body');

        $manager = new NotificationManager($this->db);
        $result = $manager->markRead(999, 1); // wrong user

        $this->assertFalse($result);
    }

    public function testMarkReadReturnsFalseForAlreadyRead(): void
    {
        $this->insertNotification(42, 'test', 'Read', 'Body', read: true);

        $manager = new NotificationManager($this->db);
        $result = $manager->markRead(42, 1); // already read

        $this->assertFalse($result);
    }

    public function testMarkAllRead(): void
    {
        $this->insertNotification(42, 'test', 'Unread 1', 'Body');
        $this->insertNotification(42, 'test', 'Unread 2', 'Body');
        $this->insertNotification(42, 'test', 'Read', 'Body', read: true);

        $manager = new NotificationManager($this->db);
        $count = $manager->markAllRead(42);

        $this->assertSame(2, $count);
        $this->assertSame(0, $manager->countUnread(42));
    }

    public function testDeleteNotification(): void
    {
        $this->insertNotification(42, 'test', 'To Delete', 'Body');

        $manager = new NotificationManager($this->db);
        $result = $manager->deleteNotification(42, 1);

        $this->assertTrue($result);
        $this->assertSame([], $manager->getAll(42));
    }

    public function testDeleteNotificationReturnsFalseForWrongUser(): void
    {
        $this->insertNotification(42, 'test', 'Notif', 'Body');

        $manager = new NotificationManager($this->db);
        $result = $manager->deleteNotification(999, 1);

        $this->assertFalse($result);
    }

    public function testPruneRemovesOldReadNotifications(): void
    {
        // Insert a read notification with old timestamp
        $oldTime = time() - 100000;
        $this->insertNotification(42, 'test', 'Old Read', 'Body', read: true, createdAt: $oldTime);
        // Insert a recent unread
        $this->insertNotification(42, 'test', 'Recent Unread', 'Body');

        $manager = new NotificationManager($this->db);
        $pruned = $manager->prune(olderThan: 50000);

        $this->assertSame(1, $pruned);
        // The unread one should remain
        $all = $manager->getAll(42);
        $this->assertCount(1, $all);
        $this->assertSame('Recent Unread', $all[0]->subject);
    }

    public function testPruneDoesNotRemoveUnreadNotifications(): void
    {
        $oldTime = time() - 100000;
        $this->insertNotification(42, 'test', 'Old Unread', 'Body', read: false, createdAt: $oldTime);

        $manager = new NotificationManager($this->db);
        $pruned = $manager->prune(olderThan: 50000);

        $this->assertSame(0, $pruned);
        $this->assertCount(1, $manager->getAll(42));
    }
}
