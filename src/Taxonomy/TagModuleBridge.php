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

namespace Xmf\Taxonomy;

use Xmf\Taxonomy\Event\TermAssigned;
use Xmf\Taxonomy\Event\TermUnassigned;

/**
 * Event-driven bridge that syncs XMF taxonomy 'tags' vocabulary
 * to the legacy XOOPS Tag module.
 *
 * Register as an EventBus listener for TermAssigned and TermUnassigned.
 * Only syncs terms from the 'tags' vocabulary; other taxonomies
 * (categories, custom) remain XMF-only.
 *
 * If the Tag module is not installed, events are silently ignored.
 *
 * Usage:
 *   $bridge = new TagModuleBridge('xmfblog', $moduleId, 0, $taxonomyManager);
 *   $provider->addListener(TermAssigned::class, [$bridge, 'onTermAssigned']);
 *   $provider->addListener(TermUnassigned::class, [$bridge, 'onTermUnassigned']);
 *
 * @tier     infrastructure
 * @requires PHP 8.4+
 */
class TagModuleBridge
{
    /**
     * @param string              $moduleDirname    Module dirname to filter events for (e.g. 'xmfblog')
     * @param int                 $moduleId         XOOPS module ID (from xoops_modules table)
     * @param int                 $categoryId       Category ID for Tag module grouping (0 = default)
     * @param ?TaxonomyManager    $taxonomyManager  Optional: enables lookup of current tag names
     */
    public function __construct(
        private readonly string $moduleDirname,
        private readonly int $moduleId,
        private readonly int $categoryId = 0,
        private readonly ?TaxonomyManager $taxonomyManager = null,
    ) {
    }

    /**
     * Sync a newly assigned term to the XOOPS Tag module.
     */
    public function onTermAssigned(TermAssigned $event): void
    {
        if (!$this->shouldSync($event->module, $event->taxonomyName)) {
            return;
        }

        $this->syncTagsForItem($event->itemId, $event->itemType);
    }

    /**
     * Sync a removed term to the XOOPS Tag module.
     */
    public function onTermUnassigned(TermUnassigned $event): void
    {
        if (!$this->shouldSync($event->module, $event->taxonomyName)) {
            return;
        }

        $this->syncTagsForItem($event->itemId, $event->itemType);
    }

    /**
     * Check whether the XOOPS Tag module is installed and available.
     */
    public static function isTagModuleInstalled(): bool
    {
        if (!defined('XOOPS_ROOT_PATH')) {
            return false;
        }

        $tagHandlerPath = XOOPS_ROOT_PATH . '/modules/tag/class/TagHandler.php';
        return file_exists($tagHandlerPath);
    }

    /**
     * Determine if this event should trigger a Tag module sync.
     */
    private function shouldSync(string $eventModule, string $taxonomyName): bool
    {
        // Only sync our module's events
        if ($eventModule !== $this->moduleDirname) {
            return false;
        }

        // Only sync 'tags' taxonomy
        if ($taxonomyName !== 'tags') {
            return false;
        }

        return self::isTagModuleInstalled();
    }

    /**
     * Sync all current tags for an item to the Tag module.
     *
     * Uses TagHandler::updateByItem() which does a full replacement,
     * matching our assignTerms() semantics.
     */
    private function syncTagsForItem(int $itemId, string $itemType): void
    {
        $handler = self::resolveTagHandler();
        if ($handler !== null) {
            $this->callUpdateByItem($handler, $itemId, $itemType);
        }
    }

    /**
     * Resolve the Tag module's TagHandler, or null if unavailable.
     */
    public static function resolveTagHandler(): ?object
    {
        if (!self::isTagModuleInstalled()) {
            return null;
        }

        // Try the namespaced Helper approach (modern Tag module)
        $helperClass = '\\XoopsModules\\Tag\\Helper';
        if (class_exists($helperClass, true)) {
            try {
                /** @var object $helper */
                $helper = $helperClass::getInstance();
                if (method_exists($helper, 'getHandler')) {
                    /** @var object|false $handler */
                    $handler = $helper->getHandler('Tag');
                    if ($handler !== false && method_exists($handler, 'updateByItem')) {
                        return $handler;
                    }
                }
            } catch (\Exception) {
                // Fall through
            }
        }

        return null;
    }

    /**
     * Call TagHandler::updateByItem() with current tag names.
     *
     * If TaxonomyManager is available, retrieves the current tag names
     * from XMF taxonomy and passes them. Otherwise falls back to empty array.
     *
     * @param object $handler  The TagHandler instance
     * @param int    $itemId   Entity ID
     * @param string $itemType Entity type string (e.g. 'xmfblog_post')
     */
    private function callUpdateByItem(object $handler, int $itemId, string $itemType): void
    {
        $tags = [];
        if ($this->taxonomyManager !== null) {
            $tags = $this->taxonomyManager->getTermNamesForItem(
                $itemId,
                $itemType,
                'tags',
                $this->moduleDirname,
            );
        }
        /** @phpstan-ignore method.notFound (TagHandler is external XOOPS class) */
        $handler->updateByItem($tags, $itemId, $this->moduleId, $this->categoryId);
    }
}
