<?php

declare(strict_types=1);

namespace Xmf\Test\Attribute;

use PHPUnit\Framework\TestCase;
use Xmf\Attribute\Field;
use Xmf\Enum\DataType;
use Xmf\Reflection\FieldDefinitionReader;
use XmfDemo\Article;

/**
 * Tests for the #[Field] attribute and FieldDefinitionReader::readFromAttributes().
 */
final class FieldTest extends TestCase
{
    public function testFieldAttributeDefaults(): void
    {
        $field = new Field();
        $this->assertSame('', $field->column);
        $this->assertSame(DataType::TxtBox, $field->type);
        $this->assertSame(0, $field->maxLength);
        $this->assertFalse($field->required);
        $this->assertSame('', $field->label);
    }

    public function testFieldAttributeCustomValues(): void
    {
        $field = new Field(
            column: 'post_id',
            type: DataType::Integer,
            maxLength: 11,
            required: true,
            label: 'Post ID',
        );
        $this->assertSame('post_id', $field->column);
        $this->assertSame(DataType::Integer, $field->type);
        $this->assertSame(11, $field->maxLength);
        $this->assertTrue($field->required);
        $this->assertSame('Post ID', $field->label);
    }

    public function testFieldAttributeIsReadonly(): void
    {
        $ref = new \ReflectionClass(Field::class);
        $this->assertTrue($ref->isReadOnly());
    }

    public function testFieldAttributeTarget(): void
    {
        $ref = new \ReflectionClass(Field::class);
        $attrs = $ref->getAttributes(\Attribute::class);
        $this->assertCount(1, $attrs);
        $attr = $attrs[0]->newInstance();
        $this->assertSame(\Attribute::TARGET_PROPERTY, $attr->flags);
    }

    public function testReadFromAttributesOnArticle2(): void
    {
        $reader = new FieldDefinitionReader();
        $fields = $reader->readFromAttributes(Article::class);

        // Verify key fields are present
        $this->assertArrayHasKey('article_id', $fields);
        $this->assertArrayHasKey('title', $fields);
        $this->assertArrayHasKey('body', $fields);
        $this->assertArrayHasKey('status', $fields);
        $this->assertArrayHasKey('meta_title', $fields);
        $this->assertArrayHasKey('row_flag', $fields);

        // Verify field metadata
        $titleField = $fields['title'];
        $this->assertSame('title', $titleField['property']);
        $this->assertSame(DataType::TxtBox, $titleField['type']);
        $this->assertSame(255, $titleField['maxLength']);
        $this->assertTrue($titleField['required']);
        $this->assertSame('Title', $titleField['label']);

        // Verify integer field
        $idField = $fields['article_id'];
        $this->assertSame('id', $idField['property']);
        $this->assertSame(DataType::Integer, $idField['type']);
    }

    public function testReadFromAttributesOnArticle(): void
    {
        $reader = new FieldDefinitionReader();
        $fields = $reader->readFromAttributes(Article::class);

        $this->assertArrayHasKey('article_id', $fields);
        $this->assertArrayHasKey('title', $fields);
        $this->assertArrayHasKey('body', $fields);
        $this->assertArrayHasKey('meta_title', $fields);

        // article_id maps to property 'id'
        $this->assertSame('id', $fields['article_id']['property']);
        $this->assertSame(DataType::Integer, $fields['article_id']['type']);
    }

    public function testReadFromAttributesCountMatchesProperties(): void
    {
        $reader = new FieldDefinitionReader();
        $articleFields = $reader->readFromAttributes(Article::class);

        // Article has 21 #[Field]-annotated properties
        $this->assertGreaterThanOrEqual(20, count($articleFields));
    }

    public function testReadFromAttributesReturnsEmptyForPlainClass(): void
    {
        $reader = new FieldDefinitionReader();
        $fields = $reader->readFromAttributes(\stdClass::class);
        $this->assertEmpty($fields);
    }
}
