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

/**
 * A module implements this to declare that one of its public entities IS a
 * schema.org type, and how to project it into a JSON-LD node.
 *
 * The platform compiler (Xmf\Seo\StructuredData\GraphCompiler) collects every
 * registered provider, resolves cross-references by @id, and emits one
 * connected JSON-LD graph per page (and as `application/ld+json` from the
 * headless gateway). Frozen by RFC-002 — see docs.
 *
 * @tier api  @requires PHP 8.2+
 */
interface StructuredDataProviderInterface
{
    /**
     * The schema.org type this provider emits, e.g. 'Event', 'Product', 'Person'.
     * Must be a bare type name from https://schema.org (no URL, no '@').
     */
    public function schemaType(): string;

    /**
     * Whether this provider can describe the given entity key (e.g. a ULID or slug).
     */
    public function supports(string $entityKey): bool;

    /**
     * The stable, dereferenceable @id for the entity — a ULID-based URI
     * (see IdUri). The same @id MUST be produced for the same entity every time,
     * so other providers can reference this node instead of duplicating it.
     */
    public function schemaId(string $entityKey): string;

    /**
     * Project the entity into schema.org properties as a JSON-LD node body
     * (without @context; the compiler adds one shared @context). Values may be
     * scalars, nested nodes, or {"@id": "..."} references to other nodes.
     *
     * @return array<string, mixed>
     */
    public function toStructuredData(string $entityKey): array;
}
