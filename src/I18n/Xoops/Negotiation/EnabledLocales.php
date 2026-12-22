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
use Xmf\I18n\Security\PathException;
use Xmf\I18n\Security\PathGuard;
use Xmf\I18n\Xoops\Registry\LocaleRegistry;

/**
 * The "enabled locale" set, resolved through a 3-step ladder and memoised:
 * (1) an explicit injected folder list, (2) the P3 i18n_locales-backed
 * {@see LocaleRegistry}, (3) the P2 {@see \XoopsLists::getLangList()} scandir
 * fallback. The public surface is deliberately stable across the P2 -> P3
 * change: a registry that is absent, unmigrated, or seeded-but-empty falls
 * straight through to the scandir behaviour a browsing user already sees —
 * this class must behave byte-identically to P2 when no registry is given.
 *
 * Release-blocker guard (99-Addendum doc 02 §10): no untrusted value reaches
 * a filesystem path or $xoopsConfig['language'] unvalidated — every
 * fromTag()/fromFolder() input is pushed through {@see PathGuard} before any
 * comparison, and a rejection always resolves to null rather than throwing.
 *
 * @category  Xmf\I18n\Xoops\Negotiation\EnabledLocales
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class EnabledLocales
{
    /**
     * @param list<string>|null $folders  null => resolve via the 3-step ladder below
     * @param LocaleRegistry|null $registry P3 registry source; null => skip straight
     *                                       to the {@see \XoopsLists::getLangList()} fallback
     */
    public function __construct(
        private ?array $folders = null,
        private ?LocaleRegistry $registry = null,
    ) {
    }

    /** @return list<string> installed legacy language folder names */
    public function folders(): array
    {
        if (null !== $this->folders) {
            return $this->folders;
        }

        $fromRegistry = (null !== $this->registry) ? $this->registry->enabledFolders() : [];
        if ([] !== $fromRegistry) {
            return $this->folders = $fromRegistry;
        }

        return $this->folders = (class_exists(\XoopsLists::class) && method_exists(\XoopsLists::class, 'getLangList'))
            ? array_values((array) \XoopsLists::getLangList())
            : ['english'];
    }

    /**
     * Re-validate an already-built candidate against the enabled set.
     * {@see FloorResolver}'s candidate deliberately bypasses this method (see
     * {@see \Xmf\I18n\Xoops\Negotiation\LocaleNegotiator}) so the floor can
     * never fail even when 'english' is not (yet) an installed folder.
     */
    public function accept(?LocaleCandidate $candidate): ?LocaleCandidate
    {
        if (null === $candidate) {
            return null;
        }
        if (!PathGuard::isSafeComponent($candidate->legacyFolder)) {
            return null;
        }
        if (!in_array($candidate->legacyFolder, $this->folders(), true)) {
            return null;
        }

        return $candidate;
    }

    /**
     * Resolve a candidate from an untrusted tag-shaped string. A known
     * legacy folder alias (e.g. "french") is accepted via {@see LegacyCodes}
     * directly; anything else must already be an exact canonical locale tag
     * ({@see PathGuard::locale()} never auto-corrects casing) — this
     * deliberately rejects a non-canonically-cased tag such as "en_us"
     * rather than silently rewriting it to "en_US".
     */
    public function fromTag(string $tag): ?LocaleCandidate
    {
        try {
            $legacyTag  = LegacyCodes::toTag($tag);
            $normalized = (null !== $legacyTag) ? $legacyTag : PathGuard::locale($tag);

            if (null !== $this->registry) {
                $row = $this->registry->byTag($normalized);
                if (
                    null !== $row
                    && $row->isEnabled
                    && PathGuard::isSafeComponent($row->legacyFolder)
                ) {
                    return new LocaleCandidate($row->tag, $row->legacyFolder, 'enabled');
                }
            }

            // An unmapped tag must be REJECTED, not silently coerced to English: a request for
            // '?lang=xx' has to leave the active locale alone (and skip the cookie write and the
            // strip-redirect), not switch the site to English. Legitimate regional variants still
            // resolve here because LegacyCodes::toLegacy() already performs a base-language match
            // (e.g. 'en_GB' -> 'english'). A custom pack whose tag LegacyCodes does not know is
            // still reachable by folder name through fromFolder().
            $legacyFolder = LegacyCodes::toLegacy($normalized);
            // Several folders can stand for one tag: prefer the one that is enabled.
            foreach ($this->folders() as $folder) {
                if (LegacyCodes::toTag($folder) === $normalized) {
                    $legacyFolder = $folder;
                    break;
                }
            }
            if (null === $legacyFolder || !PathGuard::isSafeComponent($legacyFolder)) {
                return null;
            }
            if (!in_array($legacyFolder, $this->folders(), true)) {
                return null;
            }

            return new LocaleCandidate($normalized, $legacyFolder, 'enabled');
        } catch (PathException) {
            return null;
        }
    }

    /**
     * Resolve a candidate from an untrusted legacy-folder-shaped string
     * (as stored in a cookie/session/$xoopsConfig['language']).
     */
    public function fromFolder(string $folder): ?LocaleCandidate
    {
        try {
            if (!PathGuard::isSafeComponent($folder)) {
                return null;
            }
            if (!in_array($folder, $this->folders(), true)) {
                return null;
            }

            $row = null !== $this->registry ? $this->registry->byFolder($folder) : null;
            $tag = null !== $row && $row->isEnabled
                ? $row->tag
                : (LegacyCodes::toTag($folder) ?? LegacyCodes::syntheticTag($folder));

            return new LocaleCandidate($tag, $folder, 'enabled');
        } catch (\Throwable) {
            return null;
        }
    }
}
