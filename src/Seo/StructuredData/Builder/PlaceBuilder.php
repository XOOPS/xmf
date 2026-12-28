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
 * Typed builder for a schema.org Place node body.
 * https://schema.org/Place — required here: name.
 *
 * Consumers: eventsbook (venues), directory (locations), sportsclub (grounds).
 * Referenced from Event/SportsEvent via `location`.
 *
 * @tier api  @requires PHP 8.2+
 */
final class PlaceBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'Place';
    }

    protected function requiredProperties(): array
    {
        return ['name'];
    }

    public function name(string $name): self
    {
        return $this->set('name', $name);
    }

    public function url(string $url): self
    {
        return $this->set('url', $url);
    }

    public function image(string $imageUrl): self
    {
        return $this->set('image', $imageUrl);
    }

    /** Emit a nested schema.org PostalAddress (all parts optional). */
    public function postalAddress(
        ?string $streetAddress = null,
        ?string $addressLocality = null,
        ?string $addressRegion = null,
        ?string $postalCode = null,
        ?string $addressCountry = null,
    ): self {
        $address = array_filter([
            '@type'           => 'PostalAddress',
            'streetAddress'   => $streetAddress,
            'addressLocality' => $addressLocality,
            'addressRegion'   => $addressRegion,
            'postalCode'      => $postalCode,
            'addressCountry'  => $addressCountry,
        ], static fn ($v): bool => $v !== null && $v !== '');

        return $this->set('address', $address);
    }

    /** Emit a schema.org GeoCoordinates node. */
    public function geo(float $latitude, float $longitude): self
    {
        return $this->set('geo', [
            '@type'     => 'GeoCoordinates',
            'latitude'  => $latitude,
            'longitude' => $longitude,
        ]);
    }
}
