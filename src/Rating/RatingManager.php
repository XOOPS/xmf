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

namespace Xmf\Rating;

use Xmf\Enum\RatingStyle;
use Xmf\Rating\Event\RatingChanged;
use Xmf\Rating\Event\RatingRecorded;
use Xmf\Rating\Event\RatingRemoved;
use Xmf\ValueObject\RatingAggregate;

/**
 * Records, queries, and manages ratings for any module/entity combination.
 *
 * @tier infrastructure
 */
final class RatingManager
{
    private const TABLE = 'xmf_ratings';

    /** @var \Closure(object): void|null */
    private ?\Closure $eventDispatcher;

    public function __construct(
        private readonly \XoopsDatabase $db,
        ?\Closure $eventDispatcher = null,
    ) {
        $this->eventDispatcher = $eventDispatcher;
    }

    public function record(
        string $module,
        string $entityType,
        int $entityId,
        int $uid,
        string $value,
        RatingStyle $style,
        string $ipAddress = '',
    ): void {
        if ($style->isSingleVote()) {
            $this->recordSingleVote($module, $entityType, $entityId, $uid, $value, $style, $ipAddress);
        } else {
            $this->recordReaction($module, $entityType, $entityId, $uid, $value, $style, $ipAddress);
        }
    }

    public function remove(string $module, string $entityType, int $entityId, int $uid, ?string $value = null): void
    {
        $table = $this->table();
        $sql = 'DELETE FROM `' . $table . '` WHERE `module` = ' . $this->db->quote($module)
            . ' AND `entity_type` = ' . $this->db->quote($entityType)
            . ' AND `entity_id` = ' . $entityId
            . ' AND `uid` = ' . $uid;
        if ($value !== null) {
            $sql .= ' AND `value` = ' . $this->db->quote($value);
        }
        $this->db->exec($sql);
        $this->dispatch(new RatingRemoved($module, $entityType, $entityId, $uid));
    }

    public function hasVoted(string $module, string $entityType, int $entityId, int $uid): bool
    {
        $table = $this->table();
        $sql = 'SELECT COUNT(*) AS cnt FROM `' . $table . '` WHERE `module` = ' . $this->db->quote($module)
            . ' AND `entity_type` = ' . $this->db->quote($entityType)
            . ' AND `entity_id` = ' . $entityId
            . ' AND `uid` = ' . $uid;
        $result = $this->db->query($sql);
        if ($result === false) {
            return false;
        }
        /** @var \mysqli_result $result */
        /** @var array{cnt: string}|false $row */
        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        return $row !== false && (int) $row['cnt'] > 0;
    }

    public function aggregate(string $module, string $entityType, int $entityId): RatingAggregate
    {
        $table = $this->table();
        $sql = 'SELECT `value`, COUNT(*) AS cnt FROM `' . $table . '` WHERE `module` = ' . $this->db->quote($module)
            . ' AND `entity_type` = ' . $this->db->quote($entityType)
            . ' AND `entity_id` = ' . $entityId
            . ' GROUP BY `value`';
        $result = $this->db->query($sql);
        if ($result === false) {
            return RatingAggregate::empty();
        }
        /** @var \mysqli_result $result */

        $counts = [];
        $total = 0;
        $sum = 0.0;
        while (is_array($row = $this->db->fetchArray($result))) {
            /** @var array{value: string, cnt: string} $row */
            $val = (string) $row['value'];
            $cnt = (int) $row['cnt'];
            $counts[$val] = $cnt;
            $total += $cnt;
            if (is_numeric($val)) {
                $sum += (float) $val * $cnt;
            }
        }
        $this->db->freeRecordSet($result);

        $average = $total > 0 && $sum > 0.0 ? round($sum / $total, 1) : 0.0;

        return new RatingAggregate(total: $total, average: $average, counts: $counts);
    }

