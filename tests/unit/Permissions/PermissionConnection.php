<?php

declare(strict_types=1);

namespace Xmf\Test\Permissions;

/**
 * A single permission item with a driver failure selected by the test.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class PermissionConnection
{
    public bool $allowWebChanges;
    public \mysqli $conn;
    /** @var list<int> */
    public array $groups = [2, 3];
    /** @var list<string> Transaction SQL in execution order, excluding advisory locks. */
    public array $statements = [];

    /**
     * @param string $fail failure to simulate, or an empty string for success
     */
    public function __construct(private readonly string $fail)
    {
        $this->allowWebChanges = $fail !== 'denied';
        $this->conn = new \mysqli();
    }

    /**
     * @param string $table unprefixed table name
     * @return string
     */
    public function prefix(string $table): string { return 'test_' . $table; }
    /**
     * @param string $value fixture value
     * @return string
     */
    public function quote(string $value): string { return "'" . $value . "'"; }
    /**
     * @return int
     */
    public function errno(): int { return 0; }
    /**
     * @param mixed $result driver response
     * @return bool
     */
    public function isResultSet(mixed $result): bool { return is_object($result); }
    /**
     * @param \stdClass&object{rows: list<array<int|string, int>>} $result
     * @return array<int|string, int>|null
     */
    public function fetchArray(object $result): ?array { return array_shift($result->rows); }
    /**
     * @param object $result simulated rows
     * @return void
     */
    public function freeRecordSet(object $result): void { unset($result->rows); }
    /**
     * @param string $sql lock or grant query
     * @return object|false
     */
    public function query(string $sql): object|false
    {
        if (str_contains($sql, '_LOCK(')) {
            return (object) ['rows' => [[1]]];
        }
        $this->statements[] = $sql;
        if ($this->fail === 'read') {
            return false;
        }
        $rows = array_map(static fn (int $id): array => ['gperm_itemid' => 4, 'gperm_groupid' => $id], $this->groups);
        return (object) ['rows' => $rows];
    }
    /**
     * @param string $sql transaction or deletion statement
     * @return bool
     * @throws \mysqli_sql_exception for a simulated driver exception
     */
    public function exec(string $sql): bool
    {
        $this->statements[] = $sql;
        $verb = explode(' ', $sql)[0];
        if ($this->fail === 'throw-' . $verb) {
            throw new \mysqli_sql_exception('driver failure');
        }
        if ($this->fail === $verb) {
            return false;
        }
        if ($verb === 'DELETE') {
            $where = "DELETE FROM `test_group_permission` WHERE gperm_name = 'view' AND gperm_itemid = 4 AND gperm_modid = 1 AND gperm_groupid IN ";
            if (!str_starts_with($sql, $where) || !preg_match('/^\(([0-9,]+)\)$/', substr($sql, strlen($where)), $matches)) {
                return false;
            }
            $this->groups = array_values(array_diff($this->groups, explode(',', $matches[1])));
        }
        return true;
    }
}
