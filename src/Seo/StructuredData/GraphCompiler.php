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
 * Aggregates registered StructuredDataProviderInterface instances into one
 * connected JSON-LD document for a page (or the `application/ld+json` gateway
 * representation). Nodes are keyed and deduplicated by @id; the single shared
 * @context (the hosted xoops-context.jsonld URL) is added here, never by
 * providers. See RFC-002.
 *
 * @tier api  @requires PHP 8.2+
 */
final class GraphCompiler
{
    public function __construct(private readonly string $contextUrl)
    {
        if ($contextUrl === '') {
            throw new \InvalidArgumentException('A @context URL is required.');
        }
    }

    /**
     * @param list<StructuredDataProviderInterface> $providers
     * @param list<string>                          $entityKeys
     *
     * @return array{'@context':string,'@graph':list<array<string,mixed>>}
     */
    public function compile(array $providers, array $entityKeys): array
    {
        /** @var array<string, array<string,mixed>> $nodes  @id => node */
        $nodes = [];

        foreach ($entityKeys as $key) {
            foreach ($providers as $provider) {
                if (!$provider->supports($key)) {
                    continue;
                }
                $id   = $provider->schemaId($key);
                $body = $provider->toStructuredData($key);
                if (array_key_exists('@context', $body)) {
                    throw new \DomainException(
                        'Provider ' . $provider::class . ' returned @context in a node body (RFC-002 §4.3).'
                    );
                }
                $node = ['@id' => $id, '@type' => $provider->schemaType()] + $body;
                $nodes[$id] = isset($nodes[$id]) ? $this->mergeNodes($nodes[$id], $node) : $node;
            }
        }

        return ['@context' => $this->contextUrl, '@graph' => array_values($nodes)];
    }

    /**
     * Emit a ready-to-embed <script type="application/ld+json"> block.
     * JSON_HEX_TAG neutralises any "</script>" sequence in the data.
     *
     * @param array<string,mixed> $document
     */
    public function toScriptTag(array $document): string
    {
        $json = json_encode(
            $document,
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        return '<script type="application/ld+json">' . $json . '</script>';
    }

    /**
     * Shallow-merge two descriptions of the same @id node: later non-empty values win,
     * @id/@type are preserved, and array-valued @type is unioned.
     *
     * @param array<string,mixed> $a
     * @param array<string,mixed> $b
     * @return array<string,mixed>
     */
    private function mergeNodes(array $a, array $b): array
    {
        $merged = $a;
        foreach ($b as $key => $value) {
            if ('@type' === $key) {
                $merged['@type'] = $this->unionTypes($a['@type'] ?? null, $value);
                continue;
            }
            if ($value !== null && $value !== '' && $value !== []) {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    private function unionTypes(mixed $left, mixed $right): mixed
    {
        $set = array_values(array_unique(array_merge((array) $left, (array) $right)));

        return count($set) === 1 ? $set[0] : $set;
    }
}
