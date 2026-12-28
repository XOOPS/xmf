<?php

declare(strict_types=1);

namespace Xmf\Module\Testdata;

use Xmf\Database\TableLoad;
use Xmf\Request;
use Xmf\Yaml;

/**
 * Shared testdata admin controller: routes op=load|save|clear|hide for a
 * module's sample-data tables, driving the identical CSRF-confirmed flow every
 * module's `testdata/index.php` hand-rolled (version-select UI, xoops_confirm
 * dialogs, YAML export/import, truncate).
 *
 * The module supplies only what genuinely varies: its dirname, its table list,
 * and an optional `afterLoad` callback for post-import "turnkey touches"
 * (account mapping, demo-role seeding, …). Language strings are resolved by
 * convention as `_CO_<DIRUPPER>_*` with defined() guards.
 *
 * Success/confirm messages use these constants (per module, resolved by
 * convention): LOAD_SAMPLEDATA_CONFIRM, LOAD_SAMPLEDATA_SUCCESS,
 * SAVE_SAMPLEDATA_CONFIRM, SAVE_SAMPLEDATA_SUCCESS, CLEAR_SAMPLEDATA_CONFIRM,
 * CLEAR_SAMPLEDATA_OK, CONFIRM.
 */
final class Controller
{
    /**
     * @param array{dirname:string, tables:list<string>, afterLoad?:callable} $config
     */
    public static function handle(array $config): void
    {
        $dirname = $config['dirname'];
        $tables = $config['tables'];
        $afterLoad = $config['afterLoad'] ?? null;

        $op = Request::getCmd('op', '');

        switch ($op) {
            case 'load':
                self::handleLoad($dirname, $tables, $afterLoad);
                break;
            case 'save':
                self::handleSave($dirname, $tables);
                break;
            case 'clear':
                self::handleClear($dirname, $tables);
                break;
            default:
                redirect_header(XOOPS_URL . '/modules/' . $dirname . '/admin/index.php', 0, '');
                break;
        }
    }

    /** @param list<string> $tables */
    private static function handleLoad(string $dirname, array $tables, ?callable $afterLoad): void
    {
        if (Request::hasVar('ok', 'REQUEST') && 1 === Request::getInt('ok', 0)) {
            if (!$GLOBALS['xoopsSecurity']->check()) {
                redirect_header(
                    XOOPS_URL . '/modules/' . $dirname . '/admin/index.php',
                    3,
                    implode(',', $GLOBALS['xoopsSecurity']->getErrors())
                );
            }
            self::loadSampleData($dirname, $tables, Request::getString('version', ''), $afterLoad);

            return;
        }

        if (Request::hasVar('version', 'POST')) {
            $version = Request::getString('version', '');
            $label = $version ?: 'Current (testdata root)';
            xoops_cp_header();
            xoops_confirm(
                ['ok' => 1, 'op' => 'load', 'version' => $version],
                'index.php',
                self::lang($dirname, 'LOAD_SAMPLEDATA_CONFIRM', 'Load this sample data?')
                    . '<br><strong>' . htmlspecialchars($label, ENT_QUOTES) . '</strong>',
                self::lang($dirname, 'CONFIRM', 'Confirm'),
                true
            );
            xoops_cp_footer();

            return;
        }

        self::renderVersionPicker($dirname);
    }

    private static function renderVersionPicker(string $dirname): void
    {
        global $xoopsConfig;

        $language = is_dir(self::testdataDir($dirname) . $xoopsConfig['language'])
            ? $xoopsConfig['language']
            : 'english';
        $langFolder = self::testdataDir($dirname) . $language . '/';

        $versions = [];
        $dirs = glob($langFolder . 'Exports-*', GLOB_ONLYDIR);
        if ($dirs) {
            rsort($dirs);
            foreach ($dirs as $dir) {
                $versions[] = basename($dir);
            }
        }

        xoops_cp_header();
        echo '<form method="post" action="index.php">';
        echo '<input type="hidden" name="op" value="load">';
        echo '<p><label for="' . $dirname . '-version"><strong>Version to load:</strong></label> ';
        echo '<select name="version" id="' . $dirname . '-version">';
        echo '<option value="">Current (testdata root)</option>';
        foreach ($versions as $v) {
            echo '<option value="' . htmlspecialchars($v, ENT_QUOTES) . '">' . htmlspecialchars($v, ENT_QUOTES) . '</option>';
        }
        echo '</select></p>';
        echo '<p><input type="submit" value="Next &rsaquo;"> ';
        echo '<a href="../admin/index.php">' . (defined('_CANCEL') ? _CANCEL : 'Cancel') . '</a></p>';
        echo '</form>';
        xoops_cp_footer();
    }

    /**
     * @param list<string> $tables
     */
    private static function loadSampleData(string $dirname, array $tables, string $version, ?callable $afterLoad): void
    {
        global $xoopsConfig;

        $language = is_dir(self::testdataDir($dirname) . $xoopsConfig['language'])
            ? $xoopsConfig['language']
            : 'english';
        $dataDir = self::testdataDir($dirname) . $language . '/';

        if ($version !== '' && is_dir($dataDir . $version)) {
            $dataDir .= $version . '/';
        }

        foreach ($tables as $table) {
            $ymlFile = $dataDir . $table . '.yml';
            if (is_file($ymlFile)) {
                $tabledata = self::readTableFile($ymlFile);
                if (is_array($tabledata)) {
                    TableLoad::truncateTable($table);
                    self::loadTableWithNulls($table, $tabledata);
                }
            }
        }

        if ($afterLoad !== null) {
            $afterLoad();
        }

        redirect_header('../admin/index.php', 1, self::lang($dirname, 'LOAD_SAMPLEDATA_SUCCESS', 'Sample data loaded.'));
    }

