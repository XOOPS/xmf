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
        // What the tests that run child processes put beside the storage directory.
        foreach (array_merge(glob($this->storageRoot . '/child-*') ?: [], [$this->storageRoot . '/go']) as $file) {
            @unlink($file);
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
            'lost the quote before the key'     => ["<?php\nreturn abc';\n"],
            'throws an error'                   => ["<?php\nreturn xmf_no_such_constant;\n"],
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

    /**
     * fetch() refuses a file whose code throws an Error, but a warning that
     * the site's error handler turns into an exception still reaches the caller.
     *
     * A missing key file is a quiet false now, so the warning
     * comes from a key file that is there and raises one as it runs.
     */
    public function testFetchLetsAnExceptionFromTheErrorHandlerThrough()
    {
        file_put_contents($this->keyFile(), "<?php\nreturn \$xmfNoSuchVariable . 'key';\n");
        set_error_handler(static function (int $level, string $message): bool {
            throw new \ErrorException($message, 0, $level);
        });
        try {
            $this->object->fetch($this->testKey);
            $this->fail('the warning of the key file did not reach the error handler');
        } catch (\ErrorException $e) {
            $this->assertSame(E_WARNING, $e->getSeverity());
        } finally {
            restore_error_handler();
        }
    }

    public function testSaveIfAbsentStoresAKeyWhenThereIsNone()
    {
        $this->assertTrue($this->object->saveIfAbsent($this->testKey, 'data'));
        $this->assertSame('data', $this->object->fetch($this->testKey));
        // Every creator publishes under the key's lock, whose file stays beside the key.
        $this->assertSame($this->keyAndLockFiles(), $this->storedFiles());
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

    /**
     * A new key file is owner-only (0600), not the mode the
     * process gives any new file.
     */
    public function testANewKeyFileIsOwnerOnly()
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('Windows has no such access modes');
        }
        $expected = 0600;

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

    /**
     * No key bytes go through a link. A link to no file is
     * replaced by the key file and its target is not created. saveIfAbsent()
     * replaces it under the key's lock, whose file stays beside it.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('linksToAKeyThatIsNotThereYet')]
    public function testALinkToNoFileIsReplacedByTheKeyFile(string $method, string $kind)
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
            $this->assertFalse(is_link($this->keyFile()), 'the link is replaced by the key file');
            if ('chain' === $kind) {
                $this->assertTrue(is_link($between), 'the link in between is left alone');
            }
            $this->assertFileDoesNotExist($shared, 'nothing is written where the link pointed');
            $this->assertSame('data', $this->object->fetch($this->testKey));
            $expected = 'save' === $method ? [basename($this->keyFile())] : $this->keyAndLockFiles();
            $this->assertSame($expected, $this->storedFiles(), 'no temporary file is left');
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

    /**
     * save() replaces a link to a key file by the key file and
     * leaves the file the link pointed to as it was.
     */
    public function testSaveReplacesASymbolicLinkAndLeavesItsTarget()
    {
        $shared = $this->storageRoot . '/shared-key.php';
        $sharedBytes = "<?php\nreturn 'first';\n";
        file_put_contents($shared, $sharedBytes);
        if (!function_exists('symlink') || !@symlink($shared, $this->keyFile())) {
            unlink($shared);
            $this->markTestSkipped('symbolic links are not available here');
        }
        try {
            $this->assertTrue($this->object->save($this->testKey, 'second'));

            clearstatcache();
            $this->assertFalse(is_link($this->keyFile()), 'the link is replaced by the key file');
            $this->assertSame('second', $this->object->fetch($this->testKey));
            $this->assertSame($sharedBytes, file_get_contents($shared), 'the link\'s target is unchanged');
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
            'save'             => fn () => $this->object->save($name, 'data'),
            'saveIfAbsent'     => fn () => $this->object->saveIfAbsent($name, 'data'),
            'replaceIfDamaged' => fn () => $this->object->replaceIfDamaged($name, 'data'),
            'fetch'            => fn () => $this->object->fetch($name),
            'exists'           => fn () => $this->object->exists($name),
            'delete'           => fn () => $this->object->delete($name),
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

    /**
     * @return string the lock file that guards the replacement of the test key
     */
    private function lockFile(): string
    {
        return $this->storageDir . '/fubar-key-' . $this->testKey . '.lock';
    }

    /**
     * @return list<string> the key file and the lock file, as storedFiles() lists them
     */
    private function keyAndLockFiles(): array
    {
        $files = [basename($this->keyFile()), basename($this->lockFile())];
        sort($files);

        return $files;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function damagedKeyFiles(): array
    {
        return [
            'empty file'          => [''],
            'file without a key'  => ["<?php\n"],
            'key cut off'         => ["<?php\nreturn 'abc"],
            'throws an error'     => ["<?php\nreturn xmf_no_such_constant;\n"],
            'no opening tag'      => ['the key'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('damagedKeyFiles')]
    public function testReplaceIfDamagedReplacesADamagedKey(string $contents)
    {
        file_put_contents($this->keyFile(), $contents);
        // A file without its opening tag would print the key into the page.
        $this->expectOutputString('');

        $level = ob_get_level();
        [$replaced, $warnings] = $this->withWarnings(fn () => $this->object->replaceIfDamaged($this->testKey, 'new'));

        $this->assertSame($level, ob_get_level());
        $this->assertTrue($replaced);
        $this->assertSame([], $warnings);
        $this->assertSame('new', $this->object->fetch($this->testKey));
        $this->assertSame($this->keyAndLockFiles(), $this->storedFiles(), 'only the key and its lock are there');
    }

    public function testFetchPrintsNothingForAFileWithoutItsOpeningTag()
    {
        file_put_contents($this->keyFile(), 'the key');
        $this->expectOutputString('');

        $this->assertFalse($this->object->fetch($this->testKey));
    }

    /**
     * Basic::create() stores a key without the lock. A replacement that found
     * no key must not overwrite one that create() stores meanwhile: here
     * create() stores its key the moment the replacement reads the key file.
     * A replacement that looks for the file before it reads never reads a
     * missing one, so the other request stores nothing and the replacement's
     * key stands; one that read first would have the other request store its
     * key and then overwrite it.
     */
    public function testAKeyStoredWhileTheReplacementLooksIsKept()
    {
        $other = new FileStorage($this->storageDir, 'fubar');
        $storage = new class ($this->storageDir, 'fubar', $other, $this->testKey) extends FileStorage {
            /** @var bool whether the other request stored its key */
            public $published = false;

            public function __construct(string $dir, string $secret, private FileStorage $other, private string $key)
            {
                parent::__construct($dir, $secret);
            }

            public function fetch($name)
            {
                $data = parent::fetch($name);
                if (!$this->published && $name === $this->key) {
                    // Right after this read, before the caller acts on it.
                    $this->published = $this->other->saveIfAbsent($name, 'theirs');
                }

                return $data;
            }
        };

        $replaced = $storage->replaceIfDamaged($this->testKey, 'new');

        $this->assertFalse($storage->published, 'the replacement read a key file it had not found');
        $this->assertTrue($replaced);
        $this->assertSame('new', $this->object->fetch($this->testKey));
    }

    /**
     * A key that create() stores just before the replacement stores its own is
     * kept, and the replacement reports that it stored nothing.
     */
    public function testAKeyStoredJustBeforeTheReplacementStoresItsOwnIsKept()
    {
        $other = new FileStorage($this->storageDir, 'fubar');
        $storage = new class ($this->storageDir, 'fubar', $other) extends FileStorage {
            public function __construct(string $dir, string $secret, private FileStorage $other)
            {
                parent::__construct($dir, $secret);
            }

            public function saveIfAbsent($name, $data)
            {
                $this->other->saveIfAbsent($name, 'theirs');

                return parent::saveIfAbsent($name, $data);
            }
        };

        $this->assertFalse($storage->replaceIfDamaged($this->testKey, 'new'));
        $this->assertSame('theirs', $this->object->fetch($this->testKey));
    }

    /**
     * A storage class that does more in save() reaches the key file only
     * through save(), also for a key that is missing.
     */
    public function testAMissingKeyIsStoredThroughTheSaveOfAStorageThatExtendsThisOne()
    {
        $storage = new class ($this->storageDir, 'fubar') extends FileStorage {
            public function save($name, $data)
            {
                return parent::save($name, strrev($data));
            }
        };

        $this->assertTrue($storage->replaceIfDamaged($this->testKey, 'abc'));
        $this->assertSame('cba', $this->object->fetch($this->testKey));
    }

    public function testReplaceIfDamagedKeepsAnIntactKey()
    {
        $this->assertTrue($this->object->save($this->testKey, 'first'));

        $this->assertFalse($this->object->replaceIfDamaged($this->testKey, 'second'));
        $this->assertSame('first', $this->object->fetch($this->testKey));
    }

    /**
     * fetch() takes any string that is not empty as a key; a caller can hold
     * its keys to a stricter form.
     */
    public function testReplaceIfDamagedAsksTheCallerWhetherAKeyIsIntact()
    {
        $hex = static fn (string $key): bool => 1 === preg_match('/^[0-9a-f]+$/D', $key);
        $this->assertTrue($this->object->save($this->testKey, 'not hex'));

        $this->assertFalse($this->object->replaceIfDamaged($this->testKey, 'abc', static fn (): bool => true));
        $this->assertSame('not hex', $this->object->fetch($this->testKey));
        $this->assertTrue($this->object->replaceIfDamaged($this->testKey, 'abc', $hex));
        $this->assertSame('abc', $this->object->fetch($this->testKey));
        $this->assertFalse($this->object->replaceIfDamaged($this->testKey, 'def', $hex));
        $this->assertSame('abc', $this->object->fetch($this->testKey));
        // Only true counts: a check that returns 1 does not keep the key.
        $this->assertTrue($this->object->replaceIfDamaged($this->testKey, 'def', static fn () => 1));
    }

    public function testReplaceIfDamagedStoresAMissingKey()
    {
        [$replaced, $warnings] = $this->withWarnings(fn () => $this->object->replaceIfDamaged($this->testKey, 'new'));

        $this->assertTrue($replaced);
        $this->assertSame([], $warnings, 'a missing key file is no failure, and its path is not reported');
        $this->assertSame('new', $this->object->fetch($this->testKey));
        $this->assertSame($this->keyAndLockFiles(), $this->storedFiles());
    }

    public function testReplaceIfDamagedRefusesEmptyData()
    {
        file_put_contents($this->keyFile(), '');

        $this->expectException(\DomainException::class);
        $this->object->replaceIfDamaged($this->testKey, '');
    }

    /**
     * The replacement is owner-only; a wider mode of the
     * damaged file is not kept.
     */
    public function testReplaceIfDamagedWritesAnOwnerOnlyKeyFile()
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('Windows has no such access modes');
        }
        file_put_contents($this->keyFile(), '');
        chmod($this->keyFile(), 0640);

        $this->assertTrue($this->object->replaceIfDamaged($this->testKey, 'new'));
        clearstatcache();
        $this->assertSame(0600, fileperms($this->keyFile()) & 0777);
    }

    /**
     * A key file that cannot be written stays as it is. Under an error handler
     * that throws for every warning, the failure reaches it only as the
     * storage's own warning, which carries no path.
     */
    public function testAFailedReplacementGivesAThrowingErrorHandlerNoPath()
    {
        // A directory in the key file's place: it holds no key, and writing it fails.
        mkdir($this->keyFile());
        set_error_handler(static function (int $level, string $message): bool {
            throw new \ErrorException($message, 0, $level);
        });
        try {
            $this->object->replaceIfDamaged($this->testKey, 'new');
            $this->fail('the failed write raised no warning');
        } catch (\ErrorException $e) {
            $this->assertSame(E_USER_WARNING, $e->getSeverity());
            $this->assertStringNotContainsString($this->storageRoot, $e->getMessage(), 'the warning carries no path');
        } finally {
            restore_error_handler();
            rmdir($this->keyFile());
        }
        // The lock was released: it is free, and the next call takes it again.
        $handle = fopen($this->lockFile(), 'c');
        $this->assertNotFalse($handle, 'cannot open the lock file');
        try {
            $this->assertTrue(flock($handle, LOCK_EX | LOCK_NB), 'the lock is free');
        } finally {
            fclose($handle);
        }
        $this->assertTrue($this->object->replaceIfDamaged($this->testKey, 'new'));
    }

    public function testTheLockIsReleasedWhenTheCallersCheckThrows()
    {
        file_put_contents($this->keyFile(), "<?php\nreturn 'old';\n");
        try {
            $this->object->replaceIfDamaged($this->testKey, 'new', static function (): bool {
                throw new \RuntimeException('check failed');
            });
            $this->fail('the exception of the check was lost');
        } catch (\RuntimeException $e) {
            $this->assertSame('check failed', $e->getMessage());
        }

        $handle = fopen($this->lockFile(), 'c');
        $this->assertNotFalse($handle, 'cannot open the lock file');
        try {
            $this->assertTrue(flock($handle, LOCK_EX | LOCK_NB), 'the lock is free');
        } finally {
            fclose($handle);
        }
    }

    /**
     * Start a PHP process that runs the given code with a FileStorage for the
     * test directory in $storage
     *
     * @param string       $code PHP code, without an opening tag
     * @param list<string> $php  options for the PHP binary, before the script
     *
     * @return array{resource, array<int, resource>, string} the process, the pipe of its
     *                                                       output and the file of its errors
     */
    private function startPhp(string $code, array $php = []): array
    {
        $root = dirname(__DIR__, 3);
        $child = $this->storageRoot . '/child-' . bin2hex(random_bytes(4));
        $script = $child . '.php';
        file_put_contents($script, "<?php\n"
            . 'require ' . var_export($root . '/src/Key/StorageInterface.php', true) . ";\n"
            . 'require ' . var_export($root . '/src/Key/FileStorage.php', true) . ";\n"
            . '$storage = new \Xmf\Key\FileStorage(' . var_export($this->storageDir, true) . ", 'fubar');\n"
            . $code);
        $process = proc_open(
            array_merge([PHP_BINARY], $php, [$script]),
            // Errors go to a file: a pipe nobody reads until the end could fill and stop the child.
            [1 => ['pipe', 'w'], 2 => ['file', $child . '.err', 'w']],
            $pipes
        );
        $this->assertIsResource($process, 'cannot start PHP');

        return [$process, $pipes, $child . '.err'];
    }

    /**
     * Wait for a process that startPhp() started and decode its last line as JSON
     *
     * @param array{resource, array<int, resource>, string} $child
     *
     * @return mixed
     */
    private function finishPhp(array $child)
    {
        [$process, $pipes, $errors] = $child;
        // A child stuck in flock() fails the test instead of hanging the run.
        $deadline = microtime(true) + 60;
        while (proc_get_status($process)['running']) {
            if (microtime(true) > $deadline) {
                proc_terminate($process);
                fclose($pipes[1]);
                proc_close($process);
                $this->fail('the child did not finish within 60 seconds');
            }
            usleep(10000);
        }
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        proc_close($process);
        $err = (string) file_get_contents($errors);
        $lines = explode("\n", trim((string) $out));

        $this->assertNotSame('', trim((string) $out), 'the child gave no result: ' . $err);

        return json_decode(end($lines), true);
    }

    /**
     * A request that waits for the lock while another replaces the key finds
     * the replacement once it holds the lock, and keeps it.
     */
    public function testAReplacementThatWaitedForTheLockKeepsTheKeyStoredMeanwhile()
    {
        file_put_contents($this->keyFile(), '');
        $lock = fopen($this->lockFile(), 'c');
        $this->assertNotFalse($lock, 'cannot open the lock file');
        $this->assertTrue(flock($lock, LOCK_EX));
        try {
            $child = $this->startPhp('echo "ready\n";' . "\n"
                . 'echo json_encode($storage->replaceIfDamaged(' . var_export($this->testKey, true) . ", 'child'));\n");
            $this->assertSame("ready\n", fgets($child[1][1]));
            // Time for the child to reach the lock; without it, the child would replace the key now.
            usleep(500000);
            $this->assertTrue($this->object->save($this->testKey, 'parent'));
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        $this->assertFalse($this->finishPhp($child), 'the child replaced the key stored meanwhile');
        $this->assertSame('parent', $this->object->fetch($this->testKey));
    }

    /**
     * Several requests that find the same damaged key at once replace it
     * once, and all of them then read the one key that was stored.
     */
    public function testConcurrentReplacementsStoreOneKey()
    {
        file_put_contents($this->keyFile(), '');
        $go = $this->storageRoot . '/go';
        $children = [];
        for ($i = 0; $i < 6; ++$i) {
            $children[] = $this->startPhp('echo "ready\n";' . "\n"
                . '$until = microtime(true) + 30;' . "\n"
                . 'while (!file_exists(' . var_export($go, true) . ")) { if (microtime(true) > \$until) { exit(1); } usleep(1000); }\n"
                . '$replaced = $storage->replaceIfDamaged(' . var_export($this->testKey, true) . ", 'key-$i');\n"
                . 'echo json_encode([$replaced, $storage->fetch(' . var_export($this->testKey, true) . ")]);\n");
        }
        // All of them wait at the gate before it opens, so they set out together. The
        // gate opens also when one never gets there, so the others do not wait for it.
        try {
            foreach ($children as $child) {
                $this->assertSame("ready\n", fgets($child[1][1]));
            }
        } finally {
            touch($go);
        }
        $results = [];
        foreach ($children as $child) {
            $results[] = $this->finishPhp($child);
        }

        $winners = array_keys(array_filter(array_column($results, 0)));
        $this->assertCount(1, $winners, 'exactly one request replaced the key');
        $key = 'key-' . $winners[0];
        $this->assertSame(array_fill(0, 6, $key), array_column($results, 1), 'every request reads the key that was stored');
        $this->assertSame($key, $this->object->fetch($this->testKey));
        $this->assertSame($this->keyAndLockFiles(), $this->storedFiles(), 'no temporary file is left');
    }

    /**
     * Runs the storage in a PHP process with OPcache on and timestamp
     * validation off, where a cached copy of a key file is served until it is
     * dropped. The control proves the child reaches OPcache: a file changed
     * behind the storage's back is still served from the cache.
     */
    /**
     * Options for a PHP process with OPcache on and serving cached files without looking at them again
     *
     * @return list<string>
     */
    private function opcacheOptions(): array
    {
        if (!extension_loaded('Zend OPcache')) {
            $this->markTestSkipped('OPcache is not loaded in this PHP build.');
        }
        $php = ['-n', '-d', 'opcache.enable_cli=1', '-d', 'opcache.validate_timestamps=0',
            '-d', 'opcache.enable_file_override=1'];
        // PHP 8.5 builds OPcache in; before that it is a Zend extension to load.
        if (PHP_VERSION_ID < 80500) {
            array_push($php, '-d', 'extension_dir=' . ini_get('extension_dir'), '-d', 'zend_extension=opcache');
        }

        return $php;
    }

    public function testNoStaleOpcacheCopyOfAKeyFileIsServed()
    {
        $php = $this->opcacheOptions();
        $child = $this->startPhp(<<<'PHP'
            $plant = static function (string $name, string $contents) use ($storage): string {
                $file = (new ReflectionMethod($storage, 'fileName'))->invoke($storage, $name);
                file_put_contents($file, $contents);
                touch($file, time() - 60); // older than opcache.file_update_protection, so it is cached
                return $file;
            };
            $result = [];
            // control: a file changed behind the storage's back is served from the cache
            $file = $plant('control', '<?php return "old-key";');
            $first = include $file;
            file_put_contents($file, '<?php return "new-key";');
            $result['control'] = [$first, include $file];
            // a key replaced through the storage is read back, not the cached old one
            $file = $plant('save', '<?php return "old-key";');
            $storage->fetch('save');
            $cached = opcache_is_script_cached($file);
            $storage->save('save', 'new-key');
            $result['save'] = [$cached, $storage->fetch('save')];
            // a cached damaged copy is not taken for the file on disk, which was repaired meanwhile
            $file = $plant('damaged', '');
            $storage->fetch('damaged');
            $cached = opcache_is_script_cached($file);
            file_put_contents($file, '<?php return "repaired-key";');
            $result['damaged'] = [$cached, $storage->fetch('damaged')];
            // the replacement checks the file on disk, not a cached copy of the key it replaced
            $file = $plant('replace', '<?php return "not-hex";');
            $storage->fetch('replace');
            file_put_contents($file, '<?php return "' . str_repeat('ab', 32) . '";');
            $replaced = $storage->replaceIfDamaged('replace', 'new-key', static fn (string $key): bool => 1 === preg_match('/^[0-9a-f]{64,}$/D', $key));
            $result['replace'] = [$replaced, $storage->fetch('replace')];
            // a damaged key that OPcache holds no copy of is replaced
            $plant('uncached', '');
            $result['uncached'] = [$storage->replaceIfDamaged('uncached', 'new-key'), $storage->fetch('uncached')];
            // a link to no file gives OPcache nothing to drop, and the key is created where it points
            $link = (new ReflectionMethod($storage, 'fileName'))->invoke($storage, 'dangling');
            $target = dirname($link, 2) . '/dangling-target.php';
            if (function_exists('symlink') && @symlink($target, $link)) {
                $result['dangling'] = [$storage->replaceIfDamaged('dangling', 'new-key'), $storage->fetch('dangling')];
                unlink($link);
                @unlink($target);
            } else {
                $result['dangling'] = 'no symbolic links here';
            }
            // a deleted key is gone, so a new one can be created
            $plant('delete', '<?php return "old-key";');
            $storage->fetch('delete');
            $storage->delete('delete');
            $result['delete'] = $storage->exists('delete');
            echo json_encode($result);
            PHP, $php);
        $result = $this->finishPhp($child);
        if ('no symbolic links here' !== ($result['dangling'] ?? null)) {
            $this->assertSame([true, 'new-key'], $result['dangling'], 'a dangling link');
        }
        unset($result['dangling']);

        $this->assertSame([
            'control'  => ['old-key', 'old-key'],
            'save'     => [true, 'new-key'],
            'damaged'  => [true, 'repaired-key'],
            'replace'  => [false, str_repeat('ab', 32)],
            'uncached' => [true, 'new-key'],
            'delete'   => false,
        ], $result);

        // Where OPcache cannot be made to drop a cached damaged copy, a key that another
        // request has written meanwhile is kept, and a file still damaged is replaced.
        $refusals = [
            'opcache.restrict_api'          => $this->opcacheRestriction(),
            'opcache_invalidate() disabled' => ['-d', 'disable_functions=opcache_invalidate'],
        ];
        foreach ($refusals as $case => $refusal) {
            $child = $this->startPhp(<<<'PHP'
                $warnings = [];
                set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
                    $warnings[] = $message;
                    return true;
                });
                $result = [];
                foreach (['written' => true, 'broken' => false] as $name => $rewrite) {
                    $file = (new ReflectionMethod($storage, 'fileName'))->invoke($storage, $name);
                    $other = new \Xmf\Key\FileStorage(dirname($file), 'fubar');
                    file_put_contents($file, '');
                    touch($file, time() - 60);
                    $storage->fetch($name);
                    if ($rewrite) {
                        unlink($file);
                        $other->saveIfAbsent($name, 'their-key');
                    }
                    // what OPcache serves now: the damaged copy, also of a file written since
                    $cached = include $file;
                    $replaced = $storage->replaceIfDamaged($name, 'new-key');
                    // read from the file itself: OPcache still serves its damaged copy
                    preg_match("/return '([^']*)';/", (string) file_get_contents($file), $key);
                    $result[$name] = [$cached, $replaced, $key[1] ?? null];
                }
                echo json_encode([$result, $warnings]);
                PHP, array_merge($php, $refusal));
            [$result, $warnings] = $this->finishPhp($child);

            $this->assertSame([
                'written' => [1, false, 'their-key'],
                'broken'  => [1, true, 'new-key'],
            ], $result, $case);
            $this->assertSame([], $warnings, $case);
        }
    }

    /** @return list<string> */
    private function opcacheRestriction(): array
    {
        // An unquoted Windows short name can truncate the allowed path at '~'.
        return ['-d', 'opcache.restrict_api="' . addcslashes($this->storageRoot . '/nowhere', '\\$"') . '"'];
    }

    /**
     * Run code in a PHP process where OPcache serves a damaged copy of the test
     * key file and cannot be made to drop it
     *
     * The code finds the key name in $name and the key file in $file, and
     * echoes its result as JSON.
     *
     * @param string $code PHP code, without an opening tag
     *
     * @return mixed what the code echoed
     */
    private function runWhileOpcacheServesADamagedCopy(string $code)
    {
        $php = array_merge($this->opcacheOptions(), $this->opcacheRestriction());

        return $this->finishPhp($this->startPhp('$name = ' . var_export($this->testKey, true) . ";\n" . <<<'PHP'
            $file = (new ReflectionMethod($storage, 'fileName'))->invoke($storage, $name);
            file_put_contents($file, '');
            touch($file, time() - 60); // older than opcache.file_update_protection, so it is cached
            $storage->fetch($name);
            PHP . "\n" . $code, $php));
    }

    /**
     * A storage that extends this one and decodes keys in its own fetch() has
     * its key file judged by that fetch(): a file in the form save() writes
     * whose key it cannot decode is replaced.
     */
    public function testAKeyThatTheFetchOfAStorageThatExtendsThisOneRefusesIsReplaced()
    {
        $storage = new class ($this->storageDir, 'fubar') extends FileStorage {
            public function save($name, $data)
            {
                return parent::save($name, base64_encode($data));
            }

            public function fetch($name)
            {
                $data = parent::fetch($name);

                return false === $data ? false : base64_decode($data, true);
            }
        };
        $this->assertTrue($this->object->save($this->testKey, 'not base64!'));

        $this->assertTrue($storage->replaceIfDamaged($this->testKey, 'new'));
        $this->assertSame('new', $storage->fetch($this->testKey));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function keysAsSaveWritesThem(): array
    {
        return [
            'backslash and quote' => ["it's a \\ key \\'"],
            'NUL byte'            => ["a\0b\0"],
            'quote and NUL'       => ["' . \"\\0\" . '\0"],
            'long key'            => [str_repeat('ab', 40000)],
        ];
    }

    /**
     * The file itself decides when the copy fetch() reads is damaged: a key in
     * the form save() writes is kept.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('keysAsSaveWritesThem')]
    public function testAKeyWrittenAsSaveWritesItIsKeptWhenOnlyAStaleCopyIsDamaged(string $key)
    {
        $result = $this->runWhileOpcacheServesADamagedCopy('$key = ' . var_export($key, true) . ";\n" . <<<'PHP'
            $storage->save($name, $key);
            $before = file_get_contents($file);
            $result = ['served' => include $file];
            $result['kept'] = $storage->replaceIfDamaged($name, 'new');
            // The caller's check sees the key itself, unescaped, and still decides.
            $result['kept, as the check takes it'] = $storage->replaceIfDamaged($name, 'new', static fn (string $read): bool => $read === $key);
            $result['unchanged'] = $before === file_get_contents($file);
            $result['replaced, as the check refuses it'] = $storage->replaceIfDamaged($name, 'new', static fn (): bool => false);
            echo json_encode($result);
            PHP);

        $this->assertSame([
            'served'                            => 1,
            'kept'                              => false,
            'kept, as the check takes it'       => false,
            'unchanged'                         => true,
            'replaced, as the check refuses it' => true,
        ], $result);
        $this->assertSame('new', $this->object->fetch($this->testKey));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function filesNotInTheFormSaveWrites(): array
    {
        return [
            'written by hand'      => ["<?php\nreturn 'key';\n"],
            'quote not escaped'    => ["<?php\n//**Warning** modifying this file will break things!\nreturn 'a'b';\n"],
            'trailing text'        => ["<?php\n//**Warning** modifying this file will break things!\nreturn 'key';\n// more\n"],
            'empty key'            => ["<?php\n//**Warning** modifying this file will break things!\nreturn '';\n"],
            'cut off'              => ["<?php\n//**Warning** modifying this file will break things!\nreturn 'key"],
        ];
    }

    /**
     * Only the form save() writes is read from the file itself; any other file
     * is judged by what fetch() reads.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('filesNotInTheFormSaveWrites')]
    public function testAFileNotInTheFormSaveWritesIsJudgedByFetchAlone(string $contents)
    {
        $result = $this->runWhileOpcacheServesADamagedCopy('$contents = ' . var_export($contents, true) . ";\n" . <<<'PHP'
            file_put_contents($file, $contents);
            echo json_encode([include $file, $storage->replaceIfDamaged($name, 'new')]);
            PHP);

        $this->assertSame([1, true], $result);
        $this->assertSame('new', $this->object->fetch($this->testKey));
    }
}
