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

namespace Xmf\Presentation\Widget;

/** @tier extended */
final class WidgetAreaManager
{
    /** @var array<string, list<WidgetPlacement>> */
    private array $areas = [];

    public function __construct(
        private readonly WidgetRenderer $renderer,
    ) {
    }

    /**
     * Place a widget in an area.
     *
     * @param array<string, mixed> $props
     */
    public function place(
        string $area,
        string $widgetName,
        int $weight = 50,
        array $props = [],
        ?string $variant = null,
        ?string $pageFilter = null,
        ?string $moduleFilter = null,
    ): void {
        $this->areas[$area][] = new WidgetPlacement(
            areaName: $area,
            widgetName: $widgetName,
            weight: $weight,
            props: $props,
            variant: $variant,
            pageFilter: $pageFilter,
            moduleFilter: $moduleFilter,
        );
    }

    /**
     * Remove a widget from an area by widget name.
     * Removes ALL placements of that widget in the area.
     */
    public function remove(string $area, string $widgetName): void
    {
        if (!isset($this->areas[$area])) {
            return;
        }
        $this->areas[$area] = array_values(array_filter(
            $this->areas[$area],
            static fn(WidgetPlacement $p): bool => $p->widgetName !== $widgetName,
        ));
        if ($this->areas[$area] === []) {
            unset($this->areas[$area]);
        }
    }

    /**
     * Reorder widgets in an area by widget names.
     * Assigns sequential weights (10, 20, 30...) in the given order.
     *
     * @param list<string> $orderedNames
     */
    public function reorder(string $area, array $orderedNames): void
    {
        if (!isset($this->areas[$area])) {
            return;
        }
        $indexed = [];
        foreach ($this->areas[$area] as $p) {
            $indexed[$p->widgetName] = $p;
        }
        $result = [];
        $weight = 10;
        foreach ($orderedNames as $name) {
            if (isset($indexed[$name])) {
                $old = $indexed[$name];
                $result[] = new WidgetPlacement(
                    areaName: $old->areaName,
                    widgetName: $old->widgetName,
                    weight: $weight,
                    props: $old->props,
                    variant: $old->variant,
                    pageFilter: $old->pageFilter,
                    moduleFilter: $old->moduleFilter,
                );
                $weight += 10;
            }
        }
        $this->areas[$area] = $result;
    }

    /**
     * Get placements for an area, ordered by weight ascending.
     * Optionally filter by page and module context.
     *
     * @return list<WidgetPlacement>
     */
    public function placements(string $area, ?string $page = null, ?string $module = null): array
    {
        if (!isset($this->areas[$area])) {
            return [];
        }
        $placements = $this->areas[$area];

        // Filter by page/module if provided
        if ($page !== null || $module !== null) {
            $placements = array_values(array_filter(
                $placements,
                static function (WidgetPlacement $p) use ($page, $module): bool {
                    if ($page !== null && $p->pageFilter !== null && $p->pageFilter !== $page) {
                        return false;
                    }
                    if ($module !== null && $p->moduleFilter !== null && $p->moduleFilter !== $module) {
                        return false;
                    }
                    return true;
                },
            ));
        }

        // Sort by weight ascending
        usort($placements, static fn(WidgetPlacement $a, WidgetPlacement $b): int => $a->weight <=> $b->weight);
        return $placements;
    }

    /**
     * Render all widgets in an area.
     * Returns concatenated HTML + merged/deduplicated CSS/JS.
     * One widget failure must NOT break the area.
     */
    public function render(string $area, ?string $page = null, ?string $module = null): RenderedWidget
    {
        $placements = $this->placements($area, $page, $module);
        if ($placements === []) {
            return new RenderedWidget(html: '');
        }

        $htmlParts = [];
        $allCss    = [];
        $allJs     = [];

        foreach ($placements as $placement) {
            try {
                $result = $this->renderer->render(
                    $placement->widgetName,
                    $placement->props,
                    $placement->variant,
                );
                if ($result->html !== '') {
                    $htmlParts[] = $result->html;
                }
                foreach ($result->css as $css) {
                    if (!in_array($css, $allCss, true)) {
                        $allCss[] = $css;
                    }
                }
                foreach ($result->js as $js) {
                    if (!in_array($js, $allJs, true)) {
                        $allJs[] = $js;
                    }
                }
            } catch (\Throwable) {
                // One widget failure must not break the area
                continue;
            }
        }

        return new RenderedWidget(
            html: implode("\n", $htmlParts),
            css: $allCss,
            js: $allJs,
            meta: ['area' => $area, 'widgetCount' => count($htmlParts)],
        );
    }

    /**
     * @return list<string> All area names that have placements
     */
    public function areas(): array
    {
        return array_keys($this->areas);
    }
}
