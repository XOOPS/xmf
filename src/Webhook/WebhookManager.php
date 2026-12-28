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

namespace Xmf\Webhook;

/**
 * CRUD manager for webhook registrations.
 *
 * Manages the xmf_webhooks table. Does not dispatch events —
 * lifecycle events (WebhookSent, WebhookFailed) are dispatched
 * by WebhookDispatcher during delivery.
 *
 * Usage:
 *   $wm = new WebhookManager($db);
 *   $reg = $wm->register(ArticlePublished::class, 'https://hooks.example.com/xoops', 'secret123');
 *   $hooks = $wm->getForEvent(ArticlePublished::class);
 *   $wm->setActive($reg->id, false);
 *   $wm->unregister($reg->id);
 *
 * @tier     infrastructure
 * @requires XoopsDatabase
 */
class WebhookManager
{
    private const TABLE = 'xmf_webhooks';

    public function __construct(
        private readonly \XoopsDatabase $db,
    ) {
    }

    /**
     * Register a new webhook for an event type.
     */
    public function register(string $eventType, string $url, ?string $secret = null): WebhookRegistration
    {
        $now = time();
        $table = $this->db->prefix(self::TABLE);
        $secretValue = $secret ?? '';

        $sql = "INSERT INTO `{$table}` "
             . "(`event_type`, `url`, `secret`, `active`, `created_at`, `updated_at`) "
             . "VALUES ("
             . $this->db->quote($eventType) . ", "
             . $this->db->quote($url) . ", "
             . $this->db->quote($secretValue) . ", "
             . "1, "
             . $now . ", "
             . $now . ")";

        $this->db->exec($sql);

        /** @var int $insertId */
        $insertId = $this->db->getInsertId();

        return new WebhookRegistration(
            id: $insertId,
            eventType: $eventType,
            url: $url,
            secret: $secretValue,
            active: true,
            createdAt: $now,
            updatedAt: $now,
        );
    }

    /**
     * Delete a webhook registration.
     */
    public function unregister(int $id): bool
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "DELETE FROM `{$table}` WHERE `id` = {$id}";

        $this->db->exec($sql);

        /** @var int $affected */
        $affected = $this->db->getAffectedRows();

        return $affected > 0;
    }

    /**
     * Retrieve a webhook registration by ID.
     */
    public function get(int $id): ?WebhookRegistration
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT * FROM `{$table}` WHERE `id` = {$id}";

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        /** @var \mysqli_result $result */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if (!is_array($row)) {
            return null;
        }

        /** @var array<string, mixed> $row */
        return $this->rowToRegistration($row);
    }

    /**
     * Get all active registrations for a given event type.
     *
     * @return WebhookRegistration[]
     */
    public function getForEvent(string $eventType): array
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT * FROM `{$table}` "
             . "WHERE `event_type` = " . $this->db->quote($eventType)
             . " AND `active` = 1"
             . " ORDER BY `id` ASC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        /** @var \mysqli_result $result */
        $registrations = [];
        while (($row = $this->db->fetchArray($result)) !== false) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $registrations[] = $this->rowToRegistration($row);
            }
        }
        $this->db->freeRecordSet($result);

        return $registrations;
    }

    /**
     * Get all webhook registrations.
     *
     * @return WebhookRegistration[]
     */
    public function getAll(): array
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT * FROM `{$table}` ORDER BY `id` ASC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        /** @var \mysqli_result $result */
        $registrations = [];
        while (($row = $this->db->fetchArray($result)) !== false) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $registrations[] = $this->rowToRegistration($row);
            }
        }
        $this->db->freeRecordSet($result);

        return $registrations;
    }

    /**
     * Enable or disable a webhook registration.
     */
    public function setActive(int $id, bool $active): bool
    {
        $table = $this->db->prefix(self::TABLE);
        $activeInt = $active ? 1 : 0;
        $now = time();

        $sql = "UPDATE `{$table}` SET `active` = {$activeInt}, `updated_at` = {$now} WHERE `id` = {$id}";

        $this->db->exec($sql);

        /** @var int $affected */
        $affected = $this->db->getAffectedRows();

        return $affected > 0;
    }

    /**
     * Get distinct event types that have active registrations.
     *
     * Used by WebhookDispatcher::boot() to register listeners.
     *
     * @return string[]
     */
    public function getActiveEventTypes(): array
    {
        $table = $this->db->prefix(self::TABLE);
        $sql = "SELECT DISTINCT `event_type` FROM `{$table}` WHERE `active` = 1 ORDER BY `event_type` ASC";

        $result = $this->db->query($sql);
        if ($result === false) {
            return [];
        }

        /** @var \mysqli_result $result */
        $types = [];
        while (($row = $this->db->fetchArray($result)) !== false) {
            if (is_array($row)) {
                /** @var string $eventType */
                $eventType = $row['event_type'];
                $types[] = $eventType;
            }
        }
        $this->db->freeRecordSet($result);

        return $types;
    }

    /**
     * SQL to create the webhooks table.
     */
    public static function createTableSql(string $prefix = 'xoops'): string
    {
        $table = $prefix . '_' . self::TABLE;
        return <<<SQL
            CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` INT(11) NOT NULL PRIMARY KEY AUTO_INCREMENT,
                `event_type` VARCHAR(255) NOT NULL,
                `url` VARCHAR(500) NOT NULL,
                `secret` VARCHAR(255) NOT NULL DEFAULT '',
                `active` INT(11) NOT NULL DEFAULT 1,
                `created_at` INT(11) NOT NULL,
                `updated_at` INT(11) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
            SQL;
    }

    /**
     * Convert a database row to a WebhookRegistration value object.
     *
     * @param array<string, mixed> $row
     */
    private function rowToRegistration(array $row): WebhookRegistration
    {
        /** @var int|numeric-string $id */
        $id = $row['id'];
        /** @var string $eventType */
        $eventType = $row['event_type'];
        /** @var string $url */
        $url = $row['url'];
        /** @var string $secret */
        $secret = $row['secret'];
        /** @var int|numeric-string $active */
        $active = $row['active'];
        /** @var int|numeric-string $createdAt */
        $createdAt = $row['created_at'];
        /** @var int|numeric-string $updatedAt */
        $updatedAt = $row['updated_at'];

        return new WebhookRegistration(
            id: (int) $id,
            eventType: $eventType,
            url: $url,
            secret: $secret,
            active: ((int) $active) === 1,
            createdAt: (int) $createdAt,
            updatedAt: (int) $updatedAt,
        );
    }
}
