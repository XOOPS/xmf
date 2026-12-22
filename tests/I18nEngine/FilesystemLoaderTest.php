<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Xmf\I18n\Loader\FilesystemLoader;

#[CoversClass(FilesystemLoader::class)]
final class FilesystemLoaderTest extends TestCase
{
    private string $coreRoot;
    private string $modulesRoot;

    protected function setUp(): void
    {
        $base              = sys_get_temp_dir() . '/xmf_i18n_fsloader_' . uniqid();
        $this->coreRoot    = $base . '/core';
        $this->modulesRoot = $base . '/modules';

        mkdir($this->coreRoot . '/locale/en_US', 0777, true);
        file_put_contents(
            $this->coreRoot . '/locale/en_US/main.php',
            "<?php\nreturn ['_CORE_KEY' => 'Core Value'];\n"
        );

        mkdir($this->modulesRoot . '/mymodule/locale/en_US', 0777, true);
        file_put_contents(
            $this->modulesRoot . '/mymodule/locale/en_US/main.php',
            "<?php\nreturn ['_MOD_KEY' => 'Module Value'];\n"
        );
    }

    protected function tearDown(): void
    {
        $this->rrmdir(dirname($this->coreRoot));
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    #[Test]
    public function loadsCoreCatalogWhenDirnameEmpty(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        self::assertSame(['_CORE_KEY' => 'Core Value'], $loader->load('', 'main', 'en_US'));
    }

    #[Test]
    public function loadsModuleCatalog(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        self::assertSame(['_MOD_KEY' => 'Module Value'], $loader->load('mymodule', 'main', 'en_US'));
    }

    #[Test]
    public function missingCatalogReturnsNull(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        self::assertNull($loader->load('', 'admin', 'en_US'));
        self::assertNull($loader->load('nosuchmodule', 'main', 'en_US'));
    }

    #[Test]
    public function invalidComponentsReturnNullNeverThrow(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        self::assertNull($loader->load('../evil', 'main', 'en_US'));
        self::assertNull($loader->load('', 'Main', 'en_US'));
        self::assertNull($loader->load('', 'main', 'en_us'));
        self::assertNull($loader->load('', 'main', '../../etc'));
    }

    #[Test]
    public function hasReflectsLoadability(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        self::assertTrue($loader->has('', 'main', 'en_US'));
        self::assertFalse($loader->has('', 'admin', 'en_US'));
    }

    #[Test]
    public function memoizesResultAcrossFileDeletion(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        $first = $loader->load('', 'main', 'en_US');
        self::assertSame(['_CORE_KEY' => 'Core Value'], $first);

        unlink($this->coreRoot . '/locale/en_US/main.php');

        // Deleted after first load: memoized result must still be returned.
        $second = $loader->load('', 'main', 'en_US');
        self::assertSame($first, $second);
    }

    #[Test]
    public function memoizesNegativeResultAcrossFileCreation(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        self::assertNull($loader->load('', 'admin', 'en_US'));

        file_put_contents($this->coreRoot . '/locale/en_US/admin.php', "<?php\nreturn ['_X' => 'Y'];\n");

        // Memoized negative result must still be returned even though the file now exists.
        self::assertNull($loader->load('', 'admin', 'en_US'));
    }

    #[Test]
    public function sourcesListsCandidatePathWhenPresent(): void
    {
        $loader  = new FilesystemLoader($this->coreRoot, $this->modulesRoot);
        $sources = $loader->sources('', 'main', 'en_US');

        self::assertCount(1, $sources);
        self::assertStringEndsWith('main.php', str_replace('\\', '/', $sources[0]));
    }

    #[Test]
    public function sourcesEmptyWhenAbsentOrInvalid(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        self::assertSame([], $loader->sources('', 'admin', 'en_US'));
        self::assertSame([], $loader->sources('../evil', 'main', 'en_US'));
    }

    // ── R-05: cached-empty vs cached-absent must be distinguishable, and
    //    has()/load() must agree on every call, not just the first ─────────

    #[Test]
    public function emptyCatalogIsReturnedRepeatablyNotJustOnFirstCall(): void
    {
        file_put_contents($this->coreRoot . '/locale/en_US/empty.php', "<?php\nreturn [];\n");
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        // A real, legitimately-empty catalog must be [] every time — never
        // collapsing to null on a later call because it looks like the
        // negative-cache marker.
        self::assertSame([], $loader->load('', 'empty', 'en_US'));
        self::assertSame([], $loader->load('', 'empty', 'en_US'));
        self::assertTrue($loader->has('', 'empty', 'en_US'));
    }

    #[Test]
    public function absentCatalogStaysNullOnEveryCallAndHasAgreesWithLoad(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        self::assertNull($loader->load('', 'nosuchdomain', 'en_US'));
        self::assertNull($loader->load('', 'nosuchdomain', 'en_US'));
        self::assertFalse($loader->has('', 'nosuchdomain', 'en_US'));
    }

    #[Test]
    public function hasAndLoadAgreeForBothEmptyAndAbsentCatalogsOnASharedLoader(): void
    {
        file_put_contents($this->coreRoot . '/locale/en_US/empty2.php', "<?php\nreturn [];\n");
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        // Query has() first, then load() — the two entry points must never
        // disagree regardless of call order.
        self::assertTrue($loader->has('', 'empty2', 'en_US'));
        self::assertSame([], $loader->load('', 'empty2', 'en_US'));

        self::assertFalse($loader->has('', 'nosuchdomain2', 'en_US'));
        self::assertNull($loader->load('', 'nosuchdomain2', 'en_US'));
    }

    // ── R-06: sources() must stay consistent with a memoized load() result
    //    even after the underlying file is deleted ──────────────────────────

    #[Test]
    public function sourcesStillReportsThePathAfterFileDeletionOnceCached(): void
    {
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        // Prime the cache.
        self::assertNotNull($loader->load('', 'main', 'en_US'));
        $before = $loader->sources('', 'main', 'en_US');
        self::assertCount(1, $before);

        unlink($this->coreRoot . '/locale/en_US/main.php');

        // load() is memoized (still returns the old catalog); sources() must
        // report the SAME provenance path it did before deletion, not [].
        self::assertSame(['_CORE_KEY' => 'Core Value'], $loader->load('', 'main', 'en_US'));
        self::assertSame($before, $loader->sources('', 'main', 'en_US'));
    }

    // ── R-07: a catalog file that emits output must never leak it ──────────

    #[Test]
    public function catalogOutputIsSuppressedNotLeaked(): void
    {
        file_put_contents(
            $this->coreRoot . '/locale/en_US/leaky.php',
            "<?php\necho 'LEAK';\nreturn ['_OK' => 'fine'];\n"
        );
        $loader = new FilesystemLoader($this->coreRoot, $this->modulesRoot);

        ob_start();
        $result = $loader->load('', 'leaky', 'en_US');
        $captured = ob_get_clean();

        self::assertSame(['_OK' => 'fine'], $result);
        self::assertSame('', $captured, 'Catalog output must be suppressed, never leaked to the caller');
    }
}
