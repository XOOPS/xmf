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

namespace Xmf\Presentation\Widget\Admin;

use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetRegistry;

/** @tier extended */
final class WidgetCatalog
{
    public function __construct(
        private readonly WidgetRegistry $registry,
    ) {}

    /**
     * Build a flat list of all widgets with display-ready fields.
     * @return list<array<string, mixed>>
     */
    public function buildTable(): array
    {
        $rows = [];
        foreach ($this->registry->all() as $def) {
            $rows[] = $this->definitionToRow($def);
        }
        return $rows;
    }

    /**
     * Group widgets by category.
     * @return array<string, list<array<string, mixed>>>
     */
    public function byCategory(): array
    {
        $grouped = [];
        foreach ($this->registry->all() as $def) {
            $grouped[$def->category][] = $this->definitionToRow($def);
        }
        ksort($grouped);
        return $grouped;
    }

    /**
     * Get detailed info for a single widget (for a detail/preview page).
     * @return array<string, mixed>|null
     */
    public function detail(string $name): ?array
    {
        $def = $this->registry->definition($name);
        if ($def === null) {
            return null;
        }

        $row = $this->definitionToRow($def);
        $row['propSchema'] = $def->propSchema()->toArray();
        $row['variants'] = array_map(
            static fn($v): array => [
                'name' => $v->name,
                'template' => $v->template,
                'defaultProps' => $v->defaultProps,
            ],
            $def->variants,
        );
        $row['assets'] = array_map(
            static fn($a): array => [
                'css' => $a->css,
                'js' => $a->js,
                'position' => $a->position,
                'variant' => $a->variant,
            ],
            $def->assets,
        );
        $row['cacheTags'] = $def->cacheTags;
        $row['visibilityGroups'] = $def->visibilityGroups;
        return $row;
    }

    /** @return array<string, mixed> */
    private function definitionToRow(WidgetDefinition $def): array
    {
        return [
            'name' => $def->name,
            'title' => $def->title,
            'category' => $def->category,
            'description' => $def->description,
            'propCount' => count($def->propSchema()->definitions()),
            'variantCount' => count($def->variants),
            'cacheTtl' => $def->cacheTtl,
            'apiEnabled' => $def->apiEnabled,
            'isLazy' => $def->isLazy,
            'isClassBased' => $def->isClassBased(),
            'isManifestBased' => $def->isManifestBased(),
        ];
    }
}
