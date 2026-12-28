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
final readonly class WidgetVariantDef
{
    /**
     * @param array<string, mixed> $defaultProps
     * @param list<WidgetAssetDef> $assets Variant-specific assets (CSS/JS)
     */
    public function __construct(
        public string $name,
        public string $template,
        public array $defaultProps = [],
        public array $assets = [],
    ) {
    }
}
