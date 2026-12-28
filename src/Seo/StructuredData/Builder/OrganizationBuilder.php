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
 * Typed builder for a schema.org Organization node body.
 * https://schema.org/Organization — required here: name.
 *
 * Consumers: directory (departments/org), sportsclub (clubs/teams), the site itself
 * (publisher of Articles). Postal address is emitted as a nested PostalAddress node.
 *
 * @tier api  @requires PHP 8.2+
 */
final class OrganizationBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'Organization';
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

    public function logo(string $logoUrl): self
    {
        return $this->set('logo', $logoUrl);
    }

    public function description(string $description): self
    {
        return $this->set('description', $description);
    }

    public function email(string $email): self
    {
        return $this->set('email', $email);
    }

    public function telephone(string $telephone): self
    {
        return $this->set('telephone', $telephone);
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

    /** Reference a parent Organization node by its @id. */
    public function parentOrganizationId(string $organizationIdUri): self
    {
        return $this->reference('parentOrganization', $organizationIdUri);
    }
}
