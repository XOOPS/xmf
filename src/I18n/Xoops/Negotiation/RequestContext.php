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

use Xmf\Request;

/**
 * Immutable snapshot of the request-shaped inputs the negotiation chain
 * reads from. Built once per phase via {@see fromRequest()} so resolvers
 * never touch superglobals directly (testability, and a single well-defined
 * "no session yet" boundary for Phase A).
 *
 * @category  Xmf\I18n\Xoops\Negotiation\RequestContext
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final readonly class RequestContext
{
    /**
     * @param array<string,mixed> $get
     * @param array<string,mixed> $cookie
     * @param array<string,mixed> $server
     * @param array<string,mixed> $session
     * @param array<string,mixed> $config
     */
    public function __construct(
        public array $get,
        public array $cookie,
        public array $server,
        public array $session,
        public ?object $user,
        public array $config,
        public bool $isAdmin,
        public bool $hasSession,
    ) {
    }

    /**
     * Build from PHP superglobals; never throws. $hasSession must be passed
     * explicitly by the caller (Phase A has no session yet; Phase B does) —
     * this class never inspects session_status() itself.
     */
    public static function fromRequest(bool $hasSession = false): self
    {
        $get = [
            'lang' => Request::getString('lang', '', 'GET'),
        ];
        $cookie = [
            'xoops_lang' => Request::getString('xoops_lang', '', 'COOKIE'),
            'xoops_admin_lang' => Request::getString('xoops_admin_lang', '', 'COOKIE'),
        ];
        $server = [
            'REQUEST_METHOD' => Request::getString('REQUEST_METHOD', '', 'SERVER', Request::MASK_ALLOW_RAW),
            'REQUEST_URI' => substr(
                Request::getString('REQUEST_URI', '', 'SERVER', Request::MASK_ALLOW_RAW),
                0,
                8192
            ),
            'HTTP_ACCEPT_LANGUAGE' => substr(
                Request::getString('HTTP_ACCEPT_LANGUAGE', '', 'SERVER', Request::MASK_ALLOW_RAW),
                0,
                4096
            ),
            'SCRIPT_NAME' => Request::getString('SCRIPT_NAME', '', 'SERVER', Request::MASK_ALLOW_RAW),
        ];
        $session = $hasSession
            ? ['xoops_lang' => Request::getString('xoops_lang', '', 'SESSION')]
            : [];

        $user = $GLOBALS['xoopsUser'] ?? null;
        $user = is_object($user) ? $user : null;

        $config = (isset($GLOBALS['xoopsConfig']) && is_array($GLOBALS['xoopsConfig'])) ? $GLOBALS['xoopsConfig'] : [];

        return new self($get, $cookie, $server, $session, $user, $config, self::detectAdmin($server), $hasSession);
    }

    /**
     * Backward-compatible alias retained for integrations written during the
     * 2.8 development cycle.
     */
    public static function fromGlobals(bool $hasSession = false): self
    {
        return self::fromRequest($hasSession);
    }

    /**
     * True when $server['SCRIPT_NAME'] denotes an admin request: exactly
     * '/admin.php', or any '/modules/{dirname}/admin/' path. No filesystem
     * access — string inspection only.
     *
     * @param array<string,mixed> $server
     */
    public static function detectAdmin(array $server): bool
    {
        $script = (string) ($server['SCRIPT_NAME'] ?? '');
        $script = str_replace('\\', '/', $script);

        if (str_ends_with($script, '/admin.php')) {
            return true;
        }

        return 1 === preg_match('#/modules/[^/]+/admin/#', $script);
    }
}
