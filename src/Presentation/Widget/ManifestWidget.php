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
final class ManifestWidget implements WidgetInterface
{
    /** @param array<string, mixed> $resolvedProps */
    public function __construct(
        private readonly WidgetDefinition $definition,
        private readonly array $resolvedProps,
        private readonly ?DataProviderInterface $dataProvider = null,
    ) {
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
    public function getData(): array
    {
        if ($this->dataProvider !== null) {
            return $this->dataProvider->getData($this->resolvedProps);
        }

        return $this->resolvedProps;
    }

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
}
