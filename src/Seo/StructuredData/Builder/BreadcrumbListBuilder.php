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

namespace Xmf\Seo\StructuredData\Builder;

/**
 * Typed builder for a schema.org BreadcrumbList node body.
 * https://schema.org/BreadcrumbList — required here: itemListElement (>= 1 crumb).
 *
 * Consumers: seotoolkit, pagebuilder, and any module rendering a navigational trail.
 * Positions are assigned automatically in insertion order (1-based), per Google's
 * breadcrumb guidance.
 *
 * @tier api  @requires PHP 8.2+
 */
final class BreadcrumbListBuilder extends JsonLdBuilder
{
    /** @var list<array<string,mixed>> */
    private array $crumbs = [];

    public function schemaType(): string
    {
        return 'BreadcrumbList';
    }

    protected function requiredProperties(): array
    {
        return ['itemListElement'];
    }

    /** Append a crumb; position is assigned automatically (1-based, insertion order). */
    public function push(string $name, string $url): self
    {
        $this->crumbs[] = [
            '@type'    => 'ListItem',
            'position' => count($this->crumbs) + 1,
            'name'     => $name,
            'item'     => $url,
        ];
        $this->props['itemListElement'] = $this->crumbs;

        return $this;
    }
}
