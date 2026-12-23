<?php

declare(strict_types=1);

namespace Xmf\Test;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xmf\ImportExport\CsvFormat;
use Xmf\ImportExport\FieldMap;
use Xmf\ImportExport\JsonFormat;
use Xmf\Pagination\PaginatedResult;
use Xmf\Permissions\CapabilityAssignmentStore;
use Xmf\Permissions\PermissionDecision;
use Xmf\Permissions\PermissionMatrixSubmissionNormalizer;
use Xmf\Permissions\PermissionReadException;
use Xmf\Permissions\PermissionScopeStore;
use Xmf\Presentation\Formatter\DateFormatter;
use Xmf\Versioning\VersionAwareInterface;
use Xmf\Versioning\VersionableTrait;

final class ReviewFixesTest extends TestCase
{
    public function testAFailedReadOfUserRightsIsAnError(): void
    {
        $this->expectException(PermissionReadException::class);
        (new CapabilityAssignmentStore($this->failingDatabase(2006)))->assignmentsForModule(7);
    }

    public function testAFailedReadOfOwnRightsIsAnError(): void
    {
        $this->expectException(PermissionReadException::class);
        (new PermissionScopeStore($this->failingDatabase(2006)))->ownItems(7, 'categories');
    }

    public function testAMissingTableMeansNothingWasStored(): void
    {
        self::assertSame([], (new CapabilityAssignmentStore($this->failingDatabase(1146)))->assignmentsForModule(7));
        self::assertSame([], (new PermissionScopeStore($this->failingDatabase(1146)))->ownItems(7, 'categories'));
    }

    public function testADenialWinsWhenTwoRowsNameOneUser(): void
    {
        $rows = (new PermissionMatrixSubmissionNormalizer())->normalizeUserAssignments(
            ['view'],
            ['view' => ['new0' => '1', 'new1' => '0']],
            [],
            ['view' => ['42' => '1']],
            static fn(string $rowKey): int => 42,
        );

        self::assertCount(1, $rows);
        self::assertSame(PermissionDecision::Deny, $rows[0]->decision);
    }

    public function testMappedFieldsWinOverColumnsOfTheSameName(): void
    {
        $map = (new FieldMap())->addMapping('quote', 'body', strtoupper(...));

        self::assertSame(['body' => 'A', 'x' => 1], $map->apply(['quote' => 'a', 'body' => 'raw', 'x' => 1]));
    }

    public function testCsvHeadersAreNeutralizedToo(): void
    {
        self::assertSame("'=1+1\nplain\n", (new CsvFormat())->write([['=1+1' => 'plain']]));
    }

    public function testCsvHeadersThatBecomeEqualAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new CsvFormat())->write([['=1+1' => 'a', "'=1+1" => 'b']]);
    }

    public function testCsvHeadersThatReadWouldChangeAreRejected(): void
    {
        foreach ([' name', "name\t", "\tname", "\u{FEFF}name"] as $header) {
            try {
                (new CsvFormat())->write([[$header => 'a']]);
                self::fail('Accepted: ' . json_encode($header));
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString('whitespace', $e->getMessage());
            }
        }

        $rows = [['id' => '1', "\u{FEFF}name" => 'a']];
        $format = new CsvFormat();
        self::assertSame($rows, iterator_to_array($format->read($format->write($rows)), false), 'only the first name can hold a file mark');
    }

    public function testEmptyJsonObjectsAreRowsAndListsAreNot(): void
    {
        $format = new JsonFormat();
        $rows = iterator_to_array($format->read('[{}, {"0": "value"}]'), false);
        self::assertSame([[], ['value']], $rows);
        self::assertSame($rows, iterator_to_array($format->read($format->write($rows)), false));

        $this->expectException(\InvalidArgumentException::class);
        iterator_to_array((new JsonFormat())->read('[[]]'));
    }

    public function testTheKeyFieldOfAVersionedObjectCanBeNamed(): void
    {
        $object = new class () extends \XoopsObject implements VersionAwareInterface {
            use VersionableTrait;

            public function __construct()
            {
                $this->initVar('category_id', XOBJ_DTYPE_INT, 3);
                $this->initVar('item_id', XOBJ_DTYPE_INT, 8);
                $this->initVersionFields();
            }

            protected function getEntityIdField(): string
            {
                return 'item_id';
            }
        };

        self::assertSame(8, $object->getEntityId());
    }

    public function testAHugePageNumberDoesNotOverflow(): void
    {
        self::assertSame(PHP_INT_MAX, PaginatedResult::fromArray([], 5, PHP_INT_MAX, 10)->offset());
        self::assertSame(20, PaginatedResult::fromArray([], 50, 3, 10)->offset());
    }

    #[RunInSeparateProcess]
    public function testTimestampsAreShownInTheTimeZoneOfTheVisitor(): void
    {
        // The conversion of XOOPS 2.7 and 2.8, for a visitor at UTC-5 and a server at UTC.
        eval('function xoops_getUserTimestamp($time) { return (int) $time + (-5 - $GLOBALS["xoopsConfig"]["server_TZ"]) * 3600; }');
        date_default_timezone_set('UTC');
        $GLOBALS['xoopsConfig'] = ['server_TZ' => 0];
        $time = gmmktime(2, 30, 0, 12, 24, 2026);
        $formatter = new DateFormatter('Y-m-d H:i');

        self::assertSame('2026-12-23 21:30', $formatter->format($time)->text);
        self::assertSame('2026-12-23 21:30', $formatter->format((string) $time)->text);
        self::assertSame('2026-12-24 02:30', $formatter->format('2026-12-24 02:30')->text, 'text keeps its time');
        self::assertSame('99999999999999999999', $formatter->format('99999999999999999999')->text);
    }

    public function testBrokenTimestampsAreShownAsText(): void
    {
        self::assertSame('99999999999999999999', (new DateFormatter())->format('99999999999999999999')->toArray()['text']);
        self::assertSame('1970-01-02', (new DateFormatter())->format(86400)->toArray()['text']);
    }

    private function failingDatabase(int $errno): \XoopsDatabase
    {
        $database = $this->createStub(\XoopsDatabase::class);
        $database->method('prefix')->willReturn('x_table');
        $database->method('quote')->willReturn("''");
        $database->method('query')->willReturn(false);
        $database->method('errno')->willReturn($errno);

        return $database;
    }
}
