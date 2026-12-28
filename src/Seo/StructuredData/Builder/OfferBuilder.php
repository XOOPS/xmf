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
 * Typed builder for a schema.org Offer node body.
 * https://schema.org/Offer — required here: price, priceCurrency.
 *
 * Consumer: shop (product/ticket offers), eventsbook (ticket offers). Prices are
 * decimal strings (schema.org requires a plain number, not a currency-formatted
 * string) — pass Xmf\ValueObject\Money->toDecimalString()/amount at the call site.
 *
 * @tier api  @requires PHP 8.2+
 */
final class OfferBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'Offer';
    }

    protected function requiredProperties(): array
    {
        return ['price', 'priceCurrency'];
    }

    /** Decimal price string, e.g. '19.99' (no currency symbol, no thousands separators). */
    public function price(string $decimalPrice): self
    {
        return $this->set('price', $decimalPrice);
    }

    /** ISO-4217 currency code, e.g. 'USD'. */
    public function priceCurrency(string $iso4217): self
    {
        return $this->set('priceCurrency', $iso4217);
    }

    /** @param 'https://schema.org/InStock'|'https://schema.org/OutOfStock'|'https://schema.org/PreOrder'|string $availability */
    public function availability(string $availability): self
    {
        return $this->set('availability', $availability);
    }

    public function url(string $url): self
    {
        return $this->set('url', $url);
    }

    /** ISO-8601 datetime after which the offer is no longer valid. */
    public function validThrough(string $iso8601): self
    {
        return $this->set('validThrough', $iso8601);
    }

    /** Reference the Product/Event this offer is for, by its @id. */
    public function itemOfferedId(string $itemIdUri): self
    {
        return $this->reference('itemOffered', $itemIdUri);
    }
}
