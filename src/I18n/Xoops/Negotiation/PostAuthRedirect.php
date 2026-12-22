<?php

declare(strict_types=1);

namespace Xmf\I18n\Xoops\Negotiation;

/**
 * One-shot refresh after authentication discovers a different preferred locale.
 * Reuses the same-origin redirect guard; never replays POST or AJAX requests.
 *
 * @copyright (c) 2026 XOOPS Project (https://xoops.org)
 * @license GNU GPL 2.0 or later
 */
final class PostAuthRedirect
{
    public const MARKER = '_i18n_loc';

    /** @param array<string,mixed> $server Validated request snapshot from the preload. */
    public static function target(array $server, bool $alreadyRefreshed = false, string $sapi = PHP_SAPI): ?string
    {
        if (
            $alreadyRefreshed || in_array($sapi, ['cli', 'phpdbg'], true)
            || !in_array(strtoupper((string) ($server['REQUEST_METHOD'] ?? '')), ['GET', 'HEAD'], true)
            || 'xmlhttprequest' === strtolower((string) ($server['HTTP_X_REQUESTED_WITH'] ?? ''))
        ) {
            return null;
        }

        $base = QueryParamResolver::redirectTarget($server, 'lang');
        if (null === $base) {
            return null;
        }

        return $base . (str_contains($base, '?') ? '&' : '?') . self::MARKER . '=1';
    }
}
