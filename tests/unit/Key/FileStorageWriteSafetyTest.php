<?php
namespace Xmf\Test\Key;

use Xmf\Key\FileStorage;

/**
 * Tests for how Key\FileStorage writes, reads and deletes key files: file modes, links,
 * warnings, locks, the system secret and the staging directory.
 *
 * FileStorageTest covers the
 * rest of the behavior and runs beside this file.
 *
 * @category  Test
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright (c) 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
class FileStorageWriteSafetyTest extends \PHPUnit\Framework\TestCase
{
    /** @var FileStorage */
    private $object;

    /** @var string */
    private $testKey = 'x-safety-key';

    /** @var string private directory for the key files */
    private $storageDir;

    /** @var string private parent of the storage directory */
    private $storageRoot;

    /** @var array<int, array{resource, array<int, resource>}> started children not yet finished, by process id */
    private array $running = [];

    protected function setUp(): void
    {
        $this->storageRoot = sys_get_temp_dir() . '/xmf-safety-' . bin2hex(random_bytes(8));
        $this->storageDir = $this->storageRoot . '/keys';
        if (!mkdir($this->storageRoot, 0700) || !mkdir($this->storageDir, 0700)) {
            $this->fail('cannot create private test directory');
        }
        $this->object = new FileStorage($this->storageDir, 'fubar');
    }

    protected function tearDown(): void
    {
        $this->stopChildren();
        $this->removeFixtures();
    }

    private function stopChildren(): void
    {
        // A test that failed before finishPhp() leaves its children running: stop them
        // before their files go (the tests release the locks they hold in finally blocks)
        foreach ($this->running as [$process, $pipes]) {
            proc_terminate($process);
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }
            proc_close($process);
        }
        $this->running = [];
    }

    private function removeFixtures(): void
    {
        foreach ([$this->storageDir, $this->storageRoot] as $dir) {
            foreach (@scandir($dir) ?: [] as $entry) {
                $path = $dir . '/' . $entry;
                if ('.' === $entry || '..' === $entry || ($dir === $this->storageRoot && 'keys' === $entry)) {
                    continue;
                }
                @chmod($path, 0600);
                is_dir($path) && !is_link($path) ? @rmdir($path) : @unlink($path);
            }
        }
        @rmdir($this->storageDir);
        @rmdir($this->storageRoot);
    }

    /** @return list<string> */
    private function storedFiles(): array
    {
        $files = @scandir($this->storageDir);

        return false === $files ? [] : array_values(array_diff($files, ['.', '..']));
    }

    private function keyFile(string $name = ''): string
    {
        return $this->storageDir . '/fubar-key-' . ('' === $name ? $this->testKey : $name) . '.php';
    }

    private function lockFile(): string
    {
        return $this->storageDir . '/fubar-key-' . $this->testKey . '.lock';
    }

    private function skipOnWindows(string $why): void
    {
        if ('\\' === DIRECTORY_SEPARATOR) {
            $this->markTestSkipped($why);
        }
    }

    private function symlinkOrSkip(string $target, string $link): void
    {
        if (!function_exists('symlink') || !@symlink($target, $link)) {
            $this->markTestSkipped('symbolic links are not available here');
        }
    }

    /** Skip where the test volume has no hard links: a key is then created by rename() alone. */
    private function hardLinksOrSkip(): void
    {
        $probe = $this->storageRoot . '/link-probe';
        file_put_contents($probe, '');
        $linked = function_exists('link') && @link($probe, $probe . '-linked');
        @unlink($probe . '-linked');
        @unlink($probe);
        if (!$linked) {
            $this->markTestSkipped('hard links are not available on the test volume');
        }
    }

    /**
     * Run a call under an error handler that throws for every error, and collect the
     * E_USER_WARNINGs the storage raises: any other error fails the test.
     *
     * @return array{mixed, list<string>}
     */
    private function underThrowingHandler(callable $call): array
    {
        $messages = [];
        set_error_handler(static function (int $level, string $message) use (&$messages): bool {
            if (E_USER_WARNING === $level) {
                $messages[] = $message;
                return true;
            }
            throw new \ErrorException($message, 0, $level);
        });
        try {
            $result = $call();
        } finally {
            restore_error_handler();
        }
        foreach ($messages as $message) {
            $this->assertStringNotContainsString($this->storageRoot, $message, 'a warning carries no path');
            $this->assertStringNotContainsString(str_replace('/', '\\', $this->storageRoot), $message, 'a warning carries no path');
        }

        return [$result, $messages];
    }

    /**
     * Start a PHP process with a FileStorage of the tree under test in $storage
     *
     * The child signals that it is ready with touch($ready); awaitReady() waits for
     * that with a deadline. No read from the child's pipe waits before it has exited.
     *
     * @param list<string> $php options for the PHP binary
     *
     * @return array{resource, array<int, resource>, string}
     */
    private function startPhp(string $code, array $php = []): array
    {
        $root = dirname(__DIR__, 3);
        $child = $this->storageRoot . '/child-' . bin2hex(random_bytes(4));
        file_put_contents($child . '.php', "<?php\n"
            . 'require ' . var_export($root . '/src/Key/StorageInterface.php', true) . ";\n"
            . 'require ' . var_export($root . '/src/Key/FileStorage.php', true) . ";\n"
            . '$storage = new \Xmf\Key\FileStorage(' . var_export($this->storageDir, true) . ", 'fubar');\n"
            . '$ready = ' . var_export($child . '.ready', true) . ";\n"
            . $code);
        // -n skips the configuration that loads a shared POSIX extension.
        $extensionDir = (string) ini_get('extension_dir');
        if ('\\' !== DIRECTORY_SEPARATOR && is_file($extensionDir . '/posix.so')) {
            array_push($php, '-d', 'extension_dir=' . $extensionDir, '-d', 'extension=posix');
        }
        $process = proc_open(
            array_merge([PHP_BINARY, '-n'], $php, [$child . '.php']),
            [1 => ['pipe', 'w'], 2 => ['file', $child . '.err', 'w']],
            $pipes
        );
        $this->assertIsResource($process, 'cannot start PHP');
        $this->running[get_resource_id($process)] = [$process, $pipes];

        return [$process, $pipes, $child . '.err'];
    }

    /**
     * Wait, with a deadline, until a child has called touch($ready)
     *
     * @param array{resource, array<int, resource>, string} $child
     */
    private function awaitReady(array $child, float $seconds = 30.0): void
    {
        $ready = substr($child[2], 0, -strlen('.err')) . '.ready';
        $deadline = microtime(true) + $seconds;
        while (!file_exists($ready)) {
            // A child may touch the marker and exit between the two looks: look again
            if ((microtime(true) > $deadline || !proc_get_status($child[0])['running']) && !file_exists($ready)) {
                $this->fail('the child did not get ready: ' . (string) @file_get_contents($child[2]));
            }
            usleep(2000);
        }
    }

    /**
     * Wait for a child and decode its last output line; a child that runs past the
     * deadline is killed and fails the test, so a deadlock cannot hang the run.
     *
     * @param array{resource, array<int, resource>, string} $child
     *
     * @return mixed
     */
    private function finishPhp(array $child, float $seconds = 30.0)
    {
        [$process, $pipes, $errors] = $child;
        // finished here, whatever happens: tearDown() does not stop it again
        unset($this->running[get_resource_id($process)]);
        $deadline = microtime(true) + $seconds;
        while (proc_get_status($process)['running']) {
            if (microtime(true) > $deadline) {
                proc_terminate($process);
                fclose($pipes[1]);
                proc_close($process);
                $this->fail(sprintf('the child did not finish within %.0f seconds (deadlock?)', $seconds));
            }
            usleep(10000);
        }
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        proc_close($process);
        $err = (string) file_get_contents($errors);
        $lines = explode("\n", trim((string) $out));
        $this->assertNotSame('', trim((string) $out), 'the child gave no result: ' . $err);
        $result = json_decode(end($lines), true);
        // A child that ended with an Error printed PHP's message instead of its result.
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'the child ended without a result: ' . trim((string) $out) . ' ' . $err);

        return $result;
    }

    /**
     * Take the test key's lock, as a request that holds it would
     *
     * @return resource the open lock file
     */
    private function holdLock()
    {
        $lock = fopen($this->lockFile(), 'c');
        $this->assertNotFalse($lock, 'cannot open the lock file');
        $this->assertTrue(flock($lock, LOCK_EX), 'cannot take the lock');

        return $lock;
    }

    /** @param resource $lock */
    private function releaseLock($lock): void
    {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    /**
     * Wait, with a deadline, until $count staging files holding key bytes are in the
     * storage directory, or until the key file is there.
     *
     * A staging file is written before its creator publishes, and so before it waits
     * for the key's lock: a creator held at the lock leaves its staging file in view.
     *
     * @return list<string> the staging files found
     */
    private function awaitStaging(int $count, float $seconds = 10.0): array
    {
        $deadline = microtime(true) + $seconds;
        while (true) {
            clearstatcache();
            // Key bytes are in it once it is not empty: the mode was set before.
            $staged = array_values(array_filter(
                $this->stagingFiles(),
                fn (string $file): bool => (int) @filesize($this->storageDir . '/' . $file) > 0
            ));
            if (count($staged) >= $count || file_exists($this->keyFile()) || microtime(true) > $deadline) {
                return $staged;
            }
            usleep(2000);
        }
    }

    /**
     * The staging files ("<16 hex digits>-key.tmp.php") in the storage folder now
     *
     * @return list<string> their names; [] when there is none
     */
    private function stagingFiles(): array
    {
        $staged = preg_grep('/^[0-9a-f]{16}-key\.tmp\.php\z/', $this->storedFiles());
        $this->assertIsArray($staged, 'the search for staging files failed');

        return array_values($staged);
    }

    // ---- harness ----------------------------------------------------------------

    /** The parent and a child process load the same FileStorage file: the one of this tree. */
    public function testParentAndChildRunTheFileStorageOfThisTree()
    {
        $parent = (new \ReflectionClass(FileStorage::class))->getFileName();
        $this->assertIsString($parent, 'FileStorage was not loaded from a file');
        $child = $this->finishPhp($this->startPhp(
            '$f = (new ReflectionClass(\Xmf\Key\FileStorage::class))->getFileName();'
            . ' echo json_encode(is_string($f) ? [$f, sha1_file($f)] : [false, false]);'
        ));
        $this->assertIsString($child[0], 'the child did not load FileStorage from a file');
        $this->assertSame(realpath(dirname(__DIR__, 3) . '/src/Key/FileStorage.php'), realpath($parent));
        $this->assertSame(realpath($parent), realpath($child[0]));
        $this->assertSame(sha1_file($parent), $child[1]);
    }

    // ---- owner-only key files, .php temporary suffix -----------------------

    /** save() makes a new key file 0600 even under an open umask. */
    public function testNewKeyFileIsOwnerOnlyUnderAnOpenUmask()
    {
        $this->skipOnWindows('Windows has no such access modes');
        $old = umask(0); // NOSONAR the open umask is the condition under test; restored in finally
        try {
            $this->assertTrue($this->object->save($this->testKey, 'data'));
            $this->assertTrue($this->object->saveIfAbsent('second', 'data'));
            $this->assertSame(0, umask(), 'the umask is the caller\'s again');
        } finally {
            umask($old);
        }
        clearstatcache();
        $this->assertSame(0600, fileperms($this->keyFile()) & 0777);
        $this->assertSame(0600, fileperms($this->keyFile('second')) & 0777);
    }

    /**
     * The staging file is owner-only from the moment it is created,
     * not only once chmod() has run, so no other user can open it in between and keep
     * the handle. In a child under umask 0, chmod() is disabled, so the write stops
     * right after the file is created, and unlink() is disabled, so the file stays:
     * its mode is the one it was created with. The child's umask is unchanged after
     * the failed write. The child runs as a build that is not thread-safe (asBuild()),
     * the only one where the umask is narrowed.
     */
    public function testStagingFileIsOwnerOnlyFromItsCreation()
    {
        $this->assertSame(0600, $this->modeOfAStoppedStagingFile(0), 'created owner-only, under umask 0');
    }

    /**
     * A thread-safe build must not change the shared umask.
     */
    public function testThreadSafeStagingStartsOwnerOnly()
    {
        $this->assertSame(0600, $this->modeOfAStoppedStagingFile(1));
    }

    /**
     * Stop a save() in a child right after its staging file is created (chmod() and
     * unlink() disabled, umask 0, PHP_ZTS seen as $zts), and give that file's mode.
     */
    private function modeOfAStoppedStagingFile(int $zts): int
    {
        $this->skipOnWindows('Windows has no such access modes');
        $result = $this->finishPhp($this->startPhp($this->asBuild($zts) . <<<'PHP'
            umask(0);
            set_error_handler(static fn (): bool => true);
            $stored = $storage->save('x-safety-key', 'data');
            echo json_encode([$stored, umask()]);
            PHP, ['-d', 'disable_functions=chmod,unlink']));

        $this->assertSame([false, 0], $result, 'nothing stored, and the umask is the caller\'s again');
        $staged = $this->stagingFiles();
        $this->assertCount(1, $staged, 'the staging file that could not be removed');
        $path = $this->storageDir . '/' . $staged[0];
        clearstatcache();
        $this->assertSame(0, filesize($path), 'no key byte was written');
        $this->assertFileDoesNotExist($this->keyFile());

        return fileperms($path) & 0777;
    }

    public function testThreadSafeStageRestoresOwnerWriteAccessBeforeOpening(): void
    {
        $this->skipOnWindows('Windows uses directory ACLs');
        $result = $this->finishPhp($this->startPhp($this->asBuild(1) . <<<'PHP'
            umask(0200);
            echo json_encode([$storage->save('old', 'kept'), umask()]);
            PHP));

        $this->assertSame([true, 0200], $result);
        $this->assertSame('kept', $this->object->fetch('old'));
        $this->assertSame(0600, fileperms($this->keyFile('old')) & 0777);
    }

    public function testPrivateStageRequiresAVerifiableDirectoryWithoutOtherWriters(): void
    {
        $this->skipOnWindows('Windows uses directory ACLs');
        $this->assertTrue($this->object->save('old', 'kept'));
        $calls = [
            'save' => "\$storage->save('old', 'new')",
            'create' => "\$storage->saveIfAbsent('fresh', 'new')",
        ];
        try {
            foreach ([[0720, 'umask'], [0702, 'umask'], [0700, 'umask,lstat'], [0700, 'umask,posix_geteuid']] as [$mode, $disabled]) {
                $this->assertTrue(chmod($this->storageDir, $mode));
                $result = $this->withDisabled($disabled, $calls);
                $this->assertSame([false, false], array_column($result, 0));
                $this->assertSame([1, 1], array_map('count', array_column($result, 1)));
                $this->assertSame(['fubar-key-old.php'], $this->storedFiles());
            }
        } finally {
            chmod($this->storageDir, 0700);
        }
        $this->assertSame('kept', $this->object->fetch('old'));
    }

    /**
     * Without umask(), secure creation and chmod() still protect the key.
     */
    public function testDisabledUmaskStillWritesOwnerOnlyKeys()
    {
        $r = $this->withDisabled('umask', [
            'save'         => "\$storage->save('x-safety-key', 'data')",
            'saveIfAbsent' => "\$storage->saveIfAbsent('second', 'data')",
        ]);

        $this->assertSame([true, true], array_column($r, 0));
        $this->assertSame([0, 0], array_map('count', array_column($r, 1)));
        $this->assertSame('data', $this->object->fetch($this->testKey));
        $this->assertSame('data', $this->object->fetch('second'));
        if ('\\' !== DIRECTORY_SEPARATOR) {
            clearstatcache();
            $this->assertSame(0600, fileperms($this->keyFile()) & 0777);
            $this->assertSame(0600, fileperms($this->keyFile('second')) & 0777);
        }
    }

    /**
     * The code a child runs first to make FileStorage see PHP_ZTS as $zts: the class
     * reads the constant unqualified in namespace Xmf\Key, so Xmf\Key\PHP_ZTS, defined
     * before the first write, is the one it gets. That lets each platform run the
     * branch of the build it is not.
     */
    private function asBuild(int $zts): string
    {
        $file = $this->storageRoot . '/build-' . $zts . '.php';
        file_put_contents($file, "<?php\nnamespace Xmf\\Key;\n\nconst PHP_ZTS = " . $zts . ";\n");

        return 'require ' . var_export($file, true) . ";\n";
    }

    /**
     * The umask is narrowed around the creation
     * of the staging file only off Windows and only on a build that is not thread-safe.
     * On Windows it decides nothing about who may open a file; on a thread-safe build
     * (PHP_ZTS) requests can be threads of one process, which a umask change would reach.
     * A child replaces umask() by a recorder: FileStorage calls it unqualified in
     * namespace Xmf\Key, so Xmf\Key\umask(), defined before the first call, is the one
     * it gets. Each build is run in its own child (asBuild()). Where no call may be made,
     * both writes still store a key; elsewhere each write narrows the umask to 0077 and
     * puts the caller's back.
     */
    public function testUmaskIsNarrowedOnlyOffWindowsOnABuildThatIsNotThreadSafe()
    {
        $recorder = $this->storageRoot . '/umask-recorder.php';
        file_put_contents($recorder, <<<'PHP'
            <?php
            namespace Xmf\Key;

            function umask(int ...$mask): int
            {
                $GLOBALS['umaskCalls'][] = $mask;

                return \umask(...$mask);
            }
            PHP);
        foreach ([0, 1] as $zts) {
            $result = $this->finishPhp($this->startPhp('$GLOBALS[\'umaskCalls\'] = [];' . "\n"
                . 'require ' . var_export($recorder, true) . ";\n" . $this->asBuild($zts) . <<<'PHP'
                \umask(022);
                $before = \umask();
                $stored = [$storage->save('zts-key', 'data'), $storage->saveIfAbsent('zts-second', 'data')];
                $storage->delete('zts-key');
                $storage->delete('zts-second');
                echo json_encode([$stored, $GLOBALS['umaskCalls'], $before, \umask()]);
                PHP), 10.0);

            [$stored, $calls, $before, $after] = $result;
            $build = $zts ? 'thread-safe build' : 'build that is not thread-safe';
            $this->assertSame([true, true], $stored, $build);
            $this->assertSame($before, $after, 'the umask is the caller\'s again, ' . $build);
            if ('\\' === DIRECTORY_SEPARATOR) {
                // PHP on Windows keeps only the write bit (0200) of a umask: 022 reads back as 0.
                $this->assertSame(0, $before);
                $this->assertSame([], $calls, 'no umask() call on Windows, ' . $build);
            } elseif ($zts) {
                $this->assertSame(022, $before);
                $this->assertSame([], $calls, 'no umask() call on a thread-safe build');
            } else {
                $this->assertSame(022, $before);
                $this->assertSame([[0077], [022], [0077], [022]], $calls, 'narrowed and put back, once per write');
            }
        }
    }

    /**
     * Where the mode cannot be set, no key byte is written anywhere and the old
     * key stays. chmod() is disabled in a child process, so it does not exist there.
     */
    public function testNoKeyIsWrittenWhenTheFileCannotBeMadeOwnerOnly()
    {
        $this->assertTrue($this->object->save($this->testKey, 'old-key'));
        $result = $this->finishPhp($this->startPhp(<<<'PHP'
            $warnings = [];
            set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
                $warnings[] = [$level, $message];
                return true;
            });
            $result = [
                'save' => $storage->save('x-safety-key', 'new-key'),
                'saveIfAbsent' => $storage->saveIfAbsent('fresh', 'new-key'),
                'replaceIfDamaged' => $storage->replaceIfDamaged('x-safety-key', 'new-key', static fn (): bool => false),
            ];
            echo json_encode([$result, $warnings]);
            PHP, ['-d', 'disable_functions=chmod']));
        [$calls, $warnings] = $result;

        $this->assertSame(['save' => false, 'saveIfAbsent' => false, 'replaceIfDamaged' => false], $calls);
        $this->assertSame([E_USER_WARNING, E_USER_WARNING, E_USER_WARNING], array_column($warnings, 0));
        $this->assertSame('old-key', $this->object->fetch($this->testKey));
        $this->assertSame([basename($this->keyFile())], array_values(array_diff($this->storedFiles(), [basename($this->lockFile())])));
        foreach ($this->storedFiles() as $file) {
            $this->assertStringNotContainsString('new-key', (string) file_get_contents($this->storageDir . '/' . $file));
        }
    }

    /**
     * Windows: chmod(0600) succeeds but leaves the mode PHP reports at 0666;
     * it only clears the read-only attribute. Records what the policy does not give there.
     */
    public function testOnWindowsChmodDoesNotRestrictReaders()
    {
        if ('\\' !== DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('Windows only');
        }
        $this->assertTrue($this->object->save($this->testKey, 'data'));
        clearstatcache();
        $this->assertSame(0666, fileperms($this->keyFile()) & 0777, 'Windows maps 0600 to a writable file, not to an owner-only one');
        $this->assertTrue(is_writable($this->keyFile()));
    }

    // ---- atomic replacement, read-only refusal, owner-only wins -------------

    /** A key file with a wider mode is replaced by an owner-only one. */
    public function testReplacingAKeyMakesItOwnerOnly()
    {
        $this->skipOnWindows('Windows has no such access modes');
        $this->assertTrue($this->object->save($this->testKey, 'first'));
        chmod($this->keyFile(), 0644); // NOSONAR a wider mode on a test key file, to check save() narrows it
        clearstatcache();

        $this->assertTrue($this->object->save($this->testKey, 'second'));
        clearstatcache();
        $this->assertSame(0600, fileperms($this->keyFile()) & 0777);
        $this->assertSame('second', $this->object->fetch($this->testKey));
    }

    /** The key file is a new file after save(), not the old one written over. */
    public function testReplacingAKeyPublishesANewFile()
    {
        $this->skipOnWindows('inode numbers are not reported on Windows');
        $this->assertTrue($this->object->save($this->testKey, 'first'));
        $handle = fopen($this->keyFile(), 'r');
        $this->assertNotFalse($handle, 'cannot open the key file');
        try {
            $this->assertTrue($this->object->save($this->testKey, 'second'));
            // A reader that opened the old file still reads the old file in full.
            $this->assertStringContainsString("'first'", (string) stream_get_contents($handle));
        } finally {
            fclose($handle);
        }
        $this->assertSame('second', $this->object->fetch($this->testKey));
    }

    /** Readers that run while keys are replaced never find a damaged or missing key. */
    public function testReadersNeverSeeAPartialKey()
    {
        $a = str_repeat('a', 300000);
        $b = str_repeat('b', 300000);
        $this->assertTrue($this->object->save($this->testKey, $a));
        $go = $this->storageRoot . '/go';
        $stop = $this->storageRoot . '/stop';
        // Each reader marks its first completed read, so a reader that starts late still reads.
        $read = fn (int $i): string => $this->storageRoot . '/read-' . $i;
        // The readers read until the writer is done (a deadline guards against a lost signal).
        $reader =fn (int $i): string => 'touch($ready);' . "\n"
            . '$until = microtime(true) + 20; while (!file_exists(' . var_export($go, true) . ')) { if (microtime(true) > $until) { exit(1); } usleep(1000); }' . "\n"
            . '$bad = 0; $reads = 0; $until = microtime(true) + 60;' . "\n"
            . 'while (!file_exists(' . var_export($stop, true) . ') && microtime(true) < $until) { $k = $storage->fetch(' . var_export($this->testKey, true) . '); ++$reads;'
            . ' if (!is_string($k) || 300000 !== strlen($k) || ($k !== str_repeat("a", 300000) && $k !== str_repeat("b", 300000))) { ++$bad; }'
            . ' if (1 === $reads) { touch(' . var_export($read($i), true) . '); } }' . "\n"
            . 'echo json_encode([$reads, $bad]);';
        $readers =[$this->startPhp($reader(0)), $this->startPhp($reader(1))];
        $allRead = static fn (): bool => file_exists($read(0)) && file_exists($read(1));
        try {
            foreach ($readers as $child) {
                $this->awaitReady($child);
            }
        } finally {
            touch($go);
        }
        // The writer replaces the key for at least 1.5 seconds, until it has saved twice and
        // until each reader has read. A Windows rename can lose to a reader, so how many saves
        // fit in a fixed time depends on the machine; the deadline only stops a writer that
        // never gets through, or a reader that never reads.
        $writes = 0;
        $start = microtime(true);
        $deadline = $start + 30.0;
        set_error_handler(static fn (): bool => true, E_USER_WARNING);
        try {
            while ((microtime(true) < $start + 1.5 || $writes < 2 || !$allRead()) && microtime(true) < $deadline) {
                $this->object->save($this->testKey, 0 === $writes % 2 ? $b : $a) && ++$writes;
            }
        } finally {
            restore_error_handler();
            touch($stop);
        }
        foreach ($readers as $child) {
            [$reads, $bad] = $this->finishPhp($child);
            $this->assertGreaterThan(0, $reads);
            $this->assertSame(0, $bad, "a reader found a damaged key in $reads reads");
        }
        $this->assertGreaterThan(1, $writes, 'the writer did not replace the key twice within 30 seconds');
    }

    /** A damaged key file that is read-only is not replaced, and the warning has no path. */
    public function testReplaceIfDamagedLeavesAReadOnlyFile()
    {
        file_put_contents($this->keyFile(), '');
        $this->assertTrue(chmod($this->keyFile(), 0400));
        clearstatcache();
        if (is_writable($this->keyFile())) {
            $this->markTestSkipped('PHP can write a read-only file here (root)');
        }

        [$replaced, $warnings] = $this->underThrowingHandler(fn () => $this->object->replaceIfDamaged($this->testKey, 'new'));

        $this->assertFalse($replaced);
        $this->assertCount(1, $warnings);
        $this->assertSame('', file_get_contents($this->keyFile()));
    }

    /** delete() of a key it cannot remove gives false and a warning that names the key, not the path. */
    public function testDeleteReportsAKeyItCannotRemove()
    {
        $this->assertTrue($this->object->save($this->testKey, 'kept'));
        // Windows refuses to remove a read-only file, POSIX a file in a read-only folder.
        [$fixture, $mode, $restore] = '\\' === DIRECTORY_SEPARATOR
            ? [$this->keyFile(), 0400, 0600]
            : [$this->storageDir, 0500, 0700];
        $this->assertTrue(chmod($fixture, $mode));
        try {
            clearstatcache();
            if (is_writable($fixture)) {
                $this->markTestSkipped('PHP can write a read-only fixture here (root)');
            }
            [$deleted, $warnings] = $this->underThrowingHandler(fn () => $this->object->delete($this->testKey));
        } finally {
            chmod($fixture, $restore);
            clearstatcache();
        }

        $this->assertFalse($deleted);
        $this->assertSame(['Failed to delete the key file for: ' . $this->testKey], $warnings);
        $this->assertSame('kept', $this->object->fetch($this->testKey));
    }

    // ---- links ----------------------------------------------------------

    /** replaceIfDamaged() replaces a link to a damaged file and leaves that file alone. */
    public function testReplaceIfDamagedReplacesALinkToADamagedFile()
    {
        $target = $this->storageRoot . '/damaged-target.php';
        file_put_contents($target, '');
        $this->symlinkOrSkip($target, $this->keyFile());

        $this->assertTrue($this->object->replaceIfDamaged($this->testKey, 'new'));

        clearstatcache();
        $this->assertFalse(is_link($this->keyFile()));
        $this->assertSame('new', $this->object->fetch($this->testKey));
        $this->assertSame('', file_get_contents($target), 'the file the link pointed to is unchanged');
    }

    /** saveIfAbsent() keeps a link to a file and writes nothing through it. */
    public function testSaveIfAbsentWritesNothingThroughALinkToAFile()
    {
        $target = $this->storageRoot . '/target.php';
        file_put_contents($target, "<?php\nreturn 'admins';\n");
        $this->symlinkOrSkip($target, $this->keyFile());

        [$saved, $warnings] = $this->underThrowingHandler(fn () => $this->object->saveIfAbsent($this->testKey, 'new'));

        $this->assertFalse($saved);
        $this->assertSame([], $warnings);
        clearstatcache();
        $this->assertTrue(is_link($this->keyFile()));
        $this->assertSame("<?php\nreturn 'admins';\n", file_get_contents($target));
    }

    // ---- warnings -------------------------------------------------------

    /** No PHP warning, and so no path, reaches a throwing handler from any method. */
    public function testNoPathReachesAThrowingHandler()
    {
        $missing = new FileStorage($this->storageDir . '/missing', 'fubar');
        [$results, $warnings] = $this->underThrowingHandler(fn () => [
            $missing->save($this->testKey, 'data'),
            $missing->saveIfAbsent($this->testKey, 'data'),
            $missing->replaceIfDamaged($this->testKey, 'data'),
            $missing->fetch($this->testKey),
            $missing->exists($this->testKey),
            $missing->delete($this->testKey),
            $this->object->fetch($this->testKey),
            $this->object->delete($this->testKey),
        ]);

        $this->assertSame([false, false, false, false, false, false, false, false], $results);
        $this->assertCount(3, $warnings, 'one warning for each failed write, each naming the key');
        foreach ($warnings as $warning) {
            $this->assertStringContainsString($this->testKey, $warning);
        }
    }

    // ---- reading --------------------------------------------------------

    /** A missing key, a link to no file and a directory are a quiet false. */
    public function testMissingKeyIsAQuietFalse()
    {
        [$results, $warnings] = $this->underThrowingHandler(fn () => [$this->object->fetch($this->testKey)]);
        $this->assertSame([false], $results);
        $this->assertSame([], $warnings);

        mkdir($this->keyFile('dir'));
        [$results, $warnings] = $this->underThrowingHandler(fn () => [$this->object->fetch('dir')]);
        $this->assertSame([false], $results);
        $this->assertSame([], $warnings);
    }

    /** A link to no file is a quiet false. */
    public function testLinkToNoFileIsAQuietFalse()
    {
        $this->symlinkOrSkip($this->storageRoot . '/nothing.php', $this->keyFile('dangling'));
        [$results, $warnings] = $this->underThrowingHandler(fn () => [$this->object->fetch('dangling')]);
        $this->assertSame([false], $results);
        $this->assertSame([], $warnings);
    }

    /** An existing file is validated as before: output discarded, Error caught. */
    public function testExistingFileIsValidatedAsBefore()
    {
        file_put_contents($this->keyFile(), "<?php\necho 'leak'; return xmf_no_such_function();\n");
        $this->expectOutputString('');

        $this->assertFalse($this->object->fetch($this->testKey));
    }

    // ---- deleting -------------------------------------------------------

    /** Deleting a key that is not there is a quiet false. */
    public function testDeletingAMissingKeyIsAQuietFalse()
    {
        [$deleted, $warnings] = $this->underThrowingHandler(fn () => $this->object->delete($this->testKey));

        $this->assertFalse($deleted);
        $this->assertSame([], $warnings);
    }

    /** A link to no file is removed, so the next create is not blocked. */
    public function testALinkToNoFileIsRemoved()
    {
        $this->symlinkOrSkip($this->storageRoot . '/nothing.php', $this->keyFile());

        [$deleted, $warnings] = $this->underThrowingHandler(fn () => $this->object->delete($this->testKey));

        $this->assertTrue($deleted);
        $this->assertSame([], $warnings);
        clearstatcache();
        $this->assertFalse(is_link($this->keyFile()));
        $this->assertFileDoesNotExist($this->storageRoot . '/nothing.php');
        $this->assertTrue($this->object->saveIfAbsent($this->testKey, 'data'));
    }

    /** Deleting through a link to a file removes the link, never the file. */
    public function testDeletingALinkLeavesItsTarget()
    {
        $target = $this->storageRoot . '/target.php';
        file_put_contents($target, "<?php\nreturn 'kept';\n");
        $this->symlinkOrSkip($target, $this->keyFile());

        $this->assertTrue($this->object->delete($this->testKey));

        clearstatcache();
        $this->assertFalse(is_link($this->keyFile()));
        $this->assertSame("<?php\nreturn 'kept';\n", file_get_contents($target));
    }

    // ---- first creator wins ---------------------------------------------

    /**
     * Run creators in child processes at once; returns each one's [stored, key read after].
     *
     * @param list<string> $php
     *
     * @return list<array{bool, string|false}>
     */
    private function concurrentCreators(int $count, array $php = []): array
    {
        $go = $this->storageRoot . '/go';
        $children = [];
        for ($i = 0; $i < $count; ++$i) {
            $children[] = $this->startPhp('touch($ready);' . "\n"
                . '$until = microtime(true) + 30;' . "\n"
                . 'while (!file_exists(' . var_export($go, true) . ")) { if (microtime(true) > \$until) { exit(1); } usleep(1000); }\n"
                . '$stored = $storage->saveIfAbsent(' . var_export($this->testKey, true) . ", 'key-$i');\n"
                . 'echo json_encode([$stored, $storage->fetch(' . var_export($this->testKey, true) . ")]);\n", $php);
        }
        try {
            foreach ($children as $child) {
                $this->awaitReady($child);
            }
        } finally {
            touch($go);
        }

        return array_map(fn (array $child) => $this->finishPhp($child), $children);
    }

    /**
     * @param list<array{bool, string|false}> $results
     */
    private function assertOneCreatorWon(array $results): void
    {
        $winners = array_keys(array_filter(array_column($results, 0)));
        $this->assertCount(1, $winners, 'exactly one creator stored its key');
        $key = 'key-' . $winners[0];
        $this->assertSame(array_fill(0, count($results), $key), array_column($results, 1), 'every creator reads the winning key');
        $this->assertSame($key, $this->object->fetch($this->testKey));
    }

    /** With hard links, concurrent creators store one key. */
    public function testConcurrentCreatorsStoreOneKey()
    {
        $this->assertOneCreatorWon($this->concurrentCreators(6));
        // Every creator publishes under the key's lock, whose file stays.
        $files = [basename($this->keyFile()), basename($this->lockFile())];
        sort($files);
        $this->assertSame($files, $this->storedFiles(), 'no temporary file is left');
    }

    /**
     * A creator that publishes by hard link takes the key's lock too.
     * A creator that renames holds the lock from its last look at the key file to its
     * rename; a hard link published in that interval would be replaced, and both would
     * report success. The test holds the lock in that creator's place, with a creator
     * that renames (link() disabled) and one that links waiting for it: neither
     * publishes while the lock is held, and once it is free one of them stores its key.
     *
     * What this observes is that the hard-link creator waits for the lock; the
     * interleaving itself (a link between another creator's look and rename) cannot be
     * forced from outside the class.
     */
    public function testAHardLinkCreatorWaitsWhileTheLockIsHeld()
    {
        $recorder = $this->storageRoot . '/flock.php';
        file_put_contents($recorder, <<<'PHP'
            <?php
            namespace Xmf\Key;
            function flock($handle, int $operation): bool
            {
                if ($operation === LOCK_EX) {
                    touch($GLOBALS['ready']);
                }
                return \flock($handle, $operation);
            }
            PHP);
        $children = [];
        $lock = $this->holdLock();
        try {
            foreach ([['-d', 'disable_functions=link'], []] as $i => $php) {
                $children[] = $this->startPhp('require ' . var_export($recorder, true) . '; $stored = $storage->saveIfAbsent(' . var_export($this->testKey, true) . ", 'key-$i');\n"
                    . 'echo json_encode([$stored, $storage->fetch(' . var_export($this->testKey, true) . ")]);\n", $php);
            }
            $staged = $this->awaitStaging(2);
            foreach ($children as $child) {
                $this->awaitReady($child);
            }
            clearstatcache();
            $this->assertFileDoesNotExist($this->keyFile(), 'no creator published while the lock was held');
            $this->assertCount(2, $staged, 'both creators wait with their staging files written');
        } finally {
            $this->releaseLock($lock);
        }

        $this->assertOneCreatorWon(array_map(fn (array $child) => $this->finishPhp($child), $children));
    }

    /** A lockless creator must never race a rename-only creator. */
    public function testWithoutTheLockAHardLinkCannotPublish()
    {
        $this->hardLinksOrSkip();
        $r =$this->withDisabled('flock', [
            'saveIfAbsent' => "\$storage->saveIfAbsent('x-safety-key', 'data')",
            'again'        => "\$storage->saveIfAbsent('x-safety-key', 'other')",
        ]);

        $this->assertSame([false, false], array_column($r, 0));
        $this->assertSame([1, 1], array_map('count', array_column($r, 1)));
        $this->assertFalse($this->object->fetch($this->testKey));
    }

    /** Without hard links, the lock serializes creators: still one key. */
    public function testWithoutHardLinksTheLockKeepsTheFirstKey()
    {
        $this->assertOneCreatorWon($this->concurrentCreators(6, ['-d', 'disable_functions=link']));
        $files = [basename($this->keyFile()), basename($this->lockFile())];
        sort($files);
        $this->assertSame($files, $this->storedFiles(), 'only the key and its lock are there');
        if ('\\' !== DIRECTORY_SEPARATOR) {
            clearstatcache();
            $this->assertSame(0600, fileperms($this->keyFile()) & 0777);
        }
    }

    /** Without hard links and without a lock, nothing is stored: a safe failure. */
    public function testWithoutHardLinksOrLockNothingIsStored()
    {
        $result = $this->finishPhp($this->startPhp(<<<'PHP'
            $warnings = [];
            set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
                $warnings[] = [$level, $message];
                return true;
            });
            echo json_encode([$storage->saveIfAbsent('x-safety-key', 'data'), $warnings]);
            PHP, ['-d', 'disable_functions=link,flock']));
        [$stored, $warnings] = $result;

        $this->assertFalse($stored);
        $this->assertCount(1, $warnings);
        $this->assertSame(E_USER_WARNING, $warnings[0][0]);
        $this->assertStringNotContainsString($this->storageRoot, $warnings[0][1]);
        $this->assertSame([], $this->storedFiles(), 'no key, temporary or lock file');
    }

    // ---- replaceIfDamaged(), the re-entrant lock, core's call shapes -------

    /**
     * replaceIfDamaged() holds the key's lock and stores a missing key
     * through saveIfAbsent(), which without hard links takes the same lock. Without a
     * re-entrant lock the child waits for itself; the deadline turns that into a failure.
     */
    public function testReplacingAMissingKeyWithoutHardLinksDoesNotDeadlock()
    {
        $child = $this->startPhp(
            "echo json_encode([\$storage->replaceIfDamaged('x-safety-key', 'new-key'), \$storage->fetch('x-safety-key')]);\n",
            ['-d', 'disable_functions=link']
        );

        $this->assertSame([true, 'new-key'], $this->finishPhp($child, 10.0));
    }

    /** The same through a link to no file, where saveIfAbsent() also takes the lock. */
    public function testReplacingALinkToNoFileDoesNotDeadlock()
    {
        $this->symlinkOrSkip($this->storageRoot . '/nothing.php', $this->keyFile());
        $child = $this->startPhp(
            "echo json_encode([\$storage->replaceIfDamaged('x-safety-key', 'new-key'), \$storage->fetch('x-safety-key')]);\n"
        );

        $this->assertSame([true, 'new-key'], $this->finishPhp($child, 10.0));
        clearstatcache();
        $this->assertFalse(is_link($this->keyFile()));
        $this->assertFileDoesNotExist($this->storageRoot . '/nothing.php');
    }

    public function testRepairAcceptsAnIntegerName(): void
    {
        self::assertTrue($this->object->replaceIfDamaged(42, 'new'));
        self::assertSame('new', $this->object->fetch(42));
    }

    public function testARepairOnTheSecondValidationWins(): void
    {
        $this->assertTrue($this->object->save($this->testKey, 'old'));
        $checks = 0;
        $outer = $this->object->replaceIfDamaged($this->testKey, 'outer', function () use (&$checks): bool {
            if (++$checks === 2) {
                self::assertTrue($this->object->replaceIfDamaged($this->testKey, 'inner', static fn (): bool => false));
            }
            return false;
        });
        self::assertFalse($outer);
        self::assertSame('inner', $this->object->fetch($this->testKey));
    }

    /** The lock is free again after the re-entrant path, also when the check throws. */
    public function testTheLockIsFreeAfterANestedUse()
    {
        file_put_contents($this->keyFile(), "<?php\nreturn 'old';\n");
        // In a child with a deadline: a lock that is not re-entrant would wait for itself.
        $result = $this->finishPhp($this->startPhp(<<<'PHP'
            $other = new \Xmf\Key\FileStorage(dirname($ready) . '/keys', 'fubar');
            $result = ['inner' => null, 'thrown' => null];
            try {
                $storage->replaceIfDamaged('x-safety-key', 'new', static function () use ($other, &$result): bool {
                    // Same key, same process, another storage: runs at once, does not wait.
                    $result['inner'] = $other->replaceIfDamaged('x-safety-key', 'inner');
                    throw new \RuntimeException('check failed');
                });
            } catch (\RuntimeException $e) {
                $result['thrown'] = $e->getMessage();
            }
            $handle = fopen(dirname($ready) . '/keys/fubar-key-x-safety-key.lock', 'c');
            $result['free'] = flock($handle, LOCK_EX | LOCK_NB);
            fclose($handle);
            echo json_encode($result);
            PHP), 10.0);

        $this->assertSame(['inner' => false, 'thrown' => 'check failed', 'free' => true], $result);
        $this->assertSame('old', $this->object->fetch($this->testKey));
    }

    /** Where the lock cannot be taken, the replacement still runs (the unlocked fallback). */
    public function testWithoutTheLockTheReplacementRunsUnguarded()
    {
        file_put_contents($this->keyFile(), '');
        $result = $this->finishPhp($this->startPhp(
            "echo json_encode([\$storage->replaceIfDamaged('x-safety-key', 'new-key'), \$storage->fetch('x-safety-key')]);\n",
            ['-d', 'disable_functions=flock']
        ));

        $this->assertSame([true, 'new-key'], $result);
    }

    /** The signatures core calls (userutility.php, file_safety.php) and Basic::create() uses. */
    public function testSignaturesAreThoseCoreCalls()
    {
        $replace = new \ReflectionMethod(FileStorage::class, 'replaceIfDamaged');
        $this->assertTrue($replace->isPublic());
        $this->assertSame(['name', 'data', 'isIntact'], array_map(static fn ($p) => $p->getName(), $replace->getParameters()));
        $isIntact = $replace->getParameters()[2];
        $this->assertSame('?callable', (string) $isIntact->getType());
        $this->assertTrue($isIntact->isDefaultValueAvailable());
        $this->assertNull($isIntact->getDefaultValue());
        $this->assertNull($replace->getParameters()[0]->getType());
        $this->assertNull($replace->getParameters()[1]->getType());
        $this->assertNull($replace->getReturnType());

        $create = new \ReflectionMethod(FileStorage::class, 'saveIfAbsent');
        $this->assertTrue($create->isPublic());
        $this->assertSame(['name', 'data'], array_map(static fn ($p) => $p->getName(), $create->getParameters()));
        $this->assertNull($create->getReturnType());
    }

    /**
     * The remember-me call of upstream core (userutility.php:276): a quiet handler,
     * a validator taking mixed, and true === on the result.
     */
    public function testRememberMeCallShape()
    {
        $isRememberKeyBytes = static fn (mixed $bytes): bool => is_string($bytes) && 1 === preg_match('/^[0-9a-f]{64,}$/D', $bytes);
        $replace = function () use ($isRememberKeyBytes): bool|\Throwable {
            set_error_handler(static fn (): bool => true, E_WARNING | E_NOTICE | E_USER_WARNING | E_USER_NOTICE);
            try {
                $key = \Xmf\Random::generateKey();

                return true === $this->object->replaceIfDamaged('rememberme', $key, $isRememberKeyBytes(...));
            } catch (\Throwable $e) {
                return $e;
            } finally {
                restore_error_handler();
            }
        };

        $this->assertTrue($replace(), 'a missing key is stored');
        $stored = $this->object->fetch('rememberme');
        $this->assertTrue($isRememberKeyBytes($stored));
        $this->assertFalse($replace(), 'an intact key is kept');
        $this->assertSame($stored, $this->object->fetch('rememberme'));
        $this->assertTrue($this->object->save('rememberme', 'not hex'));
        $this->assertTrue($replace(), 'a key in the wrong form is replaced');
        $this->assertTrue($isRememberKeyBytes($this->object->fetch('rememberme')));
    }

    /** The cache id call of upstream core (file_safety.php:803). */
    public function testCacheIdCallShape()
    {
        $secret = static function (FileStorage $storage): string {
            $isKey = static fn (mixed $key): bool => is_string($key) && 1 === preg_match('/^[0-9a-f]{128}\z/', $key);
            $secret = false;
            set_error_handler(static fn (): bool => true, E_WARNING | E_NOTICE);
            try {
                $secret = $storage->fetch('cacheid');
                if (!$isKey($secret)) {
                    $storage->replaceIfDamaged('cacheid', \Xmf\Random::generateKey(), $isKey);
                    $secret = $storage->fetch('cacheid');
                }
            } catch (\Throwable) {
                $secret = false;
            } finally {
                restore_error_handler();
            }

            return is_string($secret) && $isKey($secret) ? $secret : '';
        };

        $first = $secret($this->object);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{128}\z/', $first, 'a missing key is created');
        $this->assertSame($first, $secret($this->object), 'the key is kept');
        file_put_contents($this->keyFile('cacheid'), "<?php\nreturn 'abc';\n");
        $repaired = $secret($this->object);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{128}\z/', $repaired);
        $this->assertNotSame($first, $repaired, 'a damaged key is replaced');
        // Core's handler takes E_WARNING | E_NOTICE only, so the storage's own E_USER_WARNING
        // goes to PHP's standard handler, not to the one installed before: it is not seen here,
        // and only @ keeps the expected warning out of the output.
        $this->assertSame('', @$secret(new FileStorage($this->storageDir . '/missing', 'fubar')), 'no storage, no secret');
    }

    /**
     * Create a junction without requiring symbolic link privileges.
     *
     * @return void
     * @throws \PHPUnit\Framework\SkippedTest When junctions are unavailable.
     */
    private function createJunction(): void
    {
        if ('\\' !== DIRECTORY_SEPARATOR || !function_exists('proc_open')) {
            $this->markTestSkipped('Creating a Windows junction requires proc_open().');
        }
        $process = proc_open(
            'cmd.exe /d /c mklink /J keys\fubar-key-junction.php target',
            [1 => ['file', 'NUL', 'w'], 2 => ['file', $this->storageRoot . '/junction.err', 'w']],
            $pipes,
            $this->storageRoot,
            null,
            ['bypass_shell' => true]
        );
        if (!is_resource($process) || 0 !== proc_close($process)) {
            $this->markTestSkipped('Cannot create junction: ' . file_get_contents($this->storageRoot . '/junction.err'));
        }
    }

    /**
     * Simulate a new directory taking the key name just before removal.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If the replacement directory disappears.
     */
    public function testDirectoryRecreatedDuringDelete(): void
    {
        $file = $this->keyFile('junction');
        $this->assertTrue(mkdir($this->storageRoot . '/target'));
        $this->createJunction();
        $probe = $this->storageRoot . '/before-remove.php';
        file_put_contents($probe, <<<'PHP'
            <?php
            namespace Xmf\Key;
            function rmdir(string $path): bool
            {
                $key = __DIR__ . '/keys/fubar-key-junction.php';
                if (file_exists($key)) {
                    \rmdir($key);
                }
                $GLOBALS['created'] = mkdir($key);
                return \rmdir($path);
            }
            PHP);
        try {
            $result = $this->finishPhp($this->startPhp('require ' . var_export($probe, true) . ';' . <<<'PHP'
                $deleted = $storage->delete('junction');
                echo json_encode([$deleted, $GLOBALS['created'] ?? false]);
                PHP));
            $this->assertSame([true, true], $result);
            $this->assertDirectoryExists($file);
            $this->assertDirectoryExists($this->storageRoot . '/target');
        } finally {
            if (in_array(basename($file), $this->storedFiles(), true)) {
                rmdir($file);
            }
        }
    }

    /**
     * A directory substituted before the move must return to the original path.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If an ordinary directory is lost.
     */
    public function testDirectorySwappedBeforeDetach(): void
    {
        $file = $this->keyFile('junction');
        $this->assertTrue(mkdir($this->storageRoot . '/target'));
        $this->createJunction();
        $probe = $this->storageRoot . '/before-detach.php';
        file_put_contents($probe, <<<'PHP'
            <?php
            namespace Xmf\Key;
            function rename(string $from, string $to): bool
            {
                if (basename($from) === 'fubar-key-junction.php') {
                    \rmdir($from);
                    mkdir($from);
                    touch($from . '/marker');
                }
                return \rename($from, $to);
            }
            PHP);
        try {
            $result = $this->finishPhp($this->startPhp('require ' . var_export($probe, true) . ';' . <<<'PHP'
                $warnings = [];
                set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
                    $warnings[] = $message;
                    return true;
                });
                $deleted = $storage->delete('junction');
                echo json_encode([$deleted, $warnings]);
                PHP));
            $this->assertSame([false, ['Failed to delete the key file for: junction']], $result);
            $this->assertFileExists($file . '/marker');
            $this->assertSame([basename($file)], $this->storedFiles());
        } finally {
            if (is_file($file . '/marker')) {
                unlink($file . '/marker');
            }
            if (in_array(basename($file), $this->storedFiles(), true)) {
                rmdir($file);
            }
        }
    }

    /**
     * Live and dangling junctions can be removed while ordinary directories stay.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If removal affects the wrong entry.
     */
    public function testWindowsDirectoryLinks(): void
    {
        $file = $this->keyFile('junction');
        $target = $this->storageRoot . '/target';
        $this->assertTrue(mkdir($target));
        foreach ([false, true] as $dangling) {
            $this->createJunction();
            try {
                if ($dangling) {
                    $this->assertTrue(rmdir($target));
                }
                $this->assertContains(basename($file), $this->storedFiles());
                $this->assertSame([true, []], $this->underThrowingHandler(fn () => $this->object->delete('junction')));
                $this->assertNotContains(basename($file), $this->storedFiles());
                if (!$dangling) {
                    $this->assertDirectoryExists($target);
                }
            } finally {
                if (in_array(basename($file), $this->storedFiles(), true)) {
                    rmdir($file);
                }
            }
        }
        $this->assertTrue(mkdir($file));
        $this->assertFalse($this->underThrowingHandler(fn () => $this->object->delete('junction'))[0]);
        $this->assertDirectoryExists($file);
    }

    /**
     * Disabled probes must not turn a failed deletion into a fatal error.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If the stored key or warning changes.
     */
    public function testDeleteWithoutLinkProbe(): void
    {
        $this->assertTrue($this->object->save('old', 'kept'));
        $result = $this->withDisabled('is_link,unlink', ['delete' => "\$storage->delete('old')"]);
        $this->assertSame([false, [[E_USER_WARNING, 'Failed to delete the key file for: old']]], $result['delete']);
        $this->assertSame('kept', $this->object->fetch('old'));
    }

    /**
     * Check directory symlinks with and without an existing target.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If removal fails or changes the target.
     */
    public function testWindowsDirectorySymlinks(): void
    {
        if ('\\' !== DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('Windows directory links require rmdir().');
        }
        $target = $this->storageRoot . '/target';
        $this->assertTrue(mkdir($target));
        foreach ([false, true] as $dangling) {
            $file = $this->keyFile();
            $this->symlinkOrSkip($target, $file);
            try {
                if ($dangling) {
                    $this->assertTrue(rmdir($target));
                }
                $this->assertTrue($this->object->delete($this->testKey));
                $this->assertFalse(is_link($file));
                if (!$dangling) {
                    $this->assertDirectoryExists($target);
                }
            } finally {
                if (is_link($file)) {
                    rmdir($file);
                }
            }
        }
    }

    // ---- OPcache ---------------------------------------------------------

    /**
     * A linked key is read under the same lock used for replacement.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If another writer could acquire the lock.
     */
    public function testLinkedReadHoldsKeyLock(): void
    {
        $target = $this->storageRoot . '/target.php';
        file_put_contents($target, <<<'PHP'
            <?php
            $lock = fopen(__DIR__ . '/keys/fubar-key-x-safety-key.lock', 'c');
            try {
                return flock($lock, LOCK_EX | LOCK_NB) ? 'free' : 'held';
            } finally {
                fclose($lock);
            }
            PHP);
        $this->symlinkOrSkip($target, $this->keyFile());
        $this->assertSame('held', $this->object->fetch($this->testKey));
        $this->assertTrue($this->object->save($this->testKey, 'new'));
        $this->assertSame('new', $this->object->fetch($this->testKey));
    }

    /**
     * Invalidate the cached target while the writer still owns the link.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If the old cache entry survives rotation.
     */
    public function testRotateCachedSymlink(): void
    {
        $php = $this->opcacheOptions();
        $target = $this->keyFile('target');
        $this->assertTrue($this->object->save('target', 'old'));
        touch($target, time() - 60);
        $this->symlinkOrSkip($target, $this->keyFile('alias'));
        // Some builds also invalidate the target during rename. Check the last
        // point at which the link is guaranteed to resolve to the old file.
        $probe = $this->storageRoot . '/before-rename.php';
        file_put_contents($probe, <<<'PHP'
            <?php
            namespace Xmf\Key;
            function rename(string $from, string $to): bool
            {
                $GLOBALS['stale'] = opcache_is_script_cached(realpath($to));
                $lock = fopen(substr($to, 0, -4) . '.lock', 'c');
                $GLOBALS['locked'] = !flock($lock, LOCK_EX | LOCK_NB);
                fclose($lock);
                return \rename($from, $to);
            }
            PHP);
        $result = $this->finishPhp($this->startPhp('require ' . var_export($probe, true) . ';' . <<<'PHP'
            $file = (new ReflectionMethod($storage, 'fileName'))->invoke($storage, 'alias');
            $old = $storage->fetch('alias');
            $target = realpath($file);
            $cached = opcache_is_script_cached($target);
            $saved = $storage->save('alias', 'new');
            echo json_encode([$old, $cached, $saved, $GLOBALS['stale'], $GLOBALS['locked'], $storage->fetch('alias'), $storage->fetch('target')]);
            PHP, $php));
        $this->assertSame(['old', true, true, false, true, 'new', 'old'], $result);
    }

    /** @return list<string> */
    private function opcacheOptions(): array
    {
        if (!extension_loaded('Zend OPcache')) {
            $this->markTestSkipped('OPcache is not loaded in this PHP build.');
        }
        $php = [
            '-d', 'opcache.enable_cli=1', '-d', 'opcache.validate_timestamps=0',
            '-d', 'opcache.revalidate_path=0',
        ];
        // PHP 8.5 builds OPcache in; before that it is a Zend extension to load.
        if (PHP_VERSION_ID < 80500) {
            array_push($php, '-d', 'extension_dir=' . ini_get('extension_dir'), '-d', 'zend_extension=opcache');
        }
        // The child runs without php.ini: a parent that loads OPcache from elsewhere passes
        // the check above although the child cannot load it.
        $probe = $this->finishPhp($this->startPhp('echo json_encode(function_exists("opcache_is_script_cached"));', $php));
        if (true !== $probe) {
            $this->markTestSkipped('OPcache does not load in a child started with -n and extension_dir=' . ini_get('extension_dir') . '.');
        }

        return $php;
    }

    /**
     * A key file deleted behind the storage's back, which OPcache still holds, is
     * neither served by fetch(), nor taken for a stored key, nor served after delete(). With
     * opcache.enable_file_override, file_exists() and is_file() answer from the cache for
     * such a file; the storage asks the disk instead (stat(), lstat()), and
     * delete() drops the cached copy also when the file is gone, as delete() did before.
     */
    public function testAKeyFileGoneBehindTheStoragesBackIsNotServedFromTheCache()
    {
        $php = array_merge($this->opcacheOptions(), ['-d', 'opcache.enable_file_override=1']);
        $result = $this->finishPhp($this->startPhp(<<<'PHP'
            $plant = static function (string $name) use ($storage): string {
                $file = (new ReflectionMethod($storage, 'fileName'))->invoke($storage, $name);
                file_put_contents($file, '<?php return "old-key";');
                touch($file, time() - 60); // older than opcache.file_update_protection, so it is cached
                $storage->fetch($name);
                unlink($file);
                return $file;
            };
            $file = $plant('gone');
            $control = [opcache_is_script_cached($file), file_exists($file), is_file($file)];
            // before delete(), which would drop the cached copy
            $fetched = $storage->fetch('gone');
            $plant('gone');
            $deleted = $storage->delete('gone');
            $gone = [$deleted, opcache_is_script_cached($file), $storage->fetch('gone')];
            $plant('created');
            $created = [$storage->saveIfAbsent('created', 'new-key'), $storage->fetch('created')];
            echo json_encode([$control, $fetched, $gone, $created]);
            PHP, $php));

        $this->assertSame([true, true, true], $result[0], 'control: OPcache holds the deleted file, and file_exists() and is_file() say it is there');
        $this->assertFalse($result[1], 'fetch() does not serve the cached copy of a deleted key');
        $this->assertSame([false, false, false], $result[2], 'delete() finds nothing to delete and drops the cached copy');
        $this->assertSame([true, 'new-key'], $result[3], 'saveIfAbsent() creates the key that is gone');
    }

    // ---- system secret ---------------------------------------------------

    /**
     * Exercise legacy empty-prefix keys through the full storage lifecycle.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If a legacy key becomes inaccessible.
     */
    public function testEmptyPrefixKeepsLegacyKeysReachable(): void
    {
        $storage = new FileStorage($this->storageDir, '');
        $file = $this->storageDir . '/-key-old.php';
        file_put_contents($file, '<?php return "legacy";');
        $this->assertSame('legacy', $storage->fetch('old'));
        $this->assertFalse($storage->saveIfAbsent('old', 'other'));
        $this->assertTrue($storage->save('old', 'rotated'));
        $this->assertSame('rotated', $storage->fetch('old'));
        $this->assertTrue($storage->delete('old'));
        $this->assertFileDoesNotExist($file);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unusableSecrets(): array
    {
        return [
            'parent directory' => ['../x'],
            'slash'            => ['a/b'],
            'backslash'        => ['a\\b'],
            'NUL byte'         => ["a\0"],
            'line feed'        => ["a\n"],
        ];
    }

    /** Every operation refuses a system secret that could carry a path. */
    #[\PHPUnit\Framework\Attributes\DataProvider('unusableSecrets')]
    public function testUnusableSecretIsRefusedByEveryMethod(string $secret)
    {
        $storage = new FileStorage($this->storageDir, $secret);
        $calls = [
            'save'             => fn () => $storage->save('key', 'data'),
            'saveIfAbsent'     => fn () => $storage->saveIfAbsent('key', 'data'),
            'replaceIfDamaged' => fn () => $storage->replaceIfDamaged('key', 'data'),
            'fetch'            => fn () => $storage->fetch('key'),
            'exists'           => fn () => $storage->exists('key'),
            'delete'           => fn () => $storage->delete('key'),
        ];
        foreach ($calls as $method => $call) {
            try {
                $call();
                $this->fail($method . '() accepted the secret');
            } catch (\InvalidArgumentException $e) {
                $this->assertSame('Invalid system secret', $e->getMessage());
            }
        }
        $this->assertSame([], $this->storedFiles());
        $this->assertSame(['keys'], array_values(array_diff(scandir($this->storageRoot), ['.', '..'])));
    }

    // ---- staging directory -----------------------------------------------

    /**
     * A storage path with ".." segments stages in the real storage directory.
     *
     * Looked at while the staging file exists, not after clean-up: the test holds the
     * key's lock, a creator (link() disabled, so that it waits there whether or not
     * hard-link creators take the lock) writes its staging file and waits for it, and
     * the staging file is where it was made. save() stages the same way, through the
     * same code, but takes no lock and cannot be held while its file exists.
     */
    public function testStagingUsesTheResolvedDirectory()
    {
        mkdir($this->storageRoot . '/other');
        $configured = $this->storageRoot . '/other/../keys';
        $lock = $this->holdLock();
        try {
            $child = $this->startPhp('$s = new \Xmf\Key\FileStorage(' . var_export($configured, true) . ", 'fubar');\n"
                . 'echo json_encode($s->saveIfAbsent(' . var_export($this->testKey, true) . ", 'data'));\n",
                ['-d', 'disable_functions=link']);
            $staged = $this->awaitStaging(1);
            $this->assertCount(1, $staged, 'the creator stages in the storage directory, and waits there');
            $this->assertFileDoesNotExist($this->keyFile());
            $this->assertSame([], array_values(array_diff(scandir($this->storageRoot . '/other'), ['.', '..'])));
        } finally {
            $this->releaseLock($lock);
        }

        $this->assertTrue($this->finishPhp($child));
        $this->assertSame('data', $this->object->fetch($this->testKey));
        $this->assertSame([basename($this->lockFile()), basename($this->keyFile())], $this->storedFiles());
    }

    /**
     * A storage directory that cannot be used gives no file anywhere, also not
     * in the system temp directory, as tempnam() would make one there. The child has
     * its own system temp directory and unlink() disabled, so a file made anywhere
     * cannot be cleaned up before the call returns and stays in view. On POSIX a
     * directory that is there but not writable is tried as well.
     */
    public function testNoFallbackOutsideTheStorageDirectory()
    {
        // Exercise INI metacharacters even when TEMP has no Windows short name like RUNNER~1.
        $sysTemp = $this->storageRoot . '/system~1';
        mkdir($sysTemp, 0700);
        $dirs = ['missing' => $this->storageRoot . '/missing'];
        if ('\\' !== DIRECTORY_SEPARATOR) {
            mkdir($this->storageRoot . '/readonly', 0500);
            if (!is_writable($this->storageRoot . '/readonly')) {
                $dirs['readonly'] = $this->storageRoot . '/readonly';
            }
        }
        $code = '$out = []; set_error_handler(static fn (): bool => true);' . "\n";
        foreach ($dirs as $label => $dir) {
            $code .= '$s = new \Xmf\Key\FileStorage(' . var_export($dir, true) . ", 'fubar');\n"
                . '$out[' . var_export($label, true) . '] = [$s->save(\'k\', \'data\'), $s->saveIfAbsent(\'k\', \'data\'), $s->replaceIfDamaged(\'k\', \'data\')];' . "\n";
        }
        try {
            $result = $this->finishPhp($this->startPhp($code . 'echo json_encode([$out, sys_get_temp_dir()]);',
                ['-d', 'sys_temp_dir="' . addcslashes($sysTemp, '\\$"') . '"', '-d', 'disable_functions=unlink']));
            // resolved while the fixture is there: realpath() of a removed folder is false
            $temps = [realpath($sysTemp), realpath($result[1])];
            $leftInSysTemp = array_values(array_diff(scandir($sysTemp), ['.', '..']));
            $leftInDirs = array_map(static fn (string $dir): array => array_values(array_diff(@scandir($dir) ?: [], ['.', '..'])), $dirs);
        } finally {
            foreach (array_diff(@scandir($sysTemp) ?: [], ['.', '..']) as $file) {
                @unlink($sysTemp . '/' . $file);
            }
            @rmdir($sysTemp);
            @chmod($this->storageRoot . '/readonly', 0700);
            @rmdir($this->storageRoot . '/readonly');
        }

        $this->assertNotFalse($temps[0], 'the test\'s system temp directory resolves');
        $this->assertSame($temps[0], $temps[1], 'the child uses the test\'s system temp directory');
        $this->assertSame(array_fill_keys(array_keys($dirs), [false, false, false]), $result[0]);
        $this->assertSame([], $leftInSysTemp, 'nothing was made in the system temp directory');
        $this->assertSame(array_fill_keys(array_keys($dirs), []), $leftInDirs, 'nothing was made in the storage directory');
        $this->assertSame([], $this->storedFiles());
    }

    /**
     * Losing access to a staged file must not look like successful cleanup.
     *
     * @return void
     * @throws \ReflectionException If the storage helpers cannot be found.
     */
    public function testCleanupWhenDirectoryDisappears(): void
    {
        $write = new \ReflectionMethod($this->object, 'writeTemporary');
        $discard = new \ReflectionMethod($this->object, 'discard');
        $temp = $write->invoke($this->object, $this->keyFile(), 'staged');
        $this->assertIsString($temp);
        $moved = $this->storageRoot . '/moved';
        $this->assertTrue(rename($this->storageDir, $moved));
        try {
            [, $warnings] = $this->underThrowingHandler(fn () => $discard->invoke($this->object, $temp));
            $this->assertFileExists($moved . '/' . basename($temp));
            $this->assertSame(['Failed to remove the temporary key file ' . basename($temp)], $warnings);
        } finally {
            $this->assertTrue(rename($moved, $this->storageDir));
        }

        // A different process removed the file and we can verify its absence.
        $this->assertTrue(unlink($temp));
        [, $warnings] = $this->underThrowingHandler(fn () => $discard->invoke($this->object, $temp));
        $this->assertSame([], $warnings);
    }

    // ---- beyond the rows: functions named in disable_functions ------------------

    /**
     * Cleanup must work even when PHP disables all file metadata probes.
     *
     * @return void
     * @throws \PHPUnit\Framework\AssertionFailedError If staging files or warnings differ.
     */
    public function testCleanupWithoutMetadata(): void
    {
        $this->assertTrue($this->object->save('old', 'kept'));
        $blind = 'is_file,stat,file_exists';
        $save = ['save' => "\$storage->save('old', 'new')"];
        $failed = $this->withDisabled($blind . ',rename', $save);
        $this->assertSame([false, [[E_USER_WARNING, 'Failed to write the key file for: old']]], $failed['save']);
        $this->assertSame([], $this->stagingFiles());
        $this->assertSame('kept', $this->object->fetch('old'));
        $this->assertSame([true, []], $this->withDisabled($blind . ',unlink', $save)['save']);
        $this->assertSame('new', $this->object->fetch('old'));

        $blocked = $this->withDisabled($blind . ',rename,unlink', $save);
        $leftovers = $this->stagingFiles();
        $this->assertCount(1, $leftovers);
        $this->assertSame([false, [
            [E_USER_WARNING, 'Failed to remove the temporary key file ' . $leftovers[0]],
            [E_USER_WARNING, 'Failed to write the key file for: old'],
        ]], $blocked['save']);
    }

    /**
     * Run one storage call per line in a child with some functions disabled; returns the
     * results and the warnings (level, message) of each call.
     *
     * @param array<string, string> $calls label => PHP expression on $storage
     *
     * @return array<string, array{mixed, list<array{int, string}>}>
     */
    private function withDisabled(string $functions, array $calls): array
    {
        $code = '$out = [];' . "\n";
        foreach ($calls as $label => $expression) {
            $code .= '$w = []; set_error_handler(static function (int $l, string $m) use (&$w): bool { $w[] = [$l, $m]; return true; });' . "\n"
                . '$r = ' . $expression . '; restore_error_handler(); $out[' . var_export($label, true) . '] = [$r, $w];' . "\n";
        }
        $result = $this->finishPhp($this->startPhp($code . 'echo json_encode($out);', ['-d', 'disable_functions=' . $functions]), 10.0);
        foreach ($result as [, $warnings]) {
            foreach ($warnings as [$level, $message]) {
                $this->assertSame(E_USER_WARNING, $level, 'only the storage\'s own warnings: ' . $message);
                $this->assertStringNotContainsString($this->storageRoot, $message);
            }
        }

        return $result;
    }

    /** chmod() disabled. No key can be made owner-only, so none is written. */
    public function testDisabledChmodFailsEveryWriteSafely()
    {
        $this->assertTrue($this->object->save('intact', 'kept'));
        $r = $this->withDisabled('chmod', [
            'save'                => "\$storage->save('k', 'data')",
            'saveIfAbsent'        => "\$storage->saveIfAbsent('k', 'data')",
            'replace missing'     => "\$storage->replaceIfDamaged('k', 'data')",
            'replace intact'      => "\$storage->replaceIfDamaged('intact', 'data')",
            'fetch intact'        => "\$storage->fetch('intact')",
            'delete intact'       => "\$storage->delete('intact')",
        ]);

        $this->assertSame([false, false, false, false, 'kept', true], array_column($r, 0));
        $this->assertSame([1, 1, 1, 0, 0, 0], array_map('count', array_column($r, 1)));
        // The two replacements leave their locks; no key or temporary file was written.
        $this->assertSame(['fubar-key-intact.lock', 'fubar-key-k.lock'], $this->storedFiles());
    }

    /**
     * fwrite() or fopen() disabled. No temporary file can be written, so no key is: each
     * write gives false and the storage's warning, and the stored key stays.
     */
    public function testDisabledFwriteOrFopenFailsEveryWriteSafely()
    {
        $this->assertTrue($this->object->save('intact', 'kept'));
        foreach (['fwrite', 'fopen'] as $function) {
            $r = $this->withDisabled($function, [
                'save'            => "\$storage->save('k', 'data')",
                'save over'       => "\$storage->save('intact', 'data')",
                'saveIfAbsent'    => "\$storage->saveIfAbsent('k', 'data')",
                'replace missing' => "\$storage->replaceIfDamaged('k', 'data')",
                'fetch intact'    => "\$storage->fetch('intact')",
            ]);

            $this->assertSame([false, false, false, false, 'kept'], array_column($r, 0), $function);
            $this->assertSame([1, 1, 1, 1, 0], array_map('count', array_column($r, 1)), $function);
            $this->assertSame('kept', $this->object->fetch('intact'), $function);
            $this->assertSame([], preg_grep('/\.tmp\.php$|-key-k\.php$/', $this->storedFiles()), $function . ': no key or temporary file');
        }
    }

    /**
     * stat() or is_file() disabled, or both. The storage looks with the other one: keys are
     * read, written and replaced as before. With both disabled, fetch() sees no key file,
     * while a write asks file_exists(). A read-only key is not replaced, and no temporary
     * file stays.
     */
    public function testDisabledStatOrIsFileStillFetchesAndSaves()
    {
        $this->assertTrue($this->object->save('locked', 'kept'));
        $this->assertTrue(chmod($this->keyFile('locked'), 0400));
        clearstatcache();
        if (is_writable($this->keyFile('locked'))) {
            $this->markTestSkipped('PHP can write a read-only file here (root)');
        }
        try {
            foreach (['stat', 'is_file', 'is_file,stat'] as $functions) {
                $this->assertTrue($this->object->save('intact', 'kept'), $functions);
                $this->object->delete('new'); // false in the first round: the key is not there yet
                $r = $this->withDisabled($functions, [
                    'fetch intact'    => "\$storage->fetch('intact')",
                    'fetch missing'   => "\$storage->fetch('missing')",
                    'save new'        => "\$storage->save('new', 'data')",
                    'save over'       => "\$storage->save('intact', 'other')",
                    'fetch over'      => "\$storage->fetch('intact')",
                    'save read-only'  => "\$storage->save('locked', 'other')",
                ]);

                $sees = 'is_file,stat' !== $functions;
                $this->assertSame([$sees ? 'kept' : false, false, true, true, $sees ? 'other' : false, false], array_column($r, 0), $functions);
                $this->assertSame([0, 0, 0, 0, 0, 1], array_map('count', array_column($r, 1)), $functions);
                $this->assertSame('other', $this->object->fetch('intact'), $functions);
                $this->assertSame([], preg_grep('/\.tmp\.php$/', $this->storedFiles()), $functions . ': no temporary file');
            }
            $this->assertSame('kept', $this->object->fetch('locked'));
        } finally {
            chmod($this->keyFile('locked'), 0600);
        }
    }

    /**
     * rename() disabled. Replacement fails; a hard link still creates.
     * usleep() is disabled as well: on Windows a replacement that waited to try a
     * rename again, which cannot succeed, would call it and end the child.
     */
    public function testDisabledRenameFailsReplacementOnly()
    {
        $this->hardLinksOrSkip();
        $this->assertTrue($this->object->save('old', 'kept'));
        $r = $this->withDisabled('rename,usleep', [
            'save'             => "\$storage->save('old', 'new')",
            'saveIfAbsent'     => "\$storage->saveIfAbsent('fresh', 'data')",
            'replace damaged'  => "\$storage->replaceIfDamaged('old', 'new', static fn (): bool => false)",
            'replace missing'  => "\$storage->replaceIfDamaged('missing', 'data')",
        ]);
        $this->assertSame([false, true, false, true], array_column($r, 0));
        $this->assertSame([1, 0, 1, 0], array_map('count', array_column($r, 1)));
        $this->assertSame('kept', $this->object->fetch('old'));

        $r = $this->withDisabled('rename,link', [
            'saveIfAbsent without links' => "\$storage->saveIfAbsent('other', 'data')",
        ]);
        $this->assertSame([false], array_column($r, 0));
        $this->assertSame([1], array_map('count', array_column($r, 1)));
        $this->assertFalse($this->object->exists('other'));
    }

    /**
     * unlink() disabled. delete() gives false, with a warning for a key that is there; a
     * hard-linked create leaves its temporary file, and says so.
     */
    public function testDisabledUnlinkKeepsKeysAndReportsTheLeftover()
    {
        $this->hardLinksOrSkip();
        $this->assertTrue($this->object->save('old', 'kept'));
        $r = $this->withDisabled('unlink', [
            'delete'           => "\$storage->delete('old')",
            'delete missing'   => "\$storage->delete('missing')",
            'save'             => "\$storage->save('old', 'new')",
            'saveIfAbsent'     => "\$storage->saveIfAbsent('fresh', 'data')",
        ]);

        $this->assertSame([false, false, true, true], array_column($r, 0));
        $this->assertSame([1, 0, 0, 1], array_map('count', array_column($r, 1)));
        $this->assertSame('Failed to delete the key file for: old', $r['delete'][1][0][1]);
        $this->assertSame('new', $this->object->fetch('old'));
        $this->assertSame('data', $this->object->fetch('fresh'));
        $leftovers = $this->stagingFiles();
        $this->assertCount(1, $leftovers, 'the temporary file that could not be removed');
        $this->assertSame('Failed to remove the temporary key file ' . $leftovers[0], $r['saveIfAbsent'][1][0][1]);
        // The leftover holds the key: it was made owner-only before the key went in. On
        // Windows the mode PHP reports says nothing about who may read it.
        if ('\\' !== DIRECTORY_SEPARATOR) {
            clearstatcache();
            $this->assertSame(0600, fileperms($this->storageDir . '/' . $leftovers[0]) & 0777, 'the leftover copy is owner-only');
        }
    }

    /**
     * lstat() disabled. The look at the key
     * file's name falls back to "a file or a link": creating, repairing and deleting work
     * as with lstat(), and a key that is there is neither created over nor repaired.
     */
    public function testDisabledLstatFallsBackToAFileOrLinkLook()
    {
        $this->assertTrue($this->object->save('taken', 'kept'));
        $this->assertTrue($this->object->save('damaged', 'bad'));
        $this->assertTrue($this->object->save('old', 'gone'));
        $r = $this->withDisabled('lstat', [
            'saveIfAbsent new'   => "\$storage->saveIfAbsent('fresh', 'data')",
            'saveIfAbsent taken' => "\$storage->saveIfAbsent('taken', 'other')",
            'replace missing'    => "\$storage->replaceIfDamaged('missing', 'data')",
            'replace damaged'    => "\$storage->replaceIfDamaged('damaged', 'new', static fn (): bool => false)",
            'replace intact'     => "\$storage->replaceIfDamaged('taken', 'other')",
            'delete'             => "\$storage->delete('old')",
            'delete missing'     => "\$storage->delete('nothing')",
        ]);

        $this->assertSame([true, false, true, true, false, true, false], array_column($r, 0));
        $this->assertSame([0, 0, 0, 0, 0, 0, 0], array_map('count', array_column($r, 1)));
        $this->assertSame('data', $this->object->fetch('fresh'));
        $this->assertSame('kept', $this->object->fetch('taken'));
        $this->assertSame('data', $this->object->fetch('missing'));
        $this->assertSame('new', $this->object->fetch('damaged'));
        $this->assertFalse($this->object->exists('old'));

        // A link to no file is an entry too: delete() removes it.
        if (function_exists('symlink') && @symlink($this->storageRoot . '/nothing.php', $this->keyFile('dangling'))) {
            $r = $this->withDisabled('lstat', ['delete link' => "\$storage->delete('dangling')"]);
            $this->assertSame([true], array_column($r, 0));
            $this->assertSame([0], array_map('count', array_column($r, 1)));
            clearstatcache();
            $this->assertFalse(is_link($this->keyFile('dangling')));
            $this->assertFileDoesNotExist($this->storageRoot . '/nothing.php');
        }
    }

    // ---- Windows rename retries, deliberate replacement only -------------

    /**
     * On Windows a rename over a key file that another process has open fails;
     * save() tries again and succeeds once the reader is done.
     *
     * The writer runs in a child whose rename() (Xmf\Key\rename, found before the global
     * function) reports its first failure and then waits until the reader has closed the
     * file, so the order does not depend on timing: the first rename meets the open file,
     * a later one does not.
     */
    public function testSaveRetriesWhileAReaderHoldsTheFile()
    {
        if ('\\' !== DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('only Windows refuses a rename over an open file');
        }
        $this->assertTrue($this->object->save($this->testKey, 'old'));
        $failed = $this->storageRoot . '/rename-failed';
        $closed = $this->storageRoot . '/reader-closed';
        $recorder = $this->storageRoot . '/rename-recorder.php';
        file_put_contents($recorder, <<<'PHP'
            <?php
            namespace Xmf\Key;

            function rename(string $from, string $to): bool
            {
                $renamed = \rename($from, $to);
                $GLOBALS['renames'][] = $renamed;
                if (!$renamed && 1 === \count($GLOBALS['renames'])) {
                    \touch($GLOBALS['failed']);
                    $until = \microtime(true) + 20;
                    while (!\file_exists($GLOBALS['closed']) && \microtime(true) < $until) {
                        \usleep(1000);
                    }
                }

                return $renamed;
            }
            PHP);
        $holder = $this->startPhp('$h = fopen(' . var_export($this->keyFile(), true) . ', "r"); touch($ready);' . "\n"
            . '$until = microtime(true) + 20; while (!file_exists(' . var_export($failed, true) . ') && microtime(true) < $until) { usleep(1000); }' . "\n"
            . '$seen = file_exists(' . var_export($failed, true) . '); fclose($h); touch(' . var_export($closed, true) . '); echo json_encode($seen);');
        $this->awaitReady($holder);
        $writer = $this->startPhp('$GLOBALS[\'renames\'] = []; $GLOBALS[\'failed\'] = ' . var_export($failed, true)
            . '; $GLOBALS[\'closed\'] = ' . var_export($closed, true) . ";\n"
            . 'require ' . var_export($recorder, true) . ";\n"
            . 'echo json_encode([$storage->save(' . var_export($this->testKey, true) . ", 'new'), \$GLOBALS['renames']]);");

        [$saved, $renames] = $this->finishPhp($writer);
        $this->assertTrue($this->finishPhp($holder), 'the reader held the file until a rename had failed');
        $this->assertTrue($saved);
        $this->assertFalse($renames[0], 'the first rename met the open file');
        $this->assertSame([true], array_slice($renames, -1), 'a later rename succeeded');
        $this->assertSame('new', $this->object->fetch($this->testKey));
    }

    /**
     * Key names that differ only in case name one key file, and one lock file, where file
     * names ignore case: a call made from $isIntact for the other spelling runs at once
     * instead of waiting for the lock its own process holds
     */
    public function testANestedCallForAnotherCaseOfTheKeyDoesNotWaitForItsOwnLock()
    {
        if ('\\' !== DIRECTORY_SEPARATOR) {
            $this->markTestSkipped('only Windows file names ignore case here');
        }
        $this->assertTrue($this->object->save('Case-Key', 'old'));
        if (!file_exists($this->keyFile('case-key'))) {
            // A folder can be set to tell cases apart (fsutil setCaseSensitiveInfo).
            $this->markTestSkipped('file names in the storage folder tell cases apart');
        }
        $result = $this->finishPhp($this->startPhp(<<<'PHP'
            $nested = null;
            $replaced = $storage->replaceIfDamaged('Case-Key', 'new', static function () use ($storage, &$nested): bool {
                $nested = $storage->replaceIfDamaged('case-key', 'other');

                return true;
            });
            echo json_encode([$replaced, $nested]);
            PHP), 15.0);

        $this->assertSame([false, false], $result, 'the key is intact, and its other spelling exists');
        $this->assertSame('old', $this->object->fetch('Case-Key'));
    }

    /**
     * save() with usleep() disabled: a failed rename is not tried again, as there is no
     * pause to wait with, and save() returns false instead of ending with an Error
     */
    public function testSaveWithoutUsleepTriesARenameOnce()
    {
        $this->assertTrue($this->object->save($this->testKey, 'old'));
        $recorder = $this->renameRecorder(true);
        $result = $this->finishPhp($this->startPhp('$GLOBALS[\'renames\'] = []; require ' . var_export($recorder, true) . ";\n"
            . 'set_error_handler(static fn (): bool => true);' . "\n"
            . 'echo json_encode([$storage->save(' . var_export($this->testKey, true) . ", 'new'), \$GLOBALS['renames']]);",
            ['-d', 'disable_functions=usleep']));

        $this->assertSame([false, [false]], $result);
        $this->assertSame('old', $this->object->fetch($this->testKey));
    }

    /**
     * Write a file that defines Xmf\Key\rename(), which FileStorage finds before the global
     * function: it records each attempt in $GLOBALS['renames'] and, with $fail, fails every
     * attempt without renaming
     *
     * @return string the file, for the child to require
     */
    private function renameRecorder(bool $fail): string
    {
        $recorder = $this->storageRoot . '/rename-recorder-' . ($fail ? 'failing' : 'passing') . '.php';
        file_put_contents($recorder, "<?php\nnamespace Xmf\\Key;\n\n"
            . "function rename(string \$from, string \$to): bool\n{\n"
            . '    $renamed = ' . ($fail ? 'false' : '\\rename($from, $to)') . ";\n"
            . "    \$GLOBALS['renames'][] = \$renamed;\n\n    return \$renamed;\n}\n");

        return $recorder;
    }

    /** saveIfAbsent() without hard links renames once, and does not try again. */
    public function testSaveIfAbsentDoesNotRetryARename()
    {
        $this->assertTheCreatorRenamesOnce();
    }

    /** saveIfAbsent() renames once over a link to no file, and does not try again. */
    public function testReplacingALinkToNoFileDoesNotRetry()
    {
        $this->symlinkOrSkip($this->storageDir . '/nowhere.php', $this->keyFile());
        $this->assertTheCreatorRenamesOnce();
    }

    /**
     * Make a creator's rename fail, and check that it gives up at once
     *
     * The test holds the key's lock; a creator without hard links writes its staging
     * file and waits for the lock; the test removes that file and frees the lock, so
     * the creator's one rename fails. The child counts its renames through a recorder, so
     * a creator that tried again, as save() does on Windows, shows two attempts or more.
     * Only Windows retries at all, so elsewhere this cannot fail.
     */
    private function assertTheCreatorRenamesOnce(): void
    {
        $recorder = $this->renameRecorder(false);
        $lock = $this->holdLock();
        try {
            $child = $this->startPhp('$GLOBALS[\'renames\'] = []; require ' . var_export($recorder, true) . ";\n" . <<<'PHP'
                $w = [];
                set_error_handler(static function (int $l, string $m) use (&$w): bool { $w[] = $m; return true; });
                $stored = $storage->saveIfAbsent('x-safety-key', 'data');
                echo json_encode([$stored, $GLOBALS['renames'], $w]);
                PHP, ['-d', 'disable_functions=link']);
            $staged = $this->awaitStaging(1);
            $this->assertCount(1, $staged, 'the creator waits for the lock with its staging file written');
            $this->assertTrue(unlink($this->storageDir . '/' . $staged[0]), 'cannot remove the staging file');
        } finally {
            $this->releaseLock($lock);
        }
        [$stored, $renames, $warnings] = $this->finishPhp($child);

        $this->assertFalse($stored);
        $this->assertSame([false], $renames, 'the creator renamed once and did not try again');
        $this->assertSame(['Failed to write the key file for: x-safety-key'], $warnings);
        $this->assertFalse(file_exists($this->keyFile()));
    }
}
