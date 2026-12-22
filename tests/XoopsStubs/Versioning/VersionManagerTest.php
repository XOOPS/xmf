<?php

declare(strict_types=1);

namespace Xmf\Tests\XoopsStubs\Versioning;

use PHPUnit\Framework\TestCase;
use Xmf\Versioning\VersionDiff;
use Xmf\Versioning\VersionManager;
use Xmf\Versioning\VersionSnapshot;

final class VersionManagerTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private VersionManager $vm;

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->vm = new VersionManager($this->db);
        self::assertTrue($this->vm->createTable());
    }

    public function testCreateVersionReturnsSnapshot(): void
    {
        $article = TestArticle::makePersisted(1, ['title' => 'Hello World']);

        $snapshot = $this->vm->createVersion($article, 'v1.0', 5);

        $this->assertInstanceOf(VersionSnapshot::class, $snapshot);
        $this->assertGreaterThan(0, $snapshot->id);
        $this->assertSame(TestArticle::class, $snapshot->entityType);
        $this->assertSame(1, $snapshot->entityId);
        $this->assertSame(1, $snapshot->versionNumber);
        $this->assertSame('v1.0', $snapshot->label);
        $this->assertSame('Hello World', $snapshot->data['title']);
        $this->assertSame(5, $snapshot->createdBy);
    }

    public function testCreateVersionIncrementsVersionNumber(): void
    {
        $article = TestArticle::makePersisted(1);

        $v1 = $this->vm->createVersion($article, 'v1');
        $v2 = $this->vm->createVersion($article, 'v2');
        $v3 = $this->vm->createVersion($article, 'v3');

        $this->assertSame(1, $v1->versionNumber);
        $this->assertSame(2, $v2->versionNumber);
        $this->assertSame(3, $v3->versionNumber);
    }

    public function testGetVersionReturnsSnapshotById(): void
    {
        $article = TestArticle::makePersisted(1, ['title' => 'Stored']);
        $created = $this->vm->createVersion($article);

        $fetched = $this->vm->getVersion($created->id);

        $this->assertNotNull($fetched);
        $this->assertSame($created->id, $fetched->id);
        $this->assertSame('Stored', $fetched->data['title']);
    }

    public function testGetVersionReturnsNullForMissing(): void
    {
        $this->assertNull($this->vm->getVersion(9999));
    }

    public function testGetLatestVersion(): void
    {
        $article = TestArticle::makePersisted(1);
        $this->vm->createVersion($article, 'first');

        $article->setVar('title', 'Updated');
        $this->vm->createVersion($article, 'second');

        $latest = $this->vm->getLatestVersion(TestArticle::class, 1);

        $this->assertNotNull($latest);
        $this->assertSame(2, $latest->versionNumber);
        $this->assertSame('second', $latest->label);
        $this->assertSame('Updated', $latest->data['title']);
    }

    public function testGetLatestVersionReturnsNullForNoVersions(): void
    {
        $this->assertNull($this->vm->getLatestVersion('NonExistent', 1));
    }

    public function testGetHistory(): void
    {
        $article = TestArticle::makePersisted(1);
        $this->vm->createVersion($article, 'v1');
        $this->vm->createVersion($article, 'v2');
        $this->vm->createVersion($article, 'v3');

        $history = $this->vm->getHistory(TestArticle::class, 1);

        $this->assertCount(3, $history);
        // Newest first
        $this->assertSame(3, $history[0]->versionNumber);
        $this->assertSame(2, $history[1]->versionNumber);
        $this->assertSame(1, $history[2]->versionNumber);
    }

    public function testGetHistoryRespectsLimit(): void
    {
        $article = TestArticle::makePersisted(1);
        for ($i = 0; $i < 5; $i++) {
            $this->vm->createVersion($article);
        }

        $history = $this->vm->getHistory(TestArticle::class, 1, 2);
        $this->assertCount(2, $history);
    }

    public function testGetHistoryReturnsEmptyForNoVersions(): void
    {
        $this->assertSame([], $this->vm->getHistory('NonExistent', 1));
    }

    public function testGetVersionCount(): void
    {
        $article = TestArticle::makePersisted(1);
        $this->assertSame(0, $this->vm->getVersionCount(TestArticle::class, 1));

        $this->vm->createVersion($article);
        $this->assertSame(1, $this->vm->getVersionCount(TestArticle::class, 1));

        $this->vm->createVersion($article);
        $this->assertSame(2, $this->vm->getVersionCount(TestArticle::class, 1));
    }

    public function testDiffBetweenVersions(): void
    {
        $article = TestArticle::makePersisted(1, ['title' => 'Original', 'body' => 'Same body']);
        $v1 = $this->vm->createVersion($article, 'v1');

        $article->setVar('title', 'Modified');
        $v2 = $this->vm->createVersion($article, 'v2');

        $diff = $this->vm->diff($v1->id, $v2->id);

        $this->assertInstanceOf(VersionDiff::class, $diff);
        $this->assertTrue($diff->hasChanges());
        $this->assertContains('title', $diff->changedFields());
        $this->assertSame('Original', $diff->changes['title']['old']);
        $this->assertSame('Modified', $diff->changes['title']['new']);
        // body unchanged
        $this->assertNotContains('body', $diff->changedFields());
    }

    public function testDiffThrowsForMissingVersion(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->vm->diff(9999, 9998);
    }

    public function testRestore(): void
    {
        $article = TestArticle::makePersisted(1, ['title' => 'Original', 'body' => 'First body']);
        $v1 = $this->vm->createVersion($article, 'v1');

        // Modify the article
        $article->setVar('title', 'Changed');
        $article->setVar('body', 'New body');
        $this->vm->createVersion($article, 'v2');

        // Restore to v1
        $this->vm->restore($v1, $article);

        $this->assertSame('Original', $article->getVar('title'));
        $this->assertSame('First body', $article->getVar('body'));

    }

    public function testPruneDeletesOldVersions(): void
    {
        $article = TestArticle::makePersisted(1);
        for ($i = 0; $i < 5; $i++) {
            $this->vm->createVersion($article, "v{$i}");
        }

        $this->assertSame(5, $this->vm->getVersionCount(TestArticle::class, 1));

        $deleted = $this->vm->prune(TestArticle::class, 1, 2);

        $this->assertSame(3, $deleted);
        $this->assertSame(2, $this->vm->getVersionCount(TestArticle::class, 1));

        // Verify the remaining are the newest
        $history = $this->vm->getHistory(TestArticle::class, 1);
        $this->assertSame(5, $history[0]->versionNumber);
        $this->assertSame(4, $history[1]->versionNumber);
    }

    public function testPruneReturnsZeroWhenNothingToPrune(): void
    {
        $article = TestArticle::makePersisted(1);
        $this->vm->createVersion($article);

        $deleted = $this->vm->prune(TestArticle::class, 1, 10);
        $this->assertSame(0, $deleted);
    }

    public function testCreateTableSqlContainsExpectedColumns(): void
    {
        $sql = VersionManager::createTableSql('test');
        $this->assertStringContainsString('test_xmf_versions', $sql);
        $this->assertStringContainsString('entity_type', $sql);
        $this->assertStringContainsString('entity_id', $sql);
        $this->assertStringContainsString('version_number', $sql);
        $this->assertStringContainsString('snapshot', $sql);
        $this->assertStringContainsString('created_by', $sql);
    }

    public function testVersionsAreIsolatedPerEntity(): void
    {
        $article1 = TestArticle::makePersisted(1);
        $article2 = TestArticle::makePersisted(2);

        $this->vm->createVersion($article1, 'a1-v1');
        $this->vm->createVersion($article1, 'a1-v2');
        $this->vm->createVersion($article2, 'a2-v1');

        $this->assertSame(2, $this->vm->getVersionCount(TestArticle::class, 1));
        $this->assertSame(1, $this->vm->getVersionCount(TestArticle::class, 2));
    }

    public function testSnapshotExcludesVersionFields(): void
    {
        $article = TestArticle::makePersisted(1);
        $article->setVar('version_id', 99);
        $article->setVar('version_label', 'should-not-appear');

        $snapshot = $this->vm->createVersion($article);

        $this->assertArrayNotHasKey('version_id', $snapshot->data);
        $this->assertArrayNotHasKey('version_parent_id', $snapshot->data);
        $this->assertArrayNotHasKey('version_label', $snapshot->data);
    }

    public function testStoresAndRestoresRawValues(): void
    {
        // XoopsObject::getVar() escapes HTML unless the raw format is requested.
        $article = new class () extends TestArticle {
            public function getEntityType(): string
            {
                return 'test.article';
            }

            public function getVar($key, $format = 's'): mixed
            {
                $value = parent::getVar($key);

                return 'n' !== $format && is_string($value) ? htmlspecialchars($value) : $value;
            }
        };
        $article->setVar('title', 'Salt & "Pepper" <b>łódź</b> \u{1F600}');
        $article->setVar('articleid', 7);

        $snapshot = $this->vm->createVersion($article);
        $article->setVar('title', 'Changed');
        $stored = $this->vm->getVersion($snapshot->id);
        self::assertNotNull($stored);
        $this->vm->restore($stored, $article);

        self::assertSame('Salt & "Pepper" <b>łódź</b> \u{1F600}', $article->getVar('title', 'n'));
    }

    public function testRestoreRefusesAVersionOfAnotherEntity(): void
    {
        $snapshot = $this->vm->createVersion(TestArticle::makePersisted(1, ['title' => 'One']));

        $this->expectException(\InvalidArgumentException::class);
        $this->vm->restore($snapshot, TestArticle::makePersisted(2));
    }

    public function testKeepsLongContent(): void
    {
        $body     = str_repeat('0123456789', 20000);
        $snapshot = $this->vm->createVersion(TestArticle::makePersisted(1, ['body' => $body]));

        self::assertSame($body, $this->vm->getVersion($snapshot->id)?->data['body']);
        self::assertStringContainsString('LONGTEXT', VersionManager::createTableSql());
    }

    public function testTheTableRefusesADuplicateVersionNumber(): void
    {
        $this->vm->createVersion(TestArticle::makePersisted(1));

        $this->expectException(\PDOException::class);
        $this->db->exec('INSERT INTO xoops_xmf_versions (entity_type, entity_id, version_number, snapshot, created_at)'
            . ' SELECT entity_type, entity_id, version_number, snapshot, created_at FROM xoops_xmf_versions');
    }

    public function testRetriesWhenAnotherRequestTookTheNumber(): void
    {
        $db = new class () extends \XoopsDatabase {
            public int $inserts = 0;
            public function exec(string $sql): int|bool
            {
                return ++$this->inserts > 1 ? 1 : false;
            }
            public function errno(): int
            {
                return 1062;
            }
        };

        (new VersionManager($db))->createVersion(TestArticle::makePersisted(1));

        self::assertSame(2, $db->inserts);
    }

    public function testReportsAFailedSave(): void
    {
        $db = new class () extends \XoopsDatabase {
            public int $inserts = 0;
            public function exec(string $sql): int|bool
            {
                ++$this->inserts;

                return false;
            }
            public function errno(): int
            {
                return 1146;
            }
        };

        try {
            (new VersionManager($db))->createVersion(TestArticle::makePersisted(1));
            self::fail('A failed insert must not look like a saved version.');
        } catch (\RuntimeException) {
            self::assertSame(1, $db->inserts);
        }
    }

    public function testDeleteAllForOneEntityAndForAType(): void
    {
        $this->vm->createVersion(TestArticle::makePersisted(1));
        $this->vm->createVersion(TestArticle::makePersisted(2));

        self::assertTrue($this->vm->deleteAll(TestArticle::class, 1));
        self::assertSame(0, $this->vm->getVersionCount(TestArticle::class, 1));
        self::assertSame(1, $this->vm->getVersionCount(TestArticle::class, 2));

        self::assertTrue($this->vm->deleteAll(TestArticle::class));
        self::assertSame(0, $this->vm->getVersionCount(TestArticle::class, 2));
    }
}
