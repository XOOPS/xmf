<?php

declare(strict_types=1);

namespace Xmf\Test\Report;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\AggregateFunction;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\ImportExport\CsvFormat;
use Xmf\ImportExport\ExportResult;
use Xmf\Report\Event\ReportGenerated;
use Xmf\Report\HtmlTableFormat;
use Xmf\Report\ReportBuilder;
use Xmf\Report\ReportColumn;
use Xmf\Report\ReportDefinition;
use Xmf\Report\ReportResult;

final class ReportBuilderTest extends TestCase
{
    private \XoopsDatabase $db;

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->db->exec('CREATE TABLE test_sales (category TEXT, amount REAL, quantity INTEGER)');
        $this->db->exec("INSERT INTO test_sales VALUES ('Electronics', 100.0, 5)");
        $this->db->exec("INSERT INTO test_sales VALUES ('Electronics', 200.0, 3)");
        $this->db->exec("INSERT INTO test_sales VALUES ('Books', 50.0, 10)");
    }

    public function testExecuteReturnsResult(): void
    {
        $def = new ReportDefinition('Sales', 'test_sales');
        $def->addColumn(new ReportColumn('category', 'Category'));
        $def->addColumn(new ReportColumn('amount', 'Amount'));

        $builder = new ReportBuilder();
        $result = $builder->execute($def, $this->db);

        self::assertInstanceOf(ReportResult::class, $result);
        self::assertSame('Sales', $result->title);
        self::assertSame(3, $result->getRowCount());
        self::assertSame('table', $result->format);
        self::assertGreaterThanOrEqual(0.0, $result->duration);
    }

    public function testExecuteWithAggregation(): void
    {
        $def = new ReportDefinition('Category Summary', 'test_sales');
        $def->addColumn(new ReportColumn('category', 'Category'));
        $def->addColumn(new ReportColumn('amount', 'Total', AggregateFunction::Sum));
        $def->groupBy('category');
        $def->orderBy('category');

        $builder = new ReportBuilder();
        $result = $builder->execute($def, $this->db);

        self::assertSame(2, $result->getRowCount());
        self::assertArrayHasKey('amount', $result->summary);
    }

    public function testExportWithCsvFormat(): void
    {
        $def = new ReportDefinition('Export Test', 'test_sales');
        $def->addColumn(new ReportColumn('category', 'Category'));
        $def->addColumn(new ReportColumn('amount', 'Amount'));

        $builder = new ReportBuilder();
        $result = $builder->export($def, new CsvFormat(), $this->db);

        self::assertInstanceOf(ExportResult::class, $result);
        self::assertSame(3, $result->totalRows);
        self::assertSame('csv', $result->format);
        self::assertStringContainsString('Electronics', $result->output);
    }

    public function testExportWithHtmlFormat(): void
    {
        $def = new ReportDefinition('HTML Test', 'test_sales');
        $def->addColumn(new ReportColumn('category', 'Category'));
        $def->addColumn(new ReportColumn('amount', 'Amount'));

        $builder = new ReportBuilder();
        $result = $builder->export($def, new HtmlTableFormat(), $this->db);

        self::assertSame('html', $result->format);
        self::assertStringContainsString('<table', $result->output);
        self::assertStringContainsString('Books', $result->output);
    }

    public function testEventDispatched(): void
    {
        $events = [];
        $provider = new ListenerProvider();
        $provider->addListener(ReportGenerated::class, static function (ReportGenerated $e) use (&$events): void {
            $events[] = $e;
        });
        $eventBus = new EventBus($provider);

        $def = new ReportDefinition('Event Test', 'test_sales');
        $def->addColumn(new ReportColumn('category', 'Category'));

        $builder = new ReportBuilder($eventBus);
        $builder->execute($def, $this->db);

        self::assertCount(1, $events);
        self::assertSame('Event Test', $events[0]->title);
        self::assertSame(3, $events[0]->rowCount);
        self::assertSame('table', $events[0]->format);
    }

    public function testExportEventDispatched(): void
    {
        $events = [];
        $provider = new ListenerProvider();
        $provider->addListener(ReportGenerated::class, static function (ReportGenerated $e) use (&$events): void {
            $events[] = $e;
        });
        $eventBus = new EventBus($provider);

        $def = new ReportDefinition('Export Event', 'test_sales');
        $def->addColumn(new ReportColumn('category', 'Category'));

        $builder = new ReportBuilder($eventBus);
        $builder->export($def, new CsvFormat(), $this->db);

        self::assertCount(1, $events);
        self::assertSame('csv', $events[0]->format);
    }
}
