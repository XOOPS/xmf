<?php

declare(strict_types=1);

namespace Xmf\Test\Fixtures;

use Xmf\Presentation\Widget\AbstractWidget;
use Xmf\Presentation\Widget\Attribute\Prop;

/**
 * Minimal concrete AbstractWidget used exclusively by ManifestWidgetTest.
 */
class ConcreteTestWidget extends AbstractWidget
{
    #[Prop(type: 'int', default: 5)]
    protected int $limit = 5;

    #[Prop(type: 'string', default: 'hello')]
    protected string $greeting = 'hello';

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return ['items' => ['a', 'b', 'c'], 'limit' => $this->limit];
    }
}
