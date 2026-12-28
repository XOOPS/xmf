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
final readonly class WidgetPlacement
{
    /**
     * @param array<string, mixed> $props Per-placement prop overrides
     */
    public function __construct(
        public string $areaName,
        public string $widgetName,
        public int $weight = 50,
        public array $props = [],
        public ?string $variant = null,
        public ?string $pageFilter = null,
        public ?string $moduleFilter = null,
    ) {
    }
}
