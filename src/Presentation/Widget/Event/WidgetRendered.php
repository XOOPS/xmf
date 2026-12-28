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

namespace Xmf\Presentation\Widget\Event;

use Xmf\Event\EventInterface;
use Xmf\Presentation\Widget\RenderedWidget;
use Xmf\Presentation\Widget\WidgetDefinition;
use Xmf\Presentation\Widget\WidgetInterface;

/**
 * Dispatched after a widget render attempt completes (success or failure).
 *
 * On success: $source is the WidgetInterface instance, $renderTimeMs > 0.
 * On failure: $source is the WidgetDefinition (widget may not exist), $renderTimeMs = -1.0.
 *
 * @tier extended
 */
final readonly class WidgetRendered implements EventInterface
{
    public function __construct(
        public WidgetInterface|WidgetDefinition $source,
        public RenderedWidget $result,
        public float $renderTimeMs,
    ) {
    }
}
