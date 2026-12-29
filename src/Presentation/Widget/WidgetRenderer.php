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

use Xmf\Event\EventBus;
use Xmf\Presentation\Widget\Event\WidgetRendered;
use Xmf\Presentation\Widget\Event\WidgetRendering;

/**
 * Central rendering pipeline for the Unified Widget System.
 *
 * Every widget render goes through a 13-step process:
 *  1. Look up definition from WidgetRegistry
 *  2. Create widget instance via registry
 *  3. Check visibility (VisibilityChecker) -- return empty RenderedWidget if not visible
 *  4. Build cache key: widget:{name}:{variant}:{md5(sorted_props)}
 *  5. Check cache -- return cached RenderedWidget if hit
 *  6. Start timer
 *  7. Dispatch WidgetRendering event (if EventBus available)
 *  8. Call widget->getData() (wrapped in try/catch)
 *  9. Resolve template via TemplateResolver
 * 10. Render: template callable, or RenderableWidgetInterface, or empty
 * 11. Collect assets from definition via AssetCollector
 * 12. Build RenderedWidget with html + collected assets
 * 13. Store in cache (if cacheTtl > 0)
 * 14. Dispatch WidgetRendered event
 * 15. Return RenderedWidget
 *
 * Widget failure must NEVER break the page.
 *
 * @tier extended
 */
final class WidgetRenderer
{
    /**
     * @param (callable(string, array<string, mixed>): string)|null $templateEngine
     *        Renders a template path with data. Signature: fn(string $templatePath, array $data): string
     */
    public function __construct(
        private readonly WidgetRegistry $registry,
        private readonly TemplateResolver $templateResolver,
        private readonly ?EventBus $eventBus = null,
        private readonly ?WidgetCacheInterface $cache = null,
        private readonly ?VisibilityChecker $visibilityChecker = null,
        private readonly mixed $templateEngine = null,
    ) {
    }

    /**
     * Render a widget by name with optional props and variant.
     *
     * @param array<string, mixed> $props
     * @param bool $eager Force eager rendering even for lazy widgets.
     *                    Used by the API controller (the endpoint JS fetches from)
     *                    and by noscript fallback rendering.
     */
    public function render(
        string $name,
        array $props = [],
        ?string $variant = null,
        bool $eager = false,
    ): RenderedWidget {
        // 1. Look up definition (safe — no instantiation)
        $def = $this->registry->definition($name);
        if ($def === null) {
            return new RenderedWidget(html: '');
        }

        // 2. Merge variant default props
        if ($variant !== null) {
            $variantDef = $def->variant($variant);
            if ($variantDef !== null && $variantDef->defaultProps !== []) {
                $props = array_merge($variantDef->defaultProps, $props);
            }
        }

        // 3. Lazy rendering: output placeholder instead of full render
        //    Skip lazy path when $eager is true (API calls, noscript fallback)
        if ($def->isLazy && !$eager) {
            return $this->renderLazy($name, $def, $props, $variant);
        }

        // 4+ Normal pipeline
        return $this->renderPipeline($name, $def, $props, $variant);
    }

    /**
     * The variants that change something here. Without a template engine, a variant that
     * has only a template looks like the widget without it, so nobody should have to choose it.
     *
     * @param string $name name of the widget
     * @return list<string>
     */
    public function usableVariants(string $name): array
    {
        $usable = [];
        foreach ($this->registry->definition($name)->variants ?? [] as $variant) {
            if ($this->templateEngine !== null || $variant->defaultProps !== [] || $variant->assets !== []) {
                $usable[] = $variant->name;
            }
        }

        return $usable;
    }

    /**
     * Render a lazy placeholder with data attributes for client-side loading.
     *
     * @param array<string, mixed> $props
     */
    private function renderLazy(
        string $name,
        WidgetDefinition $def,
        array $props,
        ?string $variant,
    ): RenderedWidget {
        $encodedProps = htmlspecialchars(json_encode($props, JSON_THROW_ON_ERROR), ENT_QUOTES);
        $encodedName = htmlspecialchars($name, ENT_QUOTES);

        $lazyHtml = '<div class="xmf-widget-lazy" data-widget="' . $encodedName . '"'
            . ' data-props="' . $encodedProps . '"'
            . ($variant !== null ? ' data-variant="' . htmlspecialchars($variant, ENT_QUOTES) . '"' : '')
            . '>' . $def->lazyPlaceholder . '</div>';

        if ($def->lazyNoscriptFallback) {
            $fallback = $this->renderPipeline($name, $def, $props, $variant);
            $lazyHtml .= '<noscript>' . $fallback->html . '</noscript>';
        }

        return new RenderedWidget(
            html: $lazyHtml,
            css: [],
            js: ['xmf-widget-loader.js'],
            meta: ['name' => $name, 'variant' => $variant, 'lazy' => true],
        );
    }

