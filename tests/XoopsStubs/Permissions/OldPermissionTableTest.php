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
        if (!class_exists('XoopsMySQLDatabase', false)) {
            eval('abstract class XoopsMySQLDatabase extends XoopsDatabase {}');
        }
        $db = new class extends \XoopsMySQLDatabase {
            public bool $hasItem = false;
            /** @var list<string> */
            public array $changes = [];
            /** @var list<array<string, mixed>> */
            private array $rows = [];

            public function query(string $sql): int|bool|object
            {
                $this->rows = match (true) {
                    str_starts_with($sql, 'SHOW COLUMNS') => $this->hasItem ? [['Field' => 'item_id']] : [],
                    str_starts_with($sql, 'SHOW INDEX') => [['Key_name' => 'module_id'], ['Key_name' => 'module_id']],
                    default => [['item_id' => 1, 'subject_type' => 'group', 'subject_id' => 2, 'capability_name' => 'view', 'decision' => 'grant']],
                };

                return $this->hasItem || str_starts_with($sql, 'SHOW');
            }

            public function exec(string $sql): int|bool
            {
                if (str_starts_with($sql, 'ALTER')) {
                    $this->changes[] = $sql;
                    $this->hasItem = true;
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
        $store = new CapabilityAssignmentStore($db);

        self::assertCount(1, $store->assignmentsForModule(7));
        self::assertCount(1, $db->changes);
        self::assertStringContainsString('DROP INDEX `module_id`, ADD UNIQUE', $db->changes[0]);
        self::assertTrue($store->ensureSchema());
        self::assertCount(1, $db->changes, 'The table is changed once.');
    }
}
