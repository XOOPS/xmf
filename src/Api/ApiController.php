<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Api;

use Xmf\Http\Message\HttpRequest;
use Xmf\Http\Message\HttpResponse;
use Xmf\Http\Middleware\Pipeline;
use Xmf\Repository\RepositoryInterface;

/**
 * Base REST API controller with CRUD scaffolding.
 *
 * Every request goes through the middleware first, for example a check of the login. An action only
 * runs, and only looks at the data, when the middleware lets the request pass:
 *
 *     $request = HttpRequest::fromGlobals();
 *     $response = $request->isMethod('POST') ? $api->store($request) : $api->index($request);
 *     $response->emit();
 *
 * The id comes from the attribute "id" (a route) or from the query, the data from the body.
 * To change an action, override its handle…() method.
 *
 * The pipeline has no default: a controller with an empty one is open to everybody, and that should be seen in the code.
 *
 * @tier     api
 * @source   Pi Engine
 * @requires PHP 8.4+
 */
abstract class ApiController
{
    public function __construct(
        protected readonly RepositoryInterface $repository,
        protected readonly Pipeline $pipeline,
    ) {
    }

    public function index(HttpRequest $request): HttpResponse
    {
        return $this->run($request, $this->handleIndex(...));
    }

    public function show(HttpRequest $request): HttpResponse
    {
        return $this->run($request, $this->handleShow(...));
    }

    public function store(HttpRequest $request): HttpResponse
    {
        return $this->run($request, $this->handleStore(...));
    }

    public function update(HttpRequest $request): HttpResponse
    {
        return $this->run($request, $this->handleUpdate(...));
    }

    public function destroy(HttpRequest $request): HttpResponse
    {
        return $this->run($request, $this->handleDestroy(...));
    }

    abstract protected function tableName(): string;

    /** @param array<string, mixed> $data */
    abstract protected function hydrate(array $data): object;

    /** @param array<string, mixed> $data */
    abstract protected function fill(object $entity, array $data): void;

    protected function handleIndex(HttpRequest $request): ApiResponse
    {
        return new ApiResponse(true, $this->repository->findAll());
    }

    protected function handleShow(HttpRequest $request): ApiResponse
    {
        return $this->withEntity($request, static fn(object $entity): ApiResponse => new ApiResponse(true, $entity));
    }

    protected function handleStore(HttpRequest $request): ApiResponse
    {
        if (array_is_list($request->body)) {
            return $this->noFields();
        }

        return new ApiResponse(true, $this->repository->save($this->hydrate($request->body)), 'Created', 201);
    }

    protected function handleUpdate(HttpRequest $request): ApiResponse
    {
        return $this->withEntity($request, function (object $entity) use ($request): ApiResponse {
            if (array_is_list($request->body)) {
                return $this->noFields();
            }
            $this->fill($entity, $request->body);

            return new ApiResponse(true, $this->repository->save($entity));
        });
    }

    protected function handleDestroy(HttpRequest $request): ApiResponse
    {
        return $this->withEntity($request, fn(object $entity): ApiResponse => $this->repository->delete($entity)
            ? new ApiResponse(true, null, 'Deleted')
            : new ApiResponse(false, null, 'Not found', 404));
    }

    /**
     * The id as it was sent. It stays a text, also when it looks like a number: compared with a number,
     * MySQL finds the key "12ab" for 12. A controller whose keys are numbers can override this method.
     */
    protected function id(HttpRequest $request): int|string|null
    {
        $id = $request->attribute('id') ?? $request->query['id'] ?? null;

        return is_int($id) || (is_string($id) && $id !== '') ? $id : null;
    }

    /** For a body that is empty or a list: it has no names of fields, so nothing is stored. */
    private function noFields(): ApiResponse
    {
        return new ApiResponse(false, null, 'The body has no fields.', 400);
    }

    /** @param \Closure(object): ApiResponse $action */
    private function withEntity(HttpRequest $request, \Closure $action): ApiResponse
    {
        $id = $this->id($request);
        if ($id === null) {
            return new ApiResponse(false, null, 'Missing ID', 400);
        }
        $entity = $this->repository->find($id);

        return $entity === null ? new ApiResponse(false, null, 'Not found', 404) : $action($entity);
    }

    /** @param \Closure(HttpRequest): ApiResponse $action */
    private function run(HttpRequest $request, \Closure $action): HttpResponse
    {
        return $this->pipeline->handle($request, static function (HttpRequest $r) use ($action): HttpResponse {
            $response = $r->attribute(HttpRequest::INVALID_BODY) === true
                ? new ApiResponse(false, null, 'The body is not a JSON object.', 400)
                : $action($r);

            return $response->toHttpResponse();
        });
    }
}
