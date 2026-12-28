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
final readonly class RenderedWidget
{
    /**
     * @param list<string>         $css
     * @param list<string>         $js
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public string $html,
        public array $css = [],
        public array $js = [],
        public array $meta = [],
    ) {
    }

    public function __toString(): string
    {
        return $this->html;
    }
}
