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
 * Typed builder for a schema.org Person node body.
 * https://schema.org/Person — required here: name.
 *
 * Consumers: directory (staff/people), lightcrm (constituents), sportsclub (members),
 * pagebuilder/records (authors). Employer/team relations are @id references.
 *
 * @tier api  @requires PHP 8.2+
 */
final class PersonBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'Person';
    }

    protected function requiredProperties(): array
    {
        return ['name'];
    }

    public function name(string $name): self
    {
        return $this->set('name', $name);
    }

    public function jobTitle(string $jobTitle): self
    {
        return $this->set('jobTitle', $jobTitle);
    }

    public function email(string $email): self
    {
        return $this->set('email', $email);
    }

    public function telephone(string $telephone): self
    {
        return $this->set('telephone', $telephone);
    }

    public function image(string $imageUrl): self
    {
        return $this->set('image', $imageUrl);
    }

    public function url(string $url): self
    {
        return $this->set('url', $url);
    }

    public function description(string $description): self
    {
        return $this->set('description', $description);
    }

    /** Reference the employing Organization node by its @id. */
    public function worksForId(string $organizationIdUri): self
    {
        return $this->reference('worksFor', $organizationIdUri);
    }

    /** Reference an Organization the person is a member of, by its @id. */
    public function memberOfId(string $organizationIdUri): self
    {
        return $this->reference('memberOf', $organizationIdUri);
    }
}
