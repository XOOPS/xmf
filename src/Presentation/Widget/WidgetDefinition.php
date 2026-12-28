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
final readonly class WidgetDefinition
{
    /**
     * @param class-string<WidgetInterface>|null $class
     * @param list<WidgetVariantDef>             $variants
     * @param list<WidgetAssetDef>               $assets
     * @param list<string>                       $cacheTags
     * @param list<string|int>                   $visibilityGroups
     */
    public function __construct(
        public string $name,
        public string $title,
        public string $category,
        public ?int $cacheTtl,
        public ?string $template,
        public string $description,
        public ?string $class,
        public ?string $manifestPath,
        public ?string $dataProviderClass,
        private PropSchema $schema,
        public array $variants = [],
        public array $assets = [],
        public array $cacheTags = [],
        public array $visibilityGroups = [],
        public bool $isLazy = false,
        public string $lazyPlaceholder = '<div class="widget-loading"></div>',
        public bool $lazyNoscriptFallback = true,
        public bool $apiEnabled = false,
    ) {
    }

    public function propSchema(): PropSchema
    {
        return $this->schema;
    }

    public function isClassBased(): bool
    {
        return $this->class !== null;
    }

    public function isManifestBased(): bool
    {
        return $this->manifestPath !== null;
    }

    public function hasVariant(string $name): bool
    {
        return $this->variant($name) !== null;
    }

    public function variant(string $name): ?WidgetVariantDef
    {
        foreach ($this->variants as $v) {
            if ($v->name === $name) {
                return $v;
            }
        }
        return null;
    }
}
