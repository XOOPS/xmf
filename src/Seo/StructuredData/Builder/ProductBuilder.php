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
 * Typed builder for a schema.org Product node body.
 * https://schema.org/Product — required here: name.
 *
 * Consumer: shop (catalog + product detail pages). Offers are referenced by @id
 * (an Offer node built with OfferBuilder), never inlined.
 *
 * @tier api  @requires PHP 8.2+
 */
final class ProductBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'Product';
    }

    protected function requiredProperties(): array
    {
        return ['name'];
    }

    public function name(string $name): self
    {
        return $this->set('name', $name);
    }

    public function description(string $description): self
    {
        return $this->set('description', $description);
    }

    public function sku(string $sku): self
    {
        return $this->set('sku', $sku);
    }

    public function image(string $imageUrl): self
    {
        return $this->set('image', $imageUrl);
    }

    public function url(string $url): self
    {
        return $this->set('url', $url);
    }

    public function brand(string $brandName): self
    {
        return $this->set('brand', ['@type' => 'Brand', 'name' => $brandName]);
    }

    /** Reference an Offer node by its @id. */
    public function offersId(string $offerIdUri): self
    {
        return $this->reference('offers', $offerIdUri);
    }

    /**
     * Inline an Offer node body (the common Product rich-result shape, where the
     * price is a property of the product rather than a separately-addressable entity).
     */
    public function offers(OfferBuilder $offer): self
    {
        return $this->set('offers', $offer->toArray());
    }

    /** Reference an aggregate-rating node, or set inline rating values. */
    public function aggregateRating(float $ratingValue, int $reviewCount): self
    {
        return $this->set('aggregateRating', [
            '@type'       => 'AggregateRating',
            'ratingValue' => $ratingValue,
            'reviewCount' => $reviewCount,
        ]);
    }
}
