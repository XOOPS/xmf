<?php

declare(strict_types=1);

namespace Xmf\Test\Repository;

use PHPUnit\Framework\TestCase;
use Xmf\Repository\EntityMapperInterface;

final class EntityMapperInterfaceTest extends TestCase
{
    public function testInterfaceExists(): void
    {
        $this->assertTrue(interface_exists(EntityMapperInterface::class));
    }

    public function testInterfaceHasRequiredMethods(): void
    {
        $ref = new \ReflectionClass(EntityMapperInterface::class);

        $this->assertTrue($ref->hasMethod('toDomain'));
        $this->assertTrue($ref->hasMethod('toDomainCollection'));
        $this->assertTrue($ref->hasMethod('toInsertData'));
        $this->assertTrue($ref->hasMethod('toUpdateData'));
    }

    public function testToDomainSignature(): void
    {
        $ref = new \ReflectionMethod(EntityMapperInterface::class, 'toDomain');
        $params = $ref->getParameters();

        $this->assertCount(1, $params);
        $this->assertSame('row', $params[0]->getName());
        $this->assertSame('array', $params[0]->getType()?->getName());
    }

    public function testToDomainCollectionSignature(): void
    {
        $ref = new \ReflectionMethod(EntityMapperInterface::class, 'toDomainCollection');
        $params = $ref->getParameters();

        $this->assertCount(1, $params);
        $this->assertSame('rows', $params[0]->getName());
        $this->assertSame('array', $params[0]->getType()?->getName());
    }

    public function testToInsertDataSignature(): void
    {
        $ref = new \ReflectionMethod(EntityMapperInterface::class, 'toInsertData');
        $params = $ref->getParameters();

        $this->assertCount(1, $params);
        $this->assertSame('entity', $params[0]->getName());
        $this->assertSame('object', $params[0]->getType()?->getName());
    }

    public function testToUpdateDataSignature(): void
    {
        $ref = new \ReflectionMethod(EntityMapperInterface::class, 'toUpdateData');
        $params = $ref->getParameters();

        $this->assertCount(1, $params);
        $this->assertSame('entity', $params[0]->getName());
        $this->assertSame('object', $params[0]->getType()?->getName());
    }

    public function testConcreteImplementation(): void
    {
        $mapper = new TestArticleMapper();

        // toDomain
        $entity = $mapper->toDomain(['id' => 1, 'title' => 'Hello']);
        $this->assertSame(1, $entity->id);
        $this->assertSame('Hello', $entity->title);

        // toDomainCollection
        $entities = $mapper->toDomainCollection([
            ['id' => 1, 'title' => 'A'],
            ['id' => 2, 'title' => 'B'],
        ]);
        $this->assertCount(2, $entities);
        $this->assertSame('A', $entities[0]->title);
        $this->assertSame('B', $entities[1]->title);

        // toInsertData
        $data = $mapper->toInsertData(new TestArticleDto(0, 'New'));
        $this->assertSame(['title' => 'New'], $data);

        // toUpdateData
        $data = $mapper->toUpdateData(new TestArticleDto(5, 'Updated'));
        $this->assertSame(['id' => 5, 'title' => 'Updated'], $data);
    }
}

// ----------------------------------------------------------------
// Test fixtures
// ----------------------------------------------------------------

/**
 * @internal Test DTO
 */
final readonly class TestArticleDto
{
    public function __construct(
        public int $id,
        public string $title,
    ) {
    }
}

/**
 * @internal Test mapper implementation
 * @implements EntityMapperInterface<TestArticleDto>
 */
final class TestArticleMapper implements EntityMapperInterface
{
    public function toDomain(array $row): object
    {
        return new TestArticleDto(
            id: (int) ($row['id'] ?? 0),
            title: (string) ($row['title'] ?? ''),
        );
    }

    public function toDomainCollection(array $rows): array
    {
        return array_map(fn(array $row): TestArticleDto => $this->toDomain($row), $rows);
    }

    public function toInsertData(object $entity): array
    {
        /** @var TestArticleDto $entity */
        return ['title' => $entity->title];
    }

    public function toUpdateData(object $entity): array
    {
        /** @var TestArticleDto $entity */
        return ['id' => $entity->id, 'title' => $entity->title];
    }
}
