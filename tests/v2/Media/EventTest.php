<?php

declare(strict_types=1);

namespace Xmf\Test\Media;

use PHPUnit\Framework\TestCase;
use Xmf\Media\Event\MediaDeleted;
use Xmf\Media\Event\MediaUploaded;
use Xmf\Media\Event\ThumbnailGenerated;

final class EventTest extends TestCase
{
    public function testMediaUploadedProperties(): void
    {
        $event = new MediaUploaded(
            mediaId: 42,
            originalName: 'photo.jpg',
            mimeType: 'image/jpeg',
            size: 54321,
            createdBy: 7,
        );

        $this->assertSame(42, $event->mediaId);
        $this->assertSame('photo.jpg', $event->originalName);
        $this->assertSame('image/jpeg', $event->mimeType);
        $this->assertSame(54321, $event->size);
        $this->assertSame(7, $event->createdBy);
    }

    public function testMediaDeletedProperties(): void
    {
        $event = new MediaDeleted(
            mediaId: 10,
            path: 'articles/abc.jpg',
            disk: 'local',
        );

        $this->assertSame(10, $event->mediaId);
        $this->assertSame('articles/abc.jpg', $event->path);
        $this->assertSame('local', $event->disk);
    }

    public function testThumbnailGeneratedProperties(): void
    {
        $event = new ThumbnailGenerated(
            mediaId: 10,
            thumbnailPath: 'thumbs/10_150x150.jpg',
            width: 150,
            height: 112,
        );

        $this->assertSame(10, $event->mediaId);
        $this->assertSame('thumbs/10_150x150.jpg', $event->thumbnailPath);
        $this->assertSame(150, $event->width);
        $this->assertSame(112, $event->height);
    }

    public function testMediaUploadedIsReadonly(): void
    {
        $event = new MediaUploaded(1, 'a.jpg', 'image/jpeg', 100, 1);
        $reflection = new \ReflectionClass($event);
        $this->assertTrue($reflection->isReadOnly());
        $this->assertTrue($reflection->isFinal());
    }

    public function testMediaDeletedIsReadonly(): void
    {
        $event = new MediaDeleted(1, 'x.jpg', 'local');
        $reflection = new \ReflectionClass($event);
        $this->assertTrue($reflection->isReadOnly());
        $this->assertTrue($reflection->isFinal());
    }

    public function testThumbnailGeneratedIsReadonly(): void
    {
        $event = new ThumbnailGenerated(1, 'thumbs/1_100x100.jpg', 100, 100);
        $reflection = new \ReflectionClass($event);
        $this->assertTrue($reflection->isReadOnly());
        $this->assertTrue($reflection->isFinal());
    }
}
