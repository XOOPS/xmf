<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\I18n\Xoops\Negotiation;

use Xmf\I18n\Locale\LegacyCodes;

/**
 * Browser `Accept-Language` negotiation. OFF by default (a site opts in);
 * when $firstVisitOnly, it only speaks for a visitor with no cookie,
 * session preference, or logged-in user yet — once any of those exist, the
 * browser header must never override an already-established choice.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\AcceptLanguageResolver
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class AcceptLanguageResolver implements LocaleResolverInterface
{
    private const MAX_ENTRIES = 16;

    public function __construct(
        private readonly bool $enabled = false,
        private readonly bool $firstVisitOnly = true,
        private readonly ?EnabledLocales $locales = null,
    ) {
    }

    public function name(): string
    {
        return 'accept-language';
    }

    public function priority(): int
    {
        return 60;
    }

    public function resolve(RequestContext $request): ?LocaleCandidate
    {
        if (!$this->enabled) {
            return null;
        }

        try {
            if ($this->firstVisitOnly && $this->hasEstablishedPreference($request)) {
                return null;
            }

            $header = (string) ($request->server['HTTP_ACCEPT_LANGUAGE'] ?? '');
            if ('' === trim($header)) {
                return null;
            }

            $enabled = $this->locales ?? new EnabledLocales();
            foreach ($this->parse($header) as $tag) {
                $normalizedTag = str_replace('-', '_', $tag);

                $candidate = $enabled->fromTag($normalizedTag);
                if (null !== $candidate) {
                    return new LocaleCandidate($candidate->tag, $candidate->legacyFolder, $this->name(), false);
                }

                $base = strtolower(explode('_', $normalizedTag)[0]);
                foreach ($enabled->folders() as $folder) {
                    $folderTag = LegacyCodes::toTag($folder);
                    if (null !== $folderTag && strtolower(explode('_', $folderTag)[0]) === $base) {
                        return new LocaleCandidate($folderTag, $folder, $this->name(), false);
                    }
                }
            }

            return null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function hasEstablishedPreference(RequestContext $request): bool
    {
        if (
            is_string($request->cookie['xoops_lang'] ?? null)
            && '' !== $request->cookie['xoops_lang']
        ) {
            return true;
        }
        if (
            $request->hasSession
            && is_string($request->session['xoops_lang'] ?? null)
            && '' !== $request->session['xoops_lang']
        ) {
            return true;
        }

        return null !== $request->user;
    }

    /** @return list<string> language tags, capped at 16 entries, q-sorted descending (stable) */
    private function parse(string $header): array
    {
        $entries = array_slice(array_map('trim', explode(',', $header)), 0, self::MAX_ENTRIES);

        $parsed = [];
        foreach ($entries as $index => $entry) {
            if ('' === $entry) {
                continue;
            }

            $tag = $entry;
            $q   = 1.0;
            if (str_contains($entry, ';')) {
                [$tag, $qPart] = array_map('trim', explode(';', $entry, 2));
                // q=0 means explicitly NOT acceptable (RFC 9110 §12.5.1); a
                // malformed q value is likewise discarded rather than
                // silently defaulted to 1.
                if (1 !== preg_match('/^q=(0(\.[0-9]{1,3})?|1(\.0{1,3})?)$/', $qPart, $m)) {
                    continue;
                }
                $q = (float) $m[1];
                if ($q <= 0.0) {
                    continue;
                }
            }

            if ('' === $tag || strlen($tag) > 35) {
                continue;
            }

            $parsed[] = ['tag' => $tag, 'q' => $q, 'i' => $index];
        }

        usort($parsed, static function (array $a, array $b): int {
            $cmp = $b['q'] <=> $a['q'];

            return (0 !== $cmp) ? $cmp : ($a['i'] <=> $b['i']);
        });

        return array_column($parsed, 'tag');
    }
}
