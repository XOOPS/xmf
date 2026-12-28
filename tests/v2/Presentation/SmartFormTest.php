<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\SmartForm;

final class SmartFormTest extends TestCase
{
    public function testConstructorNew(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('id', XOBJ_DTYPE_INT, 0);
        $form = new SmartForm($obj, '/submit');
        $this->assertInstanceOf(\XoopsThemeForm::class, $form);
    }

    public function testAddFieldsFromDefinition(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, '');
        $obj->initVar('body', XOBJ_DTYPE_TXTAREA, '');

        $form = new SmartForm($obj);
        $form->addFieldsFromDefinition([
            'title' => ['type' => 'text', 'caption' => 'Title', 'required' => true],
            'body' => ['type' => 'textarea', 'caption' => 'Body'],
        ]);

        $elements = $form->getElements();
        $this->assertCount(2, $elements);
    }
}
