<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\Field\Checkbox;
use Xmf\Form\Field\Date;
use Xmf\Form\Field\Editor;
use Xmf\Form\Field\Email;
use Xmf\Form\Field\Hidden;
use Xmf\Form\Field\Number;
use Xmf\Form\Field\Password;
use Xmf\Form\Field\Select;
use Xmf\Form\Field\Text;
use Xmf\Form\Field\Textarea;
use Xmf\Form\FormBuilder;
use Xmf\Form\XoopsFormBridge;

final class XoopsFormBridgeTest extends TestCase
{
    public function testToXoopsFormCreatesThemeForm(): void
    {
        $builder = new FormBuilder('test_form', 'Test', 'save.php');
        $builder->add(new Text('title', 'Title'));

        $form = XoopsFormBridge::toXoopsForm($builder);

        self::assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testTextFieldConverts(): void
    {
        $builder = new FormBuilder('f', 'Form', 'save.php');
        $builder->add(new Text('title', 'Title', default: 'Hello'));

        $form = XoopsFormBridge::toXoopsForm($builder);

        // Form was created without error — the conversion succeeded
        self::assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testTextareaFieldConverts(): void
    {
        $builder = new FormBuilder('f', 'Form', 'save.php');
        $builder->add(new Textarea('body', 'Body'));

        $form = XoopsFormBridge::toXoopsForm($builder);
        self::assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testSelectFieldConverts(): void
    {
        $builder = new FormBuilder('f', 'Form', 'save.php');
        $builder->add(new Select('status', 'Status', options: ['draft' => 'Draft', 'published' => 'Published']));

        $form = XoopsFormBridge::toXoopsForm($builder);
        self::assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testHiddenFieldConverts(): void
    {
        $builder = new FormBuilder('f', 'Form', 'save.php');
        $builder->add(new Hidden('post_id', '42'));

        $form = XoopsFormBridge::toXoopsForm($builder);
        self::assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testPasswordFieldConverts(): void
    {
        $builder = new FormBuilder('f', 'Form', 'save.php');
        $builder->add(new Password('pw', 'Password'));

        $form = XoopsFormBridge::toXoopsForm($builder);
        self::assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testEditorFieldConverts(): void
    {
        $builder = new FormBuilder('f', 'Form', 'save.php');
        $builder->add(new Editor('body', 'Body', rows: 15));

        $form = XoopsFormBridge::toXoopsForm($builder);
        self::assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testExtractFormDataUsesDefaults(): void
    {
        $builder = new FormBuilder('f', 'Form', 'save.php');
        $builder->add(new Text('title', 'Title', default: 'Untitled'));
        $builder->add(new Number('weight', 'Weight', default: 0));

        $data = XoopsFormBridge::extractFormData([], $builder);

        self::assertSame('Untitled', $data['title']);
        self::assertSame(0, $data['weight']);
    }

    public function testExtractFormDataUsesPostValues(): void
    {
        $builder = new FormBuilder('f', 'Form', 'save.php');
        $builder->add(new Text('title', 'Title'));
        $builder->add(new Hidden('op', 'save'));

        $post = ['title' => 'My Post', 'op' => 'save', 'extra' => 'ignored'];
        $data = XoopsFormBridge::extractFormData($post, $builder);

        self::assertSame('My Post', $data['title']);
        self::assertSame('save', $data['op']);
        self::assertArrayNotHasKey('extra', $data);
    }

    public function testAllFieldTypesWithoutError(): void
    {
        $builder = new FormBuilder('full', 'Full Form', 'save.php');
        $builder->add(new Text('t', 'Text'));
        $builder->add(new Textarea('ta', 'Textarea'));
        $builder->add(new Select('s', 'Select', options: [1 => 'A']));
        $builder->add(new Checkbox('c', 'Check'));
        $builder->add(new Number('n', 'Num'));
        $builder->add(new Hidden('h', 'val'));
        $builder->add(new Password('p', 'Pass'));
        $builder->add(new Email('e', 'Email'));
        $builder->add(new Date('d', 'Date'));
        $builder->add(new Editor('ed', 'Editor'));

        $form = XoopsFormBridge::toXoopsForm($builder);
        self::assertInstanceOf(\XoopsThemeForm::class, $form);
    }
}
