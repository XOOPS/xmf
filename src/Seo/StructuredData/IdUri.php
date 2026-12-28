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

namespace Xmf\Seo\StructuredData;

use Xmf\ValueObject\Identifier\UlidId;

/**
 * Builds and parses the platform's canonical @id URI scheme.
 *
 * Scheme (frozen by RFC-002):   {siteBase}/id/{type}/{ulid}
 * Example:                      https://club.example/id/Event/01HZ0000000000000000000001
 *
 * The ULID is the entity's public identifier (Xmf\ValueObject\Identifier\UlidId).
 * @id URIs are stable and dereferenceable — a GET should resolve to the entity's
 * canonical page (HTML) or its JSON-LD (application/ld+json content negotiation).
 *
 * @tier api  @requires PHP 8.2+
 */
final readonly class IdUri
{
    public function __construct(private string $siteBase)
    {
        if ($siteBase === '' || !str_starts_with($siteBase, 'http')) {
            throw new \InvalidArgumentException('Site base must be an absolute http(s) URL.');
        }
    }

    /** Build the @id URI for a typed entity. */
    public function for(string $schemaType, UlidId $id): string
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $schemaType) !== 1) {
            throw new \InvalidArgumentException('Invalid schema type: ' . $schemaType);
        }

        return rtrim($this->siteBase, '/') . '/id/' . $schemaType . '/' . $id->toString();
    }

    /**
     * Parse an @id URI back into [type, ULID]. Returns null if it is not one of ours.
     *
     * @return array{0:string,1:UlidId}|null
     */
    public function parse(string $uri): ?array
    {
        $base = rtrim($this->siteBase, '/') . '/id/';
        if (!str_starts_with($uri, $base)) {
            return null;
        }
        $rest = substr($uri, strlen($base));
        [$type, $ulid] = array_pad(explode('/', $rest, 2), 2, '');
        if (preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $type) !== 1 || $ulid === '') {
            return null; // not a well-formed XOOPS @id
        }

        try {
            return [$type, UlidId::fromString($ulid)];
        } catch (\InvalidArgumentException) {
            return null; // correct prefix but malformed ULID → treat as not one of ours
        }
    }
}
