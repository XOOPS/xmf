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

namespace Xmf\Seo\StructuredData\Testing;

use Xmf\Seo\StructuredData\Builder\EventBuilder;
use Xmf\Seo\StructuredData\IdUri;
use Xmf\Seo\StructuredData\StructuredDataProviderInterface;
use Xmf\ValueObject\Identifier\UlidId;

/**
 * Reference StructuredDataProviderInterface (schema.org Event) used by the
 * conformance suite and to smoke-test the GraphCompiler without a real module.
 *
 * @tier testing  @requires PHP 8.2+
 */
final class FakeEventProvider implements StructuredDataProviderInterface
{
    /** A deterministic, valid ULID this fixture knows about. */
    public const KNOWN_ULID = '01HZ0000000000000000000001';

    public function __construct(private readonly IdUri $idUri)
    {
    }

    public function schemaType(): string
    {
        return 'Event';
    }

    public function supports(string $entityKey): bool
    {
        return $entityKey === self::KNOWN_ULID;
    }

    public function schemaId(string $entityKey): string
    {
        return $this->idUri->for('Event', UlidId::fromString($entityKey));
    }

    public function toStructuredData(string $entityKey): array
    {
        if (!$this->supports($entityKey)) {
            throw new \InvalidArgumentException('Unknown entity key: ' . $entityKey);
        }

        return (new EventBuilder())
            ->name('Season Opener')
            ->startDate('2026-09-01T15:00:00Z')
            ->endDate('2026-09-01T17:00:00Z')
            ->organizerId($this->idUri->for('Organization', UlidId::fromString('01HZ00000000000000000000R1')))
            ->toArray();
    }
}