    /** @param list<string> $tables */
    private static function handleSave(string $dirname, array $tables): void
    {
        if (Request::hasVar('ok', 'REQUEST') && 1 === Request::getInt('ok', 0)) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$GLOBALS['xoopsSecurity']->check()) {
                redirect_header(
                    XOOPS_URL . '/modules/' . $dirname . '/admin/index.php',
                    3,
                    implode(',', $GLOBALS['xoopsSecurity']->getErrors())
                );
            }
            self::saveSampleData($dirname, $tables);

            return;
        }

        xoops_cp_header();
        xoops_confirm(
            ['ok' => 1, 'op' => 'save'],
            'index.php',
            self::lang($dirname, 'SAVE_SAMPLEDATA_CONFIRM', 'Export current table data to YAML?'),
            self::lang($dirname, 'CONFIRM', 'Confirm'),
            true
        );
        xoops_cp_footer();
    }

    /** @param list<string> $tables */
    private static function saveSampleData(string $dirname, array $tables): void
    {
        global $xoopsConfig;

        $langFolder = self::testdataDir($dirname) . $xoopsConfig['language'];
        if (!is_dir($langFolder)) {
            mkdir($langFolder, 0755, true);
        }

        $exportFolder = $langFolder . '/Exports-' . date('Y-m-d-H-i-s') . '/';
        mkdir($exportFolder, 0755, true);

        foreach ($tables as $table) {
            self::saveTableWrapped($table, $exportFolder . $table . '.yml');
            self::saveTableWrapped($table, $langFolder . '/' . $table . '.yml');
        }

        redirect_header('../admin/index.php', 1, self::lang($dirname, 'SAVE_SAMPLEDATA_SUCCESS', 'Table data exported.'));
    }

    /** @param list<string> $tables */
    private static function handleClear(string $dirname, array $tables): void
    {
        if (Request::hasVar('ok', 'REQUEST') && 1 === Request::getInt('ok', 0)) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$GLOBALS['xoopsSecurity']->check()) {
                redirect_header(
                    XOOPS_URL . '/modules/' . $dirname . '/admin/index.php',
                    3,
                    implode(',', $GLOBALS['xoopsSecurity']->getErrors())
                );
            }
            foreach ($tables as $table) {
                TableLoad::truncateTable($table);
            }
            redirect_header(
                XOOPS_URL . '/modules/' . $dirname . '/admin/index.php',
                1,
                self::lang($dirname, 'CLEAR_SAMPLEDATA_OK', 'Sample data cleared.')
            );

            return;
        }

        xoops_cp_header();
        xoops_confirm(
            ['ok' => 1, 'op' => 'clear'],
            'index.php',
            self::lang($dirname, 'CLEAR_SAMPLEDATA_CONFIRM', 'Clear all sample data?'),
            self::lang($dirname, 'CONFIRM', 'Confirm'),
            true
        );
        xoops_cp_footer();
    }

    /**
     * Export a table in the PHP-wrapped YAML format the loader expects.
     *
     * TableLoad::saveTableToYamlFile() writes PLAIN yaml via Yaml::save(), but
     * loadSampleData() reads it with Yaml::readWrapped(), which requires the
     * `<?php /* --- … *​/` wrapper. Written one way and read the other, the
     * export could never be re-imported — the reader failed with "does not
     * appear to be valid UTF-8", because it was parsing raw YAML as a wrapper.
     *
     * The wrapper is not decoration: it stops a misconfigured server handing the
     * data file out verbatim. So the fix is to WRITE wrapped, not to read plain.
     */
    private static function saveTableWrapped(string $table, string $yamlFile): bool
    {
        $rows = TableLoad::extractRows($table);

        return false !== Yaml::saveWrapped($rows, $yamlFile);
    }

    /**
     * Read a table export, accepting either format.
     *
     * New exports are wrapped (above). Files shipped with existing modules were
     * written plain by the old code path, so those must keep loading.
     *
     * @return array<int, array<string, scalar|null>>|false
     */
    private static function readTableFile(string $yamlFile)
    {
        $contents = (string) file_get_contents($yamlFile);

        return str_starts_with(ltrim($contents), '<?php')
            ? Yaml::readWrapped($yamlFile)
            : Yaml::read($yamlFile);
    }

    /**
     * NULL-preserving row insert (YAML nulls become SQL NULL, not '').
     *
     * @param list<array<string, scalar|null>> $data
     */
    private static function loadTableWithNulls(string $table, array $data): int
    {
        $db = \XoopsDatabaseFactory::getDatabaseConnection();
        $prefixedTable = $db->prefix($table);
        $count = 0;

        foreach ($data as $row) {
            $columns = [];
            $values = [];
            foreach ($row as $column => $value) {
                $columns[] = '`' . $column . '`';
                $values[] = ($value === null) ? 'NULL' : $db->quote($value);
            }
            $sql = 'INSERT INTO ' . $prefixedTable
                . ' (' . implode(', ', $columns) . ')'
                . ' VALUES (' . implode(', ', $values) . ')';
            if (false !== $db->exec($sql)) {
                ++$count;
            }
        }

        return $count;
    }

    private static function testdataDir(string $dirname): string
    {
        return XOOPS_ROOT_PATH . '/modules/' . $dirname . '/testdata/';
    }

    private static function lang(string $dirname, string $suffix, string $fallback): string
    {
        $const = '_CO_' . strtoupper($dirname) . '_' . $suffix;

        return defined($const) ? (string) constant($const) : $fallback;
    }
}
