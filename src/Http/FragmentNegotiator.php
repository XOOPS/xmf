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

namespace Xmf\Http;

use Xmf\Http\Message\HttpRequest;

/**
 * FragmentNegotiator — reads the client-side hints (htmx, Alpine AJAX,
 * plain XHR) that indicate a request wants an HTML fragment rather than a
 * full page render, and resolves which named fragment(s) were requested.
 *
 * The allowlist passed to targets() is authoritative: an attacker-controlled
 * header can never select a fragment the caller did not explicitly permit.
 *
 * @tier extended
 */
final class FragmentNegotiator
{
    public static function wantsFragment(HttpRequest $request): bool
    {
        return $request->header('HX-Request') !== null
            || $request->header('X-Requested-Fragment') !== null
            || $request->header('X-Alpine-Request') !== null
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    public static function isHistoryRestore(HttpRequest $request): bool
    {
        return $request->header('HX-History-Restore-Request') !== null;
    }

    /**
     * @param list<string> $allowed
     * @return list<string>
     */
    public static function targets(HttpRequest $request, array $allowed): array
    {
        $raw = $request->header('X-Alpine-Target') ?? $request->header('X-Requested-Fragment') ?? '';
        $requested = preg_split('/\s+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_intersect($requested, $allowed));
    }
}
