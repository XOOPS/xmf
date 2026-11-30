<?php
namespace Xmf\Test\Key;

use Xmf\Key\FileStorage;

class FileStorageTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var FileStorage
     */
    protected $object;

    /**
     * @var string
     */
    protected $testKey = 'x-unit-test-key-file';

    /**
     * @var string private directory for the key files, which fetch() includes as PHP
     */
    protected $storageDir;

    /**
     * @var string private parent of the storage directory
     */
    protected $storageRoot;

    /**
     * Sets up the fixture, for example, opens a network connection.
     * This method is called before a test is executed.
     */
    protected function setUp(): void
    {
        // The storage directory sits alone in a private parent, so a test can tell
        // whether anything was written beside it.
        $this->storageRoot = sys_get_temp_dir() . '/xmf-filestorage-' . bin2hex(random_bytes(8));
        $this->storageDir = $this->storageRoot . '/keys';
        if (!mkdir($this->storageRoot, 0700) || !mkdir($this->storageDir, 0700)) {
            $this->fail('cannot create private test directory');
        }
        $this->object = new FileStorage($this->storageDir, 'fubar');
    }

    /**
     * Tears down the fixture, for example, closes a network connection.
     * This method is called after a test is executed.
     */
    protected function tearDown(): void
    {
        foreach ($this->storedFiles() as $file) {
            @unlink($this->storageDir . '/' . $file);
        }
        @rmdir($this->storageDir);
        @rmdir($this->storageRoot);
    }

    /**
     * @return list<string> names of everything in the storage directory
     */
    private function storedFiles(): array
    {
        $files = @scandir($this->storageDir);

        return false === $files ? [] : array_values(array_diff($files, ['.', '..']));
    }

    /**
     * @return string the file that holds the test key
     */
    private function keyFile(): string
    {
        return $this->storageDir . '/fubar-key-' . $this->testKey . '.php';
    }

    /**
     * Run a call and collect the warnings the storage raises itself.
     *
     * PHP's own warnings of the file functions also reach a handler when the
     * call suppresses them, so they are told apart by level.
     *
     * @param callable():mixed $call
     *
     * @return array{mixed, list<string>} the call's result and the warning messages
     */
    private function withWarnings(callable $call): array
    {
        $messages = [];
        set_error_handler(static function (int $level, string $message) use (&$messages): bool {
            if (E_USER_WARNING === $level) {
                $messages[] = $message;
            }

            return true;
        });
        try {
            $result = $call();
        } finally {
            restore_error_handler();
        }

        return [$result, $messages];
    }

    public function testSave()
    {
        $name = $this->testKey;
        $data = 'data';
        $this->assertTrue($this->object->save($name, $data));
        $this->assertEquals($data, $this->object->fetch($name));
    }

    public function testFetch()
    {
        $name = $this->testKey;
        $data = 'data';
        $this->assertFalse(@$this->object->fetch($name));
        $this->assertTrue($this->object->save($name, $data));
        $this->assertEquals($this->object->fetch($name), $data);
    }

    public function testExists()
    {
        $name = $this->testKey;
        $data = 'data';
        $this->assertFalse($this->object->exists($name));
        $this->assertTrue($this->object->save($name, $data));
        $this->assertTrue($this->object->exists($name));
    }

    public function testDelete()
    {
        $name = $this->testKey;
        $data = 'data';
        $this->assertTrue($this->object->save($name, $data));
        $this->assertTrue($this->object->exists($name));
        $this->assertTrue($this->object->delete($name));
        $this->assertFalse(@$this->object->delete($name));
        $this->assertFalse($this->object->exists($name));
    }

    public function testSaveReplacesAKeyAndLeavesOnlyTheKeyFile()
    {
        $this->assertTrue($this->object->save($this->testKey, 'first'));
        $this->assertTrue($this->object->save($this->testKey, 'second'));
        $this->assertSame('second', $this->object->fetch($this->testKey));
        $this->assertSame([basename($this->keyFile())], $this->storedFiles());
    }

    public function testSaveThatCannotReplaceTheTargetLeavesNothingBehind()
    {
        // A directory in the key file's place: nothing can be moved over it.
        mkdir($this->keyFile());
        touch($this->keyFile() . '/occupied');
        try {
            [$saved, $warnings] = $this->withWarnings(fn () => $this->object->save($this->testKey, 'data'));

            $this->assertFalse($saved);
            $this->assertSame([basename($this->keyFile())], $this->storedFiles(), 'no temporary file is left');
            $this->assertFileExists($this->keyFile() . '/occupied');
            $this->assertCount(1, $warnings);
            $this->assertStringContainsString($this->testKey, $warnings[0]);
            $this->assertStringNotContainsString($this->storageRoot, $warnings[0], 'the warning carries no path');
        } finally {
            unlink($this->keyFile() . '/occupied');
            rmdir($this->keyFile());
        }
    }

    public function testSaveIntoAMissingDirectoryReportsFalseWithoutThePath()
    {
        $storage = new FileStorage($this->storageDir . '/missing', 'fubar');

        [$saved, $warnings] = $this->withWarnings(fn () => $storage->save($this->testKey, 'data'));

        $this->assertFalse($saved);
        $this->assertSame([], $this->storedFiles());
        $this->assertCount(1, $warnings);
        $this->assertStringNotContainsString($this->storageRoot, $warnings[0], 'the warning carries no path');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function filesThatHoldNoKey(): array
    {
        return [
            'empty file (an interrupted write)' => [''],
            'open tag only'                     => ["<?php\n"],
            'returns a number'                  => ["<?php\nreturn 1;\n"],
            'returns an array'                  => ["<?php\nreturn array('key');\n"],
            'returns an empty string'           => ["<?php\nreturn '';\n"],
            'cut off inside the key'            => ["<?php\nreturn 'abc"],
        ];
    }

    /**
     * PHP's include gives int 1 for a file that returns nothing, and read as
     * a key that would be the text "1". A file cut off inside the key does
     * not parse at all.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('filesThatHoldNoKey')]
    public function testFetchRefusesAFileThatHoldsNoKey(string $contents)
    {
        file_put_contents($this->keyFile(), $contents);

        $this->assertFalse($this->object->fetch($this->testKey));
    }

    public function testSaveIfAbsentStoresAKeyWhenThereIsNone()
    {
        $this->assertTrue($this->object->saveIfAbsent($this->testKey, 'data'));
        $this->assertSame('data', $this->object->fetch($this->testKey));
        $this->assertSame([basename($this->keyFile())], $this->storedFiles());
    }

    /**
     * What a creator finds that lost the race to another: saveIfAbsent() does
     * not look first, so its link refuses the name another request took.
     */
    public function testSaveIfAbsentKeepsTheKeyThatIsThere()
    {
        $this->assertTrue($this->object->save($this->testKey, 'first'));

        [$saved, $warnings] = $this->withWarnings(fn () => $this->object->saveIfAbsent($this->testKey, 'second'));

        $this->assertFalse($saved);
        $this->assertSame([], $warnings, 'a key that is already there is no failure');
        $this->assertSame('first', $this->object->fetch($this->testKey));
        $this->assertSame([basename($this->keyFile())], $this->storedFiles());
    }

    public function testSaveIfAbsentRefusesEmptyData()
    {
        $this->expectException(\DomainException::class);
        $this->object->saveIfAbsent($this->testKey, '');
    }

    public function testSaveIfAbsentIntoAMissingDirectoryReportsFalse()
    {
        $storage = new FileStorage($this->storageDir . '/missing', 'fubar');

        [$saved, $warnings] = $this->withWarnings(fn () => $storage->saveIfAbsent($this->testKey, 'data'));

        $this->assertFalse($saved);
        $this->assertCount(1, $warnings);
        $this->assertStringNotContainsString($this->storageRoot, $warnings[0], 'the warning carries no path');
    }

    public function testSaveKeepsAKeyFileThatIsReadOnly()
    {
        if (function_exists('posix_geteuid') && 0 === posix_geteuid()) {
            $this->markTestSkipped('root can write a read-only file');
        }
        $this->assertTrue($this->object->save($this->testKey, 'first'));
        chmod($this->keyFile(), 0400);
        clearstatcache();
        try {
            [$saved, $warnings] = $this->withWarnings(fn () => $this->object->save($this->testKey, 'second'));

            $this->assertFalse($saved);
            $this->assertCount(1, $warnings);
            $this->assertStringNotContainsString($this->storageRoot, $warnings[0], 'the warning carries no path');
            $this->assertSame('first', $this->object->fetch($this->testKey));
            $this->assertSame([basename($this->keyFile())], $this->storedFiles());
        } finally {
            chmod($this->keyFile(), 0600);
        }
    }

    public function testSaveKeepsTheAccessModeOfTheKeyFile()
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('Windows has no such access modes');
        }
        $this->assertTrue($this->object->save($this->testKey, 'first'));
        chmod($this->keyFile(), 0600);
        clearstatcache();

        $this->assertTrue($this->object->save($this->testKey, 'second'));

        clearstatcache();
        $this->assertSame(0600, fileperms($this->keyFile()) & 0777);
        $this->assertSame('second', $this->object->fetch($this->testKey));
    }

    public function testANewKeyFileGetsTheAccessModeOfAnyNewFile()
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('Windows has no such access modes');
        }
        // A plain new file beside the keys: the directory may hand down its own defaults.
        $control = $this->storageRoot . '/control';
        file_put_contents($control, 'x');
        clearstatcache();
        $expected = fileperms($control) & 0777;
        unlink($control);

        $this->assertTrue($this->object->save($this->testKey, 'data'));
        $this->assertTrue($this->object->saveIfAbsent('second-key', 'data'));

        clearstatcache();
        $this->assertSame($expected, fileperms($this->keyFile()) & 0777);
        $this->assertSame($expected, fileperms($this->storageDir . '/fubar-key-second-key.php') & 0777);
    }

    /**
     * Under an error handler that throws for every warning, a failed write
     * reaches it only as the storage's own warning, which carries no path.
     */
    public function testAFailedWriteGivesAThrowingErrorHandlerNoPath()
    {
        // A directory in the key file's place: writing it in place fails.
        mkdir($this->keyFile());
        set_error_handler(static function (int $level, string $message): bool {
            throw new \ErrorException($message, 0, $level);
        });
        try {
            $this->object->save($this->testKey, 'data');
            $this->fail('the failed write raised no warning');
        } catch (\ErrorException $e) {
            $this->assertSame(E_USER_WARNING, $e->getSeverity());
            $this->assertStringNotContainsString($this->storageRoot, $e->getMessage(), 'the warning carries no path');
        } finally {
            restore_error_handler();
            rmdir($this->keyFile());
        }
    }

    /**
     * Some sites install an error handler that throws for every warning, even
     * one a call suppresses. A creator that lost the race still gets false,
     * and leaves no copy of its key behind.
     */
    public function testALosingCreatorGetsFalseUnderAThrowingErrorHandler()
    {
        $this->assertTrue($this->object->save($this->testKey, 'first'));
        set_error_handler(static function (int $level, string $message): bool {
            throw new \ErrorException($message, 0, $level);
        });
        try {
            $saved = $this->object->saveIfAbsent($this->testKey, 'second');
        } finally {
            restore_error_handler();
        }

        $this->assertFalse($saved);
        $this->assertSame([basename($this->keyFile())], $this->storedFiles(), 'no temporary file is left');
        $this->assertSame('first', $this->object->fetch($this->testKey));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function linksToAKeyThatIsNotThereYet(): array
    {
        return [
            'save(), full path'                => ['save', 'full'],
            'save(), relative path'            => ['save', 'relative'],
            'save(), link to a link'           => ['save', 'chain'],
            'saveIfAbsent(), full path'        => ['saveIfAbsent', 'full'],
            'saveIfAbsent(), relative path'    => ['saveIfAbsent', 'relative'],
            'saveIfAbsent(), link to a link'   => ['saveIfAbsent', 'chain'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('linksToAKeyThatIsNotThereYet')]
    public function testAKeyIsCreatedWhereASymbolicLinkPoints(string $method, string $kind)
    {
        $shared = $this->storageRoot . '/shared-key.php';
        $between = $this->storageRoot . '/between.php';
        $target = ['full' => $shared, 'relative' => '../shared-key.php', 'chain' => $between][$kind];
        if (!function_exists('symlink') || !@symlink($target, $this->keyFile())) {
            $this->markTestSkipped('symbolic links are not available here');
        }
        try {
            if ('chain' === $kind) {
                symlink('shared-key.php', $between);
            }

            $this->assertTrue($this->object->$method($this->testKey, 'data'));

            clearstatcache();
            $this->assertTrue(is_link($this->keyFile()), 'the link itself is not replaced');
            if ('chain' === $kind) {
                $this->assertTrue(is_link($between), 'the link in between is not replaced');
            }
            $this->assertFileExists($shared);
            $this->assertSame('data', $this->object->fetch($this->testKey));
            $this->assertSame([basename($this->keyFile())], $this->storedFiles(), 'no temporary file is left');
        } finally {
            @unlink($between);
            @unlink($shared);
        }
    }

    public function testSaveIfAbsentKeepsAKeyThatALinkPointsTo()
    {
        $shared = $this->storageRoot . '/shared-key.php';
        file_put_contents($shared, "<?php\nreturn 'first';\n");
        if (!function_exists('symlink') || !@symlink($shared, $this->keyFile())) {
            unlink($shared);
            $this->markTestSkipped('symbolic links are not available here');
        }
        try {
            $this->assertFalse($this->object->saveIfAbsent($this->testKey, 'second'));

            $this->assertSame('first', $this->object->fetch($this->testKey));
        } finally {
            unlink($shared);
        }
    }

    public function testSaveWritesThroughASymbolicLink()
    {
        $shared = $this->storageRoot . '/shared-key.php';
        file_put_contents($shared, "<?php\nreturn 'first';\n");
        if (!function_exists('symlink') || !@symlink($shared, $this->keyFile())) {
            unlink($shared);
            $this->markTestSkipped('symbolic links are not available here');
        }
        try {
            $this->assertTrue($this->object->save($this->testKey, 'second'));

            clearstatcache();
            $this->assertTrue(is_link($this->keyFile()), 'the link itself is not replaced');
            $this->assertStringContainsString("'second'", (string) file_get_contents($shared));
            $this->assertSame(['shared-key.php'], array_values(array_diff(scandir($this->storageRoot), ['.', '..', 'keys'])));
        } finally {
            unlink($shared);
        }
    }

    public function testNameWithDotUnderscoreAndDigitsIsAccepted()
    {
        $name = 'my.module_key-2';
        try {
            $this->assertTrue($this->object->save($name, 'data'));
            $this->assertSame('data', $this->object->fetch($name));
        } finally {
            @$this->object->delete($name);
        }
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function unusableNames(): array
    {
        return [
            'parent directory'   => ['../outside'],
            'forward slash'      => ['sub/key'],
            'backslash'          => ['sub\\key'],
            'drive or stream'    => ['c:key'],
            'NUL byte'           => ["key\0"],
            'trailing line feed' => ["key\n"],
            'space'              => ['my key'],
            'empty'              => [''],
            'array'              => [['key']],
        ];
    }

    /**
     * @param mixed $name
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('unusableNames')]
    public function testUnusableNameIsRefusedByEveryMethod($name)
    {
        $calls = [
            'save'   => fn () => $this->object->save($name, 'data'),
            'fetch'  => fn () => $this->object->fetch($name),
            'exists' => fn () => $this->object->exists($name),
            'delete' => fn () => $this->object->delete($name),
        ];
        foreach ($calls as $method => $call) {
            try {
                $call();
                $this->fail($method . '() accepted the name');
            } catch (\InvalidArgumentException $e) {
                $this->assertSame('Invalid key name', $e->getMessage());
            }
        }
        // Nothing was written, inside the storage directory or beside it.
        $this->assertSame([], array_values(array_diff(scandir($this->storageDir), ['.', '..'])));
        $this->assertSame(['keys'], array_values(array_diff(scandir($this->storageRoot), ['.', '..'])));
    }
}
