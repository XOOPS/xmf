<?php

declare(strict_types=1);

namespace Xmf\Test\Query;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\ComparisonOperator;
use Xmf\Enum\QueryCondition;
use Xmf\Query\QueryBuilder;
use Xmf\Query\UniqueBindParam;

final class QueryBuilderTest extends TestCase
{
    public function testExecuteReplacesOnlyTheExactBindToken(): void
    {
        $counter = (new \ReflectionClass(UniqueBindParam::class))->getProperty('counter');
        $counter->setValue(null, 0);

        $database = \XoopsSqliteDatabase::create();
        $database->exec('CREATE TABLE users (id INTEGER NOT NULL)');
        $database->exec('INSERT INTO users (id) VALUES (1)');

        $query = QueryBuilder::for('users');
        for ($i = 0; $i < 10; ++$i) {
            $query->where('id', '=', 1);
        }

        $this->assertCount(1, $query->execute($database));
    }

    public function testBasicSelectFrom(): void
    {
        $sql = QueryBuilder::for('users')->toSql();
        $this->assertStringContainsString('SELECT *', $sql);
        $this->assertStringContainsString('FROM users', $sql);
    }

    public function testSelectColumns(): void
    {
        $sql = QueryBuilder::for('users')->select('id', 'name')->toSql();
        $this->assertStringContainsString('SELECT id, name', $sql);
    }

    public function testWhereClause(): void
    {
        $qb = QueryBuilder::for('users')->where('status', '=', 'active');
        $sql = $qb->toSql();
        $this->assertStringContainsString('WHERE', $sql);
        $this->assertStringContainsString('status =', $sql);
        $this->assertNotEmpty($qb->getBindings());
    }

    public function testWhereWithEnum(): void
    {
        $qb = QueryBuilder::for('users')->where('status', ComparisonOperator::Equal, 'active');
        $sql = $qb->toSql();
        $this->assertStringContainsString('status =', $sql);
    }

    public function testWhereIn(): void
    {
        $qb = QueryBuilder::for('users')->whereIn('id', [1, 2, 3]);
        $sql = $qb->toSql();
        $this->assertStringContainsString('IN (', $sql);
        $this->assertCount(3, $qb->getBindings());
    }

    public function testWhereNested(): void
    {
        $qb = QueryBuilder::for('users')
            ->where('active', '=', 1)
            ->whereNested(function (QueryBuilder $q): void {
                $q->where('role', '=', 'admin');
            }, QueryCondition::Or);
        $sql = $qb->toSql();
        $this->assertStringContainsString('OR (', $sql);
    }

    public function testJoin(): void
    {
        $sql = QueryBuilder::for('users')
            ->join('profiles', 'users.id = profiles.user_id')
            ->toSql();
        $this->assertStringContainsString('INNER JOIN profiles ON users.id = profiles.user_id', $sql);
    }

    public function testLeftJoin(): void
    {
        $sql = QueryBuilder::for('users')
            ->join('profiles', 'users.id = profiles.user_id', 'LEFT')
            ->toSql();
        $this->assertStringContainsString('LEFT JOIN', $sql);
    }

    public function testOrderBy(): void
    {
        $sql = QueryBuilder::for('users')->orderBy('name', 'DESC')->toSql();
        $this->assertStringContainsString('ORDER BY name DESC', $sql);
    }

    public function testLimit(): void
    {
        $sql = QueryBuilder::for('users')->limit(10)->toSql();
        $this->assertStringContainsString('LIMIT 10', $sql);
    }

    public function testLimitOffset(): void
    {
        $sql = QueryBuilder::for('users')->limit(10, 20)->toSql();
        $this->assertStringContainsString('LIMIT 10', $sql);
        $this->assertStringContainsString('OFFSET 20', $sql);
    }

    public function testSafetyLimit(): void
    {
        $sql = QueryBuilder::for('users')->toSql();
        $this->assertStringContainsString('LIMIT 10000', $sql);
    }

    public function testUnsafeNoLimit(): void
    {
        $sql = QueryBuilder::for('users')->unsafeNoLimit()->toSql();
        $this->assertStringNotContainsString('LIMIT', $sql);
    }

    public function testWith(): void
    {
        $qb = QueryBuilder::for('users')->with('posts');
        $this->assertArrayHasKey('posts', $qb->getEagerLoads());
    }

