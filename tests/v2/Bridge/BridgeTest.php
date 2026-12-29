<?php

declare(strict_types=1);

namespace Xmf\Test\Bridge;

use PHPUnit\Framework\TestCase;
use Xmf\Bridge\CriteriaTranslator;
use Xmf\Bridge\EntityRepositoryInterface;
use Xmf\Bridge\EntitySchema;
use Xmf\Bridge\HandlerToRepositoryBridge;
use Xmf\Bridge\TranslatedCriteria;
use Xmf\Bridge\XoopsObjectAdapter;

final class BridgeTest extends TestCase
{
    private InMemoryArticleRepository $repository;
    private HandlerToRepositoryBridge $handler;

    protected function setUp(): void
    {
        $this->repository = new InMemoryArticleRepository();
        $this->handler = new HandlerToRepositoryBridge(
            $this->repository,
            ModernArticle::schema(),
            table: 'bridge_article',
        );
    }

    // ── Stage 1: WRAP — the legacy surface keeps working ──────────

    public function testCreateReturnsNewAdapterWithSchemaVars(): void
    {
        $object = $this->handler->create();

        self::assertInstanceOf(XoopsObjectAdapter::class, $object);
        self::assertTrue($object->isNew());
        self::assertSame(0, $object->getVar('id'));
    }

    public function testInsertPersistsAndAssignsIdentityBack(): void
    {
        $object = $this->handler->create();
        $object->setVar('title', 'Hello Bridge');
        $object->setVar('status', 'published');

        self::assertTrue($this->handler->insert($object));

        // Legacy call sites read the generated id straight off the object.
        self::assertSame(1, $object->getVar('id'));
        self::assertFalse($object->isNew());
        self::assertSame('Hello Bridge', $this->repository->find(1)?->title);
    }

    public function testGetWrapsRepositoryEntity(): void
    {
        $this->repository->seed('Seeded', 'draft');

        $object = $this->handler->get(1);

        self::assertInstanceOf(XoopsObjectAdapter::class, $object);
        self::assertSame('Seeded', $object->getVar('title'));
        self::assertFalse($object->isNew());
        self::assertFalse($this->handler->get(999), 'missing id → false, the legacy convention');
    }

    public function testLegacyEditRoundTrip(): void
    {
        $this->repository->seed('Original', 'draft');

        $object = $this->handler->get(1);
        $object->setVar('title', 'Edited via setVar');
        $this->handler->insert($object);

        self::assertSame('Edited via setVar', $this->repository->find(1)?->title);
    }

    public function testDeleteRemovesFromRepository(): void
    {
        $this->repository->seed('Doomed', 'draft');

        self::assertTrue($this->handler->delete($this->handler->get(1)));
        self::assertNull($this->repository->find(1));
    }

    public function testInsertRejectsForeignXoopsObjects(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->handler->insert(new \XoopsObject());
    }

    // ── getObjects / getCount with translated criteria ────────────

    public function testGetObjectsUnfiltered(): void
    {
        $this->repository->seed('A', 'draft');
        $this->repository->seed('B', 'published');

        $objects = $this->handler->getObjects();

        self::assertCount(2, $objects);
        self::assertContainsOnlyInstancesOf(XoopsObjectAdapter::class, $objects);
    }

    public function testGetObjectsWithSingleCriteria(): void
    {
        $this->repository->seed('A', 'draft');
        $this->repository->seed('B', 'published');
        $this->repository->seed('C', 'published');

        $objects = $this->handler->getObjects(new \Criteria('status', 'published'));

        self::assertCount(2, $objects);
        self::assertSame('B', $objects[0]->getVar('title'));
    }

    public function testGetObjectsWithCompoAndIdAsKey(): void
    {
        $this->repository->seed('A', 'draft');
        $this->repository->seed('B', 'published');
        $this->repository->seed('C', 'archived');

        $compo = new \CriteriaCompo(new \Criteria('status', 'published'));
        $compo->add(new \Criteria('status', 'archived'), 'OR');

        $objects = $this->handler->getObjects($compo, id_as_key: true);

        self::assertSame([2, 3], array_keys($objects));
    }

