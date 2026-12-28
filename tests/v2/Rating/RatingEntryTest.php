<?php

declare(strict_types=1);

namespace Xmf\Test\Rating;

use PHPUnit\Framework\TestCase;
use Xmf\Enum\RatingStyle;
use Xmf\ValueObject\RatingEntry;

final class RatingEntryTest extends TestCase
{
    public function testConstruction(): void
    {
        $entry = new RatingEntry(
            module: 'xmfportal',
            entityType: 'page',
            entityId: 42,
            uid: 5,
            value: '+1',
            style: RatingStyle::ThumbsUpDown,
        );

        self::assertSame('xmfportal', $entry->module);
        self::assertSame('page', $entry->entityType);
        self::assertSame(42, $entry->entityId);
        self::assertSame(5, $entry->uid);
        self::assertSame('+1', $entry->value);
        self::assertSame(RatingStyle::ThumbsUpDown, $entry->style);
    }

    public function testJsonSerialize(): void
    {
        $entry = new RatingEntry('mod', 'post', 1, 2, '5', RatingStyle::Stars5);
        $json = json_encode($entry, JSON_THROW_ON_ERROR);
        /** @var array<string, mixed> $data */
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('mod', $data['module']);
        self::assertSame('post', $data['entityType']);
        self::assertSame(1, $data['entityId']);
        self::assertSame(2, $data['uid']);
        self::assertSame('5', $data['value']);
        self::assertSame('stars', $data['style']);
    }

    public function testStringable(): void
    {
        $entry = new RatingEntry('mod', 'post', 1, 2, '5', RatingStyle::Stars5);
        self::assertSame('5', (string) $entry);
    }
}
