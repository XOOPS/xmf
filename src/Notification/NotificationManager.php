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

namespace Xmf\Notification;

use Xmf\Event\EventBus;
use Xmf\Notification\Event\NotificationFailed;
use Xmf\Notification\Event\NotificationSent;
use Xmf\Queue\Queue;

/**
 * Central service for sending and managing notifications.
 *
 * Orchestrates delivery across registered channels (email, in-app, etc.),
 * dispatches lifecycle events, and provides in-app notification CRUD.
 *
 * When a Queue is available, send() delegates to SendNotificationJob
 * for async delivery. Without Queue, delivery is synchronous.
 *
 * Usage:
 *   $nm = new NotificationManager($db, $eventBus, $queue);
 *   $nm->registerChannel(new EmailChannel($resolver, 'noreply@site.com'));
 *   $nm->registerChannel(new InAppChannel($db));
 *   $nm->send(42, $payload);                     // all channels
 *   $nm->sendVia(['email'], 42, $payload);       // specific channels
 *   $unread = $nm->getUnread(42);                 // in-app notifications
 *   $nm->markRead(42, 7);                         // mark #7 as read
 *
 * @tier     infrastructure
 * @requires XoopsDatabase
 */
class NotificationManager
{
    private const TABLE = 'xmf_notifications';