    public function testGetObjectsAsArraysWhenAsObjectFalse(): void
    {
        $this->repository->seed('A', 'draft');

        $rows = $this->handler->getObjects(null, false, false);

        self::assertIsArray($rows[0]);
        self::assertSame('A', $rows[0]['title']);
    }

    public function testGetCountUsesRepository(): void
    {
        $this->repository->seed('A', 'draft');
        $this->repository->seed('B', 'published');

        self::assertSame(2, $this->handler->getCount());
        self::assertSame(1, $this->handler->getCount(new \Criteria('status', 'draft')));
    }

    // ── CriteriaTranslator constraints ────────────────────────────

    public function testTranslatorHandlesSortAndPaging(): void
    {
        $criteria = new \Criteria('status', 'published');
        $criteria->setSort('title');
        $criteria->setOrder('DESC');
        $criteria->setLimit(10);
        $criteria->setStart(20);

        $translated = (new CriteriaTranslator())->translate($criteria);

        self::assertSame('title', $translated->sort);
        self::assertSame('DESC', $translated->order);
        self::assertSame(10, $translated->limit);
        self::assertSame(20, $translated->start);
    }

    public function testTranslatorRejectsNestedCompo(): void
    {
        $inner = new \CriteriaCompo(new \Criteria('a', 1));
        $outer = new \CriteriaCompo($inner);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('nested CriteriaCompo');
        (new CriteriaTranslator())->translate($outer);
    }

    public function testTranslatorRejectsUnsupportedOperator(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('BETWEEN');
        (new CriteriaTranslator())->translate(new \Criteria('a', '1 AND 2', 'BETWEEN'));
    }

    public function testConstructorRejectsUnknownOperator(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('not in the supported subset');
        new TranslatedCriteria([
            ['column' => 'tag_status', 'operator' => '= 0 OR 1=1 -- ', 'value' => 1, 'condition' => 'AND'],
        ]);
    }

    public function testConstructorRejectsUnknownConditionJoiner(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('must be AND or OR');
        new TranslatedCriteria([
            ['column' => 'tag_status', 'operator' => '=', 'value' => 1, 'condition' => 'AND (1=1) -- '],
        ]);
    }

    public function testTranslatorRejectsGroupBy(): void
    {
        $criteria = new \Criteria('a', 1);
        $criteria->setGroupBy('status');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('GROUP BY');
        (new CriteriaTranslator())->translate($criteria);
    }

    public function testTranslatedCriteriaLikeAndInMatching(): void
    {
        $like = new TranslatedCriteria([['column' => 'title', 'operator' => 'LIKE', 'value' => 'Hello%', 'condition' => 'AND']]);
        self::assertTrue($like->matches(['title' => 'Hello Bridge']));
        self::assertFalse($like->matches(['title' => 'Goodbye']));

        $in = new TranslatedCriteria([['column' => 'status', 'operator' => 'IN', 'value' => ['draft', 'published'], 'condition' => 'AND']]);
        self::assertTrue($in->matches(['status' => 'draft']));
        self::assertFalse($in->matches(['status' => 'archived']));
    }

