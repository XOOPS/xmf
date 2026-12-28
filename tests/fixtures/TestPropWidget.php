<?php

declare(strict_types=1);

namespace Xmf\Test\Fixtures;

use Xmf\Presentation\Widget\Attribute\Prop;
use Xmf\Presentation\Widget\Attribute\Widget;

#[Widget(name: 'test:prop_widget', title: 'Test Prop Widget')]
class TestPropWidget
{
    #[Prop(type: 'int', default: 5, min: 1, max: 50, label: 'Limit')]
    protected int $limit;

    #[Prop(type: 'string', default: 'hello', maxLength: 100, label: 'Title')]
    protected string $title;

    #[Prop(type: 'select', default: 'list', options: ['list', 'grid', 'carousel'], label: 'Layout')]
    protected string $layout;

    // This property has no #[Prop] — should be ignored by PropSchema
    protected string $internal = 'ignored';
}
