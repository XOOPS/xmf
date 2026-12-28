<?php

declare(strict_types=1);

namespace Xmf\Module\Testdata;

/**
 * Admin sample-data button set (Import / Export / Clear / Hide) and the
 * visibility toggle stored in the module preference `displaySampleButton`.
 *
 * Replaces the ~87-line per-module `TestdataButtons` class; each module keeps
 * only a thin shim that supplies its own `_CO_<DIR>_*` labels.
 */
final class Buttons
{
    private const SHOW = 1;
    private const HIDE = 0;

    /**
     * @param array{load?:string,save?:string,clear?:string,hide?:string} $labels
     * @return list<array{label:string,url:string,kind:string}>
     */
    public static function loadButtonConfig(string $dirname, array $labels = []): array
    {
        $moduleUrl = XOOPS_URL . '/modules/' . $dirname . '/';

        return [
            ['label' => $labels['load']  ?? 'Import Sample Data',       'url' => $moduleUrl . 'testdata/index.php?op=load',  'kind' => 'add'],
            ['label' => $labels['save']  ?? 'Export Tables to YAML',    'url' => $moduleUrl . 'testdata/index.php?op=save',  'kind' => 'add'],
            ['label' => $labels['clear'] ?? 'Clear Sample Data',        'url' => $moduleUrl . 'testdata/index.php?op=clear', 'kind' => 'alert'],
            ['label' => $labels['hide']  ?? 'Hide Sample Data Buttons', 'url' => '?op=hide_buttons',                          'kind' => 'delete'],
        ];
    }

    public static function show(string $dirname): void
    {
        self::setVisibility($dirname, self::SHOW);
    }

    public static function hide(string $dirname): void
    {
        self::setVisibility($dirname, self::HIDE);
    }

    private static function setVisibility(string $dirname, int $value): void
    {
        /** @var \XoopsModuleHandler $moduleHandler */
        $moduleHandler = xoops_getHandler('module');
        $module = $moduleHandler->getByDirname($dirname);
        if (!$module) {
            redirect_header('index.php', 0, '');

            return;
        }

        /** @var \XoopsConfigHandler $configHandler */
        $configHandler = xoops_getHandler('config');
        $criteria = new \CriteriaCompo(new \Criteria('conf_modid', (string) $module->getVar('mid')));
        $criteria->add(new \Criteria('conf_name', 'displaySampleButton'));
        $configs = $configHandler->getConfigs($criteria);

        if (!empty($configs)) {
            $configItem = reset($configs);
            if ($configItem instanceof \XoopsConfigItem) {
                $configItem->setVar('conf_value', $value);
                $configHandler->insertConfig($configItem);
            }
        }

        redirect_header('index.php', 0, '');
    }
}