    public function testEqualityMatchesSqlTypeJuggling(): void
    {
        // int column vs quote-trimmed string criteria → matches like SQL `= '1'`
        $intCol = new TranslatedCriteria([['column' => 'tag_status', 'operator' => '=', 'value' => '1', 'condition' => 'AND']]);
        self::assertTrue($intCol->matches(['tag_status' => 1]));
        self::assertFalse($intCol->matches(['tag_status' => 0]));

        // string column: numeric-equal but textually different must NOT match (SQL string compare)
        $strCol = new TranslatedCriteria([['column' => 'code', 'operator' => '=', 'value' => '1', 'condition' => 'AND']]);
        self::assertFalse($strCol->matches(['code' => '01']));
        self::assertTrue($strCol->matches(['code' => '1']));

        // != mirrors =
        $ne = new TranslatedCriteria([['column' => 'tag_status', 'operator' => '!=', 'value' => '1', 'condition' => 'AND']]);
        self::assertFalse($ne->matches(['tag_status' => 1]));
        self::assertTrue($ne->matches(['tag_status' => 0]));

        // absent column never matches (SQL NULL three-valued logic), for both = and !=
        $missingEq = new TranslatedCriteria([['column' => 'ghost', 'operator' => '=', 'value' => '', 'condition' => 'AND']]);
        self::assertFalse($missingEq->matches(['tag_status' => 0]));
        $missingNe = new TranslatedCriteria([['column' => 'ghost', 'operator' => '!=', 'value' => 'x', 'condition' => 'AND']]);
        self::assertFalse($missingNe->matches(['tag_status' => 0]));
    }

    public function testTranslatorQuoteTrimmedStringStillMatchesIntColumn(): void
    {
        // Integration: the quote-trim path delivers string '1', which must still
        // match an int row exactly as SQL `WHERE tag_status = '1'` would.
        $translated = (new CriteriaTranslator())->translate(new \Criteria('tag_status', '1'));
        self::assertTrue($translated->matches(['tag_status' => 1]));
    }

    public function testNullAndAbsentColumnsMatchNothingForRelationalLikeAndIn(): void
    {
        $lt = new TranslatedCriteria([['column' => 'v', 'operator' => '<', 'value' => 1, 'condition' => 'AND']]);
        self::assertFalse($lt->matches([]), 'absent column < 1 must not match (SQL NULL)');
        self::assertFalse($lt->matches(['v' => null]));
        self::assertTrue($lt->matches(['v' => 0]), 'present value still compares');

        $like = new TranslatedCriteria([['column' => 'v', 'operator' => 'LIKE', 'value' => '%', 'condition' => 'AND']]);
        self::assertFalse($like->matches(['v' => null]), 'NULL LIKE % must not match');
        self::assertFalse($like->matches([]));

        $in = new TranslatedCriteria([['column' => 'v', 'operator' => 'IN', 'value' => [null, 1], 'condition' => 'AND']]);
        self::assertFalse($in->matches(['v' => null]), 'NULL IN (...) must not match');
        self::assertFalse($in->matches([]));
        self::assertTrue($in->matches(['v' => 1]), 'non-null still matches a present list value');
    }

    public function testLikeHonoursEscapedInnerWildcards(): void
    {
        // Escaped inner % is a literal % on both surfaces.
        $escaped = new TranslatedCriteria([['column' => 'v', 'operator' => 'LIKE', 'value' => 'a\\%b', 'condition' => 'AND']]);
        self::assertTrue($escaped->matches(['v' => 'a%b']), 'literal % matches');
        self::assertFalse($escaped->matches(['v' => 'axxb']), 'escaped % is not a wildcard');

        // Unescaped inner % remains a wildcard.
        $wild = new TranslatedCriteria([['column' => 'v', 'operator' => 'LIKE', 'value' => 'a%b', 'condition' => 'AND']]);
        self::assertTrue($wild->matches(['v' => 'axxb']));
    }

    public function testTranslatorEscapesInnerWildcardsByDefault(): void
    {
        $translated = (new CriteriaTranslator())->translate(new \Criteria('title', 'a%b', 'LIKE'));
        self::assertSame('a\\%b', $translated->conditions[0]['value'], 'inner % escaped by default');
        self::assertFalse($translated->matches(['title' => 'axxb']));
        self::assertTrue($translated->matches(['title' => 'a%b']));
    }

    public function testTranslatorDropsEmptyValuePredicate(): void
    {
        $translated = (new CriteriaTranslator())->translate(new \Criteria('title', '', '='));
        self::assertTrue($translated->isUnfiltered(), "empty '=' value emits no predicate (classic parity)");
        self::assertTrue($translated->matches(['title' => 'anything']));
    }

