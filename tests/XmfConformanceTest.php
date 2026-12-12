<?php
/**
 * Translation, schema, permission and text contracts.
 *
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * @category  Tests
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2 (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */

declare(strict_types=1);

namespace Xmf\Tests;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xmf\Database\Tables;
use Xmf\Highlighter;
use Xmf\I18n\BlockPosition;
use Xmf\I18n\Catalog\ConstantTier;
use Xmf\I18n\Translator;
use Xmf\Permissions\CoreGroupPermissionGateway;
use Xmf\Permissions\GroupPermissionGateway;
use Xmf\Permissions\GroupPermissionSynchronizer;
use Xmf\Security\Serializer;

final class XmfConformanceTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testConstantTierAndScopedReverseLookup(): void
    {
        define('_ARCHIVE_NAME', '_ARCHIVE_NAME');
        define('_ARCHIVE_EMPTY', '');
        define('_ARCHIVE_NUMBER', 42);
        define('XOOPS_ARCHIVE_CONFIG', 'private fixture');
        self::assertSame('/^_[A-Z][A-Z0-9_]*\z/', ConstantTier::KEY_PATTERN);
        self::assertSame('?string', (string) (new \ReflectionMethod(ConstantTier::class, 'lookup'))->getReturnType());
        foreach (['XOOPS_ARCHIVE_CONFIG', 'archive', '_9FOO', "_ARCHIVE_NAME\n"] as $key) {
            self::assertFalse(ConstantTier::isEligible($key));
            self::assertNull(ConstantTier::lookup($key));
        }
        self::assertTrue(ConstantTier::isEligible('_ARCHIVE_09'));
        self::assertSame('_ARCHIVE_NAME', ConstantTier::lookup('_ARCHIVE_NAME'));
        self::assertSame('', ConstantTier::lookup('_ARCHIVE_EMPTY'));
        self::assertNull(ConstantTier::lookup('_ARCHIVE_NUMBER'));
        self::assertNull(ConstantTier::lookup('_ARCHIVE_UNDEFINED'));
        define('_MI_OTHER_LABEL', 'archive label');
        define('_MI_ARCHIVE_bad', 'archive label');
        define('_MI_ARCHIVE_LABEL', 'archive label');
        self::assertSame('_MI_ARCHIVE_LABEL', Translator::keyFor('archive label', 'archive'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTablesAsksTheFactoryConnectionAboutThePrefixedTable(): void
    {
        $preload = \XoopsPreload::getInstance();
        $property = new \ReflectionProperty($preload, '_events');
        $events = $property->getValue($preload);
        $events['coreclassdatabasedatabasefactoryconnection'][] = [
            'class_name' => FactoryFakeDatabase::class, 'method' => 'selectForFactory',
        ];
        $property->setValue($preload, $events);
        (new Tables())->useTable('articles');
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        self::assertInstanceOf(FactoryFakeDatabase::class, $db);
        self::assertSame(['articles'], $db->tableNames);
        self::assertCount(1, $db->queries);
        self::assertStringContainsString('INFORMATION_SCHEMA', $db->queries[0]);
        self::assertStringContainsString("t.TABLE_NAME = 'fixture_articles'", $db->queries[0]);
    }

    public function testThrowingReadsAndWritesAndBooleanReplacementResults(): void
    {
        $gateway = new class implements GroupPermissionGateway {
            public array $groups = [2];
            public bool $readFails = false;
            public array $rejected = [];
            public int $writes = 0;

            public function groupIds(string $permissionName, int $itemId, int $moduleId): array
            {
                if ($this->readFails) {
                    throw new \RuntimeException('read failed');
                }
                return $this->groups;
            }

            public function rightsByItem(string $permissionName, int $moduleId): array { return []; }

            public function deleteItem(string $permissionName, int $itemId, int $moduleId): bool
            {
                ++$this->writes;
                $this->groups = [];
                return true;
            }

            public function add(string $permissionName, int $itemId, int $groupId, int $moduleId): bool
            {
                ++$this->writes;
                if (in_array($groupId, $this->rejected, true)) {
                    throw new \RuntimeException('write failed');
                }
                $this->groups[] = $groupId;
                return true;
            }
        };
        $sync = new GroupPermissionSynchronizer($gateway);
        $gateway->readFails = true;
        self::assertSame(GroupPermissionSynchronizer::READ_FAILED, $sync->synchronizeWithOutcome(1, 'view', 4, [5]));
        self::assertSame(0, $gateway->writes);
        $gateway->readFails = false;
        self::assertTrue($sync->synchronize(1, 'view', 4, [2]));
        self::assertSame(0, $gateway->writes);
        self::assertTrue($sync->synchronize(1, 'view', 4, [3]));
        self::assertSame([3], $gateway->groups);
        $gateway->rejected = [6];
        self::assertSame(GroupPermissionSynchronizer::RESTORED, $sync->synchronizeWithOutcome(1, 'view', 4, [5, 6]));
        self::assertSame([3], $gateway->groups);
        $gateway->rejected = [3, 6];
        self::assertFalse($sync->synchronize(1, 'view', 4, [5, 6]));
        self::assertSame([], $gateway->groups);
    }

    public function testLockUsesPrefixedTableModuleAndItemAcrossPermissionSpellings(): void
    {
        $db = new PermissionHandlerFakeDatabase();
        $gateway = $this->gateway($db);
        $sync = new GroupPermissionSynchronizer($gateway);
        foreach ([['View', 'a_', 2, 3], ['view', 'a_', 2, 3], ['view', 'b_', 2, 3],
            ['view', 'a_', 2, 4], ['view', 'a_', 7, 3]] as [$name, $prefix, $module, $item]) {
            $db->prefix = $prefix;
            $db->queries = [];
            self::assertTrue($sync->synchronize($module, $name, $item, []));
            $key = hash('sha256', $prefix . 'group_permission:' . $module . ':' . $item);
            self::assertCount(2, $db->queries);
            self::assertMatchesRegularExpression("/GET_LOCK\('$key',\s*\d+\)/", $db->queries[0]);
            self::assertStringContainsString("RELEASE_LOCK('$key')", $db->queries[1]);
        }
    }

    /** Known issue: an unsuccessful lock release preserves the operation's success. */
    public function testFailedReleaseStillReturnsTheCompletedResult(): void
    {
        $db = new PermissionHandlerFakeDatabase();
        $db->failRelease = true;
        $run = $this->gateway($db)->withItemLock(2, 3, static fn () => 'done');
        self::assertCount(2, $db->queries);
        self::assertStringContainsString('RELEASE_LOCK(', $db->queries[1]);
        self::assertSame(['locked' => true, 'result' => 'done'], $run);
    }

    private function gateway(PermissionHandlerFakeDatabase $db): CoreGroupPermissionGateway
    {
        return new CoreGroupPermissionGateway(new class ($db) {
            public function __construct(public PermissionHandlerFakeDatabase $db) {}
            public function getGroupIds(): array { return []; }
            public function deleteByModule(): bool { return true; }
            public function addRight(): bool { return true; }
        });
    }

    public function testBothJsonReadersEnforceTheReleaseDepth(): void
    {
        $json = str_repeat('[', 511) . '7' . str_repeat(']', 511);
        foreach ([Serializer::fromJson($json), Serializer::jsonOnly($json)] as $value) {
            $depth = 0;
            while (is_array($value) && count($value) === 1) {
                $value = $value[0];
                ++$depth;
            }
            self::assertSame([511, 7], [$depth, $value]);
        }
        self::assertNull(Serializer::jsonOnly('[' . $json . ']'));
        $this->expectException(\JsonException::class);
        $this->expectExceptionCode(JSON_ERROR_DEPTH);
        Serializer::fromJson('[' . $json . ']');
    }

    public function testBlockNamesAndClassesUseTheSuppliedSideValues(): void
    {
        foreach ([7 => 'start', 8 => 'end', 0 => 'center'] as $side => $expected) {
            self::assertSame($expected, BlockPosition::toLogical($side, 7, 8));
            self::assertSame('block-' . $expected, BlockPosition::toCssClass($side, 7, 8));
        }
    }

    public function testEmptyTermsEscapeTheFullPlainText(): void
    {
        self::assertSame('&lt;&amp;&quot;&#039;&gt;', Highlighter::applyPlainText([''], "<&\"'>"));
    }

    /** Terms that match each other (Σ, ς) share one of the 32 slots. */
    public function testFinalSigmaSharesTheSlotOfItsCapital(): void
    {
        $terms = array_map(static fn ($i) => 'long' . $i, range(1, 30));
        self::assertSame('<mark>ς</mark>', Highlighter::applyPlainText('Σ', 'ς'));
        self::assertSame('<mark>x</mark>', Highlighter::applyPlainText([...$terms, 'Σ', 'x'], 'x'));
        self::assertSame('<mark>x</mark>', Highlighter::applyPlainText([...$terms, 'Σ', 'ς', 'x'], 'x'));
        self::assertSame('x', Highlighter::applyPlainText([...$terms, 'Σ', 'y', 'x'], 'x'), 'a 33rd distinct term is dropped');
    }
}

final class FactoryFakeDatabase extends \XoopsTestStubDatabase
{
    public array $queries = [];
    public array $tableNames = [];

    public static function selectForFactory(array $args): void { $args[0] = self::class; }

    public function prefix($table = ''): string
    {
        $this->tableNames[] = $table;
        return 'fixture_' . $table;
    }

    public function query(string $sql, ?int $limit = null, ?int $start = null): bool
    {
        $this->queries[] = $sql;
        return true;
    }
}

final class PermissionHandlerFakeDatabase
{
    public array $queries = [];
    public string $prefix = 'a_';
    public bool $failRelease = false;

    public function prefix(string $table): string { return $this->prefix . $table; }
    public function quote(string $value): string { return "'" . $value . "'"; }
    public function fetchArray(object $result): array { return [1]; }
    public function freeRecordSet(object $result): void {}

    public function query(string $sql): object|false
    {
        $this->queries[] = $sql;
        return $this->failRelease && str_contains($sql, 'RELEASE_LOCK') ? false : new \stdClass();
    }
}