    /** @var array<string, ChannelInterface> */
    private array $channels = [];

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly ?EventBus $eventBus = null,
        private readonly ?Queue $queue = null,
    ) {
    }

    /**
     * Register a delivery channel.
     */
    public function registerChannel(ChannelInterface $channel): void
    {
        $this->channels[$channel->name()] = $channel;
    }

    /**
     * Check if a channel is registered.
     */
    public function hasChannel(string $name): bool
    {
        return isset($this->channels[$name]);
    }

    /**
     * Get names of all registered channels.
     *
     * @return string[]
     */
    public function getChannelNames(): array
    {
        return array_keys($this->channels);
    }

    /**
     * Send a notification to a user via ALL registered channels.
     *
     * When Queue is available, pushes a SendNotificationJob.
     * Otherwise, delivers synchronously.
     */
    public function send(int $userId, NotificationPayload $payload): void
    {
        $this->sendVia(array_keys($this->channels), $userId, $payload);
    }

    /**
     * Send a notification via specific named channels.
     *
     * @param string[] $channelNames Channel names to use
     */
    public function sendVia(array $channelNames, int $userId, NotificationPayload $payload): void
    {
        if ($this->queue !== null) {
            $this->queue->pushOn('notifications', new SendNotificationJob(
                userId: $userId,
                channelNames: $channelNames,
                subject: $payload->subject,
                body: $payload->body,
                htmlBody: $payload->htmlBody,
                type: $payload->type,
                data: json_encode($payload->data, JSON_THROW_ON_ERROR),
            ));
            return;
        }

        $this->deliverSync($channelNames, $userId, $payload);
    }

    /**
     * Deliver synchronously to named channels with event dispatch.
     *
     * @param string[] $channelNames
     */
    public function deliverSync(array $channelNames, int $userId, NotificationPayload $payload): void
    {
        foreach ($channelNames as $channelName) {
            if (!isset($this->channels[$channelName])) {
                continue;
            }

            try {
                $this->channels[$channelName]->send($userId, $payload);

                $this->eventBus?->dispatch(new NotificationSent(
                    userId: $userId,
                    channel: $channelName,
                    type: $payload->type,
                    subject: $payload->subject,
                ));
            } catch (\Throwable $e) {
                $this->eventBus?->dispatch(new NotificationFailed(
                    userId: $userId,
                    channel: $channelName,
                    type: $payload->type,
                    subject: $payload->subject,
                    errorMessage: $e->getMessage(),
                ));
            }
        }
    }

    // ─── In-App Notification CRUD ─────────────────────────────────────

    /**
     * Get unread in-app notifications for a user.
     *
     * @return InAppNotification[]
     */
    public function getUnread(int $userId, int $limit = 50): array
    {
        return $this->queryNotifications($userId, false, $limit);
    }

    /**
     * Get all in-app notifications for a user (read + unread).
     *
     * @return InAppNotification[]
     */
    public function getAll(int $userId, int $limit = 100): array
    {
        return $this->queryNotifications($userId, null, $limit);
    }

    /**
     * Count unread notifications for a user.
     */
    public function countUnread(int $userId): int
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT COUNT(*) AS cnt FROM `{$table}` WHERE `user_id` = {$userId} AND `is_read` = 0";

        $result = $this->db->query($sql);
        if ($result === false) {
            return 0;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if ($row === null) {
            return 0;
        }

        /** @var int|numeric-string $cnt */
        $cnt = $row['cnt'] ?? 0;

        return (int) $cnt;
    }

    /**
     * Mark a specific notification as read.
     */
    public function markRead(int $userId, int $notificationId): bool
    {
        $table = $this->db->prefix(self::TABLE);
        $now = time();
        $sql = "UPDATE `{$table}` SET `is_read` = 1, `read_at` = {$now} "
             . "WHERE `id` = {$notificationId} AND `user_id` = {$userId} AND `is_read` = 0";

        $this->db->exec($sql);

        return $this->db->getAffectedRows() > 0;
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllRead(int $userId): int
    {
        $table = $this->db->prefix(self::TABLE);
        $now = time();
        $sql = "UPDATE `{$table}` SET `is_read` = 1, `read_at` = {$now} "
             . "WHERE `user_id` = {$userId} AND `is_read` = 0";

        $this->db->exec($sql);

        return $this->db->getAffectedRows();
    }

    /**
     * Delete a specific notification.
     */
    public function deleteNotification(int $userId, int $notificationId): bool
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "DELETE FROM `{$table}` WHERE `id` = {$notificationId} AND `user_id` = {$userId}";

        $this->db->exec($sql);

        return $this->db->getAffectedRows() > 0;
    }

    /**
     * Purge old read notifications (cleanup job).
     */
    public function prune(int $olderThan = 2592000): int
    {
        $table = $this->db->prefix(self::TABLE);
        $cutoff = time() - $olderThan;
        $sql = "DELETE FROM `{$table}` WHERE `is_read` = 1 AND `created_at` < {$cutoff}";

        $this->db->exec($sql);

        return $this->db->getAffectedRows();
    }

    /**
     * Query notifications for a user.
     *
     * @param bool|null $isRead null = all, true = read only, false = unread only
     * @return InAppNotification[]
     */
    private function queryNotifications(int $userId, ?bool $isRead, int $limit): array
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT * FROM `{$table}` WHERE `user_id` = {$userId}";

        if ($isRead !== null) {
            $sql .= " AND `is_read` = " . ($isRead ? 1 : 0);
        }

        $sql .= " ORDER BY `created_at` DESC LIMIT {$limit}";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        /** @var \mysqli_result $result */
        $notifications = [];
        while (($row = $this->db->fetchArray($result)) !== false) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $notifications[] = $this->rowToNotification($row);
            }
        }
        $this->db->freeRecordSet($result);

        return $notifications;
    }

    /**
     * Convert a database row to an InAppNotification value object.
     *
     * @param array<string, mixed> $row
     */
    private function rowToNotification(array $row): InAppNotification
    {
        /** @var int|numeric-string $id */
        $id = $row['id'];
        /** @var int|numeric-string $userId */
        $userId = $row['user_id'];
        /** @var string $type */
        $type = $row['type'];
        /** @var string $subject */
        $subject = $row['subject'];
        /** @var string $body */
        $body = $row['body'];
        /** @var int|numeric-string $isRead */
        $isRead = $row['is_read'];
        /** @var int|numeric-string $createdAt */
        $createdAt = $row['created_at'];
        /** @var int|numeric-string|null $readAt */
        $readAt = $row['read_at'] ?? null;

        return new InAppNotification(
            id: (int) $id,
            userId: (int) $userId,
            type: $type,
            subject: $subject,
            body: $body,
            read: ((int) $isRead) === 1,
            createdAt: (int) $createdAt,
            readAt: $readAt !== null ? (int) $readAt : null,
        );
    }
}
