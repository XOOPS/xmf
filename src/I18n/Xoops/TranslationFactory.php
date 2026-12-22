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

namespace Xmf\I18n\Xoops;

use Xmf\I18n\Catalog\CatalogResolver;
use Xmf\I18n\Catalog\FallbackPolicy;
use Xmf\I18n\Catalog\RequestCache;
use Xmf\I18n\Loader\FilesystemLoader;
use Xmf\I18n\Loader\ManifestReader;
use Xmf\I18n\LocaleContext;
use Xmf\I18n\Locale\LegacyCodes;
use Xmf\I18n\Translation;
use Xmf\I18n\Xoops\Catalog\DbOverrideProvider;

/**
 * XOOPS binding: wires a {@see Translation} instance from the running XOOPS
 * environment (constants, $GLOBALS['xoopsConfig']). ONLY file (besides
 * {@see LegacyLanguageLoader}) in the Xmf\I18n tree permitted to reference
 * xoops_ functions and XOOPS_ constants — the engine tree itself stays XOOPS-unaware.
 *
 * Deliberately does NOT call {@see Translation::setInstance()} — the P2
 * preload sequence owns process-wide activation; this factory only builds.
 *
 * @internal
 *
 * @category  Xmf\I18n\Xoops\TranslationFactory
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class TranslationFactory
{
    /**
     * Build a fully-wired Translation instance for the current XOOPS
     * environment. Never throws.
     */
    public static function create(?string $legacyFolder = null, ?string $tag = null, bool $debug = false): Translation
    {
        if (null === $legacyFolder) {
            $configLanguage = $GLOBALS['xoopsConfig']['language'] ?? null;
            $legacyFolder   = is_string($configLanguage) ? $configLanguage : 'english';
        }

        if (null === $tag) {
            $tag = LegacyCodes::toTag($legacyFolder) ?? LegacyCodes::syntheticTag($legacyFolder);
        }

        $context = LocaleContext::of($tag, $legacyFolder);
        $database = $GLOBALS['xoopsDB'] ?? null;
        if (!($database instanceof \XoopsMySQLDatabase)) {
            $database = null;
        }

        $loader = new FilesystemLoader(self::coreRoot(), self::modulesRoot(), new RequestCache());
        $policy = new FallbackPolicy('en_US');
        $resolver = new CatalogResolver(
            $loader,
            $policy,
            new DbOverrideProvider($database, $context->tag),
            new LegacyLanguageLoader(),
            new ManifestReader(self::coreRoot(), self::modulesRoot())
        );

        return new Translation($resolver, $context, $debug);
    }

    /** {@see \XOOPS_ROOT_PATH} when defined, else ''. */
    public static function coreRoot(): string
    {
        return defined('XOOPS_ROOT_PATH') ? (string) constant('XOOPS_ROOT_PATH') : '';
    }

    /** The modules root directory: {@see \XOOPS_ROOT_PATH}/modules when defined, else ''. */
    public static function modulesRoot(): string
    {
        return defined('XOOPS_ROOT_PATH') ? (string) constant('XOOPS_ROOT_PATH') . '/modules' : '';
    }
}
