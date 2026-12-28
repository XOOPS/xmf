<?php

declare(strict_types=1);

namespace Xmf\Test\Media;

use PHPUnit\Framework\TestCase;
use Xmf\Media\LocalStorageAdapter;

final class StorageAdapterTest extends TestCase
{
    private string $tempDir;
    private LocalStorageAdapter $adapter;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/xmf_storage_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0755, true);
        $this->adapter = new LocalStorageAdapter($this->tempDir, 'https://example.com/uploads');
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempDir);
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDir($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function testPutCreatesFileWithStringContent(): void
    {
        $result = $this->adapter->put('test.txt', 'hello world');

        $this->assertTrue($result);
        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . 'test.txt');
        $this->assertSame('hello world', file_get_contents($this->tempDir . DIRECTORY_SEPARATOR . 'test.txt'));
    }

    public function testPutCreatesSubdirectories(): void
    {
        $result = $this->adapter->put('sub/dir/test.txt', 'nested');

        $this->assertTrue($result);
        $this->assertFileExists($this->tempDir . DIRECTORY_SEPARATOR . 'sub' . DIRECTORY_SEPARATOR . 'dir' . DIRECTORY_SEPARATOR . 'test.txt');
    }

    public function testPutWithStreamResource(): void
    {
        $stream = fopen('php://memory', 'r+');
        $this->assertNotFalse($stream);
        fwrite($stream, 'stream content');
        rewind($stream);

        $result = $this->adapter->put('stream.txt', $stream);
        fclose($stream);

        $this->assertTrue($result);
        $this->assertSame('stream content', file_get_contents($this->tempDir . DIRECTORY_SEPARATOR . 'stream.txt'));
    }

    public function testGetReturnsFileContent(): void
    {
        $this->adapter->put('read.txt', 'read me');

        $content = $this->adapter->get('read.txt');

        $this->assertSame('read me', $content);
    }

    public function testGetReturnsNullForMissingFile(): void
    {
        $this->assertNull($this->adapter->get('nonexistent.txt'));
    }

    public function testDeleteRemovesFile(): void
    {
        $this->adapter->put('delete_me.txt', 'bye');

        $result = $this->adapter->delete('delete_me.txt');

        $this->assertTrue($result);
        $this->assertFileDoesNotExist($this->tempDir . DIRECTORY_SEPARATOR . 'delete_me.txt');
    }

    public function testDeleteReturnsFalseForMissingFile(): void
    {
        $this->assertFalse($this->adapter->delete('nonexistent.txt'));
    }

    public function testExistsReturnsTrueForExistingFile(): void
    {
        $this->adapter->put('exists.txt', 'here');
        $this->assertTrue($this->adapter->exists('exists.txt'));
    }

    public function testExistsReturnsFalseForMissingFile(): void
    {
        $this->assertFalse($this->adapter->exists('missing.txt'));
    }

    public function testUrlReturnsPublicUrl(): void
    {
        $url = $this->adapter->url('articles/photo.jpg');
        $this->assertSame('https://example.com/uploads/articles/photo.jpg', $url);
    }

    public function testUrlNormalizesSlashes(): void
    {
        $adapter = new LocalStorageAdapter($this->tempDir, 'https://example.com/uploads/');
        $url = $adapter->url('/leading/slash.txt');
        $this->assertSame('https://example.com/uploads/leading/slash.txt', $url);
    }

    public function testPathReturnsAbsolutePath(): void
    {
        $path = $this->adapter->path('articles/photo.jpg');
        $expected = $this->tempDir . DIRECTORY_SEPARATOR . 'articles' . DIRECTORY_SEPARATOR . 'photo.jpg';
        $this->assertSame($expected, $path);
    }

    public function testSizeReturnsFileSize(): void
    {
        $this->adapter->put('sized.txt', 'hello');
        $this->assertSame(5, $this->adapter->size('sized.txt'));
    }

    public function testSizeReturnsNullForMissingFile(): void
    {
        $this->assertNull($this->adapter->size('missing.txt'));
    }
}
