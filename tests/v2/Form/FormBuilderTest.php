<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\Field\Checkbox;
use Xmf\Form\Field\Select;
use Xmf\Form\Field\Text;
use Xmf\Form\Field\Textarea;
use Xmf\Form\FormBuilder;

final class FormBuilderTest extends TestCase
{
    public function testConstruction(): void
    {
        $form = new FormBuilder('post_form', 'Edit Post', 'post.php');

        self::assertSame('post_form', $form->getName());
        self::assertSame('Edit Post', $form->getTitle());
        self::assertSame('post.php', $form->getAction());
        self::assertSame('POST', $form->getMethod());
    }

    public function testCustomMethod(): void
    {
        $form = new FormBuilder('search', 'Search', 'search.php', 'GET');

        self::assertSame('GET', $form->getMethod());
    }

    public function testAddAndGet(): void
    {
        $form = new FormBuilder('f', 'F', 'a.php');
        $field = new Text('title', 'Title');

        $result = $form->add($field);

        self::assertSame($form, $result); // fluent
        self::assertSame($field, $form->get('title'));
        self::assertTrue($form->has('title'));
        self::assertFalse($form->has('nonexistent'));
        self::assertNull($form->get('nonexistent'));
    }

    public function testFieldsInInsertionOrder(): void
    {
        $form = new FormBuilder('f', 'F', 'a.php');
        $form->add(new Text('title', 'Title'));
        $form->add(new Textarea('body', 'Body'));
        $form->add(new Select('status', 'Status'));

        $fields = $form->fields();

        self::assertCount(3, $fields);
        self::assertSame('title', $fields[0]->getName());
        self::assertSame('body', $fields[1]->getName());
        self::assertSame('status', $fields[2]->getName());
    }

    public function testRemoveField(): void
    {
        $form = new FormBuilder('f', 'F', 'a.php');
        $form->add(new Text('title', 'Title'));
        $form->add(new Textarea('body', 'Body'));

        $result = $form->remove('title');

        self::assertSame($form, $result); // fluent
        self::assertFalse($form->has('title'));
        self::assertCount(1, $form->fields());
        self::assertSame('body', $form->fields()[0]->getName());
    }

    public function testRemoveNonexistent(): void
    {
        $form = new FormBuilder('f', 'F', 'a.php');
        $form->add(new Text('title', 'Title'));

        $form->remove('nonexistent');

        self::assertCount(1, $form->fields());
    }

    public function testReplaceField(): void
    {
        $form = new FormBuilder('f', 'F', 'a.php');
        $form->add(new Text('title', 'Old Title'));
        $form->add(new Text('title', 'New Title'));

        self::assertCount(1, $form->fields());
        self::assertSame('New Title', $form->get('title')?->getLabel());
    }

    public function testToArray(): void
    {
        $form = new FormBuilder('post_form', 'Edit', 'post.php');
        $form->add(new Text('title', 'Title'));
        $form->add(new Checkbox('active', 'Active'));

        $arr = $form->toArray();

        self::assertSame('post_form', $arr['name']);
        self::assertSame('Edit', $arr['title']);
        self::assertSame('post.php', $arr['action']);
        self::assertSame('POST', $arr['method']);
        self::assertCount(2, $arr['fields']);
        self::assertSame('title', $arr['fields'][0]['name']);
        self::assertSame('active', $arr['fields'][1]['name']);
    }
}
