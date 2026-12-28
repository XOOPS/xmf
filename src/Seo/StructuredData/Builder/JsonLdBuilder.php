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

use Xmf\Contract\Arrayable;

/**
 * Base for typed schema.org node-body builders. Subclasses expose fluent,
 * type-safe setters for the properties of one schema.org type and validate
 * required properties in build(). Output is a node BODY (no @context, no @id/@type
 * — the provider/compiler add those). Implements Xmf\Contract\Arrayable.
 *
 * @tier api  @requires PHP 8.2+
 */
abstract class JsonLdBuilder implements Arrayable
{
    /** @var array<string,mixed> */
    protected array $props = [];

    /** The bare schema.org type this builder targets (e.g. 'Event'). */
    abstract public function schemaType(): string;

    /** @return list<string> required schema.org property names. */
    abstract protected function requiredProperties(): array;

    /** Set a schema.org property (null/'' is ignored so optional fields stay absent). */
    protected function set(string $property, mixed $value): static
    {
        if ($value !== null && $value !== '') {
            $this->props[$property] = $value;
        }

        return $this;
    }

    /** Reference another graph node by its @id (e.g. an Event's organizer Organization). */
    protected function reference(string $property, ?string $id): static
    {
        if ($id !== null && $id !== '') {
            $this->props[$property] = ['@id' => $id];
        }

        return $this;
    }

    /**
     * @return array<string,mixed> validated node body
     * @throws \DomainException if a required property is missing
     */
    public function toArray(): array
    {
        foreach ($this->requiredProperties() as $required) {
            if (!array_key_exists($required, $this->props)) {
                throw new \DomainException(
                    sprintf('%s is missing required schema.org property "%s".', $this->schemaType(), $required)
                );
            }
        }

        return $this->props;
    }
}
