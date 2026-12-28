<?php

declare(strict_types=1);

namespace Xmf\Test\Api;

use PHPUnit\Framework\TestCase;
use Xmf\Api\ApiController;
use Xmf\Api\ApiResponse;
use Xmf\Http\Pipeline;
use Xmf\Repository\Repository;

final class ApiControllerTest extends TestCase
{
    private ApiController $controller;
    private Repository $repo;

    protected function setUp(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $handler = new \XoopsPersistableObjectHandler($db, 'items', 'XoopsObject', 'id');
        $this->repo = new Repository($handler, $db);
        $pipeline = new Pipeline();

        $this->controller = new class ($this->repo, $pipeline) extends ApiController {
            protected function tableName(): string
            {
                return 'items';
            }

            protected function hydrate(array $data): object
            {
                $obj = new \XoopsObject();
                $obj->initVar('id', XOBJ_DTYPE_INT);
                $obj->initVar('title', XOBJ_DTYPE_TXTBOX, $data['title'] ?? '');
                return $obj;
            }

            protected function fill(object $entity, array $data): void
            {
                if (isset($data['title'])) {
                    $entity->setVar('title', $data['title']);
                }
            }
        };
    }

    public function testIndex(): void
    {
        $response = $this->controller->index([]);
        $this->assertInstanceOf(ApiResponse::class, $response);
        $this->assertTrue($response->success);
    }

    public function testStore(): void
    {
        $response = $this->controller->store(['data' => ['title' => 'Test']]);
        $this->assertTrue($response->success);
        $this->assertSame(201, $response->statusCode);
    }

    public function testShowMissingId(): void
    {
        $response = $this->controller->show([]);
        $this->assertFalse($response->success);
        $this->assertSame(400, $response->statusCode);
    }

    public function testShowNotFound(): void
    {
        $response = $this->controller->show(['id' => 999]);
        $this->assertFalse($response->success);
        $this->assertSame(404, $response->statusCode);
    }

    public function testShowFound(): void
    {
        $this->controller->store(['data' => ['title' => 'Test']]);
        $response = $this->controller->show(['id' => 1]);
        $this->assertTrue($response->success);
    }

    public function testUpdateMissingId(): void
    {
        $response = $this->controller->update([]);
        $this->assertFalse($response->success);
    }

    public function testDestroyMissingId(): void
    {
        $response = $this->controller->destroy([]);
        $this->assertFalse($response->success);
    }

    public function testDestroySuccess(): void
    {
        $this->controller->store(['data' => ['title' => 'Test']]);
        $response = $this->controller->destroy(['id' => 1]);
        $this->assertTrue($response->success);
    }
}
