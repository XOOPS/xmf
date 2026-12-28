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

namespace Xmf\Comment;

use Xmf\Comment\Event\CommentApproved;
use Xmf\Comment\Event\CommentCreated;
use Xmf\Comment\Event\CommentDeleted;
use Xmf\Enum\ObjectStatus;
use Xmf\Event\EventBus;

/**
 * High-level comment service with EventBus + Queue integration.
 *
 * Provides submit/approve/reject/delete operations with automatic
 * event dispatch. Modules use this instead of calling the handler directly.
 *
 * @tier infrastructure
 */
class CommentManager
{
    public function __construct(
        private readonly CommentHandler $handler,
        private readonly ?EventBus $eventBus = null,
    ) {
    }

    /**
     * Submit a new comment — save + dispatch CommentCreated event.
     */
    public function submit(Comment $comment): Comment
    {
        $this->handler->insert($comment);

        if ($this->eventBus !== null) {
            $this->eventBus->dispatch(new CommentCreated(
                commentId: (int) $comment->getVar('comment_id', 'n'),
                moduleId: (string) $comment->getVar('module_id', 'n'),
                itemId: (int) $comment->getVar('item_id', 'n'),
                authorName: (string) $comment->getVar('author_name', 'n'),
                content: (string) $comment->getVar('content', 'n'),
                authorUid: (int) $comment->getVar('uid', 'n'),
            ));
        }

        return $comment;
    }

    /**
     * Approve a comment — set status to Published + dispatch event.
     */
    public function approve(int $commentId): void
    {
        $comment = $this->handler->get($commentId);
        if ($comment === null || $comment === false) {
            return;
        }

        $comment->setVar('status', ObjectStatus::Published->value);
        $this->handler->insert($comment);

        if ($this->eventBus !== null) {
            $this->eventBus->dispatch(new CommentApproved(
                commentId: $commentId,
                moduleId: (string) $comment->getVar('module_id', 'n'),
                itemId: (int) $comment->getVar('item_id', 'n'),
            ));
        }
    }

    /**
     * Reject a comment — set status to Rejected.
     */
    public function reject(int $commentId): void
    {
        $comment = $this->handler->get($commentId);
        if ($comment === null || $comment === false) {
            return;
        }

        $comment->setVar('status', ObjectStatus::Rejected->value);
        $this->handler->insert($comment);
    }

    /**
     * Delete a comment + dispatch event.
     */
    public function delete(int $commentId): void
    {
        $comment = $this->handler->get($commentId);
        if ($comment === null || $comment === false) {
            return;
        }

        $moduleId = (string) $comment->getVar('module_id', 'n');
        $itemId = (int) $comment->getVar('item_id', 'n');

        $this->handler->delete($comment);

        if ($this->eventBus !== null) {
            $this->eventBus->dispatch(new CommentDeleted(
                commentId: $commentId,
                moduleId: $moduleId,
                itemId: $itemId,
            ));
        }
    }

    /**
     * Get all comments for a module item, sorted for threaded display.
     *
     * @return Comment[]
     */
    public function getThreaded(string $moduleId, int $itemId): array
    {
        return $this->handler->getByItem($moduleId, $itemId);
    }

    /**
     * Count comments for a module item.
     */
    public function countByItem(string $moduleId, int $itemId): int
    {
        return $this->handler->countByItem($moduleId, $itemId);
    }

    /**
     * Get the underlying handler (for advanced queries).
     */
    public function getHandler(): CommentHandler
    {
        return $this->handler;
    }
}
