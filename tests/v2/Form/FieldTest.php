<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\Field\Checkbox;
use Xmf\Form\Field\Number;
use Xmf\Form\Field\Select;
use Xmf\Form\Field\Text;
use Xmf\Form\Field\Textarea;
use Xmf\Form\FieldInterface;

final class FieldTest extends TestCase
{
    // --- Text ---

    public function testTextDefaults(): void
    {
        $field = new Text('title', 'Post Title');

        self::assertSame('title', $field->getName());
        self::assertSame('Post Title', $field->getLabel());
        self::assertSame('text', $field->getType());
        self::assertFalse($field->isRequired());
        self::assertSame('', $field->getDefault());
        self::assertSame(255, $field->getMaxLength());
        self::assertSame('', $field->getPlaceholder());
    }

    public function testTextCustom(): void
    {
        $field = new Text('title', 'Title', required: true, default: 'New', maxLength: 100, placeholder: 'Enter...');

        self::assertTrue($field->isRequired());
        self::assertSame('New', $field->getDefault());
        self::assertSame(100, $field->getMaxLength());
        self::assertSame('Enter...', $field->getPlaceholder());
    }

    public function testTextToArray(): void
    {
        $field = new Text('title', 'Title');
        $arr = $field->toArray();

        self::assertSame('title', $arr['name']);
        self::assertSame('text', $arr['type']);
        self::assertArrayHasKey('maxLength', $arr);
    }

    public function testTextImplementsInterface(): void
    {
        $field = new Text('x', 'X');
        self::assertInstanceOf(FieldInterface::class, $field);
    }

    // --- Textarea ---

    public function testTextareaDefaults(): void
    {
        $field = new Textarea('body', 'Content');

        self::assertSame('body', $field->getName());
        self::assertSame('textarea', $field->getType());
        self::assertSame(5, $field->getRows());
        self::assertSame(60, $field->getCols());
    }

    public function testTextareaCustom(): void
    {
        $field = new Textarea('body', 'Content', required: true, rows: 10, cols: 80);

        self::assertTrue($field->isRequired());
        self::assertSame(10, $field->getRows());
        self::assertSame(80, $field->getCols());
    }

    public function testTextareaToArray(): void
    {
        $field = new Textarea('body', 'Content');
        $arr = $field->toArray();

        self::assertSame('textarea', $arr['type']);
        self::assertSame(5, $arr['rows']);
    }

    // --- Select ---

    public function testSelectDefaults(): void
    {
        $options = ['draft' => 'Draft', 'published' => 'Published'];
        $field = new Select('status', 'Status', options: $options);

        self::assertSame('status', $field->getName());
        self::assertSame('select', $field->getType());
        self::assertSame($options, $field->getOptions());
        self::assertSame('', $field->getDefault());
    }

    public function testSelectRequired(): void
    {
        $field = new Select('cat', 'Category', required: true, default: '1');

        self::assertTrue($field->isRequired());
        self::assertSame('1', $field->getDefault());
    }

    public function testSelectToArray(): void
    {
        $field = new Select('status', 'Status', options: ['a' => 'A']);
        $arr = $field->toArray();

        self::assertSame('select', $arr['type']);
        self::assertSame(['a' => 'A'], $arr['options']);
    }

    // --- Number ---

    public function testNumberDefaults(): void
    {
        $field = new Number('weight', 'Display Order');

        self::assertSame('weight', $field->getName());
        self::assertSame('number', $field->getType());
        self::assertSame(0, $field->getDefault());
        self::assertNull($field->getMin());
        self::assertNull($field->getMax());
        self::assertSame(1, $field->getStep());
    }

    public function testNumberCustom(): void
    {
        $field = new Number('price', 'Price', min: 0.01, max: 99999.99, step: 0.01, default: 10.0);

        self::assertSame(0.01, $field->getMin());
        self::assertSame(99999.99, $field->getMax());
        self::assertSame(0.01, $field->getStep());
        self::assertSame(10.0, $field->getDefault());
    }

    public function testNumberToArray(): void
    {
        $field = new Number('weight', 'Order', min: 0, max: 100);
        $arr = $field->toArray();

        self::assertSame('number', $arr['type']);
        self::assertSame(0, $arr['min']);
        self::assertSame(100, $arr['max']);
    }

    // --- Checkbox ---

    public function testCheckboxDefaults(): void
    {
        $field = new Checkbox('published', 'Published');

        self::assertSame('published', $field->getName());
        self::assertSame('checkbox', $field->getType());
        self::assertFalse($field->getDefault());
        self::assertFalse($field->isRequired());
    }

    public function testCheckboxTrue(): void
    {
        $field = new Checkbox('active', 'Active', default: true);

        self::assertTrue($field->getDefault());
    }

    public function testCheckboxToArray(): void
    {
        $field = new Checkbox('published', 'Published', default: true);
        $arr = $field->toArray();

        self::assertSame('checkbox', $arr['type']);
        self::assertTrue($arr['default']);
    }
}
