<?php
namespace Xmf\Test\Key;

use Xmf\Key\ArrayStorage;
use Xmf\Key\Basic;
use Xmf\Key\FileStorage;
use Xmf\Key\StorageInterface;

class BasicTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var StorageInterface
     */
    protected $storage;

    /**
     * @var Basic
     */
    protected $object;

    /**
     * Sets up the fixture, for example, opens a network connection.
     * This method is called before a test is executed.
     */
    protected function setUp(): void
    {
        $this->storage = new ArrayStorage();
        $this->object = new Basic($this->storage, 'test');
    }

    /**
     * Tears down the fixture, for example, closes a network connection.
     * This method is called after a test is executed.
     */
    protected function tearDown(): void
    {
    }

    public function testGetSigning()
    {
        $actual = $this->object->getSigning();
        $this->assertEmpty($actual);
        $actual = $this->object->create();
        $this->assertTrue($actual);
        $actual = $this->object->getSigning();
        $this->assertTrue(is_string($actual));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{128}$/', $actual);
    }

    public function testGetVerifying()
    {
        $actual = $this->object->getVerifying();
        $this->assertEmpty($actual);
        $actual = $this->object->create();
        $this->assertTrue($actual);
        $actual = $this->object->getVerifying();
        $this->assertTrue(is_string($actual));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{128}$/', $actual);
    }

    public function testCreate()
    {
        $actual = $this->object->create();
        $this->assertTrue($actual);

        $actual = $this->object->create();
        $this->assertFalse($actual);
    }

    /**
     * Run a test against a key kept in a private directory, removed afterwards.
     *
     * @param callable(string):void $test receives the directory
     */
    private function withKeyDirectory(callable $test): void
    {
        $dir = sys_get_temp_dir() . '/xmf-basic-' . bin2hex(random_bytes(8));
        if (!mkdir($dir, 0700)) {
            $this->fail('cannot create private test directory');
        }
        try {
            $test($dir);
        } finally {
            foreach (array_diff((array) scandir($dir), ['.', '..']) as $file) {
                unlink($dir . '/' . $file);
            }
            rmdir($dir);
        }
    }

    public function testCreateOnFileStorageStoresOneKey()
    {
        $this->withKeyDirectory(function (string $dir): void {
            $key = new Basic(new FileStorage($dir, 'fubar'), 'test');

            $this->assertTrue($key->create());
            $created = $key->getSigning();
            $this->assertMatchesRegularExpression('/^[0-9a-f]{128}$/', $created);

            $this->assertFalse($key->create());
            $this->assertSame($created, $key->getSigning());
            $this->assertSame(['fubar-key-test.php'], array_values(array_diff((array) scandir($dir), ['.', '..'])));
        });
    }

    /**
     * A storage that extends FileStorage may do more in save() (encrypt the
     * key, for one), so create() must keep going through it.
     */
    public function testCreateGoesThroughTheSaveOfAStorageSubclass()
    {
        $this->withKeyDirectory(function (string $dir): void {
            $storage = new class ($dir, 'fubar') extends FileStorage {
                /** @var int */
                public $saves = 0;

                public function save($name, $data)
                {
                    ++$this->saves;

                    return parent::save($name, $data);
                }
            };
            $key = new Basic($storage, 'test');

            $this->assertTrue($key->create());
            $this->assertSame(1, $storage->saves);
            $this->assertFalse($key->create());
            $this->assertSame(1, $storage->saves);
        });
    }

    /**
     * Several requests can find no key at the same moment. Each makes its own
     * key; one is stored and the others are told theirs was not.
     */
    public function testOnlyOneOfSeveralConcurrentCreatorsStoresItsKey()
    {
        if (!function_exists('proc_open')) {
            $this->markTestSkipped('proc_open() is not available');
        }
        $this->withKeyDirectory(function (string $dir): void {
            // Without hard links the storage cannot refuse a second creator.
            touch($dir . '/probe');
            $linked = function_exists('link') && @link($dir . '/probe', $dir . '/probe-link');
            @unlink($dir . '/probe-link');
            unlink($dir . '/probe');
            if (!$linked) {
                $this->markTestSkipped('hard links are not available here');
            }
            $signals = $dir . '-signals';
            if (!mkdir($signals, 0700)) {
                $this->fail('cannot create private test directory');
            }

            // Each worker reports that it is ready, then spins until it is released.
            $worker = 'require $argv[1];'
                . '$key = new \Xmf\Key\Basic(new \Xmf\Key\FileStorage($argv[2], "fubar"), "test");'
                . 'touch($argv[3]);'
                . '$until = microtime(true) + 30;'
                . 'while (!file_exists($argv[4])) { if (microtime(true) > $until) { echo "timeout"; exit(1); } }'
                . 'echo $key->create() ? "won" : "lost";';
            $autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
            $workers = 8;
            $processes = [];
            $pipes = [];
            try {
                for ($i = 0; $i < $workers; ++$i) {
                    $command = [PHP_BINARY, '-r', $worker, '--', $autoload, $dir, $signals . '/ready-' . $i, $signals . '/go'];
                    $process = proc_open($command, [1 => ['pipe', 'w']], $pipes[$i]);
                    if (!is_resource($process)) {
                        $this->fail('cannot start a worker process');
                    }
                    $processes[$i] = $process;
                }
                $until = microtime(true) + 30;
                while (count((array) glob($signals . '/ready-*')) < $workers) {
                    if (microtime(true) > $until) {
                        $this->fail('the workers did not get ready in time');
                    }
                    usleep(1000);
                }
                touch($signals . '/go');

                $results = [];
                foreach ($processes as $i => $process) {
                    $results[$i] = (string) stream_get_contents($pipes[$i][1]);
                }
            } finally {
                foreach ($processes as $i => $process) {
                    fclose($pipes[$i][1]);
                    proc_terminate($process);
                    proc_close($process);
                }
                foreach ((array) glob($signals . '/*') as $file) {
                    unlink((string) $file);
                }
                rmdir($signals);
            }

            $this->assertSame([], array_diff($results, ['won', 'lost']), 'every worker ran to its result');
            $this->assertCount(1, array_keys($results, 'won', true), 'exactly one creator stores its key');
            $this->assertSame(['fubar-key-test.php'], array_values(array_diff((array) scandir($dir), ['.', '..'])));
            $key = new Basic(new FileStorage($dir, 'fubar'), 'test');
            $this->assertMatchesRegularExpression('/^[0-9a-f]{128}$/', $key->getSigning());
        });
    }

    public function testADamagedKeyFileGivesNoKey()
    {
        $this->withKeyDirectory(function (string $dir): void {
            // What an interrupted write leaves behind: PHP's include returns int 1 for it.
            touch($dir . '/fubar-key-test.php');
            $key = new Basic(new FileStorage($dir, 'fubar'), 'test');

            $this->assertSame('', $key->getSigning());
            $this->assertSame('', $key->getVerifying());
        });
    }

    public function testKill()
    {
        $actual = $this->object->create();
        $this->assertTrue($actual);

        $this->assertTrue($this->storage->exists('test'));

        $actual = $this->object->kill();
        $this->assertTrue($actual);

        $this->assertFalse($this->storage->exists('test'));
    }
}
