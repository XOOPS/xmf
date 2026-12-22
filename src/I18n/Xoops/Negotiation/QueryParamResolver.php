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

/**
 * Explicit `?lang=` override — highest priority, frontend only.
 *
 * An uninstalled locale is REJECTED (keeps whatever the rest of the chain
 * would have produced) rather than falling through to the floor: a typo'd
 * or malicious `?lang=` must never silently downgrade the visitor to
 * English when their session/cookie/browser preference is already correct.
 *
 * The 302 redirect (dropping `lang` from the query string once persisted)
 * deliberately fires BEFORE session_start() (Phase A, common.php:247) — a
 * first-time visitor's redirect carries no session cookie yet and picks one
 * up on the follow-up request; deferring to core.behavior.session.start
 * would add a second hook and re-entrancy for no visible benefit
 * (I-p2-decisions Q3).
 *
 * @category  Xmf\I18n\Xoops\Negotiation\QueryParamResolver
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class QueryParamResolver implements LocaleResolverInterface
{
    public function __construct(
        private readonly bool $enabled = true,
        private readonly string $param = 'lang',
        private readonly bool $persist = true,
        private readonly bool $redirect = true,
        private readonly ?EnabledLocales $locales = null,
    ) {
    }

    public function name(): string
    {
        return 'query-param';
    }

    public function priority(): int
    {
        return 10;
    }

    public function resolve(RequestContext $request): ?LocaleCandidate
    {
        if (!$this->enabled) {
            return null;
        }

        try {
            $raw = $request->get[$this->param] ?? null;
            if (!is_string($raw) || '' === $raw || strlen($raw) > 35) {
                return null;
            }
            if (1 !== preg_match('/^[A-Za-z0-9_-]{2,35}\z/', $raw)) {
                return null;
            }

            $candidate = ($this->locales ?? new EnabledLocales())->fromTag($raw);
            if (null === $candidate) {
                // Not installed: reject, keep whatever the rest of the chain resolves to.
                return null;
            }

            $accepted = new LocaleCandidate($candidate->tag, $candidate->legacyFolder, $this->name(), true);

            // Without the cookie, a redirect that drops the parameter would lose the choice.
            if ($this->persistCookie($accepted->legacyFolder)) {
                $this->maybeRedirect($request);
            }

            return $accepted;
        } catch (\Throwable) {
            return null;
        }
    }

    private function persistCookie(string $legacyFolder): bool
    {
        if (!$this->persist || !function_exists('xoops_setcookie')) {
            return false;
        }

        try {
            return false !== \xoops_setcookie(
                'xoops_lang',
                $legacyFolder,
                time() + 31536000,
                '/',
                defined('XOOPS_COOKIE_DOMAIN') ? (string) XOOPS_COOKIE_DOMAIN : '',
                null,
                true,
                'Lax'
            );
        } catch (\Throwable) {
            return false; // Cookie persistence must never break negotiation.
        }
    }

    private function maybeRedirect(RequestContext $request): void
    {
        if (!$this->redirect) {
            return;
        }
        if ('GET' !== (string) ($request->server['REQUEST_METHOD'] ?? '')) {
            return;
        }
        if (headers_sent()) {
            return;
        }

        $target = self::redirectTarget($request->server, $this->param);
        if (null === $target) {
            return;
        }

        header('Location: ' . $target, true, 302);
        exit;
    }

    /**
     * Pure, side-effect-free redirect-target builder: FAIL-CLOSED same-origin
     * guard. Exposed as a public static method so tests can exercise the
     * guard directly without triggering header()/exit(). Never echoes, never
     * calls redirect_header() — the target is built ONLY from XOOPS_URL plus
     * a validated request path, never from a Host header or the raw
     * REQUEST_URI's scheme/authority.
     *
     * @param array<string,mixed> $server
     */
    public static function redirectTarget(array $server, string $param): ?string
    {
        $uri = (string) ($server['REQUEST_URI'] ?? '');
        if ('' === $uri) {
            return null;
        }

        for ($i = 0, $len = strlen($uri); $i < $len; $i++) {
            if (ord($uri[$i]) < 0x20) {
                return null;
            }
        }

        // Defense in depth against CRLF response-splitting: reject a
        // percent-encoded CR/LF even though it is not a raw control byte —
        // a downstream proxy/decoder that unescapes the Location header's
        // path before re-emitting it must never be able to smuggle a header
        // injection through this guard.
        if (false !== stripos($uri, '%0d') || false !== stripos($uri, '%0a')) {
            return null;
        }

        if (str_contains($uri, '\\')) {
            return null;
        }
        if (str_starts_with($uri, '//') || str_starts_with($uri, '/\\')) {
            return null;
        }
        if (null !== parse_url($uri, PHP_URL_HOST)) {
            return null;
        }

        // Bounded percent-decoding for VALIDATION ONLY: a plain or
        // double-encoded backslash (%5c, %255c) must fail closed even though
        // the raw bytes above look clean. The redirect target below is built
        // from $uri (the ORIGINAL, validated string), never from the decoded
        // form, so this check can only reject — it never rewrites the target.
        if (self::decodedFormIsUnsafe($uri)) {
            return null;
        }

        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        $queryString = (string) (parse_url($uri, PHP_URL_QUERY) ?? '');
        parse_str($queryString, $query);
        unset($query[$param]);
        $qs = http_build_query($query);

        $base = '';
        if (defined('XOOPS_URL')) {
            $site = parse_url((string) XOOPS_URL);
            if (
                !is_array($site) || !isset($site['scheme'], $site['host'])
                || !in_array(strtolower($site['scheme']), ['http', 'https'], true)
            ) {
                return null;
            }
            // REQUEST_URI already includes the installation directory. Only
            // prepend the configured origin, never its path a second time.
            $base = $site['scheme'] . '://' . $site['host']
                . (isset($site['port']) ? ':' . $site['port'] : '');
        }

        return $base . $path . ('' !== $qs ? '?' . $qs : '');
    }

    /**
     * Decode up to 2 percent-decoding passes and reject if the DECODED form
     * contains a backslash, any control byte, or looks authority-shaped
     * (leading `//`, or a scheme) — a proxy/decoder downstream of this guard
     * that unescapes the path before re-emitting it must never be able to
     * smuggle a backslash-based open redirect or header injection through.
     * Bounded at 2 passes so this can never become an unbounded-decode DoS.
     */
    private static function decodedFormIsUnsafe(string $uri): bool
    {
        $decoded = $uri;
        for ($pass = 0; $pass < 2; $pass++) {
            $next = rawurldecode($decoded);
            if ($next === $decoded) {
                break;
            }
            $decoded = $next;
        }

        if (str_contains($decoded, '\\')) {
            return true;
        }

        for ($i = 0, $len = strlen($decoded); $i < $len; $i++) {
            if (ord($decoded[$i]) < 0x20) {
                return true;
            }
        }

        if (str_starts_with($decoded, '//')) {
            return true;
        }

        return null !== parse_url($decoded, PHP_URL_SCHEME);
    }
}
