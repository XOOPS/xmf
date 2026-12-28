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

use Xmf\Presentation\Widget\Attribute\Prop;

/** @tier extended */
abstract class AbstractWidget implements WidgetInterface
{
    /** @var array<string, mixed> */
    protected array $resolvedProps = [];

    /** @param array<string, mixed> $props */
    public function __construct(
        protected readonly WidgetDefinition $definition,
        array $props = [],
    ) {
        $this->resolvedProps = $definition->propSchema()->resolve($props);
        $this->hydrate($this->resolvedProps);
    }

    public function name(): string
    {
        return $this->definition->name;
    }

    public function title(): string
    {
        return $this->definition->title;
    }

    public function category(): string
    {
        return $this->definition->category;
    }

    public function propSchema(): PropSchema
    {
        return $this->definition->propSchema();
    }

    /** @return array<string, mixed> */
    public function props(): array
    {
        return $this->resolvedProps;
    }

    /** @return array<string, mixed> */
    abstract public function getData(): array;

    public function isVisible(): bool
    {
        return true;
    }

    /**
     * @param array<string, mixed>|null $precomputedData
     * @return array<string, mixed>
     */
    public function toViewModel(?array $precomputedData = null): array
    {
        $data = $precomputedData ?? $this->getData();

        return array_merge($data, [
            'widget_name'  => $this->name(),
            'widget_title' => $this->title(),
            'widget_props' => $this->resolvedProps,
        ]);
    }

    /**
     * Hydrate #[Prop]-annotated properties from resolved props.
     *
     * @param array<string, mixed> $props
     */
    private function hydrate(array $props): void
    {
        $ref = new \ReflectionClass($this);
        foreach ($ref->getProperties() as $property) {
            $attrs = $property->getAttributes(Prop::class);
            if ($attrs !== [] && array_key_exists($property->getName(), $props)) {
                $property->setValue($this, $props[$property->getName()]);
            }
        }
    }
}
