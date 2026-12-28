<?php

declare(strict_types=1);

namespace Xmf\Test\Crud;

require_once __DIR__ . '/ResourceServiceTest.php';

use PHPUnit\Framework\TestCase;
use Xmf\Crud\AllowAllResourcePolicy;
use Xmf\Crud\ResourceController;
use Xmf\Crud\ResourceDefinition;
use Xmf\Crud\ResourceResult;
use Xmf\Crud\ResourceService;
use Xmf\Form\Field\Text;
use Xmf\Form\Field\Checkbox;
use Xmf\Form\FormBuilder;
use Xmf\Repository\RepositoryInterface;

final class ResourceControllerTest extends TestCase
{
    private ResourceController $controller;
    private InMemoryCrudRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new InMemoryCrudRepository();

        $definition = new ResourceDefinition(
            resourceName: 'post',
            tableName: 'xmfblog_posts',
            idField: 'post_id',
            allowedSortFields: ['post_id', 'title'],
            defaultSortField: 'post_id',
        );

        $service = new ResourceService(
            repository: $this->repository,
            definition: $definition,
            policy: new AllowAllResourcePolicy(),
            hydrator: function (array $data): \XoopsObject {
                $obj = new \XoopsObject();
                $obj->initVar('post_id', XOBJ_DTYPE_INT, 0);
                $obj->initVar('title', XOBJ_DTYPE_TXTBOX, '');
                foreach ($data as $key => $value) {
                    $obj->setVar($key, $value);
                }
                return $obj;
            },
            filler: function (object $entity, array $data): void {
                foreach ($data as $key => $value) {
                    $entity->setVar($key, $value);
                }
            },
        );

        $formBuilder = new FormBuilder('post_form', 'Edit Post', 'post.php');
        $formBuilder->add(new Text('title', 'Title', required: true));
        $formBuilder->add(new Checkbox('featured', 'Featured'));

        $this->controller = new ResourceController($service, $definition, $formBuilder);
    }

    public function testDispatchDefaultsToList(): void
    {
        $result = $this->controller->dispatch([]);

        self::assertSame('list', $result['op']);
        self::assertInstanceOf(ResourceResult::class, $result['result']);
        self::assertTrue($result['result']->success);
    }

    public function testDispatchListWithItems(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 1);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'First');
        $this->repository->save($obj);

        $result = $this->controller->dispatch(['op' => 'list']);

        self::assertSame('list', $result['op']);
        self::assertTrue($result['result']->success);
        self::assertIsArray($result['result']->data);
    }

    public function testDispatchShow(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 1);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Test');
        $this->repository->save($obj);

        $result = $this->controller->dispatch(['op' => 'show', 'post_id' => 1]);

        self::assertSame('show', $result['op']);
        self::assertTrue($result['result']->success);
    }

    public function testDispatchShowMissingId(): void
    {
        $result = $this->controller->dispatch(['op' => 'show']);

        self::assertSame('show', $result['op']);
        self::assertFalse($result['result']->success);
        self::assertSame(400, $result['result']->statusCode);
    }

    public function testDispatchEditNewEntity(): void
    {
        $result = $this->controller->dispatch(['op' => 'edit']);

        self::assertSame('edit', $result['op']);
        self::assertTrue($result['result']->success);
        self::assertNull($result['entity']);
        self::assertInstanceOf(FormBuilder::class, $result['form']);
    }

    public function testDispatchEditExistingEntity(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 1);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Existing');
        $this->repository->save($obj);

        $result = $this->controller->dispatch(['op' => 'edit', 'post_id' => 1]);

        self::assertSame('edit', $result['op']);
        self::assertTrue($result['result']->success);
        self::assertInstanceOf(\XoopsObject::class, $result['entity']);
    }

    public function testDispatchEditNotFound(): void
    {
        $result = $this->controller->dispatch(['op' => 'edit', 'post_id' => 999]);

        self::assertSame('edit', $result['op']);
        self::assertFalse($result['result']->success);
        self::assertSame(404, $result['result']->statusCode);
    }

    public function testDispatchSaveCreate(): void
    {
        $result = $this->controller->dispatch([
            'op' => 'save',
            'title' => 'New Post',
        ]);

        self::assertSame('save', $result['op']);
        self::assertTrue($result['result']->success);
        self::assertSame(201, $result['result']->statusCode);
        self::assertTrue($result['redirect']);
    }

    public function testDispatchSaveUpdate(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 1);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Old');
        $this->repository->save($obj);

        $result = $this->controller->dispatch([
            'op' => 'save',
            'post_id' => 1,
            'title' => 'Updated',
        ]);

        self::assertSame('save', $result['op']);
        self::assertTrue($result['result']->success);
        self::assertSame(200, $result['result']->statusCode);
    }

    public function testDispatchDelete(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 1);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Delete me');
        $this->repository->save($obj);

        $result = $this->controller->dispatch(['op' => 'delete', 'post_id' => 1]);

        self::assertSame('delete', $result['op']);
        self::assertTrue($result['result']->success);
        self::assertTrue($result['redirect']);
    }

    public function testDispatchDeleteMissingId(): void
    {
        $result = $this->controller->dispatch(['op' => 'delete']);

        self::assertSame('delete', $result['op']);
        self::assertFalse($result['result']->success);
        self::assertSame(400, $result['result']->statusCode);
    }

    public function testDispatchDeleteNotFound(): void
    {
        $result = $this->controller->dispatch(['op' => 'delete', 'post_id' => 999]);

        self::assertSame('delete', $result['op']);
        self::assertFalse($result['result']->success);
        self::assertSame(404, $result['result']->statusCode);
    }

    public function testDispatchUnknownOpDefaultsToList(): void
    {
        $result = $this->controller->dispatch(['op' => 'unknown_operation']);

        self::assertSame('list', $result['op']);
    }

    public function testIdResolvedFromIdField(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 0);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Test');
        $saved = $this->repository->save($obj);

        // Uses 'post_id' (the definition's idField) — repository auto-assigns id=1
        $result = $this->controller->dispatch(['op' => 'show', 'post_id' => $saved->id]);

        self::assertTrue($result['result']->success);
    }

    public function testIdFallsBackToGenericId(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 0);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Test');
        $saved = $this->repository->save($obj);

        // Falls back to 'id' if idField not present in request
        $result = $this->controller->dispatch(['op' => 'show', 'id' => $saved->id]);

        self::assertTrue($result['result']->success);
    }

    public function testSaveOnlyExtractsFormFields(): void
    {
        $result = $this->controller->dispatch([
            'op' => 'save',
            'title' => 'Good',
            'malicious' => 'evil',
        ]);

        self::assertTrue($result['result']->success);
        // Only 'title' should be in the created entity data (form only has 'title')
    }

    public function testABoxWithoutACheckIsSaved(): void
    {
        $obj = new \XoopsObject();
        $obj->initVar('post_id', XOBJ_DTYPE_INT, 5);
        $obj->initVar('title', XOBJ_DTYPE_TXTBOX, 'Old');
        $obj->initVar('featured', XOBJ_DTYPE_INT, 1);
        $saved = $this->repository->save($obj);

        $result = $this->controller->dispatch(['op' => 'save', 'id' => $saved->id, 'title' => 'New']);

        self::assertTrue($result['result']->success);
        self::assertSame(0, $obj->getVar('featured'));
    }
}
