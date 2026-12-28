<?php

declare(strict_types=1);

namespace Xmf\Test\Webhook;

use PHPUnit\Framework\TestCase;
use Xmf\Webhook\WebhookManager;
use Xmf\Webhook\WebhookRegistration;

final class WebhookManagerTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private WebhookManager $manager;

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->db->exec(WebhookManager::createTableSql());
        $this->manager = new WebhookManager($this->db);
    }

    public function testRegisterReturnsRegistration(): void
    {
        $reg = $this->manager->register('ArticlePublished', 'https://hooks.example.com/xoops', 'secret123');

        $this->assertInstanceOf(WebhookRegistration::class, $reg);
        $this->assertGreaterThan(0, $reg->id);
        $this->assertSame('ArticlePublished', $reg->eventType);
        $this->assertSame('https://hooks.example.com/xoops', $reg->url);
        $this->assertSame('secret123', $reg->secret);
        $this->assertTrue($reg->active);
        $this->assertGreaterThan(0, $reg->createdAt);
        $this->assertSame($reg->createdAt, $reg->updatedAt);
    }

    public function testRegisterWithoutSecret(): void
    {
        $reg = $this->manager->register('ArticlePublished', 'https://example.com');

        $this->assertSame('', $reg->secret);
    }

    public function testUnregisterDeletesRow(): void
    {
        $reg = $this->manager->register('Test', 'https://example.com');

        $result = $this->manager->unregister($reg->id);

        $this->assertTrue($result);
        $this->assertNull($this->manager->get($reg->id));
    }

    public function testUnregisterReturnsFalseForNonExistent(): void
    {
        $this->assertFalse($this->manager->unregister(9999));
    }

    public function testGetReturnsRegistrationById(): void
    {
        $reg = $this->manager->register('Test', 'https://example.com', 'key');

        $fetched = $this->manager->get($reg->id);

        $this->assertNotNull($fetched);
        $this->assertSame($reg->id, $fetched->id);
        $this->assertSame('Test', $fetched->eventType);
        $this->assertSame('https://example.com', $fetched->url);
        $this->assertSame('key', $fetched->secret);
        $this->assertTrue($fetched->active);
    }

    public function testGetReturnsNullForMissing(): void
    {
        $this->assertNull($this->manager->get(9999));
    }

    public function testGetForEventReturnsActiveOnly(): void
    {
        $reg1 = $this->manager->register('ArticlePublished', 'https://a.com');
        $reg2 = $this->manager->register('ArticlePublished', 'https://b.com');
        $reg3 = $this->manager->register('ArticlePublished', 'https://c.com');
        $this->manager->setActive($reg2->id, false);

        $results = $this->manager->getForEvent('ArticlePublished');

        $this->assertCount(2, $results);
        $urls = array_map(fn(WebhookRegistration $r) => $r->url, $results);
        $this->assertContains('https://a.com', $urls);
        $this->assertContains('https://c.com', $urls);
    }

    public function testGetForEventReturnsEmptyForNoMatch(): void
    {
        $this->assertSame([], $this->manager->getForEvent('NonExistentEvent'));
    }

    public function testGetAllReturnsAllRegistrations(): void
    {
        $this->manager->register('Event1', 'https://a.com');
        $this->manager->register('Event2', 'https://b.com');
        $this->manager->register('Event1', 'https://c.com');

        $all = $this->manager->getAll();

        $this->assertCount(3, $all);
    }

    public function testSetActiveTogglesFlag(): void
    {
        $reg = $this->manager->register('Test', 'https://example.com');

        $this->manager->setActive($reg->id, false);
        $fetched = $this->manager->get($reg->id);
        $this->assertNotNull($fetched);
        $this->assertFalse($fetched->active);

        $this->manager->setActive($reg->id, true);
        $fetched = $this->manager->get($reg->id);
        $this->assertNotNull($fetched);
        $this->assertTrue($fetched->active);
    }

    public function testSetActiveReturnsFalseForNonExistent(): void
    {
        $this->assertFalse($this->manager->setActive(9999, true));
    }

    public function testGetActiveEventTypes(): void
    {
        $this->manager->register('Event1', 'https://a.com');
        $this->manager->register('Event2', 'https://b.com');
        $reg3 = $this->manager->register('Event3', 'https://c.com');
        $this->manager->setActive($reg3->id, false);

        $types = $this->manager->getActiveEventTypes();

        $this->assertCount(2, $types);
        $this->assertContains('Event1', $types);
        $this->assertContains('Event2', $types);
        $this->assertNotContains('Event3', $types);
    }

    public function testCreateTableSqlContainsExpectedColumns(): void
    {
        $sql = WebhookManager::createTableSql('test');

        $this->assertStringContainsString('test_xmf_webhooks', $sql);
        $this->assertStringContainsString('event_type', $sql);
        $this->assertStringContainsString('url', $sql);
        $this->assertStringContainsString('secret', $sql);
        $this->assertStringContainsString('active', $sql);
        $this->assertStringContainsString('created_at', $sql);
        $this->assertStringContainsString('updated_at', $sql);
    }

    public function testCreateTableSqlDefaultPrefix(): void
    {
        $sql = WebhookManager::createTableSql();
        $this->assertStringContainsString('xoops_xmf_webhooks', $sql);
    }
}