    /**
     * Create table SQL for SQLite (tests).
     */
    public static function createTableSql(string $prefix = ''): string
    {
        $table = $prefix !== '' ? $prefix . '_' . self::TABLE : self::TABLE;

        return "CREATE TABLE IF NOT EXISTS `{$table}` (
            `rating_id`    INTEGER PRIMARY KEY AUTOINCREMENT,
            `module`       VARCHAR(50)  NOT NULL DEFAULT '',
            `entity_type`  VARCHAR(50)  NOT NULL DEFAULT '',
            `entity_id`    INT UNSIGNED NOT NULL DEFAULT 0,
            `uid`          INT UNSIGNED NOT NULL DEFAULT 0,
            `value`        VARCHAR(20)  NOT NULL DEFAULT '',
            `style`        VARCHAR(20)  NOT NULL DEFAULT '',
            `ip_address`   VARCHAR(45)  NOT NULL DEFAULT '',
            `date_created` INT UNSIGNED NOT NULL DEFAULT 0
        )";
    }

    /**
     * Create table SQL for MySQL (production install).
     */
    public static function createTableSqlMysql(string $prefix = ''): string
    {
        $table = $prefix !== '' ? $prefix . '_' . self::TABLE : self::TABLE;

        return "CREATE TABLE IF NOT EXISTS `{$table}` (
            `rating_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `module`       VARCHAR(50)  NOT NULL DEFAULT '',
            `entity_type`  VARCHAR(50)  NOT NULL DEFAULT '',
            `entity_id`    INT UNSIGNED NOT NULL DEFAULT 0,
            `uid`          INT UNSIGNED NOT NULL DEFAULT 0,
            `value`        VARCHAR(20)  NOT NULL DEFAULT '',
            `style`        VARCHAR(20)  NOT NULL DEFAULT '',
            `ip_address`   VARCHAR(45)  NOT NULL DEFAULT '',
            `date_created` INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`rating_id`),
            KEY `idx_entity` (`module`, `entity_type`, `entity_id`),
            UNIQUE KEY `idx_user_vote` (`uid`, `module`, `entity_type`, `entity_id`, `value`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    }

    private function table(): string
    {
        return $this->db->prefix(self::TABLE);
    }

    private function recordSingleVote(
        string $module,
        string $entityType,
        int $entityId,
        int $uid,
        string $value,
        RatingStyle $style,
        string $ipAddress,
    ): void {
        $table = $this->table();
        $sql = 'SELECT `rating_id`, `value` FROM `' . $table . '` WHERE `module` = ' . $this->db->quote($module)
            . ' AND `entity_type` = ' . $this->db->quote($entityType)
            . ' AND `entity_id` = ' . $entityId
            . ' AND `uid` = ' . $uid;
        $result = $this->db->query($sql);
        if ($result === false) {
            $this->insertVote($module, $entityType, $entityId, $uid, $value, $style, $ipAddress);
            $this->dispatch(new RatingRecorded($module, $entityType, $entityId, $uid, $value));
            return;
        }
        /** @var \mysqli_result $result */
        /** @var array{rating_id: string, value: string}|false $existing */
        $existing = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if ($existing !== false) {
            $oldValue = $existing['value'];
            if ($oldValue === $value) {
                return; // Same vote, nothing to do
            }
            $this->db->exec(
                'UPDATE `' . $table . '` SET `value` = ' . $this->db->quote($value)
                . ' WHERE `rating_id` = ' . (int) $existing['rating_id']
            );
            $this->dispatch(new RatingChanged($module, $entityType, $entityId, $uid, $oldValue, $value));
        } else {
            $this->insertVote($module, $entityType, $entityId, $uid, $value, $style, $ipAddress);
            $this->dispatch(new RatingRecorded($module, $entityType, $entityId, $uid, $value));
        }
    }

    private function recordReaction(
        string $module,
        string $entityType,
        int $entityId,
        int $uid,
        string $value,
        RatingStyle $style,
        string $ipAddress,
    ): void {
        $table = $this->table();
        $sql = 'SELECT `rating_id` FROM `' . $table . '` WHERE `module` = ' . $this->db->quote($module)
            . ' AND `entity_type` = ' . $this->db->quote($entityType)
            . ' AND `entity_id` = ' . $entityId
            . ' AND `uid` = ' . $uid
            . ' AND `value` = ' . $this->db->quote($value);
        $result = $this->db->query($sql);
        if ($result === false) {
            $this->insertVote($module, $entityType, $entityId, $uid, $value, $style, $ipAddress);
            $this->dispatch(new RatingRecorded($module, $entityType, $entityId, $uid, $value));
            return;
        }
        /** @var \mysqli_result $result */
        $existing = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if ($existing !== false) {
            return; // Duplicate reaction, ignore
        }

        $this->insertVote($module, $entityType, $entityId, $uid, $value, $style, $ipAddress);
        $this->dispatch(new RatingRecorded($module, $entityType, $entityId, $uid, $value));
    }

    private function insertVote(
        string $module,
        string $entityType,
        int $entityId,
        int $uid,
        string $value,
        RatingStyle $style,
        string $ipAddress,
    ): void {
        $table = $this->table();
        $sql = 'INSERT INTO `' . $table . '` (`module`, `entity_type`, `entity_id`, `uid`, `value`, `style`, `ip_address`, `date_created`) VALUES ('
            . $this->db->quote($module) . ', '
            . $this->db->quote($entityType) . ', '
            . $entityId . ', '
            . $uid . ', '
            . $this->db->quote($value) . ', '
            . $this->db->quote($style->value) . ', '
            . $this->db->quote($ipAddress) . ', '
            . time()
            . ')';
        $this->db->exec($sql);
    }

    private function dispatch(object $event): void
    {
        if ($this->eventDispatcher !== null) {
            ($this->eventDispatcher)($event);
        }
    }
}
