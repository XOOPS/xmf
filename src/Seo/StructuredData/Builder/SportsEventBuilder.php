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
 * Typed builder for a schema.org SportsEvent node body.
 * https://schema.org/SportsEvent — required here: name, startDate.
 *
 * Consumer: sportsleague (fixtures/results). homeTeam/awayTeam/location are @id
 * references to SportsTeam/Place nodes; keep the result in the append-only result
 * log, not here — this is the public schedule node.
 *
 * @tier api  @requires PHP 8.2+
 */
final class SportsEventBuilder extends JsonLdBuilder
{
    public function schemaType(): string
    {
        return 'SportsEvent';
    }

    protected function requiredProperties(): array
    {
        return ['name', 'startDate'];
    }

    public function name(string $name): self
    {
        return $this->set('name', $name);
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

    public function sport(string $sport): self
    {
        return $this->set('sport', $sport);
    }

    /** @param 'https://schema.org/EventScheduled'|'https://schema.org/EventCancelled'|'https://schema.org/EventPostponed'|string $status */
    public function eventStatus(string $status): self
    {
        return $this->set('eventStatus', $status);
    }

    /** Reference the home SportsTeam node by its @id. */
    public function homeTeamId(string $teamIdUri): self
    {
        return $this->reference('homeTeam', $teamIdUri);
    }

    /** Reference the away SportsTeam node by its @id. */
    public function awayTeamId(string $teamIdUri): self
    {
        return $this->reference('awayTeam', $teamIdUri);
    }

    /** Reference the venue Place node by its @id. */
    public function locationId(string $placeIdUri): self
    {
        return $this->reference('location', $placeIdUri);
    }
}
