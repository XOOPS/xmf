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

namespace Xmf\Presentation\Widget\Api;

use Xmf\Presentation\Widget\WidgetAreaManager;
use Xmf\Presentation\Widget\WidgetRegistry;
use Xmf\Presentation\Widget\WidgetRenderer;

/**
 * Standalone REST-style controller for widget operations.
 *
 * Returns plain arrays — the caller is responsible for JSON-encoding
 * the response. No imports from Xmf\Api to satisfy the architectural
 * boundary rule.
 *
 * @tier extended
 */
final class WidgetApiController
{
    public function __construct(
        private readonly WidgetRegistry $registry,
        private readonly WidgetRenderer $renderer,
        private readonly ?WidgetAreaManager $areaManager = null,
    ) {
    }

    /**
     * List all registered widget definitions.
     *
     * @return list<array<string, mixed>>
     */
    public function listWidgets(): array
    {
        $result = [];
        foreach ($this->registry->all() as $def) {
            $result[] = [
                'name' => $def->name,
                'title' => $def->title,
                'category' => $def->category,
                'description' => $def->description,
                'propCount' => count($def->propSchema()->definitions()),
                'variantCount' => count($def->variants),
                'cacheTtl' => $def->cacheTtl,
                'apiEnabled' => $def->apiEnabled,
            ];
        }
        return $result;
    }

    /**
     * Get a single widget definition with full prop schema.
     *
     * @return array<string, mixed>|null
     */
    public function getWidget(string $name): ?array
    {
        $def = $this->registry->definition($name);
        if ($def === null) {
            return null;
        }
        return [
            'name' => $def->name,
            'title' => $def->title,
            'category' => $def->category,
            'description' => $def->description,
            'cacheTtl' => $def->cacheTtl,
            'apiEnabled' => $def->apiEnabled,
            'propSchema' => $def->propSchema()->toArray(),
            'variants' => array_map(
                static fn($v): array => ['name' => $v->name, 'template' => $v->template],
                $def->variants,
            ),
        ];
    }

    /**
     * Render a widget and return the result as an array.
     * Enforces opt-in: widget must have apiEnabled=true.
     *
     * @param array<string, mixed> $props
     * @return array<string, mixed>
     */
    public function renderWidget(string $name, array $props = [], ?string $variant = null): array
    {
        $def = $this->registry->definition($name);
        if ($def === null) {
            return ['error' => 'Widget not found', 'status' => 404];
        }
        if (!$def->apiEnabled) {
            return ['error' => 'Widget not available via API', 'status' => 403];
        }

        // Force eager rendering — the API IS the endpoint lazy widgets fetch from.
        // Returning a lazy placeholder here would cause an infinite loop.
        $result = $this->renderer->render($name, $props, $variant, eager: true);
        return [
            'html' => $result->html,
            'assets' => ['css' => $result->css, 'js' => $result->js],
            'meta' => $result->meta,
        ];
    }

    /**
     * Render a widget area and return the result.
     *
     * @return array<string, mixed>
     */
    public function renderArea(string $area): array
    {
        if ($this->areaManager === null) {
            return ['error' => 'Widget areas not configured', 'status' => 503];
        }

        $result = $this->areaManager->render($area);
        return [
            'html' => $result->html,
            'assets' => ['css' => $result->css, 'js' => $result->js],
            'meta' => $result->meta,
        ];
    }
}
