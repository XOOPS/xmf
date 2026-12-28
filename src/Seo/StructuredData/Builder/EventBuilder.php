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
 * Typed builder for a schema.org Event node body.
 * https://schema.org/Event — required here: name, startDate.
 *
 * Usage:
 *   (new EventBuilder())
 *       ->name('Season Opener')
 *       ->startDate('2026-09-01T15:00:00Z')
 *       ->endDate('2026-09-01T17:00:00Z')
 *       ->locationId($venueIdUri)
 *       ->organizerId($orgIdUri)
 *       ->toArray();
 *
 * @tier api  @requires PHP 8.2+
 */
final class EventBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'Event';
    }

    protected function requiredProperties(): array
    {
        return ['name', 'startDate'];
    }

    public function name(string $name): self
    {
        return $this->set('name', $name);
    }

    public function description(string $description): self
    {
        return $this->set('description', $description);
    }

    /** ISO-8601 datetime, e.g. 2026-09-01T15:00:00Z. */
    public function startDate(string $iso8601): self
    {
        return $this->set('startDate', $iso8601);
    }

    public function endDate(string $iso8601): self
    {
        return $this->set('endDate', $iso8601);
    }

    public function url(string $url): self
    {
        return $this->set('url', $url);
    }

    public function image(string $imageUrl): self
    {
        return $this->set('image', $imageUrl);
    }

    /** @param 'https://schema.org/EventScheduled'|'https://schema.org/EventCancelled'|'https://schema.org/EventPostponed'|'https://schema.org/EventRescheduled'|string $status */
    public function eventStatus(string $status): self
    {
        return $this->set('eventStatus', $status);
    }

    /** Reference a Place node by its @id. */
    public function locationId(string $placeIdUri): self
    {
        return $this->reference('location', $placeIdUri);
    }

    /** Reference an Organization/Person node by its @id. */
    public function organizerId(string $organizerIdUri): self
    {
        return $this->reference('organizer', $organizerIdUri);
    }

    /** Reference an Offer node by its @id. */
    public function offersId(string $offerIdUri): self
    {
        return $this->reference('offers', $offerIdUri);
    }
}
