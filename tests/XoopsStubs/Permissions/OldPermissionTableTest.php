<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

use PHPUnit\Framework\TestCase;
use Xmf\Permissions\CapabilityAssignmentStore;

/** A table that an XMF 2.0 from before the first alpha has created: it has no item_id. */
final class OldPermissionTableTest extends TestCase
{
    public function testTheTableGetsItsNewColumnWhenItIsRead(): void
    {
        $db = $this->oldTable();
        $store = new CapabilityAssignmentStore($db);

        self::assertCount(1, $store->assignmentsForModule(7));
        self::assertCount(1, $db->changes);
        // The old rights are for the whole module, and other keys stay.
        self::assertStringContainsString('ADD COLUMN `item_id` INT UNSIGNED NOT NULL DEFAULT 1 ', $db->changes[0]);
        self::assertStringContainsString('DROP INDEX `module_id`, ADD UNIQUE', $db->changes[0]);
        self::assertTrue($store->ensureSchema());
        self::assertCount(1, $db->changes, 'The table is changed once.');
    }

    public function testTheChangeOfAnotherVisitorAtTheSameTimeIsEnough(): void
    {
        $db = $this->oldTable();
        $db->alterWorks = false;

        self::assertCount(1, (new CapabilityAssignmentStore($db))->assignmentsForModule(7));
    }

    private function oldTable(): \XoopsMySQLDatabase
    {
        return new class extends \XoopsMySQLDatabase {
            public bool $hasItem = false;
            public bool $alterWorks = true;
            /** @var list<string> */
            public array $changes = [];
            /** @var list<array<string, mixed>> */
            private array $rows = [];

            public function query(string $sql): int|bool|object
            {
                $this->rows = match (true) {
                    str_starts_with($sql, 'SHOW COLUMNS') => $this->hasItem ? [['Field' => 'item_id']] : [],
                    str_starts_with($sql, 'SHOW INDEX') => [
                        ['Key_name' => 'PRIMARY', 'Column_name' => 'id'],
                        ['Key_name' => 'module_id', 'Column_name' => 'module_id'],
                        ['Key_name' => 'module_id', 'Column_name' => 'capability_name'],
                        ['Key_name' => 'module_id', 'Column_name' => 'subject_type'],
                        ['Key_name' => 'module_id', 'Column_name' => 'subject_id'],
                        ['Key_name' => 'own_key', 'Column_name' => 'reason'],
                    ],
                    default => [['item_id' => 1, 'subject_type' => 'group', 'subject_id' => 2, 'capability_name' => 'view', 'decision' => 'grant']],
                };

                return $this->hasItem || str_starts_with($sql, 'SHOW');
            }

            public function exec(string $sql): int|bool
            {
                if (str_starts_with($sql, 'ALTER')) {
                    $this->changes[] = $sql;
                    $this->hasItem = true;

                    return $this->alterWorks;
                }

                return true;
            }

            /** @param mixed $result */
            public function fetchArray($result): array|false
            {
                return array_shift($this->rows) ?? false;
            }

            public function errno(): int
            {
                return 1054;
            }
        };
    }
}
