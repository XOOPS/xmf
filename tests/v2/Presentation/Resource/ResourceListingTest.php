<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation\Resource;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\SortOrder;
use Xmf\Presentation\Action;
use Xmf\Presentation\BulkAction;
use Xmf\Presentation\Column;
use Xmf\Presentation\Resource\ResourceListing;
use Xmf\Presentation\TableStateManager;
use Xmf\Test\Fixtures\TestArticle;

/**
 * Proves the Phase-2 Resource-façade prototype end-to-end on the consolidated
 * stack: declare (handler + prototype entity) → auto-derived, CSS-agnostic
 * list view-model, via FieldDefinitionReader + the canonical Presentation
 * DataTable. The retrofit path (columns inferred from a XoopsObject's vars)
 * means existing modules light up with near-zero declaration.
 */
final class ResourceListingTest extends TestCase
{
    private function handlerReturning(array $articles): \XoopsPersistableObjectHandler
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();

        return new class ($db, $articles) extends \XoopsPersistableObjectHandler {
            /** @param list<\XoopsObject> $rows */
            public function __construct(\XoopsDatabase $db, private array $rows)
            {
                parent::__construct($db, 'test_article', TestArticle::class, 'articleid');
            }

            public function &getObjects(?\CriteriaElement $criteria = null, $id_as_key = false, $as_object = true): array
            {
                return $this->rows;
            }
        };
    }

    private function article(int $id, string $title, string $status): TestArticle
    {
        $a = new TestArticle();
        $a->setVar('articleid', $id);
        $a->setVar('title', $title);
        $a->setVar('status', $status);
        $a->setVar('category_id', 3);
        $a->setVar('created_at', 1_700_000_000);

        return $a;
    }

    public function testAutoDerivesColumnsFromEntityAndBuildsCssAgnosticViewModel(): void
    {
        $handler = $this->handlerReturning([
            $this->article(1, 'Hello', 'published'),
            $this->article(2, 'World', 'draft'),
        ]);

        $view = (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->hide('body', 'groups', 'meta_description', 'summary')
            ->actions([Action::edit('a.php?op=edit&id={id}'), Action::delete('a.php?op=del&id={id}')])
            ->view(new TableStateManager('articleid', SortOrder::Asc, 1, 20, []));

        // Columns auto-derived from the entity's vars, honouring hide() and idField.
        $keys = array_column($view['columns'], 'key');
        self::assertContains('title', $keys);
        self::assertContains('status', $keys);
        self::assertContains('created_at', $keys);
        self::assertContains('category_id', $keys);
        self::assertNotContains('articleid', $keys, 'idField is excluded.');
        self::assertNotContains('body', $keys, 'hidden field is excluded.');
        self::assertNotContains('summary', $keys, 'hidden field is excluded.');

        // A temporal field became a datetime column; an int became a sortable number column.
        $created = $view['columns'][array_search('created_at', $keys, true)];
        self::assertTrue($created['sortable']);

        // Rows carry formatted cells + CSS-agnostic action view-models.
        self::assertCount(2, $view['rows']);
        self::assertSame('Hello', $view['rows'][0]['cells']['title']['text']);
        self::assertSame('published', $view['rows'][0]['cells']['status']['text']);
        self::assertSame('primary', $view['rows'][0]['actions'][0]['variant']);
        self::assertSame('a.php?op=edit&id=1', $view['rows'][0]['actions'][0]['url']);
        self::assertSame('danger', $view['rows'][0]['actions'][1]['variant']);

        // No framework chrome anywhere in the emitted model.
        $json = json_encode($view, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('btn', $json);
        self::assertStringNotContainsString('fa-', $json);
        self::assertStringNotContainsString('<a ', $json);
    }

    public function testExplicitColumnsOverrideTheAutoDerivedSet(): void
    {
        $handler = $this->handlerReturning([$this->article(1, 'Hello', 'published')]);

        $view = (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->columns([Column::text('title', 'Headline')->sortable()])
            ->view(new TableStateManager('articleid', SortOrder::Asc, 1, 20, []));

        self::assertCount(1, $view['columns']);
        self::assertSame('title', $view['columns'][0]['key']);
        self::assertSame('Headline', $view['columns'][0]['label']);
    }

    private function capturingHandler(): \XoopsPersistableObjectHandler
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();

        return new class ($db) extends \XoopsPersistableObjectHandler {
            public ?\CriteriaElement $received = null;

            public function __construct(\XoopsDatabase $db)
            {
                parent::__construct($db, 'test_article', TestArticle::class, 'articleid');
            }

            public function &getObjects(?\CriteriaElement $criteria = null, $id_as_key = false, $as_object = true): array
            {
                $this->received = $criteria;

                $rows = [];
                return $rows;
            }
        };
    }

    public function testFiltersAndSearchApplyOnlyWhitelistedFieldsToTheCriteria(): void
    {
        $handler = $this->capturingHandler();

        $view = (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->filterable('status', ['draft' => 'Draft', 'published' => 'Published'])
            ->searchable('title', 'summary')
            ->view(new TableStateManager('articleid', SortOrder::Asc, 1, 20, [
                'status'      => 'published',   // declared → applied
                'category_id' => '5',           // NOT declared filterable → ignored (whitelist)
                'q'           => 'hello',        // keyword → OR LIKE across title/summary
            ]));

        $where = $handler->received->render();
        self::assertStringContainsString("status = 'published'", $where);
        self::assertStringNotContainsString('category_id', $where);
        self::assertStringContainsString("title LIKE '%hello%'", $where);
        self::assertStringContainsString("summary LIKE '%hello%'", $where);

        // Filter controls emitted for the theme's filter bar.
        self::assertSame('status', $view['filters']['controls'][0]['field']);
        self::assertSame('published', $view['filters']['controls'][0]['value']);
        self::assertTrue($view['filters']['searchable']);
        self::assertSame('hello', $view['filters']['query']);
    }

    public function testOnlyASortableColumnOrTheIdReachesTheQuery(): void
    {
        foreach (['created_at' => 'created_at', 'articleid' => 'articleid', 'body' => 'articleid', 'SLEEP(5)' => 'articleid'] as $asked => $used) {
            $handler = $this->capturingHandler();
            $view = (new ResourceListing($handler, new TestArticle(), 'articleid'))
                ->hide('body')
                ->view(new TableStateManager($asked, SortOrder::Asc, 1, 20, []));

            self::assertSame($used, $handler->received->getSort(), $asked);
            self::assertSame('created_at' === $used ? $used : null, $view['sort']['column']);
        }
    }

    public function testSelectFilterRejectsValueOutsideDeclaredOptions(): void
    {
        $handler = $this->capturingHandler();

        (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->filterable('status', ['draft' => 'Draft', 'published' => 'Published'])
            ->view(new TableStateManager('articleid', SortOrder::Asc, 1, 20, ['status' => 'bogus']));

        self::assertStringNotContainsString('status', $handler->received->render());
    }

    public function testBulkActionRunsWhitelistedCallbackOverSanitisedSelection(): void
    {
        $handler = $this->capturingHandler();
        $seen = [];

        $result = (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->bulkActions(
                BulkAction::delete()->using(function (array $ids) use (&$seen): int {
                    $seen = $ids;

                    return count($ids);
                }),
                BulkAction::publish()->using(fn(array $ids): int => 0),
            )
            ->executeBulk([
                'bulk_action' => 'delete',
                'selected'    => [1, 2, '3', 'x', 0, -5, 2],   // dupes / non-numeric / non-positive dropped
            ]);

        self::assertSame([1, 2, 3], $seen, 'only unique positive ints reach the callback');
        self::assertTrue($result->ran());
        self::assertSame('delete', $result->action);
        self::assertSame(3, $result->count);
        self::assertSame([1, 2, 3], $result->ids);
    }

    public function testBulkActionRejectsUndeclaredActionName(): void
    {
        $handler = $this->capturingHandler();
        $ran = false;

        $result = (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->bulkActions(BulkAction::delete()->using(function (array $ids) use (&$ran): int {
                $ran = true;

                return count($ids);
            }))
            ->executeBulk(['bulk_action' => 'drop_everything', 'selected' => [1, 2, 3]]);

        self::assertFalse($ran, 'an undeclared action never runs (whitelist)');
        self::assertFalse($result->ran());
        self::assertNull($result->action);
    }

    public function testBulkActionWithEmptySelectionDoesNotRun(): void
    {
        $handler = $this->capturingHandler();
        $ran = false;

        $result = (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->bulkActions(BulkAction::delete()->using(function (array $ids) use (&$ran): int {
                $ran = true;

                return count($ids);
            }))
            ->executeBulk(['bulk_action' => 'delete', 'selected' => ['x', 0, -1]]);

        self::assertFalse($ran);
        self::assertFalse($result->ran());
    }

    public function testBulkViewModelEmitsDeclaredActionsAndRequestKeys(): void
    {
        $handler = $this->capturingHandler();

        $view = (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->bulkActions(BulkAction::delete(), BulkAction::publish())
            ->view(new TableStateManager('articleid', SortOrder::Asc, 1, 20, []));

        self::assertTrue($view['bulk']['enabled']);
        self::assertSame('bulk_action', $view['bulk']['actionField']);
        self::assertSame('selected', $view['bulk']['idsField']);
        self::assertSame('delete', $view['bulk']['actions'][0]['name']);
        self::assertSame('danger', $view['bulk']['actions'][0]['variant']);

        // No markup / framework chrome in the emitted control.
        $json = json_encode($view['bulk'], JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('btn', $json);
        self::assertStringNotContainsString('<', $json);
    }

    public function testEmitsWhereAwarePaginationFromTheHandlerCount(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();

        // Handler returns the current page (5 rows) but reports a larger total —
        // getCount is WHERE-aware and ignores limit/start (standard XOOPS).
        $handler = new class ($db) extends \XoopsPersistableObjectHandler {
            public function __construct(\XoopsDatabase $db)
            {
                parent::__construct($db, 'test_article', TestArticle::class, 'articleid');
            }

            public function &getObjects(?\CriteriaElement $criteria = null, $id_as_key = false, $as_object = true): array
            {
                $rows = [];
                for ($i = 1; $i <= 5; $i++) {
                    $a = new TestArticle();
                    $a->setVar('articleid', $i);
                    $a->setVar('title', 'Article ' . $i);
                    $rows[] = $a;
                }

                return $rows;
            }

            public function getCount(?\CriteriaElement $criteria = null): int
            {
                return 42;
            }
        };

        $view = (new ResourceListing($handler, new TestArticle(), 'articleid'))
            ->columns([Column::text('title', 'Title')])
            ->view(new TableStateManager('articleid', SortOrder::Asc, 2, 5, []));   // page 2, 5/page

        self::assertCount(5, $view['rows']);

        $pg = $view['pagination'];
        self::assertSame(42, $pg['total']);
        self::assertSame(2, $pg['page']);
        self::assertSame(5, $pg['perPage']);
        self::assertSame(9, $pg['totalPages']);   // ceil(42 / 5)
        self::assertTrue($pg['hasNext']);
        self::assertTrue($pg['hasPrevious']);
    }
}