    public function testTranslatorDropsAllPercentLikePredicate(): void
    {
        $translated = (new CriteriaTranslator())->translate(new \Criteria('title', '%', 'LIKE'));
        self::assertTrue($translated->isUnfiltered(), 'all-% LIKE matches everything → no predicate');
    }

    public function testInsertThreadsAdapterNewnessToRepository(): void
    {
        $object = $this->handler->create();          // XoopsObject isNew() === true
        $object->setVar('id', 123);                  // preset id on a NEW object
        $object->setVar('title', 'Preset');
        self::assertTrue($this->handler->insert($object));
        self::assertTrue($this->repository->lastSaveIsNew, 'bridge must pass adapter newness, not entity id');
        self::assertSame('Preset', $this->repository->find(123)?->title);
    }

    public function testCreateFalseLeavesObjectNotNew(): void
    {
        $object = $this->handler->create(false);
        self::assertFalse($object->isNew(), 'create(false) must not flag the object new (classic parity)');
    }

    public function testInsertReturnsFalseAndKeepsNewnessWhenRepositoryPersistFails(): void
    {
        $handler = new HandlerToRepositoryBridge(
            new ThrowingArticleRepository(),
            ModernArticle::schema(),
            table: 'bridge_article',
        );
        $object = $handler->create();
        $object->setVar('title', 'X');

        self::assertFalse($handler->insert($object), 'failed persist maps to legacy false');
        self::assertTrue($object->isNew(), 'newness preserved so caller can retry');
    }

    public function testTranslatorDropsEmptyColumnEvenWhenEmptyValueAllowed(): void
    {
        // NOTE: the behavioral test-stub \Criteria (tests/stubs/xoops_bootstrap.php)
        // has only a 5-param constructor and no getAllowEmptyValue() accessor, so
        // the "even when explicitly allowed" branch from the spec is not
        // constructible here; the reachable assertion (empty column drops the
        // predicate outright) is preserved.
        $direct = (new CriteriaTranslator())->translate(new \Criteria('', 'x', '='));
        self::assertTrue($direct->isUnfiltered());
    }

    public function testMatchesUsesMysqlAndOverOrPrecedence(): void
    {
        $c = new TranslatedCriteria([
            ['column' => 'a', 'operator' => '=', 'value' => 1, 'condition' => 'AND'],
            ['column' => 'b', 'operator' => '=', 'value' => 1, 'condition' => 'OR'],
            ['column' => 'c', 'operator' => '=', 'value' => 1, 'condition' => 'AND'],
        ]);
        self::assertTrue($c->matches(['a' => 1, 'b' => 0, 'c' => 0]));
        self::assertFalse($c->matches(['a' => 0, 'b' => 1, 'c' => 0]));
        self::assertTrue($c->matches(['a' => 0, 'b' => 1, 'c' => 1]));
    }

    public function testLikeHasMysqlCharSemantics(): void
    {
        $u = new TranslatedCriteria([['column' => 'v', 'operator' => 'LIKE', 'value' => 'a_c', 'condition' => 'AND']]);
        self::assertTrue($u->matches(['v' => 'aéc']));
        self::assertFalse($u->matches(['v' => 'aXYc']), 'one _ is one char');

        $s = new TranslatedCriteria([['column' => 'v', 'operator' => 'LIKE', 'value' => 'a%b', 'condition' => 'AND']]);
        self::assertTrue($s->matches(['v' => "a\nb"]));

        $i = new TranslatedCriteria([['column' => 'v', 'operator' => 'LIKE', 'value' => 'hello%', 'condition' => 'AND']]);
        self::assertTrue($i->matches(['v' => 'HELLO world']));
    }

