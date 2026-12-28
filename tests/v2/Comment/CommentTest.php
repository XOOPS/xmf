<?php

declare(strict_types=1);

namespace Xmf\Test\Comment;

use PHPUnit\Framework\TestCase;
use Xmf\Comment\Comment;

class CommentTest extends TestCase
{
    public function testConstructorInitializesDefaults(): void
    {
        $comment = new Comment();

        self::assertSame(0, (int) $comment->getVar('comment_id', 'n'));
        self::assertSame('', (string) $comment->getVar('module_id', 'n'));
        self::assertSame(0, (int) $comment->getVar('item_id', 'n'));
        self::assertSame(0, (int) $comment->getVar('parent_id', 'n'));
        self::assertSame(0, (int) $comment->getVar('uid', 'n'));
        self::assertSame('', (string) $comment->getVar('author_name', 'n'));
        self::assertSame('', (string) $comment->getVar('author_email', 'n'));
        self::assertSame('', (string) $comment->getVar('content', 'n'));
        self::assertSame(0, (int) $comment->getVar('status', 'n'));
        self::assertSame(0, (int) $comment->getVar('date_created', 'n'));
        self::assertSame('', (string) $comment->getVar('ip_address', 'n'));
    }

    public function testSetAndGetFields(): void
    {
        $comment = new Comment();
        $comment->setVar('module_id', 'xmfblog');
        $comment->setVar('item_id', 42);
        $comment->setVar('parent_id', 5);
        $comment->setVar('uid', 7);
        $comment->setVar('author_name', 'Jane');
        $comment->setVar('author_email', 'jane@example.com');
        $comment->setVar('content', 'Great post!');
        $comment->setVar('status', 1);
        $comment->setVar('date_created', 1700000000);
        $comment->setVar('ip_address', '192.168.1.1');

        self::assertSame('xmfblog', (string) $comment->getVar('module_id', 'n'));
        self::assertSame(42, (int) $comment->getVar('item_id', 'n'));
        self::assertSame(5, (int) $comment->getVar('parent_id', 'n'));
        self::assertSame(7, (int) $comment->getVar('uid', 'n'));
        self::assertSame('Jane', (string) $comment->getVar('author_name', 'n'));
        self::assertSame('jane@example.com', (string) $comment->getVar('author_email', 'n'));
        self::assertSame('Great post!', (string) $comment->getVar('content', 'n'));
        self::assertSame(1, (int) $comment->getVar('status', 'n'));
        self::assertSame(1700000000, (int) $comment->getVar('date_created', 'n'));
        self::assertSame('192.168.1.1', (string) $comment->getVar('ip_address', 'n'));
    }

    public function testCreateTableSqlContainsExpectedColumns(): void
    {
        $sql = Comment::createTableSql('myprefix');

        self::assertStringContainsString('myprefix_xmf_comments', $sql);
        self::assertStringContainsString('comment_id', $sql);
        self::assertStringContainsString('module_id', $sql);
        self::assertStringContainsString('item_id', $sql);
        self::assertStringContainsString('parent_id', $sql);
        self::assertStringContainsString('uid', $sql);
        self::assertStringContainsString('author_name', $sql);
        self::assertStringContainsString('content', $sql);
        self::assertStringContainsString('status', $sql);
        self::assertStringContainsString('date_created', $sql);
        self::assertStringContainsString('ip_address', $sql);
    }

    public function testCreateTableSqlWithDefaultPrefix(): void
    {
        $sql = Comment::createTableSql();
        self::assertStringContainsString('xoops_xmf_comments', $sql);
    }

    public function testUsesChangeTrackingTrait(): void
    {
        $comment = new Comment();
        self::assertTrue(method_exists($comment, 'getChangedFields'));

        $comment->setVar('content', 'Updated');
        $changed = $comment->getChangedFields();
        self::assertContains('content', $changed);
    }

    public function testUsesTreeTrait(): void
    {
        $comment = new Comment();
        self::assertTrue(method_exists($comment, 'getParentId'));

        $comment->setVar('parent_id', 10);
        self::assertSame(10, $comment->getParentId());
    }
}
