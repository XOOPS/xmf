<?php

declare(strict_types=1);

namespace Xmf\Test\Fixtures;

use Xmf\Presentation\Widget\AbstractWidget;
use Xmf\Presentation\Widget\Attribute\Prop;
use Xmf\Presentation\Widget\Attribute\Widget;

/**
 * Fixture widget that has both #[Widget] attribute AND extends AbstractWidget.
 * Used by WidgetRegistryTest for class discovery and create() tests.
 */
#[Widget(name: 'test:discoverable', title: 'Discoverable Widget', category: 'test', description: 'A discoverable test widget')]
class DiscoverableTestWidget extends AbstractWidget
{
    #[Prop(type: 'int', default: 10, label: 'Limit')]
    protected int $limit = 10;

    #[Prop(type: 'string', default: 'default', label: 'Label')]
    protected string $label = 'default';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return ['limit' => $this->limit, 'label' => $this->label];
    }
}