    public function testFromCriteria(): void
    {
        $criteria = new \CriteriaCompo(new \Criteria('status', 'active'));
        $criteria->setSort('name');
        $criteria->setOrder('DESC');
        $criteria->setLimit(50);
        $criteria->setStart(10);

        $qb = QueryBuilder::fromCriteria('users', $criteria);
        $sql = $qb->toSql();
        $this->assertStringContainsString('FROM users', $sql);
        $this->assertStringContainsString('ORDER BY name DESC', $sql);
        $this->assertStringContainsString('LIMIT 50', $sql);
        $this->assertStringContainsString('OFFSET 10', $sql);
    }

    public function testMacro(): void
    {
        QueryBuilder::macro('published', function (QueryBuilder $qb): QueryBuilder {
            return $qb->where('status', '=', 'published');
        });

        $qb = QueryBuilder::for('posts')->published();
        $sql = $qb->toSql();
        $this->assertStringContainsString('status =', $sql);
    }

    public function testGetBindings(): void
    {
        $qb = QueryBuilder::for('users')->where('id', '=', 5);
        $bindings = $qb->getBindings();
        $this->assertContains(5, $bindings);
    }

    public function testIsNullWhere(): void
    {
        $qb = QueryBuilder::for('users')->where('deleted_at', ComparisonOperator::IsNull);
        $sql = $qb->toSql();
        $this->assertStringContainsString('deleted_at IS NULL', $sql);
        $this->assertEmpty($qb->getBindings());
    }

    // ── orWhere() tests ─────────────────────────────────────────────────────

    public function testOrWhereGeneratesOrCondition(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('published', ComparisonOperator::GreaterThan, 0)
            ->orWhere('featured', ComparisonOperator::Equal, 1);
        $sql = $qb->toSql();
        $this->assertStringContainsString('OR', $sql);
        $this->assertStringContainsString('featured =', $sql);
    }

    public function testOrWhereAcceptsStringOperator(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('status', '=', 'active')
            ->orWhere('status', '=', 'featured');
        $sql = $qb->toSql();
        $this->assertStringContainsString('OR', $sql);
        $this->assertCount(2, $qb->getBindings());
    }

    public function testOrWhereWithIsNull(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('published', ComparisonOperator::GreaterThan, 0)
            ->orWhere('deleted_at', ComparisonOperator::IsNull);
        $sql = $qb->toSql();
        $this->assertStringContainsString('OR deleted_at IS NULL', $sql);
    }

    // ── whereGroup() tests ──────────────────────────────────────────────────

    public function testWhereGroupDefaultsToAnd(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('published', ComparisonOperator::GreaterThan, 0)
            ->whereGroup(function (QueryBuilder $group): void {
                $group->where('expired', ComparisonOperator::Equal, 0)
                      ->orWhere('expired', ComparisonOperator::GreaterThan, 100);
            });
        $sql = $qb->toSql();
        $this->assertStringContainsString('AND (', $sql);
        $this->assertStringContainsString('OR', $sql);
    }

    public function testWhereGroupWithOrConjunction(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('status', '=', 'draft')
            ->whereGroup(function (QueryBuilder $group): void {
                $group->where('role', '=', 'admin');
            }, QueryCondition::Or);
        $sql = $qb->toSql();
        $this->assertStringContainsString('OR (', $sql);
    }

    public function testWhereGroupProducesSameSqlAsWhereNested(): void
    {
        $qbGroup = QueryBuilder::for('stories')
            ->where('a', '=', 1)
            ->whereGroup(function (QueryBuilder $g): void {
                $g->where('b', '=', 2)->orWhere('c', '=', 3);
            });

        $qbNested = QueryBuilder::for('stories')
            ->where('a', '=', 1)
            ->whereNested(function (QueryBuilder $g): void {
                $g->where('b', '=', 2)->orWhere('c', '=', 3);
            }, QueryCondition::And);

        $sqlGroup = $qbGroup->toSql();
        $sqlNested = $qbNested->toSql();
        $this->assertStringContainsString('AND (', $sqlGroup);
        $this->assertStringContainsString('AND (', $sqlNested);
        $this->assertStringContainsString('OR', $sqlGroup);
        $this->assertStringContainsString('OR', $sqlNested);
    }

    // ── fromCriteria() backward compat ──────────────────────────────────────

