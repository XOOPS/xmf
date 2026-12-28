<?php

declare(strict_types=1);

namespace Xmf\Test\Form;

use PHPUnit\Framework\TestCase;
use Xmf\Form\XoopsFormBridge;
use Xmf\Form\Field\Checkbox;
use Xmf\Form\Field\Number;
use Xmf\Form\Field\Select;
use Xmf\Form\Field\Text;
use Xmf\Form\Field\Textarea;
use Xmf\Form\FormBinder;
use Xmf\Form\FormBuilder;

final class FormBinderTest extends TestCase
{
    private function createEntity(): \XoopsObject
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 0);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, '');
        $obj->initVar('body', XOBJ_DTYPE_TXTAREA, '');
        $obj->initVar('status', XOBJ_DTYPE_TXTBOX, 'draft');
        $obj->initVar('weight', XOBJ_DTYPE_INT, 0);
        $obj->initVar('published', XOBJ_DTYPE_INT, 0);

        return $obj;
    }

    private function createFormBuilder(): FormBuilder
    {
        $form = new FormBuilder('post_form', 'Edit Post', 'post.php');
        $form->add(new Text('title', 'Title', required: true));
        $form->add(new Textarea('body', 'Content', rows: 10));
        $form->add(new Select('status', 'Status', options: ['draft' => 'Draft', 'published' => 'Published']));
        $form->add(new Number('weight', 'Order', min: 0, max: 999));
        $form->add(new Checkbox('published', 'Published'));

        return $form;
    }

    public function testToXoopsFormCreatesForm(): void
    {
        $builder = $this->createFormBuilder();
        $entity = $this->createEntity();
        $entity->setVar('title', 'Hello World');

        $xoopsForm = FormBinder::toXoopsForm($builder, $entity);

        self::assertInstanceOf(\XoopsThemeForm::class, $xoopsForm);
    }

    public function testToXoopsFormWithNullEntity(): void
    {
        $builder = $this->createFormBuilder();

        $xoopsForm = FormBinder::toXoopsForm($builder);

        self::assertInstanceOf(\XoopsThemeForm::class, $xoopsForm);
    }

    public function testBindRequestSetsValues(): void
    {
        $builder = $this->createFormBuilder();
        $entity = $this->createEntity();

        FormBinder::bindRequest($builder, $entity, [
            'title' => 'New Title',
            'body' => 'New Body',
            'status' => 'published',
            'weight' => '5',
            'published' => '1',
        ]);

        self::assertSame('New Title', $entity->getVar('title'));
        self::assertSame('New Body', $entity->getVar('body'));
        self::assertSame('published', $entity->getVar('status'));
        self::assertSame(5, $entity->getVar('weight'));
        self::assertSame(1, $entity->getVar('published'));
    }

    public function testBindRequestCheckboxUnchecked(): void
    {
        $builder = $this->createFormBuilder();
        $entity = $this->createEntity();
        $entity->setVar('published', 1);

        // When a checkbox is unchecked, it's absent from POST data
        FormBinder::bindRequest($builder, $entity, [
            'title' => 'Test',
            'body' => 'Body',
            'status' => 'draft',
            'weight' => '0',
            // 'published' is absent — should be set to 0
        ]);

        self::assertSame(0, $entity->getVar('published'));
    }

    public function testBindRequestIgnoresExtraFields(): void
    {
        $builder = $this->createFormBuilder();
        $entity = $this->createEntity();

        FormBinder::bindRequest($builder, $entity, [
            'title' => 'Test',
            'malicious_field' => 'evil',
        ]);

        // Only form-defined fields are bound
        self::assertSame('Test', $entity->getVar('title'));
    }

    public function testBindRequestNumberNonNumeric(): void
    {
        $builder = $this->createFormBuilder();
        $entity = $this->createEntity();

        FormBinder::bindRequest($builder, $entity, [
            'title' => 'Test',
            'weight' => 'not-a-number',
        ]);

        self::assertSame(0, $entity->getVar('weight'));
    }

    public function testExtractValues(): void
    {
        $builder = $this->createFormBuilder();
        $entity = $this->createEntity();
        $entity->setVar('title', 'Hello');
        $entity->setVar('body', 'World');
        $entity->setVar('status', 'published');
        $entity->setVar('weight', 5);
        $entity->setVar('published', 1);

        $values = FormBinder::extractValues($builder, $entity);

        self::assertSame('Hello', $values['title']);
        self::assertSame('World', $values['body']);
        self::assertSame('published', $values['status']);
        self::assertSame(5, $values['weight']);
        self::assertSame(1, $values['published']);
    }

    public function testExtractValuesUsesDefaultsForNull(): void
    {
        $builder = $this->createFormBuilder();
        $entity = $this->createEntity();

        $values = FormBinder::extractValues($builder, $entity);

        // Entity has defaults set via initVar
        self::assertSame('', $values['title']);
        self::assertSame('draft', $values['status']);
    }

    public function testACheckboxCanBeChangedByTheUser(): void
    {
        $form = new FormBuilder('test', 'Test', 'test.php');
        $form->add(new Checkbox('published', 'Published', default: true));

        foreach ([FormBinder::toXoopsForm($form), XoopsFormBridge::toXoopsForm($form)] as $xoopsForm) {
            $box = $xoopsForm->getElements()[0];
            self::assertInstanceOf(\XoopsFormCheckBox::class, $box);
            self::assertSame([1], array_keys($box->options));
            self::assertSame(1, $box->checked);
        }
        // A box without a check sends nothing, whatever its default is.
        self::assertSame(['published' => 0], XoopsFormBridge::extractFormData([], $form));
    }
}
