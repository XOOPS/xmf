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
 * Typed builder for a schema.org Article node body.
 * https://schema.org/Article — required here: headline.
 *
 * Consumers: pagebuilder (pages/posts), seotoolkit (content), records (public notices).
 * author (Person) and publisher (Organization) are @id references.
 *
 * @tier api  @requires PHP 8.2+
 */
final class ArticleBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'Article';
    }

    protected function requiredProperties(): array
    {
        return ['headline'];
    }

    public function headline(string $headline): self
    {
        return $this->set('headline', $headline);
    }

    public function description(string $description): self
    {
        return $this->set('description', $description);
    }

    public function image(string $imageUrl): self
    {
        return $this->set('image', $imageUrl);
    }

    public function url(string $url): self
    {
        return $this->set('url', $url);
    }

    /** ISO-8601 datetime. */
    public function datePublished(string $iso8601): self
    {
        return $this->set('datePublished', $iso8601);
    }

    /** ISO-8601 datetime. */
    public function dateModified(string $iso8601): self
    {
        return $this->set('dateModified', $iso8601);
    }

    public function articleBody(string $body): self
    {
        return $this->set('articleBody', $body);
    }

    /** Reference the author Person node by its @id. */
    public function authorId(string $personIdUri): self
    {
        return $this->reference('author', $personIdUri);
    }

    /** Reference the publisher Organization node by its @id. */
    public function publisherId(string $organizationIdUri): self
    {
        return $this->reference('publisher', $organizationIdUri);
    }
}