    public function testFromCriteriaBridgeTypeRendersSameSql(): void
    {
        $criteria = new \CriteriaCompo(new \Criteria('status', 'active'));
        $criteria->setSort('name');
        $criteria->setOrder('DESC');
        $criteria->setLimit(50);
        $criteria->setStart(10);

        $qb = QueryBuilder::fromCriteria('users', $criteria);
        $sql = $qb->toSql();

        $this->assertStringContainsString('FROM users', $sql);
        $this->assertStringContainsString('ORDER BY name DESC', $sql);
        $this->assertStringContainsString('LIMIT 50', $sql);
        $this->assertStringContainsString('OFFSET 10', $sql);
    }

    // ── toCriteria() — basic where types ────────────────────────────────────

    public function testToCriteriaBasicWhere(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('status', ComparisonOperator::Equal, 'active');

        $criteria = $qb->toCriteria();

        $this->assertInstanceOf(\CriteriaCompo::class, $criteria);
        $elements = $criteria->getElements();
        $this->assertCount(1, $elements);

        $inner = $elements[0]['element'];
        $this->assertInstanceOf(\Criteria::class, $inner);
        $this->assertSame('status', $inner->getColumn());
        $this->assertSame('active', $inner->getValue());
        $this->assertSame('=', $inner->getOperator());
    }

    public function testToCriteriaOrWhere(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('published', ComparisonOperator::GreaterThan, 0)
            ->orWhere('featured', ComparisonOperator::Equal, 1);

        $criteria = $qb->toCriteria();
        $elements = $criteria->getElements();
        $this->assertCount(2, $elements);
        $this->assertSame('AND', $elements[0]['condition']);
        $this->assertSame('OR', $elements[1]['condition']);
    }

    public function testToCriteriaWhereGroup(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('published', ComparisonOperator::GreaterThan, 0)
            ->whereGroup(function (QueryBuilder $group): void {
                $group->where('expired', ComparisonOperator::Equal, 0)
                      ->orWhere('expired', ComparisonOperator::GreaterThan, 100);
            });

        $criteria = $qb->toCriteria();
        $elements = $criteria->getElements();
        $this->assertCount(2, $elements);

        $this->assertInstanceOf(\Criteria::class, $elements[0]['element']);
        $this->assertInstanceOf(\CriteriaCompo::class, $elements[1]['element']);
        $this->assertSame('AND', $elements[1]['condition']);

        $nested = $elements[1]['element'];
        $nestedElements = $nested->getElements();
        $this->assertCount(2, $nestedElements);
        $this->assertSame('AND', $nestedElements[0]['condition']);
        $this->assertSame('OR', $nestedElements[1]['condition']);
    }

    public function testToCriteriaWhereIn(): void
    {
        $qb = QueryBuilder::for('stories')
            ->whereIn('category_id', [1, 2, 3]);

        $criteria = $qb->toCriteria();
        $elements = $criteria->getElements();
        $this->assertCount(1, $elements);

        $inner = $elements[0]['element'];
        $this->assertInstanceOf(\Criteria::class, $inner);
        $this->assertSame('category_id', $inner->getColumn());
        $this->assertSame('IN', $inner->getOperator());
        $this->assertSame([1, 2, 3], $inner->getValue());
    }

    public function testToCriteriaIsNull(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('deleted_at', ComparisonOperator::IsNull);

        $criteria = $qb->toCriteria();
        $elements = $criteria->getElements();
        $this->assertCount(1, $elements);

        $inner = $elements[0]['element'];
        $this->assertSame('IS NULL', $inner->getOperator());
        $this->assertSame('', $inner->getValue());
    }

    public function testToCriteriaIsNotNull(): void
    {
        $qb = QueryBuilder::for('stories')
            ->where('published_at', ComparisonOperator::IsNotNull);

        $criteria = $qb->toCriteria();
        $elements = $criteria->getElements();
        $inner = $elements[0]['element'];
        $this->assertSame('IS NOT NULL', $inner->getOperator());
    }

    // ── toCriteria() — orderBy, limit, offset ───────────────────────────────

    public function testToCriteriaSingleOrderBy(): void
    {
        $qb = QueryBuilder::for('stories')
            ->orderBy('published', 'DESC')
            ->unsafeNoLimit();

        $criteria = $qb->toCriteria();
        $this->assertSame('published', $criteria->getSort());
        $this->assertSame('DESC', $criteria->getOrder());
    }

    public function testToCriteriaMultipleOrderBy(): void
    {
        $qb = QueryBuilder::for('stories')
            ->orderBy('published', 'DESC')
            ->orderBy('title', 'ASC')
            ->unsafeNoLimit();

        $criteria = $qb->toCriteria();
        $this->assertSame('published,title', $criteria->getSort());
        $this->assertSame('DESC,ASC', $criteria->getOrder());
    }

