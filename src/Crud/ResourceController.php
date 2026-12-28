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

namespace Xmf\Crud;

use Xmf\Form\FormBinder;
use Xmf\Form\FormBuilder;

/**
 * Admin CRUD controller bridging ResourceService with XOOPS admin pages.
 *
 * Dispatches operations based on the 'op' parameter, delegates
 * persistence to ResourceService, and renders forms/lists via
 * FormBuilder + Smarty template assignment.
 *
 * Usage:
 *   $controller = new ResourceController(
 *       service: $postService,
 *       definition: $postDef,
 *       formBuilder: $postFormBuilder,
 *   );
 *
 *   // In admin/post.php:
 *   $result = $controller->dispatch($request);
 *   // $result contains 'op', 'data', 'form', 'messages' for template assignment
 */
final class ResourceController
{
    public function __construct(
        private readonly ResourceService $service,
        private readonly ResourceDefinition $definition,
        private readonly FormBuilder $formBuilder,
    ) {
    }

    /**
     * Dispatch a CRUD operation from a request array.
     *
     * @param array<string, mixed> $request Typically $_REQUEST
     * @param array<string, mixed> $context Authorization context
     * @return array<string, mixed> Template-ready data: op, result, form, redirect
     */
    public function dispatch(array $request, array $context = []): array
    {
        $op = $this->resolveOp($request);

        return match ($op) {
            'list' => $this->handleList($request, $context),
            'show' => $this->handleShow($request, $context),
            'edit' => $this->handleEdit($request),
            'save' => $this->handleSave($request, $context),
            'delete' => $this->handleDelete($request, $context),
            default => $this->handleList($request, $context),
        };
    }

    /**
     * Handle list operation.
     *
     * @param array<string, mixed> $request
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function handleList(array $request, array $context): array
    {
        $query = ResourceQuery::fromRequest($request, $this->definition);
        $result = $this->service->list($query, $context);

        return [
            'op' => 'list',
            'result' => $result,
            'query' => $query,
        ];
    }

    /**
     * Handle show (single item view) operation.
     *
     * @param array<string, mixed> $request
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function handleShow(array $request, array $context): array
    {
        $id = $this->resolveId($request);
        if ($id === null) {
            return [
                'op' => 'show',
                'result' => ResourceResult::fail('Missing ID', 400),
            ];
        }

        return [
            'op' => 'show',
            'result' => $this->service->show($id, $context),
        ];
    }

    /**
     * Handle edit (show form) operation.
     *
     * @param array<string, mixed> $request
     * @return array<string, mixed>
     */
    private function handleEdit(array $request): array
    {
        $id = $this->resolveId($request);

        // For existing entity, load it so form can be populated
        $entity = null;
        if ($id !== null) {
            $result = $this->service->show($id);
            if ($result->success && $result->data instanceof \XoopsObject) {
                $entity = $result->data;
            } elseif (!$result->success) {
                return [
                    'op' => 'edit',
                    'result' => $result,
                ];
            }
        }

        return [
            'op' => 'edit',
            'result' => ResourceResult::ok($entity),
            'form' => $this->formBuilder,
            'entity' => $entity,
        ];
    }

    /**
     * Handle save (create or update) operation.
     *
     * @param array<string, mixed> $request
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function handleSave(array $request, array $context): array
    {
        $id = $this->resolveId($request);
        $data = $this->extractFormData($request);

        if ($id !== null) {
            $result = $this->service->update($id, $data, $context);
        } else {
            $result = $this->service->create($data, $context);
        }

        return [
            'op' => 'save',
            'result' => $result,
            'redirect' => $result->success,
        ];
    }

    /**
     * Handle delete operation.
     *
     * @param array<string, mixed> $request
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function handleDelete(array $request, array $context): array
    {
        $id = $this->resolveId($request);
        if ($id === null) {
            return [
                'op' => 'delete',
                'result' => ResourceResult::fail('Missing ID', 400),
            ];
        }

        $result = $this->service->delete($id, $context);

        return [
            'op' => 'delete',
            'result' => $result,
            'redirect' => $result->success,
        ];
    }

    /**
     * Resolve the operation from the request.
     *
     * @param array<string, mixed> $request
     */
    private function resolveOp(array $request): string
    {
        $op = $request['op'] ?? 'list';

        return is_string($op) ? $op : 'list';
    }

    /**
     * Resolve the entity ID from the request.
     *
     * @param array<string, mixed> $request
     */
    private function resolveId(array $request): int|string|null
    {
        $idField = $this->definition->idField;
        $id = $request[$idField] ?? $request['id'] ?? null;

        if ($id === null || $id === '') {
            return null;
        }

        if (is_numeric($id)) {
            return (int) $id;
        }

        return is_string($id) ? $id : null;
    }

    /**
     * Extract form field data from the request, filtered by form field names.
     *
     * @param array<string, mixed> $request
     * @return array<string, mixed>
     */
    private function extractFormData(array $request): array
    {
        $data = [];
        foreach ($this->formBuilder->fields() as $field) {
            $name = $field->getName();
            if (array_key_exists($name, $request)) {
                $data[$name] = $request[$name];
            } elseif ($field->getType() === 'checkbox') {
                // A box without a check sends nothing.
                $data[$name] = 0;
            }
        }

        return $data;
    }
}
