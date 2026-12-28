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
use Xmf\Presentation\Widget\PropBag;
use Xmf\Presentation\Widget\WidgetDefinition;

/**
 * Dispatched before a widget is created and rendered.
 *
 * Carries the WidgetDefinition (metadata) and a mutable PropBag.
 * Listeners may:
 *   - Inspect the definition (name, category, schema, cacheTtl, etc.)
 *   - Mutate props via `$event->props->set('key', $value)`
 *
 * The widget instance does NOT exist yet — it is created AFTER this event
 * fires, using the final props from the PropBag. This guarantees that
 * listener mutations are reflected in the widget's hydrated state.
 *
 * @tier extended
 */
final readonly class WidgetRendering implements EventInterface
{
    public function __construct(
        public WidgetDefinition $definition,
        public PropBag $props,
        public ?string $variant,
    ) {
    }
}
