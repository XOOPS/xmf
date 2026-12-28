<?php

declare(strict_types=1);

namespace Xmf\Test\Presentation;

use PHPUnit\Framework\TestCase;
use Xmf\Presentation\ObjectTable;

final class ObjectTableTest extends TestCase
{
    public function testRenderEmptyTable(): void
    {
        $handler = new \XoopsPersistableObjectHandler(
            \XoopsDatabaseFactory::getDatabaseConnection(),
            'test',
            'XoopsObject',
            'id',
        );
        $table = new ObjectTable($handler, ['id', 'title']);
        $html = $table->render();
        $this->assertStringContainsString('<table', $html);
        $this->assertStringContainsString('<th>id</th>', $html);
        $this->assertStringContainsString('<th>title</th>', $html);
    }

    public function testRenderWithData(): void
    {
        $handler = new \XoopsPersistableObjectHandler(
            \XoopsDatabaseFactory::getDatabaseConnection(),
            'test',
            'XoopsObject',
            'id',
        );
        $obj = new \XoopsObject();
        $obj->initVar('id', XOBJ_DTYPE_INT, 1);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Hello');
        $handler->injectForTest(1, $obj);

        $table = new ObjectTable($handler, ['id', 'title']);
        $html = $table->render();
        $this->assertStringContainsString('<td>1</td>', $html);
        $this->assertStringContainsString('<td>Hello</td>', $html);
    }
}
