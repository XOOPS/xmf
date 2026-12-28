<?php

declare(strict_types=1);

namespace Xmf\Test\Comment;

use PHPUnit\Framework\TestCase;
use Xmf\Comment\Comment;
use Xmf\Comment\CommentHandler;
use Xmf\Comment\CommentManager;
use Xmf\Comment\Event\CommentApproved;
use Xmf\Comment\Event\CommentCreated;
use Xmf\Comment\Event\CommentDeleted;
use Xmf\Enum\ObjectStatus;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;

class CommentManagerTest extends TestCase
{
    private CommentHandler $handler;
    private EventBus $eventBus;
    private ListenerProvider $provider;
    private CommentManager $manager;
    /** @var object[] */
    private array $dispatchedEvents = [];

    protected function setUp(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $this->handler = new CommentHandler($db);
        $this->provider = new ListenerProvider();
        $this->eventBus = new EventBus($this->provider);
        $this->manager = new CommentManager($this->handler, $this->eventBus);
        $this->dispatchedEvents = [];

        // Capture all dispatched events
        $this->provider->addListener(CommentCreated::class, function (CommentCreated $e) {
            $this->dispatchedEvents[] = $e;
        });
        $this->provider->addListener(CommentApproved::class, function (CommentApproved $e) {
            $this->dispatchedEvents[] = $e;
        });
        $this->provider->addListener(CommentDeleted::class, function (CommentDeleted $e) {
            $this->dispatchedEvents[] = $e;
        });
    }

    private function makeComment(string $moduleId = 'xmfblog', int $itemId = 1): Comment
    {
        $comment = new Comment();
        $comment->setNew();
        $comment->setVar('module_id', $moduleId);
        $comment->setVar('item_id', $itemId);
        $comment->setVar('uid', 5);
        $comment->setVar('author_name', 'Tester');
        $comment->setVar('content', 'Test comment');
        return $comment;
    }

    public function testSubmitSavesAndDispatchesEvent(): void
    {
        $comment = $this->makeComment();
        $result = $this->manager->submit($comment);

        // Saved with ID
        $id = (int) $result->getVar('comment_id', 'n');
        self::assertGreaterThan(0, $id);

        // Event dispatched
        self::assertCount(1, $this->dispatchedEvents);
        $event = $this->dispatchedEvents[0];
        self::assertInstanceOf(CommentCreated::class, $event);
        self::assertSame($id, $event->commentId);
        self::assertSame('xmfblog', $event->moduleId);
        self::assertSame(1, $event->itemId);
        self::assertSame('Tester', $event->authorName);
        self::assertSame('Test comment', $event->content);
        self::assertSame(5, $event->authorUid);
    }

    public function testApproveChangesStatusAndDispatchesEvent(): void
    {
        $comment = $this->makeComment();
        $comment->setVar('status', ObjectStatus::Pending->value);
        $this->manager->submit($comment);
        $this->dispatchedEvents = []; // Clear submit event

        $id = (int) $comment->getVar('comment_id', 'n');
        $this->manager->approve($id);

        // Status changed
        $fetched = $this->handler->get($id);
        self::assertSame(ObjectStatus::Published->value, (int) $fetched->getVar('status', 'n'));

        // Event dispatched
        self::assertCount(1, $this->dispatchedEvents);
        $event = $this->dispatchedEvents[0];
        self::assertInstanceOf(CommentApproved::class, $event);
        self::assertSame($id, $event->commentId);
        self::assertSame('xmfblog', $event->moduleId);
    }

    public function testRejectChangesStatus(): void
    {
        $comment = $this->makeComment();
        $comment->setVar('status', ObjectStatus::Pending->value);
        $this->manager->submit($comment);
        $this->dispatchedEvents = [];

        $id = (int) $comment->getVar('comment_id', 'n');
        $this->manager->reject($id);

        $fetched = $this->handler->get($id);
        self::assertSame(ObjectStatus::Rejected->value, (int) $fetched->getVar('status', 'n'));

        // No event dispatched for reject
        self::assertCount(0, $this->dispatchedEvents);
    }

    public function testDeleteRemovesAndDispatchesEvent(): void
    {
        $comment = $this->makeComment();
        $this->manager->submit($comment);
        $this->dispatchedEvents = [];

        $id = (int) $comment->getVar('comment_id', 'n');
        $this->manager->delete($id);

        // Deleted
        $fetched = $this->handler->get($id);
        self::assertTrue($fetched === null || $fetched === false);

        // Event dispatched
        self::assertCount(1, $this->dispatchedEvents);
        $event = $this->dispatchedEvents[0];
        self::assertInstanceOf(CommentDeleted::class, $event);
        self::assertSame($id, $event->commentId);
        self::assertSame('xmfblog', $event->moduleId);
        self::assertSame(1, $event->itemId);
    }

    public function testApproveNonExistentIdDoesNothing(): void
    {
        $this->manager->approve(99999);
        self::assertCount(0, $this->dispatchedEvents);
    }

    public function testDeleteNonExistentIdDoesNothing(): void
    {
        $this->manager->delete(99999);
        self::assertCount(0, $this->dispatchedEvents);
    }

    public function testGetThreadedReturnsArray(): void
    {
        $c = $this->makeComment('xmfblog', 42);
        $this->manager->submit($c);
        $this->dispatchedEvents = [];

        $comments = $this->manager->getThreaded('xmfblog', 42);
        self::assertIsArray($comments);
        // Spy returns all objects; real DB would filter by module_id + item_id
        self::assertNotEmpty($comments);
    }

    public function testCountByItemReturnsInteger(): void
    {
        $c = $this->makeComment('xmfblog', 10);
        $this->manager->submit($c);
        $this->dispatchedEvents = [];

        $count = $this->manager->countByItem('xmfblog', 10);
        self::assertIsInt($count);
        self::assertGreaterThan(0, $count);
    }

    public function testGetHandler(): void
    {
        self::assertSame($this->handler, $this->manager->getHandler());
    }

    public function testWorksWithoutEventBus(): void
    {
        $managerNoEvents = new CommentManager($this->handler);
        $comment = $this->makeComment();
        $result = $managerNoEvents->submit($comment);

        $id = (int) $result->getVar('comment_id', 'n');
        self::assertGreaterThan(0, $id);

        // No exception thrown, no events dispatched
        self::assertCount(0, $this->dispatchedEvents);
    }
}
