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
final class AssetCollector
{
    /** @var list<string> */
    private array $css = [];

    /** @var list<string> */
    private array $jsHead = [];

    /** @var list<string> */
    private array $jsFooter = [];

    /**
     * Collect assets from a widget definition, optionally filtered by variant.
     *
     * @param list<WidgetAssetDef> $assets
     */
    public function collect(array $assets, ?string $variant = null): void
    {
        foreach ($assets as $asset) {
            // Skip variant-specific assets that don't match the current variant
            if ($asset->variant !== null && $asset->variant !== $variant) {
                continue;
            }

            if ($asset->css !== '' && !in_array($asset->css, $this->css, true)) {
                $this->css[] = $asset->css;
            }

            if ($asset->js !== '') {
                if ($asset->position === 'footer') {
                    if (!in_array($asset->js, $this->jsFooter, true)) {
                        $this->jsFooter[] = $asset->js;
                    }
                } else {
                    if (!in_array($asset->js, $this->jsHead, true)) {
                        $this->jsHead[] = $asset->js;
                    }
                }
            }
        }
    }

    /** @return list<string> */
    public function getCss(): array
    {
        return $this->css;
    }

    /** @return list<string> All JS (head + footer) */
    public function getJs(): array
    {
        return array_values(array_merge($this->jsHead, $this->jsFooter));
    }

    /** @return list<string> */
    public function getJsHead(): array
    {
        return $this->jsHead;
    }

    /** @return list<string> */
    public function getJsFooter(): array
    {
        return $this->jsFooter;
    }

    public function reset(): void
    {
        $this->css      = [];
        $this->jsHead   = [];
        $this->jsFooter = [];
    }
}
