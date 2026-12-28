<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\Action;
use Xmf\Presentation\ActionVariant;
use Xmf\Presentation\Cell;
use Xmf\Presentation\Column;
use Xmf\Presentation\DataTable;
use Xmf\Presentation\FormatterInterface;

/**
 * Locks the G-5 consolidation: one canonical, CSS-agnostic DataTable in
 * Xmf\Presentation, with the fluent API folded
 * in and that namespace deprecated to BC aliases.
 */
final class DataTableTest extends TestCase
{
    public function testEmptyTableByDefault(): void
    {
        $table = new DataTable();
        self::assertTrue($table->isEmpty());
        self::assertSame([], $table->getColumns());
        self::assertSame([], $table->getActions());
        self::assertSame([], $table->toArray()['rows']);
    }

    public function testImperativeAndFluentApisBothBuild(): void
    {
        $imperative = new DataTable('id');
        $imperative->addColumn(Column::text('title', 'Title'))->addAction(Action::edit('a.php?id={id}'));
        self::assertCount(1, $imperative->getColumns());
        self::assertCount(1, $imperative->getActions());

        $fluent = DataTable::create('id')
            ->columns([Column::text('title', 'Title'), Column::status('status', 'Status')])
            ->actions([Action::edit('a.php?id={id}')])
            ->baseUrl('a.php');
        self::assertCount(2, $fluent->getColumns());
        self::assertSame('a.php', $fluent->toArray()['baseUrl']);
    }

    public function testFormattedRowsKeyCellsByColumn(): void
    {
        $table = new DataTable('post_id');
        $table->addColumn(Column::text('title', 'Title'));
        $table->setData([
            ['post_id' => 1, 'title' => 'Hello'],
            ['post_id' => 2, 'title' => 'World'],
        ]);

        $rows = $table->getFormattedRows();
        self::assertCount(2, $rows);
        self::assertSame(1, $rows[0]['id']);
        self::assertSame('Hello', $rows[0]['cells']['title']['text']);
        self::assertSame('World', $rows[1]['cells']['title']['text']);
    }

    public function testCellsUseTheFormatterAndStayPlainText(): void
    {
        $upper = new class implements FormatterInterface {
            public function format(mixed $value, array $row = []): Cell
            {
                return Cell::text(strtoupper((string) $value));
            }
        };

        $table = new DataTable('id');
        $table->addColumn(Column::custom('name', 'Name', $upper));
        $table->addColumn(Column::text('title', 'Title'));
        $table->setData([['id' => 1, 'name' => 'alice', 'title' => '<b>XSS</b>']]);

        $cells = $table->getFormattedRows()[0]['cells'];
        self::assertSame('ALICE', $cells['name']['text']);
        self::assertSame('<b>XSS</b>', $cells['title']['text'], 'The template escapes the text.');
    }

    public function testMissingColumnKeyRendersPlaceholder(): void
    {
        $table = new DataTable('id');
        $table->addColumn(Column::text('missing', 'Missing'));
        $table->setData([['id' => 1]]);

        self::assertSame('—', $table->getFormattedRows()[0]['cells']['missing']['text']);
    }

    public function testRowActionsAreCssAgnosticViewModels(): void
    {
        $table = new DataTable('id');
        $table->addAction(Action::edit('edit.php?id={id}'));
        $table->addAction(Action::delete('del.php?id={id}', confirm: 'Delete it?'));
        $table->setData([['id' => 5, 'title' => 'Test']]);

        $actions = $table->getFormattedRows()[0]['actions'];
        self::assertCount(2, $actions);
        self::assertSame('primary', $actions[0]['variant']);
        self::assertSame('edit.php?id=5', $actions[0]['url']);
        self::assertSame('danger', $actions[1]['variant']);
        self::assertSame('Delete it?', $actions[1]['confirm']);
        self::assertArrayNotHasKey('cssClass', $actions[0]);
    }

    public function testWholeViewModelIsFreeOfFrameworkChrome(): void
    {
        $table = DataTable::create('id')
            ->columns([Column::text('title', 'Title')->sortable(), Column::status('status', 'Status')])
            ->actions([Action::edit('a.php?id={id}')->variant(ActionVariant::Primary), Action::delete('a.php?id={id}')])
            ->setData([['id' => 1, 'title' => 'Hello', 'status' => 'published']]);

        $json = json_encode($table->toArray(), JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('btn', $json);
        self::assertStringNotContainsString('fa-', $json);
        self::assertStringNotContainsString('<a ', $json);
    }

    public function testToArrayStructure(): void
    {
        $arr = DataTable::create('id')
            ->columns([Column::text('title', 'Title')->sortable()])
            ->setData([['id' => 1, 'title' => 'Test']])
            ->sort('title', 'DESC')
            ->toArray();

        foreach (['idField', 'columns', 'rows', 'sort', 'emptyMessage', 'isEmpty'] as $key) {
            self::assertArrayHasKey($key, $arr);
        }
        self::assertFalse($arr['isEmpty']);
        self::assertSame('title', $arr['columns'][0]['key']);
        self::assertTrue($arr['columns'][0]['sortable']);
        self::assertSame(['column' => 'title', 'direction' => 'DESC'], $arr['sort']);
    }

    public function testTheIdIsAllowedAsSortFieldWithoutAColumn(): void
    {
        $table = DataTable::create('post_id')->columns([Column::text('title', 'Title')]);
        self::assertSame('post_id', $table->sort('post_id', 'desc')->toArray()['sort']['column']);

        $this->expectException(\InvalidArgumentException::class);
        $table->sort('title');
    }
}
