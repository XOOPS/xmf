<?php

declare(strict_types=1);

namespace Xmf\Test\Taxonomy;

use PHPUnit\Framework\TestCase;
use Xmf\Taxonomy\Vocabulary;

final class VocabularyTest extends TestCase
{
    public function testConstruction(): void
    {
        $vocab = new Vocabulary(
            id: 1,
            name: 'tags',
            label: 'Tags',
            module: 'xmfblog',
            hierarchical: false,
            description: 'Blog tags',
            createdAt: 1709600000,
        );

        self::assertSame(1, $vocab->id);
        self::assertSame('tags', $vocab->name);
        self::assertSame('Tags', $vocab->label);
        self::assertSame('xmfblog', $vocab->module);
        self::assertFalse($vocab->hierarchical);
        self::assertSame('Blog tags', $vocab->description);
        self::assertSame(1709600000, $vocab->createdAt);
    }

    public function testDefaults(): void
    {
        $vocab = new Vocabulary(id: 0, name: 'tags', label: 'Tags');

        self::assertSame('', $vocab->module);
        self::assertFalse($vocab->hierarchical);
        self::assertSame('', $vocab->description);
        self::assertSame(0, $vocab->createdAt);
    }

    public function testEmptyNameThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Vocabulary name must not be empty');
        new Vocabulary(id: 0, name: '', label: 'Tags');
    }

    public function testEmptyLabelThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Vocabulary label must not be empty');
        new Vocabulary(id: 0, name: 'tags', label: '');
    }

    public function testIsReadonly(): void
    {
        $vocab = new Vocabulary(id: 1, name: 'tags', label: 'Tags');
        $ref = new \ReflectionClass($vocab);

        self::assertTrue($ref->isReadOnly());
        self::assertTrue($ref->isFinal());
    }
}