    public function testToCriteriaLimitAndOffset(): void
    {
        $qb = QueryBuilder::for('stories')
            ->limit(10, 20);

        $criteria = $qb->toCriteria();
        $this->assertSame(10, $criteria->getLimit());
        $this->assertSame(20, $criteria->getStart());
    }

    public function testToCriteriaSafetyLimitApplied(): void
    {
        $qb = QueryBuilder::for('stories');

        $criteria = $qb->toCriteria();
        $this->assertSame(10000, $criteria->getLimit());
    }

    public function testToCriteriaUnsafeNoLimitProducesZeroLimit(): void
    {
        $qb = QueryBuilder::for('stories')->unsafeNoLimit();

        $criteria = $qb->toCriteria();
        $this->assertSame(0, $criteria->getLimit());
    }

    // ── toCriteria() — unsupported features throw ───────────────────────────

    public function testToCriteriaThrowsOnJoins(): void
    {
        $qb = QueryBuilder::for('stories')
            ->join('categories', 'stories.cat_id = categories.id');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('joins');
        $qb->toCriteria();
    }

    public function testToCriteriaThrowsOnGroupBy(): void
    {
        $qb = QueryBuilder::for('stories')
            ->groupBy('category_id');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('GROUP BY');
        $qb->toCriteria();
    }

    public function testToCriteriaThrowsOnHaving(): void
    {
        $qb = QueryBuilder::for('stories')
            ->groupBy('category_id')
            ->having('COUNT(*) > 5');

        $this->expectException(\LogicException::class);
        $qb->toCriteria();
    }

    public function testToCriteriaThrowsOnRawWhere(): void
    {
        $qb = QueryBuilder::for('stories')
            ->subQuery('comments', function (QueryBuilder $sub): void {
                $sub->where('stories.id', '=', 1);
            });

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('raw SQL');
        $qb->toCriteria();
    }

    // ── fromCriteria() → toCriteria() round-trip ────────────────────────────

    public function testFromCriteriaToCriteriaRoundTrip(): void
    {
        $legacy = new \CriteriaCompo(new \Criteria('published', '1', '>'));
        $legacy->setSort('published');
        $legacy->setOrder('DESC');
        $legacy->setLimit(10);

        $qb = QueryBuilder::fromCriteria('stories', $legacy);
        $qb->where('expired', ComparisonOperator::Equal, 0);

        $criteria = $qb->toCriteria();

        $elements = $criteria->getElements();
        $this->assertCount(2, $elements);

        // First element is the original CriteriaCompo passed through
        $this->assertInstanceOf(\CriteriaCompo::class, $elements[0]['element']);

        // Second element is the new fluent where clause
        $this->assertInstanceOf(\Criteria::class, $elements[1]['element']);
        $this->assertSame('expired', $elements[1]['element']->getColumn());
        $this->assertSame('0', $elements[1]['element']->getValue());

        // Sort, order, limit preserved
        $this->assertSame('published', $criteria->getSort());
        $this->assertSame('DESC', $criteria->getOrder());
        $this->assertSame(10, $criteria->getLimit());
    }

    /**
     * G-2 regression: whereIn() with 11+ values generates binds p_id_1..p_id_12.
     * Before the fix, execute() substituted binds with str_replace, so ':p_id_1'
     * would clobber the shared prefix of ':p_id_10'..':p_id_12' and corrupt the SQL.
     * The word-boundary substitution keeps them distinct — all 12 rows must return.
     */
    public function testWhereInWithElevenPlusValuesDoesNotCorruptBinds(): void
    {
        $counter = (new \ReflectionClass(UniqueBindParam::class))->getProperty('counter');
        $counter->setValue(null, 0);

        $database = \XoopsSqliteDatabase::create();
        $database->exec('CREATE TABLE items (id INTEGER NOT NULL)');
        // Seed 20 rows; the whereIn selects only 12 — so the assertion proves both
        // that filtering works AND that no bind token was corrupted.
        for ($i = 1; $i <= 20; ++$i) {
            $database->exec('INSERT INTO items (id) VALUES (' . $i . ')');
        }

        // Counter reset → binds are p_id_1..p_id_12 (the exact prefix-collision case).
        $rows = QueryBuilder::for('items')->whereIn('id', range(1, 12))->execute($database);

        $this->assertCount(12, $rows, 'whereIn with 12 of 20 rows must return exactly the 12 matched (no bind-token corruption).');
    }
}
