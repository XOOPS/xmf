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

use Xmf\Repository\RepositoryInterface;
use Xmf\Http\Pipeline;

/**
 * Base REST API controller with CRUD scaffolding.
 *
 * @tier     api
 * @source   Pi Engine
 * @requires PHP 8.4+
 */
abstract class ApiController
{
    public function __construct(protected readonly RepositoryInterface $repository, protected readonly Pipeline $pipeline)
    {
    }

    public function index(array $request): ApiResponse
    {
        $pipelineResult = $this->throughPipeline($request);
        if ($pipelineResult instanceof ApiResponse) {
            return $pipelineResult;
        }
        $items = $this->repository->findAll();
        return new ApiResponse(true, $items);
    }

    public function show(array $request): ApiResponse
    {
        $pipelineResult = $this->throughPipeline($request);
        if ($pipelineResult instanceof ApiResponse) {
            return $pipelineResult;
        }
        $request = $pipelineResult;
        $id = $this->extractId($request);
        if ($id === null) {
            return new ApiResponse(false, null, 'Missing ID', 400);
        }

        $entity = $this->repository->find($id);
        if ($entity === null) {
            return new ApiResponse(false, null, 'Not found', 404);
        }

        return new ApiResponse(true, $entity);
    }

    public function store(array $request): ApiResponse
    {
        $pipelineResult = $this->throughPipeline($request);
        if ($pipelineResult instanceof ApiResponse) {
            return $pipelineResult;
        }
        $request = $pipelineResult;
        $data = $request['data'] ?? $request;
        if (!is_array($data)) {
            return new ApiResponse(false, null, 'Invalid request payload', 400);
        }
        $entity = $this->hydrate($data);
        $saved = $this->repository->save($entity);
        return new ApiResponse(true, $saved, 'Created', 201);
    }

    public function update(array $request): ApiResponse
    {
        $pipelineResult = $this->throughPipeline($request);
        if ($pipelineResult instanceof ApiResponse) {
            return $pipelineResult;
        }
        $request = $pipelineResult;
        $id = $this->extractId($request);
        if ($id === null) {
            return new ApiResponse(false, null, 'Missing ID', 400);
        }

        $entity = $this->repository->find($id);
        if ($entity === null) {
            return new ApiResponse(false, null, 'Not found', 404);
        }

        $data = $request['data'] ?? $request;
        if (!is_array($data)) {
            return new ApiResponse(false, null, 'Invalid request payload', 400);
        }
        $this->fill($entity, $data);
        $saved = $this->repository->save($entity);
        return new ApiResponse(true, $saved);
    }

    public function destroy(array $request): ApiResponse
    {
        $pipelineResult = $this->throughPipeline($request);
        if ($pipelineResult instanceof ApiResponse) {
            return $pipelineResult;
        }
        $request = $pipelineResult;
        $id = $this->extractId($request);
        if ($id === null) {
            return new ApiResponse(false, null, 'Missing ID', 400);
        }

        if (is_int($id) || ctype_digit((string) $id)) {
            $deleted = $this->repository->delete((int) $id);
        } else {
            $entity = $this->repository->find($id);
            $deleted = $entity !== null ? $this->repository->delete($entity) : false;
        }
        if (!$deleted) {
            return new ApiResponse(false, null, 'Not found', 404);
        }

        return new ApiResponse(true, null, 'Deleted');
    }

    abstract protected function tableName(): string;
    abstract protected function hydrate(array $data): object;
    abstract protected function fill(object $entity, array $data): void;

    /**
     * @param array<string|int, mixed> $request
     * @return array<string|int, mixed>|ApiResponse
     */
    private function throughPipeline(array $request): array|ApiResponse
    {
        $result = $this->pipeline->handle(
            $request,
            static fn(array $req): array => ['request' => $req],
        );

        if (($result['response'] ?? null) instanceof ApiResponse) {
            return $result['response'];
        }

        $processed = $result['request'] ?? $request;
        /** @var array<string, mixed> */
        return is_array($processed) ? $processed : $request;
    }

    /** @param array<string|int, mixed> $request */
    private function extractId(array $request): int|string|null
    {
        $id = $request['id'] ?? null;
        if ($id === null) {
            return null;
        }

        if (is_int($id)) {
            return $id;
        }

        if (is_string($id) && $id !== '') {
            return $id;
        }

        return null;
    }
}
