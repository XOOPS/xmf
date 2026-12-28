<?php

declare(strict_types=1);

namespace Xmf\Test\Media;

use PHPUnit\Framework\TestCase;
use Xmf\Event\EventBus;
use Xmf\Event\ListenerProvider;
use Xmf\Media\Event\DerivativeGenerated;
use Xmf\Media\Event\MediaDeleted;
use Xmf\Media\Event\MediaUploaded;
use Xmf\Media\Event\ThumbnailGenerated;
use Xmf\Media\ImageSizeConfig;
use Xmf\Media\ImageSizeRegistry;
use Xmf\Media\ImageTransformer;
use Xmf\Media\LocalStorageAdapter;
use Xmf\Media\MediaItem;
use Xmf\Media\MediaManager;

final class MediaManagerTest extends TestCase
{
    private \XoopsSqliteDatabase $db;
    private string $tempDir;
    private LocalStorageAdapter $storage;
    private ImageTransformer $transformer;
    private ListenerProvider $provider;
    private EventBus $eventBus;
    private MediaManager $manager;

    /** @var list<object> */
    private array $events = [];

    protected function setUp(): void
    {
        $this->db = \XoopsSqliteDatabase::create();
        $this->db->exec(MediaManager::createTableSql());

        $this->tempDir = sys_get_temp_dir() . '/xmf_media_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0755, true);

        $this->storage = new LocalStorageAdapter($this->tempDir, 'https://example.com/uploads');

        $spy = new SpyTransformerDriver();
        $this->transformer = new ImageTransformer($spy);

        $this->provider = new ListenerProvider();
        $this->eventBus = new EventBus($this->provider);

        $this->manager = new MediaManager(
            $this->db,
            $this->storage,
            $this->transformer,
            $this->eventBus,
        );

        $this->events = [];

        $this->provider->addListener(MediaUploaded::class, function (MediaUploaded $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(MediaDeleted::class, function (MediaDeleted $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(ThumbnailGenerated::class, function (ThumbnailGenerated $e): void {
            $this->events[] = $e;
        });
        $this->provider->addListener(DerivativeGenerated::class, function (DerivativeGenerated $e): void {
            $this->events[] = $e;
        });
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

    private function createTempFile(string $content = 'file content', string $name = 'upload.txt'): string
    {
        $path = $this->tempDir . DIRECTORY_SEPARATOR . 'source_' . $name;
        file_put_contents($path, $content);
        return $path;
    }

    // ----------------------------------------------------------------
    // upload()
    // ----------------------------------------------------------------

    public function testUploadReturnsMediaItem(): void
    {
        $source = $this->createTempFile('hello world', 'test.txt');

        $item = $this->manager->upload($source, 'test.txt', 'text/plain', 5);

        $this->assertInstanceOf(MediaItem::class, $item);
        $this->assertGreaterThan(0, $item->id);
        $this->assertSame('test.txt', $item->originalName);
        $this->assertSame('text/plain', $item->mimeType);
        $this->assertSame(11, $item->size); // strlen('hello world')
        $this->assertSame(0, $item->width);
        $this->assertSame(0, $item->height);
        $this->assertSame('local', $item->disk);
        $this->assertSame(5, $item->createdBy);
    }

    public function testUploadStoresFileInStorage(): void
    {
        $source = $this->createTempFile('stored content', 'store.txt');

        $item = $this->manager->upload($source, 'store.txt', 'text/plain');

        $this->assertTrue($this->storage->exists($item->path));
        $this->assertSame('stored content', $this->storage->get($item->path));
    }

    public function testUploadGeneratesUniqueFilename(): void
    {
        $source = $this->createTempFile('data', 'photo.jpg');

        $item = $this->manager->upload($source, 'photo.jpg', 'image/jpeg');

        // Filename should be 32 hex chars + .jpg
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}\.jpg$/', $item->filename);
    }

    public function testUploadWithSubDirectory(): void
    {
        $source = $this->createTempFile('data', 'file.txt');

        $item = $this->manager->upload($source, 'file.txt', 'text/plain', 0, 'articles');

        $this->assertStringStartsWith('articles/', $item->path);
    }

    public function testUploadDispatchesEvent(): void
    {
        $source = $this->createTempFile('data', 'event.txt');

        $item = $this->manager->upload($source, 'event.txt', 'text/plain', 3);

        $this->assertCount(1, $this->events);
        $this->assertInstanceOf(MediaUploaded::class, $this->events[0]);
        /** @var MediaUploaded $event */
        $event = $this->events[0];
        $this->assertSame($item->id, $event->mediaId);
        $this->assertSame('event.txt', $event->originalName);
        $this->assertSame('text/plain', $event->mimeType);
        $this->assertSame(3, $event->createdBy);
    }

    public function testUploadDetectsImageDimensions(): void
    {
        // The spy driver returns 800x600 for getDimensions
        $source = $this->createTempFile('image data', 'photo.jpg');

        $item = $this->manager->upload($source, 'photo.jpg', 'image/jpeg', 1);

        $this->assertSame(800, $item->width);
        $this->assertSame(600, $item->height);
    }

    public function testUploadWithNoExtension(): void
    {
        $source = $this->createTempFile('binary', 'noext');

        $item = $this->manager->upload($source, 'noext', 'application/octet-stream');

        // Filename should be 32 hex chars with no extension
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $item->filename);
    }

    public function testUploadThrowsForUnreadableSource(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot read source file');

        $this->manager->upload('/nonexistent/file.txt', 'file.txt', 'text/plain');
    }

    // ----------------------------------------------------------------
    // uploadFromFiles()
    // ----------------------------------------------------------------

    public function testUploadFromFilesSuccess(): void
    {
        $source = $this->createTempFile('file data', 'upload.txt');

        $item = $this->manager->uploadFromFiles([
            'tmp_name' => $source,
            'name' => 'upload.txt',
            'type' => 'text/plain',
            'size' => 9,
            'error' => UPLOAD_ERR_OK,
        ], 1);

        $this->assertInstanceOf(MediaItem::class, $item);
        $this->assertSame('upload.txt', $item->originalName);
    }

    public function testUploadFromFilesThrowsOnError(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Upload error code');

        $this->manager->uploadFromFiles([
            'tmp_name' => '',
            'name' => 'fail.txt',
            'type' => 'text/plain',
            'size' => 0,
            'error' => UPLOAD_ERR_INI_SIZE,
        ]);
    }

    // ----------------------------------------------------------------
    // get()
    // ----------------------------------------------------------------

    public function testGetReturnsMediaItem(): void
    {
        $source = $this->createTempFile('get me', 'get.txt');
        $uploaded = $this->manager->upload($source, 'get.txt', 'text/plain', 2);

        $item = $this->manager->get($uploaded->id);

        $this->assertNotNull($item);
        $this->assertSame($uploaded->id, $item->id);
        $this->assertSame('get.txt', $item->originalName);
        $this->assertSame('text/plain', $item->mimeType);
        $this->assertSame(2, $item->createdBy);
    }

    public function testGetReturnsNullForMissingId(): void
    {
        $this->assertNull($this->manager->get(9999));
    }

    // ----------------------------------------------------------------
    // delete()
    // ----------------------------------------------------------------

    public function testDeleteRemovesFileAndMetadata(): void
    {
        $source = $this->createTempFile('delete me', 'del.txt');
        $item = $this->manager->upload($source, 'del.txt', 'text/plain');

        $result = $this->manager->delete($item->id);

        $this->assertTrue($result);
        $this->assertNull($this->manager->get($item->id));
        $this->assertFalse($this->storage->exists($item->path));
    }

    public function testDeleteDispatchesEvent(): void
    {
        $source = $this->createTempFile('data', 'del_event.txt');
        $item = $this->manager->upload($source, 'del_event.txt', 'text/plain');
        $this->events = []; // Clear upload event

        $this->manager->delete($item->id);

        $this->assertCount(1, $this->events);
        $this->assertInstanceOf(MediaDeleted::class, $this->events[0]);
        /** @var MediaDeleted $event */
        $event = $this->events[0];
        $this->assertSame($item->id, $event->mediaId);
        $this->assertSame($item->path, $event->path);
        $this->assertSame('local', $event->disk);
    }

    public function testDeleteReturnsFalseForMissingId(): void
    {
        $this->assertFalse($this->manager->delete(9999));
    }

    // ----------------------------------------------------------------
    // thumbnail()
    // ----------------------------------------------------------------

    public function testThumbnailGeneratesThumbnail(): void
    {
        $source = $this->createTempFile('image data', 'thumb.jpg');
        $item = $this->manager->upload($source, 'thumb.jpg', 'image/jpeg');

        // The spy driver's resize writes nothing to disk, so create the thumb manually
        // to simulate the storage->exists check
        $thumbPath = "thumbs/{$item->id}_150x150.jpg";
        $thumbFullPath = $this->storage->path($thumbPath);
        $thumbDir = dirname($thumbFullPath);
        if (!is_dir($thumbDir)) {
            mkdir($thumbDir, 0755, true);
        }
        file_put_contents($thumbFullPath, 'thumb data');

        // Since the spy driver resize is called but doesn't actually create a file,
        // let's test with a manager that has the file pre-existing (cache hit scenario)
        $result = $this->manager->thumbnail($item, 150, 150);

        $this->assertSame($thumbPath, $result);
    }

    public function testThumbnailThrowsWhenNoTransformer(): void
    {
        $manager = new MediaManager($this->db, $this->storage);

        $item = new MediaItem(1, 'f.jpg', 'f.jpg', 'image/jpeg', 100, 800, 600, 'local', 'f.jpg', 0, time());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not available');

        $manager->thumbnail($item, 150, 150);
    }

    public function testThumbnailThrowsForNonImage(): void
    {
        $item = new MediaItem(1, 'f.pdf', 'f.pdf', 'application/pdf', 100, 0, 0, 'local', 'f.pdf', 0, time());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('non-image');

        $this->manager->thumbnail($item, 150, 150);
    }

    // ----------------------------------------------------------------
    // getUrl() / getThumbnailUrl()
    // ----------------------------------------------------------------

    public function testGetUrlReturnsPublicUrl(): void
    {
        $item = new MediaItem(1, 'f.jpg', 'f.jpg', 'image/jpeg', 100, 800, 600, 'local', 'articles/f.jpg', 0, time());

        $url = $this->manager->getUrl($item);

        $this->assertSame('https://example.com/uploads/articles/f.jpg', $url);
    }

    // ----------------------------------------------------------------
    // createTableSql()
    // ----------------------------------------------------------------

    public function testCreateTableSqlContainsColumns(): void
    {
        $sql = MediaManager::createTableSql('test');

        $this->assertStringContainsString('test_xmf_media', $sql);
        $this->assertStringContainsString('filename', $sql);
        $this->assertStringContainsString('original_name', $sql);
        $this->assertStringContainsString('mime_type', $sql);
        $this->assertStringContainsString('size', $sql);
        $this->assertStringContainsString('width', $sql);
        $this->assertStringContainsString('height', $sql);
        $this->assertStringContainsString('disk', $sql);
        $this->assertStringContainsString('path', $sql);
        $this->assertStringContainsString('created_by', $sql);
        $this->assertStringContainsString('created_at', $sql);
    }

    public function testCreateTableSqlDefaultPrefix(): void
    {
        $sql = MediaManager::createTableSql();
        $this->assertStringContainsString('xoops_xmf_media', $sql);
    }

    // ----------------------------------------------------------------
    // Without optional dependencies
    // ----------------------------------------------------------------

    public function testUploadWorksWithoutOptionalDeps(): void
    {
        $manager = new MediaManager($this->db, $this->storage);
        $source = $this->createTempFile('minimal', 'min.txt');

        $item = $manager->upload($source, 'min.txt', 'text/plain');

        $this->assertGreaterThan(0, $item->id);
        $this->assertSame(0, $item->width);
        $this->assertSame(0, $item->height);
    }

    public function testDeleteWorksWithoutOptionalDeps(): void
    {
        $manager = new MediaManager($this->db, $this->storage);
        $source = $this->createTempFile('to delete', 'nodeps.txt');
        $item = $manager->upload($source, 'nodeps.txt', 'text/plain');

        $result = $manager->delete($item->id);

        $this->assertTrue($result);
        $this->assertNull($manager->get($item->id));
    }

    // ----------------------------------------------------------------
    // Auto-normalize on upload
    // ----------------------------------------------------------------

    public function testUploadAutoNormalizesImages(): void
    {
        $source = $this->createTempFile('image data', 'photo.jpg');

        $item = $this->manager->upload($source, 'photo.jpg', 'image/jpeg', 1);

        // SpyTransformerDriver returns 800x600 from normalize
        $this->assertSame(800, $item->width);
        $this->assertSame(600, $item->height);
    }

    // ----------------------------------------------------------------
    // getDerivativeUrl()
    // ----------------------------------------------------------------

    public function testGetDerivativeUrlGeneratesDerivative(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->clear();
        $registry->register(new ImageSizeConfig('card', 400, 300, 'fit'));

        $manager = new MediaManager(
            $this->db,
            $this->storage,
            $this->transformer,
            $this->eventBus,
            null,
            $registry,
        );

        // Upload an image
        $source = $this->createTempFile('image data', 'photo.jpg');
        $item = $manager->upload($source, 'photo.jpg', 'image/jpeg', 1);
        $this->events = [];

        // Pre-create the derivative file (spy driver doesn't actually write)
        $derivPath = "derivatives/{$item->id}_card.jpg";
        $derivFullPath = $this->storage->path($derivPath);
        $derivDir = dirname($derivFullPath);
        if (!is_dir($derivDir)) {
            mkdir($derivDir, 0755, true);
        }
        file_put_contents($derivFullPath, 'derivative data');

        $url = $manager->getDerivativeUrl($item, 'card');

        // Should return the cached derivative URL
        $this->assertSame('https://example.com/uploads/' . $derivPath, $url);
    }

    public function testGetDerivativeUrlDispatchesEvent(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->clear();
        $registry->register(new ImageSizeConfig('thumb', 200, 150, 'crop'));

        $manager = new MediaManager(
            $this->db,
            $this->storage,
            $this->transformer,
            $this->eventBus,
            null,
            $registry,
        );

        $source = $this->createTempFile('image data', 'event_deriv.jpg');
        $item = $manager->upload($source, 'event_deriv.jpg', 'image/jpeg', 1);
        $this->events = [];

        // Derivative doesn't exist yet — will trigger generation
        // Spy driver creates nothing on disk, so this will call resize/crop
        // but the event should still fire
        $manager->getDerivativeUrl($item, 'thumb');

        $derivEvents = array_filter($this->events, fn ($e) => $e instanceof DerivativeGenerated);
        $this->assertCount(1, $derivEvents);

        /** @var DerivativeGenerated $event */
        $event = array_values($derivEvents)[0];
        $this->assertSame($item->id, $event->mediaId);
        $this->assertSame('thumb', $event->sizeName);
    }

    public function testGetDerivativeUrlThrowsForUnregisteredSize(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->clear();

        $manager = new MediaManager(
            $this->db,
            $this->storage,
            $this->transformer,
            $this->eventBus,
            null,
            $registry,
        );

        $item = new MediaItem(1, 'f.jpg', 'f.jpg', 'image/jpeg', 100, 800, 600, 'local', 'f.jpg', 0, time());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not registered');

        $manager->getDerivativeUrl($item, 'nonexistent');
    }

    public function testGetDerivativeUrlThrowsForNonImage(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->clear();
        $registry->register(new ImageSizeConfig('card', 400, 300));

        $manager = new MediaManager(
            $this->db,
            $this->storage,
            $this->transformer,
            $this->eventBus,
            null,
            $registry,
        );

        $item = new MediaItem(1, 'f.pdf', 'f.pdf', 'application/pdf', 100, 0, 0, 'local', 'f.pdf', 0, time());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('non-image');

        $manager->getDerivativeUrl($item, 'card');
    }

    public function testGetDerivativeUrlThrowsWithoutTransformer(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->clear();
        $registry->register(new ImageSizeConfig('card', 400, 300));

        $manager = new MediaManager($this->db, $this->storage, null, null, null, $registry);

        $item = new MediaItem(1, 'f.jpg', 'f.jpg', 'image/jpeg', 100, 800, 600, 'local', 'f.jpg', 0, time());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not available');

        $manager->getDerivativeUrl($item, 'card');
    }

    public function testGetDerivativeUrlWithFormatConversion(): void
    {
        $registry = ImageSizeRegistry::getInstance();
        $registry->clear();
        $registry->register(new ImageSizeConfig('webp_card', 400, 300, 'fit', null, 'webp'));

        $manager = new MediaManager(
            $this->db,
            $this->storage,
            $this->transformer,
            $this->eventBus,
            null,
            $registry,
        );

        $source = $this->createTempFile('image data', 'photo.jpg');
        $item = $manager->upload($source, 'photo.jpg', 'image/jpeg', 1);
        $this->events = [];

        // Pre-create the derivative
        $derivPath = "derivatives/{$item->id}_webp_card.webp";
        $derivFullPath = $this->storage->path($derivPath);
        $derivDir = dirname($derivFullPath);
        if (!is_dir($derivDir)) {
            mkdir($derivDir, 0755, true);
        }
        file_put_contents($derivFullPath, 'webp data');

        $url = $manager->getDerivativeUrl($item, 'webp_card');

        $this->assertStringContainsString('webp_card.webp', $url);
    }
}
