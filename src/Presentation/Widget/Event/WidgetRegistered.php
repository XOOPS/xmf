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
use Xmf\Presentation\Widget\WidgetDefinition;

/**
 * Dispatched when a widget definition is added to the registry.
 *
 * Listeners may react to newly available widgets for warm-up, discovery, or logging.
 *
 * @tier extended
 */
final readonly class WidgetRegistered implements EventInterface
{
    public function __construct(
        public WidgetDefinition $definition,
    ) {
    }
}
