<?php

declare(strict_types=1);

namespace Xmf\Test\Media;

use PHPUnit\Framework\TestCase;
use Xmf\Media\MediaItem;

final class MediaItemTest extends TestCase
{
    private function makeItem(array $overrides = []): MediaItem
    {
        $defaults = [
            'id' => 1,
            'filename' => 'abc123.jpg',
            'originalName' => 'photo.jpg',
            'mimeType' => 'image/jpeg',
            'size' => 12345,
            'width' => 800,
            'height' => 600,
            'disk' => 'local',
            'path' => 'articles/abc123.jpg',
            'createdBy' => 5,
            'createdAt' => 1700000000,
        ];

        $data = array_merge($defaults, $overrides);

        return new MediaItem(...$data);
    }

    public function testConstructionAndProperties(): void
    {
        $item = $this->makeItem();

        $this->assertSame(1, $item->id);
        $this->assertSame('abc123.jpg', $item->filename);
        $this->assertSame('photo.jpg', $item->originalName);
        $this->assertSame('image/jpeg', $item->mimeType);
        $this->assertSame(12345, $item->size);
        $this->assertSame(800, $item->width);
        $this->assertSame(600, $item->height);
        $this->assertSame('local', $item->disk);
        $this->assertSame('articles/abc123.jpg', $item->path);
        $this->assertSame(5, $item->createdBy);
        $this->assertSame(1700000000, $item->createdAt);
    }

    public function testIsImageReturnsTrueForImages(): void
    {
        $this->assertTrue($this->makeItem(['mimeType' => 'image/jpeg'])->isImage());
        $this->assertTrue($this->makeItem(['mimeType' => 'image/png'])->isImage());
        $this->assertTrue($this->makeItem(['mimeType' => 'image/gif'])->isImage());
        $this->assertTrue($this->makeItem(['mimeType' => 'image/webp'])->isImage());
    }

    public function testIsImageReturnsFalseForNonImages(): void
    {
        $this->assertFalse($this->makeItem(['mimeType' => 'application/pdf'])->isImage());
        $this->assertFalse($this->makeItem(['mimeType' => 'text/plain'])->isImage());
        $this->assertFalse($this->makeItem(['mimeType' => 'video/mp4'])->isImage());
    }

    public function testJsonSerializeReturnsAllProperties(): void
    {
        $item = $this->makeItem();
        $json = $item->jsonSerialize();

        $this->assertSame(1, $json['id']);
        $this->assertSame('abc123.jpg', $json['filename']);
        $this->assertSame('photo.jpg', $json['originalName']);
        $this->assertSame('image/jpeg', $json['mimeType']);
        $this->assertSame(12345, $json['size']);
        $this->assertSame(800, $json['width']);
        $this->assertSame(600, $json['height']);
        $this->assertSame('local', $json['disk']);
        $this->assertSame('articles/abc123.jpg', $json['path']);
        $this->assertSame(5, $json['createdBy']);
        $this->assertSame(1700000000, $json['createdAt']);
    }

    public function testJsonEncodeProducesValidJson(): void
    {
        $item = $this->makeItem();
        $encoded = json_encode($item);

        $this->assertIsString($encoded);
        $decoded = json_decode($encoded, true);
        $this->assertIsArray($decoded);
        $this->assertSame(1, $decoded['id']);
    }

    public function testZeroDimensionsForNonImage(): void
    {
        $item = $this->makeItem([
            'mimeType' => 'application/pdf',
            'width' => 0,
            'height' => 0,
        ]);

        $this->assertSame(0, $item->width);
        $this->assertSame(0, $item->height);
        $this->assertFalse($item->isImage());
    }

    public function testZeroIdForUnsavedItem(): void
    {
        $item = $this->makeItem(['id' => 0]);
        $this->assertSame(0, $item->id);
    }

    public function testEmptyPathAllowed(): void
    {
        $item = $this->makeItem(['path' => '']);
        $this->assertSame('', $item->path);
    }
}
