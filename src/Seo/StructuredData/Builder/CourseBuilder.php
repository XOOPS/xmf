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
 * Typed builder for a schema.org Course node body.
 * https://schema.org/Course — required here: name.
 *
 * Consumer: lmscourses (course catalog + detail). provider is an Organization @id
 * reference; a paid course references an Offer @id.
 *
 * @tier api  @requires PHP 8.2+
 */
final class CourseBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'Course';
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

    public function url(string $url): self
    {
        return $this->set('url', $url);
    }

    public function courseCode(string $code): self
    {
        return $this->set('courseCode', $code);
    }

    public function image(string $imageUrl): self
    {
        return $this->set('image', $imageUrl);
    }

    /** Reference the providing Organization node by its @id. */
    public function providerId(string $organizationIdUri): self
    {
        return $this->reference('provider', $organizationIdUri);
    }

    /** Reference an Offer node (paid course) by its @id. */
    public function offersId(string $offerIdUri): self
    {
        return $this->reference('offers', $offerIdUri);
    }
}