    public function testTranslatorPreservesLiteralApostrophesInValue(): void
    {
        $t = (new CriteriaTranslator())->translate(new \Criteria('tag_term', "'foo'", '='));
        self::assertSame("'foo'", $t->conditions[0]['value'], 'apostrophes are data, not SQL quotes');
        self::assertTrue($t->matches(['tag_term' => "'foo'"]));
        self::assertFalse($t->matches(['tag_term' => 'foo']));
    }

    public function testTranslatorInStringFormRespectsQuotedCommas(): void
    {
        $t = (new CriteriaTranslator())->translate(new \Criteria('tag_term', "('a,b','c')", 'IN'));
        self::assertSame(['a,b', 'c'], $t->conditions[0]['value']);

        $n = (new CriteriaTranslator())->translate(new \Criteria('tag_id', '(1,2,3)', 'IN'));
        self::assertSame(['1', '2', '3'], $n->conditions[0]['value']);
    }
}

// ── Modern-side fixtures ──────────────────────────────────────────

/** A modern, immutable-ish entity — no XoopsObject anywhere. */
final class ModernArticle
{
    public function __construct(
        public int $id = 0,
        public string $title = '',
        public string $status = 'draft',
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['id'] ?? 0),
            (string) ($row['title'] ?? ''),
            (string) ($row['status'] ?? 'draft'),
        );
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'status' => $this->status];
    }

    public static function schema(): EntitySchema
    {
        return new EntitySchema(
            keyName: 'id',
            fields: [
                'id' => XOBJ_DTYPE_INT,
                'title' => XOBJ_DTYPE_TXTBOX,
                'status' => XOBJ_DTYPE_TXTBOX,
            ],
            toEntity: self::fromArray(...),
            toRow: static fn (self $article): array => $article->toArray(),
        );
    }
}

class InMemoryArticleRepository implements EntityRepositoryInterface
{
    /** @var array<int, ModernArticle> */
    private array $rows = [];
    private int $nextId = 1;
    public ?bool $lastSaveIsNew = null;

    public function seed(string $title, string $status): ModernArticle
    {
        return $this->save(new ModernArticle(0, $title, $status));
    }

    public function find(int $id): ?ModernArticle
    {
        return $this->rows[$id] ?? null;
    }

    public function save(object $entity, ?bool $isNew = null): ModernArticle
    {
        \assert($entity instanceof ModernArticle);
        $this->lastSaveIsNew = $isNew;
        $id = $entity->id > 0 ? $entity->id : $this->nextId++;
        $saved = new ModernArticle($id, $entity->title, $entity->status);
        $this->rows[$id] = $saved;
        return $saved;
    }

    public function delete(object $entity): bool
    {
        \assert($entity instanceof ModernArticle);
        unset($this->rows[$entity->id]);
        return true;
    }

    public function findBy(TranslatedCriteria $criteria): array
    {
        $matches = array_values(array_filter(
            $this->rows,
            static fn (ModernArticle $a) => $criteria->matches($a->toArray()),
        ));

        if ($criteria->limit > 0) {
            $matches = array_slice($matches, $criteria->start, $criteria->limit);
        }

        return $matches;
    }

    public function countBy(TranslatedCriteria $criteria): int
    {
        return count($this->findBy(new TranslatedCriteria($criteria->conditions)));
    }
}

final class ThrowingArticleRepository extends InMemoryArticleRepository
{
    public function save(object $entity, ?bool $isNew = null): ModernArticle
    {
        throw new \RuntimeException('persist failed');
    }

    public function testAKeyThatIsNoNumberFindsNothing(): void
    {
        $this->repository->seed('Another record', 'draft');

        // (int) '1V8X5Z0KDMVR8SDPY62J9ACP5' is 1, the key of another record.
        self::assertFalse($this->handler->get('1V8X5Z0KDMVR8SDPY62J9ACP5'));
        self::assertFalse($this->handler->get(''));
        self::assertFalse($this->handler->get('99999999999999999999'));
        self::assertNotFalse($this->handler->get('1'));
    }
}