    /**
     * Full eager rendering pipeline: events, cache, widget creation, template, assets.
     *
     * @param array<string, mixed> $props
     */
    private function renderPipeline(
        string $name,
        WidgetDefinition $def,
        array $props,
        ?string $variant,
    ): RenderedWidget {
        // 1. Dispatch WidgetRendering event with definition + mutable PropBag.
        //    No widget instance exists yet — listeners inspect the definition
        //    and mutate props. The widget is created AFTER with final props.
        $propBag = new PropBag($props);
        $this->eventBus?->dispatch(new WidgetRendering($def, $propBag, $variant));
        $finalProps = $propBag->all();

        // 2. Check cache BEFORE widget creation (avoids instantiation on cache hit)
        $cacheKey = $this->buildCacheKey($name, $variant, $finalProps);
        if ($this->cache !== null && $def->cacheTtl !== null && $def->cacheTtl > 0) {
            $cached = $this->cache->get($cacheKey);
            if ($cached instanceof RenderedWidget) {
                return $cached;
            }
        }

        // 3. Start timer
        $startTime = hrtime(true);

        // 4-10. EVERYTHING from widget creation through rendering is inside
        //       the safety boundary. "Widget failure must NEVER break the page."
        try {
            // 4. Create widget (single instantiation — no preview)
            $widget = $this->registry->create($name, $finalProps);

            // 5. Check visibility
            if ($this->visibilityChecker !== null && !$this->visibilityChecker->isVisible($widget, $def)) {
                return new RenderedWidget(html: '');
            }

            // 6. Fetch data
            $data = $widget->getData();

            // 7. Resolve template
            $templatePath = $this->templateResolver->resolve($def, $variant);

            // 8. Render
            $html = '';
            if ($templatePath !== null && $this->templateEngine !== null) {
                $viewModel = $widget->toViewModel($data);
                $html = ($this->templateEngine)($templatePath, $viewModel);
            } elseif ($widget instanceof RenderableWidgetInterface) {
                $html = $widget->renderHtml($data);
            }
        } catch (\Throwable) {
            $empty = new RenderedWidget(html: '');
            $this->eventBus?->dispatch(new WidgetRendered(
                $def,
                $empty,
                -1.0,
            ));
            return $empty;
        }

        // 9. Collect assets (fresh collector per render — no leaks)
        $renderAssets = new AssetCollector();
        $renderAssets->collect($def->assets, $variant);

        // Also collect variant-specific assets if a variant is active
        if ($variant !== null) {
            $activeVariant = $def->variant($variant);
            if ($activeVariant !== null && $activeVariant->assets !== []) {
                $renderAssets->collect($activeVariant->assets);
            }
        }

        // 10. Build RenderedWidget
        $result = new RenderedWidget(
            html: $html,
            css: $renderAssets->getCss(),
            js: $renderAssets->getJs(),
            meta: [
                'name' => $name,
                'variant' => $variant,
                'cached' => false,
            ],
        );

        // 11. Store in cache
        if ($this->cache !== null && $def->cacheTtl !== null && $def->cacheTtl > 0) {
            $this->cache->set($cacheKey, $result, $def->cacheTtl);
            foreach ($def->cacheTags as $tag) {
                $this->cache->tag($cacheKey, $tag);
            }
        }

        // 12. Dispatch WidgetRendered event
        $renderTimeMs = (hrtime(true) - $startTime) / 1_000_000;
        $this->eventBus?->dispatch(new WidgetRendered($widget, $result, $renderTimeMs));

        // 13. Return
        return $result;
    }

    /**
     * Build a deterministic cache key from widget name, variant, and props.
     *
     * @param array<string, mixed> $props
     */
    private function buildCacheKey(string $name, ?string $variant, array $props): string
    {
        ksort($props);
        return 'widget:' . $name . ':' . ($variant ?? '') . ':' . md5(json_encode($props, JSON_THROW_ON_ERROR));
    }
}
