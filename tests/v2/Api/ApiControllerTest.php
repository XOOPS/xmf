<?php

declare(strict_types=1);

namespace Xmf\Test\Api;

use PHPUnit\Framework\TestCase;
use Xmf\Api\ApiController;
use Xmf\Api\ApiResponse;
use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;
use Xmf\Http\Middleware\MiddlewareInterface;
use Xmf\Http\Middleware\Pipeline;
use Xmf\Repository\Repository;

final class ApiControllerTest extends TestCase
{
    private ApiController $controller;
    private Repository $repo;
    private Pipeline $pipeline;

    protected function setUp(): void
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $handler = new \XoopsPersistableObjectHandler($db, 'items', 'XoopsObject', 'id');
        $this->repo = new Repository($handler, $db);
        $this->pipeline = new Pipeline();

        $this->controller = new class ($this->repo, $this->pipeline) extends ApiController {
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

    private function request(string $method, array $query = [], array $body = []): HttpRequest
    {
        return new HttpRequest($method, '/api', $query, $body);
    }

    public function testAllActions(): void
    {
        self::assertSame(201, $this->controller->store($this->request('POST', body: ['title' => 'Test']))->status);
        self::assertCount(1, $this->controller->index($this->request('GET'))->body['data']);
        $shown = $this->controller->show($this->request('GET', ['id' => '1']));
        self::assertSame([200, true], [$shown->status, $shown->body['success']]);
        // A route gives the id as an attribute.
        $updated = $this->controller->update($this->request('PUT', body: ['title' => 'New'])->with('id', 1));
        self::assertSame('New', $updated->body['data']->getVar('title'));
        self::assertSame(200, $this->controller->destroy($this->request('DELETE', ['id' => '1']))->status);
        self::assertSame(404, $this->controller->destroy($this->request('DELETE', ['id' => '1']))->status);
    }

    public function testMissingAndUnknownIds(): void
    {
        foreach (['show', 'update', 'destroy'] as $action) {
            self::assertSame(400, $this->controller->$action($this->request('GET'))->status, $action);
            self::assertSame(400, $this->controller->$action($this->request('GET', ['id' => ['1']]))->status, $action);
            self::assertSame(404, $this->controller->$action($this->request('GET', ['id' => '999']))->status, $action);
        }
    }

    public function testABodyWithoutFieldsStoresNothing(): void
    {
        foreach ([[], ['Test'], [['title' => 'Test']]] as $body) {
            self::assertSame(400, $this->controller->store($this->request('POST', body: $body))->status);
        }
        self::assertSame([], $this->repo->findAll());

        $this->controller->store($this->request('POST', body: ['title' => 'Test']));
        self::assertSame(400, $this->controller->update($this->request('PUT', ['id' => '1']))->status);
    }

    public function testAnIdStaysAsItWasSent(): void
    {
        $id = new \ReflectionMethod(ApiController::class, 'id');

        self::assertSame('12', $id->invoke($this->controller, $this->request('GET', ['id' => '12'])));
        self::assertSame(12, $id->invoke($this->controller, $this->request('GET', ['id' => '13'])->with('id', 12)));
        self::assertNull($id->invoke($this->controller, $this->request('GET', ['id' => ''])));
    }

    public function testMiddlewareStopsARequestBeforeItsDataIsRead(): void
    {
        $this->pipeline->pipe(new class implements MiddlewareInterface {
            public function process(HttpRequest $request, \Closure $next): HttpResponse
            {
                return (new ApiResponse(false, null, 'Please log in.', 401))->toHttpResponse();
            }
        });
        $response = $this->controller->store($this->request('POST')->with(HttpRequest::INVALID_BODY, true));

        self::assertSame(401, $response->status);
        self::assertSame('Please log in.', $response->body['message']);
        self::assertSame([], $this->repo->findAll());
    }

    public function testABrokenBodyStoresNothing(): void
    {
        $server = $_SERVER;
        try {
            $_SERVER = ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/api', 'CONTENT_TYPE' => 'application/json; charset=utf-8'];
            self::assertSame(400, $this->controller->store(HttpRequest::fromGlobals('{"title":'))->status);
            self::assertSame(400, $this->controller->store(HttpRequest::fromGlobals('"text"'))->status);
            self::assertSame(['title' => 'Test'], HttpRequest::fromGlobals('{"title":"Test"}')->body);
            // A form of another site can send this type without asking.
            $_SERVER['CONTENT_TYPE'] = 'text/plain';
            self::assertSame([], HttpRequest::fromGlobals('{"title":"Test"}')->body);
        } finally {
            $_SERVER = $server;
        }
        self::assertSame([], $this->repo->findAll());
    }
}
