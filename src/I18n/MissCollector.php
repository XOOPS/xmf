<?php

/**
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

declare(strict_types=1);

namespace Xmf\I18n;

use Xmf\I18n\Catalog\Resolution;
use Xmf\I18n\Catalog\ResolutionSource;

/**
 * Bounded request diagnostics for the translation observer and strict integration tests.
 * Retains identifiers only: never values, parameters, traces, or request/user data.
 */
final class MissCollector
{
    /** @var array<string,int> */
    private array $counts = [];

    /** @var array<string,array{dirname:string,domain:string,key:string,locale:string,resolved_locale:string,source:string,fallback:bool}> */
    private array $entries = [];

    private int $dropped = 0;
    private readonly int $maxEntries;

    public function __construct(private readonly bool $strict = false, int $maxEntries = 200)
    {
        $this->maxEntries = max(0, min(1000, $maxEntries));
    }

    /** @throws MissingTranslationException Only when strict diagnostics explicitly reject a miss. */
    public function __invoke(string $dirname, string $domain, string $key, Resolution $resolution, LocaleContext $context): void
    {
        $source = $resolution->source->value;
        $this->counts[$source] = ($this->counts[$source] ?? 0) + 1;
        $fallback = $resolution->found() && '' !== $resolution->locale && $resolution->locale !== $context->tag;
        if (
            ResolutionSource::Missing === $resolution->source
            || ResolutionSource::LegacyConstant === $resolution->source || $fallback
        ) {
            $id = hash('sha256', implode("\0", [$dirname, $domain, $key, $context->tag, $source, $resolution->locale]));
            if (!isset($this->entries[$id])) {
                if (count($this->entries) < $this->maxEntries) {
                    $this->entries[$id] = [
                        'dirname' => mb_substr($dirname, 0, 64, 'UTF-8'),
                        'domain' => mb_substr($domain, 0, 64, 'UTF-8'),
                        'key' => mb_substr($key, 0, 191, 'UTF-8'),
                        'locale' => mb_substr($context->tag, 0, 35, 'UTF-8'),
                        'resolved_locale' => mb_substr($resolution->locale, 0, 35, 'UTF-8'),
                        'source' => $source,
                        'fallback' => $fallback,
                    ];
                } else {
                    ++$this->dropped;
                }
            }
        }
        if ($this->strict && ResolutionSource::Missing === $resolution->source) {
            throw new MissingTranslationException('A translation lookup was missing; inspect the diagnostic collector.');
        }
    }

    /** @return array<string,int> Lookup counts remain accurate after the detail cap is reached. */
    public function counts(): array
    {
        return $this->counts;
    }

    public function total(): int
    {
        return array_sum($this->counts);
    }

    /** @return list<array<string,mixed>> */
    public function misses(): array
    {
        return $this->entriesFor(ResolutionSource::Missing);
    }

    /** @return list<array<string,mixed>> */
    public function legacyHits(): array
    {
        return $this->entriesFor(ResolutionSource::LegacyConstant);
    }

    /** @return list<array<string,mixed>> Includes core-domain/global hits in a fallback locale. */
    public function fallbacks(): array
    {
        return array_values(array_filter($this->entries, static fn (array $entry): bool => $entry['fallback']));
    }

    /** Number of detail-recording attempts dropped after the cap, not unique unseen keys. */
    public function dropped(): int
    {
        return $this->dropped;
    }

    /** Called when a diagnostics owner ends or begins a request. */
    public function reset(): void
    {
        $this->counts = [];
        $this->entries = [];
        $this->dropped = 0;
    }

    /** @return list<array<string,mixed>> */
    private function entriesFor(ResolutionSource $source): array
    {
        return array_values(array_filter($this->entries, static fn (array $entry): bool => $entry['source'] === $source->value));
    }
}
