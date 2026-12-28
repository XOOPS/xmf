<?php

declare(strict_types=1);

namespace Xmf\Test\Notification;

use PHPUnit\Framework\TestCase;
use Xmf\Notification\ChannelInterface;
use Xmf\Notification\InAppChannel;
use Xmf\Notification\NotificationPayload;

final class InAppChannelTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private InAppChannel $channel;

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->db->exec(InAppChannel::createTableSql());
        $this->channel = new InAppChannel($this->db);
    }

    public function testImplementsChannelInterface(): void
    {
        $this->assertInstanceOf(ChannelInterface::class, $this->channel);
    }

    public function testNameReturnsInapp(): void
    {
        $this->assertSame('inapp', $this->channel->name());
    }

    public function testSendInsertsRow(): void
    {
        $payload = new NotificationPayload(subject: 'Test', body: 'Body text');

        $this->channel->send(42, $payload);

        $result = $this->db->query("SELECT COUNT(*) AS cnt FROM xoops_xmf_notifications");
        $row = $this->db->fetchArray($result);
        $this->assertSame(1, (int) $row['cnt']);
    }

    public function testSendSetsCorrectFields(): void
    {
        $payload = new NotificationPayload(
            subject: 'New Article',
            body: 'An article was published.',
            type: 'article.published',
        );

        $this->channel->send(7, $payload);

        $result = $this->db->query("SELECT * FROM xoops_xmf_notifications WHERE id = 1");
        $row = $this->db->fetchArray($result);

        $this->assertSame(7, (int) $row['user_id']);
        $this->assertSame('article.published', $row['type']);
        $this->assertSame('New Article', $row['subject']);
        $this->assertSame('An article was published.', $row['body']);
        $this->assertSame(0, (int) $row['is_read']);
        $this->assertNull($row['read_at']);
    }

    public function testSendSetsCreatedAtTimestamp(): void
    {
        $before = time();
        $this->channel->send(1, new NotificationPayload(subject: 'X', body: 'Y'));
        $after = time();

        $result = $this->db->query("SELECT created_at FROM xoops_xmf_notifications WHERE id = 1");
        $row = $this->db->fetchArray($result);
        $createdAt = (int) $row['created_at'];

        $this->assertGreaterThanOrEqual($before, $createdAt);
        $this->assertLessThanOrEqual($after, $createdAt);
    }

    public function testCreateTableSqlContainsExpectedColumns(): void
    {
        $sql = InAppChannel::createTableSql('test');

        $this->assertStringContainsString('test_xmf_notifications', $sql);
        $this->assertStringContainsString('user_id', $sql);
        $this->assertStringContainsString('type', $sql);
        $this->assertStringContainsString('subject', $sql);
        $this->assertStringContainsString('body', $sql);
        $this->assertStringContainsString('is_read', $sql);
        $this->assertStringContainsString('created_at', $sql);
        $this->assertStringContainsString('read_at', $sql);
    }

    public function testCreateTableSqlDefaultPrefix(): void
    {
        $sql = InAppChannel::createTableSql();
        $this->assertStringContainsString('xoops_xmf_notifications', $sql);
    }
}
