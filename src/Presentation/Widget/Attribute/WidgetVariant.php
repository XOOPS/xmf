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

namespace Xmf\Presentation\Widget\Attribute;

/** @tier extended */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class WidgetVariant
{
    /**
     * @param array<string, mixed> $defaultProps Default prop values for this variant.
     */
    public function __construct(
        public string $name,
        public string $template,
        public array $defaultProps = [],
    ) {
    }
}
