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

namespace Xmf\Presentation\Widget\Manifest;

use Xmf\Presentation\Widget\PropSchema;
use Xmf\Presentation\Widget\WidgetAssetDef;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetVariantDef;

/** @tier extended */
final class ManifestDiscovery
{
    /**
     * Scan a directory recursively for widget.json files.
     * Returns array of WidgetDefinition keyed by widget name.
     *
     * @return array<string, WidgetDefinition>
     */
    public function discover(string $directory): array
    {
        $definitions = [];

        if (!is_dir($directory)) {
            return $definitions;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
        );

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getFilename() !== 'widget.json') {
                continue;
            }

            $def = $this->parseManifest($file->getPathname());
            if ($def !== null) {
                $definitions[$def->name] = $def;
            }
        }

        return $definitions;
    }

    /**
     * Parse a single widget.json file into a WidgetDefinition.
     */
    private function parseManifest(string $path): ?WidgetDefinition
    {
        $content = file_get_contents($path);
        if ($content === false) {
            return null;
        }

        $data = json_decode($content, true);
        if (!is_array($data)) {
            return null;
        }

        // Required field
        $name = $data['name'] ?? null;
        if (!is_string($name) || $name === '') {
            return null;
        }

        // Normalize XBB-style 'attributes' key to 'props'
        $propsRaw = $data['props'] ?? $data['attributes'] ?? [];
        if (!is_array($propsRaw)) {
            $propsRaw = [];
        }

        // Ensure each prop entry is an array<string, mixed> for PropSchema::fromManifest
        /** @var array<string, array<string, mixed>> $normalizedProps */
        $normalizedProps = [];
        foreach ($propsRaw as $propName => $propDef) {
            /** @var array<string, mixed> $propDefTyped */
            $propDefTyped = is_array($propDef) ? $propDef : [];
            $normalizedProps[(string) $propName] = $propDefTyped;
        }

        // Build PropSchema from manifest
        $schema = PropSchema::fromManifest($normalizedProps);

        // Parse variants
        $variants = [];
        $variantsRaw = $data['variants'] ?? [];
        if (is_array($variantsRaw)) {
            foreach ($variantsRaw as $vName => $vDef) {
                if (!is_array($vDef) || !isset($vDef['template'])) {
                    continue;
                }

                $vTemplate = $vDef['template'];
                if (!is_string($vTemplate)) {
                    continue;
                }

                $vDefaultProps = $vDef['props'] ?? $vDef['defaultProps'] ?? [];
                /** @var array<string, mixed> $vDefaultPropsTyped */
                $vDefaultPropsTyped = is_array($vDefaultProps) ? $vDefaultProps : [];

                // Parse variant-specific assets
                $vAssets = [];
                $vAssetsRaw = $vDef['assets'] ?? [];
                if (is_array($vAssetsRaw)) {
                    $vCssList = is_array($vAssetsRaw['css'] ?? null) ? $vAssetsRaw['css'] : [];
                    $vJsList = is_array($vAssetsRaw['js'] ?? null) ? $vAssetsRaw['js'] : [];
                    foreach ($vCssList as $vCss) {
                        if (is_scalar($vCss)) {
                            $vAssets[] = new WidgetAssetDef(css: (string) $vCss, variant: (string) $vName);
                        }
                    }
                    foreach ($vJsList as $vJs) {
                        if (is_scalar($vJs)) {
                            $vAssets[] = new WidgetAssetDef(js: (string) $vJs, variant: (string) $vName);
                        }
                    }
                }

                $variants[] = new WidgetVariantDef(
                    name: (string) $vName,
                    template: $vTemplate,
                    defaultProps: $vDefaultPropsTyped,
                    assets: $vAssets,
                );
            }
        }

        // Parse assets
        $assets = [];
        $assetsRaw = $data['assets'] ?? [];
        if (is_array($assetsRaw)) {
            // Handle {"css": ["a.css", "b.css"], "js": ["c.js"]} format
            $cssList = $assetsRaw['css'] ?? [];
            $jsList  = $assetsRaw['js'] ?? [];

            if (is_array($cssList)) {
                foreach ($cssList as $css) {
                    if (is_scalar($css)) {
                        $assets[] = new WidgetAssetDef(css: (string) $css);
                    }
                }
            }
            if (is_array($jsList)) {
                foreach ($jsList as $js) {
                    if (is_scalar($js)) {
                        $assets[] = new WidgetAssetDef(js: (string) $js);
                    }
                }
            }
        }

        // Parse cache tags — must be list<string>
        $cacheTags = [];
        $tagsRaw = $data['cacheTags'] ?? [];
        if (is_array($tagsRaw)) {
            foreach ($tagsRaw as $tag) {
                if (is_scalar($tag)) {
                    $cacheTags[] = (string) $tag;
                }
            }
        }

        // Parse visibility groups
        $visibility = [];
        $visRaw = $data['visibility'] ?? [];
        if (is_array($visRaw)) {
            foreach ($visRaw as $group) {
                if (is_string($group) || is_int($group)) {
                    $visibility[] = $group;
                }
            }
        }

        $title = $data['title'] ?? '';
        $category = $data['category'] ?? '';
        $description = $data['description'] ?? '';
        $template = isset($data['template']) && is_string($data['template']) ? $data['template'] : null;
        $cacheTtlRaw = $data['cacheTtl'] ?? null;
        $cacheTtl = is_scalar($cacheTtlRaw) ? (int) $cacheTtlRaw : null;
        $dataProvider = isset($data['dataProvider']) && is_string($data['dataProvider'])
            ? $data['dataProvider']
            : null;

        // Parse lazy rendering options
        $isLazy = (bool) ($data['lazy'] ?? false);
        $lazyPlaceholder = is_string($data['lazyPlaceholder'] ?? null)
            ? $data['lazyPlaceholder']
            : '<div class="widget-loading"></div>';
        $lazyNoscriptFallback = (bool) ($data['lazyNoscriptFallback'] ?? true);

        // Parse API opt-in flag
        $apiEnabled = (bool) ($data['api'] ?? false);

        return new WidgetDefinition(
            name: $name,
            title: is_scalar($title) ? (string) $title : '',
            category: is_scalar($category) ? (string) $category : '',
            cacheTtl: $cacheTtl,
            template: $template,
            description: is_scalar($description) ? (string) $description : '',
            class: null,
            manifestPath: $path,
            dataProviderClass: $dataProvider,
            schema: $schema,
            variants: $variants,
            assets: $assets,
            cacheTags: $cacheTags,
            visibilityGroups: $visibility,
            isLazy: $isLazy,
            lazyPlaceholder: $lazyPlaceholder,
            lazyNoscriptFallback: $lazyNoscriptFallback,
            apiEnabled: $apiEnabled,
        );
    }
}
