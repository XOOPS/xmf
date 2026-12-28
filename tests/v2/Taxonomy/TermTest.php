<?php

declare(strict_types=1);

namespace Xmf\Test\Taxonomy;

use PHPUnit\Framework\TestCase;
use Xmf\Taxonomy\Term;

final class TermTest extends TestCase
{
    public function testConstruction(): void
    {
        $term = new Term(
            id: 5,
            taxonomyId: 1,
            parentId: 0,
            name: 'PHP',
            slug: 'php',
            description: 'PHP programming',
            weight: 10,
            count: 42,
        );

        self::assertSame(5, $term->id);
        self::assertSame(1, $term->taxonomyId);
        self::assertSame(0, $term->parentId);
        self::assertSame('PHP', $term->name);
        self::assertSame('php', $term->slug);
        self::assertSame('PHP programming', $term->description);
        self::assertSame(10, $term->weight);
        self::assertSame(42, $term->count);
    }

    public function testDefaults(): void
    {
        $term = new Term(id: 0, taxonomyId: 1);

        self::assertSame(0, $term->parentId);
        self::assertSame('', $term->name);
        self::assertSame('', $term->slug);
        self::assertSame('', $term->description);
        self::assertSame(0, $term->weight);
        self::assertSame(0, $term->count);
    }

    public function testIsReadonly(): void
    {
        $term = new Term(id: 1, taxonomyId: 1, name: 'PHP', slug: 'php');
        $ref = new \ReflectionClass($term);

        self::assertTrue($ref->isReadOnly());
        self::assertTrue($ref->isFinal());
    }
}
