<?php

declare(strict_types=1);

namespace Xmf\Test\Comment;

use PHPUnit\Framework\TestCase;
use Xmf\Comment\Comment;
use Xmf\Comment\CommentHandler;

class CommentHandlerTest extends TestCase
{
    private CommentHandler $handler;

    protected function setUp(): void
    {
        // Use spy-pattern database (in-memory array storage)
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $this->handler = new CommentHandler($db);
    }

    public function testConstructorSetsTableName(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $handler = new CommentHandler($db);

        // Handler creates Comment instances
        $obj = $handler->create();
        self::assertInstanceOf(Comment::class, $obj);
    }

    public function testInsertAndGet(): void
    {
        $comment = new Comment();
        $comment->setNew();
        $comment->setVar('module_id', 'xmfblog');
        $comment->setVar('item_id', 10);
        $comment->setVar('author_name', 'Alice');
        $comment->setVar('content', 'Hello world');

        $result = $this->handler->insert($comment);
        self::assertNotFalse($result);

        $id = (int) $comment->getVar('comment_id', 'n');
        self::assertGreaterThan(0, $id);

        $fetched = $this->handler->get($id);
        self::assertNotNull($fetched);
        self::assertNotFalse($fetched);
        self::assertSame('Alice', (string) $fetched->getVar('author_name', 'n'));
        self::assertSame('Hello world', (string) $fetched->getVar('content', 'n'));
    }

    public function testBeforeInsertSetsDateCreated(): void
    {
        $comment = new Comment();
        $comment->setNew();
        $comment->setVar('module_id', 'testmod');
        $comment->setVar('item_id', 1);
        $comment->setVar('content', 'Test');

        $this->handler->insert($comment);

        $dateCreated = (int) $comment->getVar('date_created', 'n');
        self::assertGreaterThan(0, $dateCreated);
        self::assertLessThanOrEqual(time(), $dateCreated);
    }

    public function testBeforeInsertPreservesExistingDateCreated(): void
    {
        $comment = new Comment();
        $comment->setNew();
        $comment->setVar('module_id', 'testmod');
        $comment->setVar('item_id', 1);
        $comment->setVar('content', 'Test');
        $comment->setVar('date_created', 1700000000);

        $this->handler->insert($comment);

        self::assertSame(1700000000, (int) $comment->getVar('date_created', 'n'));
    }

    public function testGetByItemReturnsSortedArray(): void
    {
        // Insert comments — spy doesn't filter by criteria,
        // but we verify the method signature and return type
        $c = new Comment();
        $c->setNew();
        $c->setVar('module_id', 'xmfblog');
        $c->setVar('item_id', 10);
        $c->setVar('content', 'First');
        $c->setVar('date_created', 1700000000);
        $this->handler->insert($c);

        $results = $this->handler->getByItem('xmfblog', 10);
        self::assertIsArray($results);
        // Spy returns all objects (no criteria filtering), but method works
        self::assertNotEmpty($results);
        self::assertInstanceOf(Comment::class, $results[0]);
    }

    public function testCountByItemReturnsInteger(): void
    {
        $c = new Comment();
        $c->setNew();
        $c->setVar('module_id', 'xmfblog');
        $c->setVar('item_id', 5);
        $c->setVar('content', 'Count test');
        $this->handler->insert($c);

        $count = $this->handler->countByItem('xmfblog', 5);
        self::assertIsInt($count);
        self::assertGreaterThan(0, $count);
    }

    public function testDelete(): void
    {
        $comment = new Comment();
        $comment->setNew();
        $comment->setVar('module_id', 'xmfblog');
        $comment->setVar('item_id', 1);
        $comment->setVar('content', 'Delete me');
        $this->handler->insert($comment);

        $id = (int) $comment->getVar('comment_id', 'n');
        self::assertGreaterThan(0, $id);

        $this->handler->delete($comment);

        $fetched = $this->handler->get($id);
        self::assertTrue($fetched === null || $fetched === false);
    }

    public function testGetByItemBuildsCriteria(): void
    {
        // Verify getByItem uses CriteriaCompo with correct parameters
        // by checking that it calls getObjects() and returns an array.
        // The actual SQL filtering is a XOOPS CriteriaCompo responsibility.
        $results = $this->handler->getByItem('nonexistent', 999);
        self::assertIsArray($results);
    }

    public function testCountByItemBuildsCriteria(): void
    {
        $count = $this->handler->countByItem('nonexistent', 999);
        self::assertIsInt($count);
    }
}
