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

/**
 * Stores notifications in the xmf_notifications table for in-app retrieval.
 *
 * Users can list unread notifications, mark them as read, and delete them
 * via NotificationManager methods.
 *
 * @tier     infrastructure
 * @requires XoopsDatabase
 */
final class InAppChannel implements ChannelInterface
{
    private const TABLE = 'xmf_notifications';

    public function __construct(
        private readonly \XoopsDatabase $db,
    ) {
    }

    public function name(): string
    {
        return 'inapp';
    }

    public function send(int $userId, NotificationPayload $payload): void
    {
        $table = $this->db->prefix(self::TABLE);
        $now = time();

        $sql = "INSERT INTO `{$table}` "
             . "(`user_id`, `type`, `subject`, `body`, `is_read`, `created_at`, `read_at`) "
             . "VALUES ("
             . $userId . ", "
             . $this->db->quote($payload->type) . ", "
             . $this->db->quote($payload->subject) . ", "
             . $this->db->quote($payload->body) . ", "
             . "0, "
             . $now . ", NULL)";

        $this->db->exec($sql);
    }

    /**
     * SQL to create the notifications table.
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        $table = $prefix . '_' . self::TABLE;
        return <<<SQL
            CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
                `user_id` INT(11) NOT NULL,
                `type` VARCHAR(100) NOT NULL DEFAULT 'general',
                `subject` VARCHAR(255) NOT NULL,
                `body` TEXT NOT NULL,
                `is_read` INT(11) NOT NULL DEFAULT 0,
                `created_at` INT(11) NOT NULL,
                `read_at` INT(11) DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            SQL;
    }
}
