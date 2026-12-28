<?php
declare(strict_types=1);

/**
 * XOOPS Behavioral Test Stubs for PHPUnit
 *
 * Unlike the PHPStan stubs (type-only), these stubs provide real behavior:
 * - XoopsObject stores/retrieves vars, tracks initVar metadata
 * - CriteriaElement/Criteria/CriteriaCompo build SQL fragments
 * - XoopsPersistableObjectHandler does in-memory CRUD
 * - XoopsDatabase records queries (spy pattern)
 * - XoopsUser/XoopsGrouppermHandler simulate auth
 * - XoopsModule simulates module info
 * - Helper globals: xoops_getHandler(), formatTimestamp(), XoopsUserUtility
 *
 * Load via phpunit.xml.dist bootstrap or @beforeClass autoload.
 */

// ─── Constants ───────────────────────────────────────────────────────────────

if (!defined('XOBJ_DTYPE_TXTBOX')) {
    define('XOBJ_DTYPE_TXTBOX', 1);
    define('XOBJ_DTYPE_TXTAREA', 2);
    define('XOBJ_DTYPE_INT', 3);
    define('XOBJ_DTYPE_URL', 4);
    define('XOBJ_DTYPE_EMAIL', 5);
    define('XOBJ_DTYPE_ARRAY', 6);
    define('XOBJ_DTYPE_OTHER', 7);
    define('XOBJ_DTYPE_SOURCE', 8);
    define('XOBJ_DTYPE_STIME', 9);
    define('XOBJ_DTYPE_MTIME', 10);
    define('XOBJ_DTYPE_LTIME', 11);
    define('XOBJ_DTYPE_FLOAT', 13);
    define('XOBJ_DTYPE_DECIMAL', 14);
    define('XOBJ_DTYPE_ENUM', 15);
}

if (!defined('XOOPS_ROOT_PATH')) {
    define('XOOPS_ROOT_PATH', '/tmp/xoops_test');
    define('XOOPS_URL', 'http://localhost');
    define('XOOPS_VAR_PATH', '/tmp/xoops_test/var');
}

// ─── XoopsObject ─────────────────────────────────────────────────────────────

if (!class_exists('XoopsObject')) {
    class XoopsObject
    {
        /** @var array<string, array{value: mixed, data_type: int, not_gpc: bool, maxlength: int, options: array, changed: bool}> */
        public array $vars = [];

        /** @var array<string, mixed> */
        public array $cleanVars = [];

        private bool $_isNew = true;

        /** @var string[] */
        protected array $_errors = [];

        public function initVar(
            string $key,
            int $data_type,
            mixed $value = null,
            bool $not_gpc = false,
            int $max_length = 0,
            array $options = []
        ): void {
            $this->vars[$key] = [
                'value'      => $value,
                'data_type'  => $data_type,
                'not_gpc'    => $not_gpc,
                'maxlength'  => $max_length,
                'options'    => $options,
                'changed'    => false,
            ];
        }

        /**
         * @param string $key
         * @param mixed  $value
         * @param bool   $not_gpc
         */
        public function setVar($key, $value, $not_gpc = false): void
        {
            if (isset($this->vars[$key])) {
                $this->vars[$key]['value'] = $value;
                $this->vars[$key]['not_gpc'] = $not_gpc;
                $this->vars[$key]['changed'] = true;
            }
        }

        /**
         * @param string $key
         * @param string $format
         * @return mixed
         */
        public function getVar($key, $format = 's'): mixed
        {
            if (!isset($this->vars[$key])) {
                return null;
            }
            return $this->vars[$key]['value'];
        }

        /**
         * @param string $key
         * @param mixed  $value
         */
        public function assignVar($key, $value): void
        {
            if (isset($this->vars[$key])) {
                $this->vars[$key]['value'] = $value;
                // assignVar does NOT set changed = true (load from DB semantics)
            }
        }

        /** @param array<string, mixed> $var_arr */
        public function assignVars($var_arr): void
        {
            foreach ($var_arr as $key => $value) {
                $this->assignVar($key, $value);
            }
        }

        /** @return array<string, array{value: mixed, data_type: int, not_gpc: bool, maxlength: int, options: array, changed: bool}> */
        public function getVars(): array
        {
            return $this->vars;
        }

        /** @return array<string, mixed> */
        public function getValues(array $keys = []): array
        {
            $result = [];
            $useKeys = empty($keys) ? array_keys($this->vars) : $keys;
            foreach ($useKeys as $key) {
                if (isset($this->vars[$key])) {
                    $result[$key] = $this->vars[$key]['value'];
                }
            }
            return $result;
        }

        public function cleanVars(): bool
        {
            $this->cleanVars = [];
            foreach ($this->vars as $key => $meta) {
                $this->cleanVars[$key] = $meta['value'];
            }
            return true;
        }

        public function setNew(): void
        {
            $this->_isNew = true;
        }

        public function unsetNew(): void
        {
            $this->_isNew = false;
        }

        public function isNew(): bool
        {
            return $this->_isNew;
        }

        public function setErrors(string $err_str): void
        {
            $this->_errors[] = $err_str;
        }

        /** @return string[] */
        public function getErrors(): array
        {
            return $this->_errors;
        }

        public function getHtmlErrors(): string
        {
            return implode('<br>', $this->_errors);
        }

        /** @return array<string, int> */
        public function getVarArray(): array
        {
            $types = [];
            foreach ($this->vars as $key => $meta) {
                $types[$key] = $meta['data_type'];
            }
            return $types;
        }
    }
}

// ─── CriteriaElement / Criteria / CriteriaCompo ──────────────────────────────

if (!class_exists('CriteriaElement')) {
    class CriteriaElement
    {
        protected string $sort = '';
        protected string $order = 'ASC';
        protected int $limit = 0;
        protected int $start = 0;
        protected string $groupby = '';

        public function setSort(string $sort): void
        {
            $this->sort = $sort;
        }

        public function getSort(): string
        {
            return $this->sort;
        }

        public function setOrder(string $order): void
        {
            // Support comma-separated multi-sort (e.g., 'DESC,ASC')
            if (str_contains($order, ',')) {
                $this->order = strtoupper($order);
                return;
            }
            $this->order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';
        }

        public function getOrder(): string
        {
            return $this->order;
        }

        public function setLimit(int $limit): void
        {
            $this->limit = $limit;
        }

        public function getLimit(): int
        {
            return $this->limit;
        }

        public function setStart(int $start): void
        {
            $this->start = $start;
        }

        public function getStart(): int
        {
            return $this->start;
        }

        public function setGroupBy(string $group): void
        {
            $this->groupby = $group;
        }

        public function getGroupBy(): string
        {
            return $this->groupby;
        }

        public function render(): string
        {
            return '';
        }

        public function renderWhere(): string
        {
            $clause = $this->render();
            return $clause !== '' ? "WHERE {$clause}" : '';
        }
    }
}

if (!class_exists('Criteria')) {
    class Criteria extends CriteriaElement
    {
        public function __construct(
            private readonly string $column,
            private readonly mixed $value = '',
            private readonly string $operator = '=',
            private readonly string $prefix = '',
            private readonly string $function = ''
        ) {
        }

        public function render(): string
        {
            $col = $this->prefix !== '' ? "{$this->prefix}.{$this->column}" : $this->column;
            if ($this->function !== '') {
                $col = "{$this->function}({$col})";
            }
            if (is_string($this->value)) {
                return "{$col} {$this->operator} '{$this->value}'";
            }
            return "{$col} {$this->operator} {$this->value}";
        }

        public function getColumn(): string
        {
            return $this->column;
        }

        public function getValue(): mixed
        {
            return $this->value;
        }

        public function getOperator(): string
        {
            return $this->operator;
        }

        public function getPrefix(): string
        {
            return $this->prefix;
        }
    }
}

if (!class_exists('CriteriaCompo')) {
    class CriteriaCompo extends CriteriaElement
    {
        /** @var array<array{element: CriteriaElement, condition: string}> */
        private array $elements = [];

        public function __construct(?CriteriaElement $ele = null)
        {
            if ($ele !== null) {
                $this->add($ele);
            }
        }

        public function add(CriteriaElement $criteria, string $condition = 'AND'): void
        {
            $this->elements[] = [
                'element'   => $criteria,
                'condition' => strtoupper($condition),
            ];
        }

        public function render(): string
        {
            $parts = [];
            foreach ($this->elements as $i => $entry) {
                $rendered = $entry['element']->render();
                if ($rendered === '') {
                    continue;
                }
                if ($i > 0 && $parts !== []) {
                    $parts[] = $entry['condition'];
                }
                $parts[] = $rendered;
            }
            if ($parts === []) {
                return '';
            }
            return '(' . implode(' ', $parts) . ')';
        }

        /** @return array<array{element: CriteriaElement, condition: string}> */
        public function getElements(): array
        {
            return $this->elements;
        }

        public function getCount(): int
        {
            return count($this->elements);
        }
    }
}

// ─── XoopsDatabase (spy/in-memory) ──────────────────────────────────────────

if (!class_exists('XoopsDatabase')) {
    class XoopsDatabase
    {
        private string $prefix = 'xoops';
        /** @var string[] */
        private array $queryLog = [];
        private int $lastInsertId = 0;
        private int $affectedRows = 0;

        public function prefix(string $table = ''): string
        {
            return $table !== '' ? "{$this->prefix}_{$table}" : $this->prefix;
        }

        public function query(string $sql): int|bool|object
        {
            $this->queryLog[] = $sql;
            if (1 === preg_match('/^SELECT (?:GET|RELEASE)_LOCK\(/', $sql)) {
                return new \ArrayObject([['1']]); // the lock is free
            }
            return true;
        }

        public function queryF(string $sql): int|bool|object
        {
            return $this->query($sql);
        }

        public function exec(string $sql): int|bool
        {
            $this->queryLog[] = $sql;
            return true;
        }

        public function getInsertId(): int
        {
            return $this->lastInsertId;
        }

        /** For tests to set up insert ID expectations */
        public function setInsertId(int $id): void
        {
            $this->lastInsertId = $id;
        }

        public function getAffectedRows(): int
        {
            return $this->affectedRows;
        }

        /** For tests to set up affected rows expectations */
        public function setAffectedRows(int $count): void
        {
            $this->affectedRows = $count;
        }

        public function quoteString(string $str): string
        {
            return "'" . addslashes($str) . "'";
        }

        public function quote(string $str): string
        {
            return $this->quoteString($str);
        }

        /**
         * @param mixed $result
         * @return array<string, mixed>|false
         */
        public function fetchArray($result): array|false
        {
            if ($result instanceof \ArrayObject) {
                return $result[0];
            }
            return false;
        }

        /**
         * @param mixed $result
         * @return array<int, mixed>|false
         */
        public function fetchRow($result): array|false
        {
            return false;
        }

        /** @param mixed $result */
        public function freeRecordSet($result): void
        {
        }

        public function error(): string
        {
            return '';
        }

        public function errno(): int
        {
            return 0;
        }

        /** @return string[] */
        public function getQueryLog(): array
        {
            return $this->queryLog;
        }

        public function clearQueryLog(): void
        {
            $this->queryLog = [];
        }
    }
}

if (!class_exists('XoopsDatabaseFactory')) {
    class XoopsDatabaseFactory
    {
        private static ?XoopsDatabase $instance = null;

        public static function getDatabaseConnection(): XoopsDatabase
        {
            return self::$instance ??= new XoopsDatabase();
        }

        /** For tests to inject a specific DB instance */
        public static function setDatabaseConnection(XoopsDatabase $db): void
        {
            self::$instance = $db;
        }

        public static function reset(): void
        {
            self::$instance = null;
        }
    }
}

// ─── XoopsObjectHandler / XoopsPersistableObjectHandler ─────────────────────

if (!class_exists('XoopsObjectHandler')) {
    class XoopsObjectHandler
    {
        public XoopsDatabase $db;

        public function __construct(?XoopsDatabase $db = null)
        {
            $this->db = $db ?? XoopsDatabaseFactory::getDatabaseConnection();
        }
    }
}

if (!class_exists('XoopsPersistableObjectHandler')) {
    class XoopsPersistableObjectHandler extends XoopsObjectHandler
    {
        public string $table = '';
        public string $keyName = '';
        public string $className = '';
        public string $identifierName = '';

        /** @var array<int|string, XoopsObject> in-memory store for testing */
        protected array $store = [];
        protected int $autoIncrement = 1;

        public function __construct(
            ?XoopsDatabase $db = null,
            string $table = '',
            string $className = '',
            string $keyName = '',
            string $identifierName = ''
        ) {
            parent::__construct($db);
            $this->table = $table;
            $this->className = $className;
            $this->keyName = $keyName;
            $this->identifierName = $identifierName;
        }

        public function create(bool $isNew = true): XoopsObject
        {
            $className = $this->className !== '' ? $this->className : XoopsObject::class;
            if (class_exists($className)) {
                $obj = new $className();
            } else {
                $obj = new XoopsObject();
            }
            if ($isNew) {
                $obj->setNew();
            }
            return $obj;
        }

        /** @return XoopsObject|false */
        public function get(int|string $id): XoopsObject|false
        {
            return $this->store[$id] ?? false;
        }

        /**
         * @param CriteriaElement|null $criteria
         * @return XoopsObject[]
         */
        public function &getObjects(?CriteriaElement $criteria = null, $id_as_key = false, $as_object = true): array
        {
            $objects = array_values($this->store);

            if ($criteria !== null) {
                $limit = $criteria->getLimit();
                $start = $criteria->getStart();

                if ($start > 0) {
                    $objects = array_slice($objects, $start);
                }
                if ($limit > 0) {
                    $objects = array_slice($objects, 0, $limit);
                }
            }

            return $objects;
        }

        public function getCount(?CriteriaElement $criteria = null): int
        {
            return count($this->getObjects($criteria));
        }

        public function insert($object, $force = false)
        {
            $object->cleanVars();
            $keyName = $this->keyName;

            if ($object->isNew()) {
                $id = $this->autoIncrement++;
                $object->assignVar($keyName, $id);
                $object->unsetNew();
                $this->store[$id] = $object;
                $this->db->setInsertId($id);
            } else {
                $id = $object->getVar($keyName);
                $this->store[$id] = $object;
            }
            $this->db->setAffectedRows(1);

            return true;
        }

        public function delete($object, $force = false)
        {
            $id = $object->getVar($this->keyName);
            if (isset($this->store[$id])) {
                unset($this->store[$id]);
                $this->db->setAffectedRows(1);
                return true;
            }
            return false;
        }

        /**
         * @param CriteriaElement|null $criteria
         * @return bool
         */
        public function deleteAll(?CriteriaElement $criteria = null): bool
        {
            if ($criteria === null) {
                $this->store = [];
            }
            return true;
        }

        /**
         * @param CriteriaElement|null $criteria
         * @param string[] $fields
         * @return array<int|string, mixed>
         */
        public function getList(?CriteriaElement $criteria = null, array $fields = []): array
        {
            $list = [];
            foreach ($this->getObjects($criteria) as $obj) {
                $key = $obj->getVar($this->keyName);
                $val = $this->identifierName !== '' ? $obj->getVar($this->identifierName) : $key;
                $list[$key] = $val;
            }
            return $list;
        }

        // ── Test helpers ──

        /** Inject an object directly into the in-memory store */
        public function injectForTest(int|string $id, XoopsObject $object): void
        {
            $this->store[$id] = $object;
            $object->unsetNew();
        }

        public function clearStore(): void
        {
            $this->store = [];
            $this->autoIncrement = 1;
        }
    }
}

// ─── XoopsModule ────────────────────────────────────────────────────────────

if (!class_exists('XoopsModule')) {
    class XoopsModule extends XoopsObject
    {
        /** @var array<string, mixed> */
        private array $info = [];
        /** @var array<string, mixed>[] */
        private array $adminMenu = [];

        public function __construct()
        {
            $this->initVar('mid', XOBJ_DTYPE_INT, 0);
            $this->initVar('name', XOBJ_DTYPE_TXTBOX, '');
            $this->initVar('version', XOBJ_DTYPE_TXTBOX, '');
            $this->initVar('dirname', XOBJ_DTYPE_TXTBOX, '');
            $this->initVar('isactive', XOBJ_DTYPE_INT, 1);
        }

        public function dirname(): string
        {
            return (string) $this->getVar('dirname');
        }

        /** @param array<string, mixed> $info */
        public function setInfo(array $info): void
        {
            $this->info = $info;
        }

        public function getInfo(string $key = ''): mixed
        {
            if ($key === '') {
                return $this->info;
            }
            return $this->info[$key] ?? null;
        }

        public function loadAdminMenu(): void
        {
        }

        /** @return array<string, mixed>[] */
        public function getAdminMenu(): array
        {
            return $this->adminMenu;
        }

        public static function getByDirname(string $dirname): self|false
        {
            $module = new self();
            $module->assignVar('mid', 1); // XMF writes no rights for a module without a number
            $module->assignVar('dirname', $dirname);
            $module->assignVar('name', ucfirst($dirname));
            $module->unsetNew();
            return $module;
        }

        public function versionCompare(string $version1, string $version2, string $operator = ''): bool
        {
            if ($operator === '') {
                return version_compare($version1, $version2) === 0;
            }
            return version_compare($version1, $version2, $operator);
        }
    }
}

// ─── XoopsModuleHandler ─────────────────────────────────────────────────────

if (!class_exists('XoopsModuleHandler')) {
    class XoopsModuleHandler extends XoopsPersistableObjectHandler
    {
        public function __construct(?XoopsDatabase $db = null)
        {
            parent::__construct($db, 'modules', XoopsModule::class, 'mid', 'name');
        }

        public function getByDirname(string $dirname): XoopsModule|false
        {
            return XoopsModule::getByDirname($dirname);
        }
    }
}

// ─── XoopsConfigHandler ─────────────────────────────────────────────────────

if (!class_exists('XoopsConfigHandler')) {
    class XoopsConfigHandler
    {
        /** @var array<int, array<string, mixed>> */
        private array $configs = [];

        /** @param array<int, array<string, mixed>> $configs */
        public function setConfigs(array $configs): void
        {
            $this->configs = $configs;
        }

        /** @return array<string, mixed>[] */
        public function getConfigs(?CriteriaElement $criteria = null): array
        {
            return $this->configs;
        }

        /** @return array<string, mixed> */
        public function getConfigsByCat(int $conf_catid, int $conf_modid = 0): array
        {
            return $this->configs[$conf_modid] ?? [];
        }
    }
}

// ─── XoopsUser ──────────────────────────────────────────────────────────────

if (!class_exists('XoopsUser')) {
    class XoopsUser extends XoopsObject
    {
        /** @var int[] */
        private array $groups = [1]; // XOOPS_GROUP_USERS

        public function __construct(?int $uid = null)
        {
            $this->initVar('uid', XOBJ_DTYPE_INT, $uid ?? 0);
            $this->initVar('uname', XOBJ_DTYPE_TXTBOX, '');
            $this->initVar('email', XOBJ_DTYPE_EMAIL, '');
            $this->initVar('pass', XOBJ_DTYPE_TXTBOX, '');
            $this->initVar('level', XOBJ_DTYPE_INT, 1);
        }

        public function uid(): int
        {
            return (int) $this->getVar('uid');
        }

        public function uname(): string
        {
            return (string) $this->getVar('uname');
        }

        public function isAdmin(?int $module_id = null): bool
        {
            return in_array(1, $this->groups, true); // group 1 = webmasters
        }

        /** @return int[] */
        public function getGroups(): array
        {
            return $this->groups;
        }

        /** @param int[] $groups */
        public function setGroups(array $groups): void
        {
            $this->groups = $groups;
        }
    }
}

// ─── XoopsGrouppermHandler ──────────────────────────────────────────────────

if (!class_exists('XoopsGrouppermHandler')) {
    class XoopsGrouppermHandler extends XoopsObjectHandler
    {
        /**
         * In-memory permission store: gperm_name => [gperm_itemid => [groupids...]]
         * @var array<string, array<int, int[]>>
         */
        private array $rights = [];

        public function grantRight(string $name, int $itemId, int $groupId, int $modId = 1): void
        {
            $this->rights[$name][$itemId][] = $groupId;
        }

        public function addRight(string $name, int $itemId, int $groupId, int $modId = 1): bool
        {
            $this->grantRight($name, $itemId, $groupId, $modId);

            return true;
        }

        public function deleteByModule(int $moduleId, ?string $name = null, ?int $itemId = null): bool
        {
            if ($name === null) {
                $this->rights = [];

                return true;
            }

            if ($itemId === null) {
                unset($this->rights[$name]);

                return true;
            }

            unset($this->rights[$name][$itemId]);

            return true;
        }

        public function checkRight(
            string $gperm_name,
            int $gperm_itemid,
            int|array $gperm_groupid,
            int $gperm_modid = 1
        ): bool {
            $groups = is_array($gperm_groupid) ? $gperm_groupid : [$gperm_groupid];
            $allowedGroups = $this->rights[$gperm_name][$gperm_itemid] ?? [];

            return array_intersect($groups, $allowedGroups) !== [];
        }

        /**
         * @return int[]
         */
        public function getGroupIds(string $gperm_name, int $gperm_itemid, int $gperm_modid = 1): array
        {
            return array_values($this->rights[$gperm_name][$gperm_itemid] ?? []);
        }

        /**
         * @return int[]
         */
        public function getItemIds(
            string $gperm_name,
            int|array $gperm_groupid,
            int $gperm_modid = 1
        ): array {
            $groups = is_array($gperm_groupid) ? $gperm_groupid : [$gperm_groupid];
            $items = [];
            foreach ($this->rights[$gperm_name] ?? [] as $itemId => $allowedGroups) {
                if (array_intersect($groups, $allowedGroups) !== []) {
                    $items[] = $itemId;
                }
            }
            return $items;
        }

        public function clearRights(): void
        {
            $this->rights = [];
        }
    }
}

// ─── Xoops (singleton) ─────────────────────────────────────────────────────

if (!class_exists('Xoops')) {
    class Xoops
    {
        private static ?self $instance = null;

        public static function getInstance(): self
        {
            return self::$instance ??= new self();
        }

        public static function reset(): void
        {
            self::$instance = null;
        }

        public function path(string $name): string
        {
            return XOOPS_ROOT_PATH . '/' . ltrim($name, '/');
        }

        public function url(string $name): string
        {
            return XOOPS_URL . '/' . ltrim($name, '/');
        }

        public function events(): object
        {
            return new class {
                public function triggerEvent(string $name, array $args = []): void {}
            };
        }

        public function theme(): object
        {
            return new class {
                public function resourcePath(string $path): string { return $path; }
            };
        }

        public function tpl(): object
        {
            return new class {
                public function assign(string $key, mixed $value): void {}
            };
        }
    }
}

// ─── XoopsCache ─────────────────────────────────────────────────────────────

if (!class_exists('XoopsCache')) {
    class XoopsCache
    {
        private static ?self $instance = null;
        /** @var array<string, mixed> */
        private array $data = [];

        public static function getInstance(): self
        {
            return self::$instance ??= new self();
        }

        public function read(string $key): mixed
        {
            return $this->data[$key] ?? false;
        }

        public function write(string $key, mixed $value, int $duration = 0): bool
        {
            $this->data[$key] = $value;
            return true;
        }

        public function delete(string $key): bool
        {
            unset($this->data[$key]);
            return true;
        }

        public function clear(): void
        {
            $this->data = [];
        }
    }
}

// ─── XoopsLoad / XoopsLogger ────────────────────────────────────────────────

if (!class_exists('XoopsLoad')) {
    class XoopsLoad
    {
        public static function load(string $name): void
        {
            // No-op in tests
        }
    }
}

if (!class_exists('XoopsLogger')) {
    class XoopsLogger
    {
        private static ?self $instance = null;
        /** @var string[] */
        private array $extras = [];

        public static function getInstance(): self
        {
            return self::$instance ??= new self();
        }

        public function addExtra(string $msg): void
        {
            $this->extras[] = $msg;
        }

        /** @return string[] */
        public function getExtras(): array
        {
            return $this->extras;
        }
    }
}

// ─── XoopsFormSelectGroup ───────────────────────────────────────────────────

if (!class_exists('XoopsFormSelectGroup')) {
    class XoopsFormSelectGroup
    {
        public function __construct(
            public readonly string $caption = '',
            public readonly string $name = '',
            public readonly bool $include_anon = false,
            public readonly mixed $value = null,
            public readonly int $size = 1,
            public readonly bool $multiple = false
        ) {
        }

        public function render(): string
        {
            return "<select name=\"{$this->name}\"></select>";
        }
    }
}

// ─── XoopsForm stubs (for Presentation layer) ──────────────────────────────

if (!class_exists('XoopsThemeForm')) {
    class XoopsFormElement
    {
        protected string $caption = '';
        protected string $name = '';

        public function __construct(string $caption = '', string $name = '')
        {
            $this->caption = $caption;
            $this->name = $name;
        }

        public function getCaption(): string { return $this->caption; }
        public function getName(): string { return $this->name; }
        public function render(): string { return ''; }
    }

    class XoopsForm extends XoopsFormElement
    {
        /** @var XoopsFormElement[] */
        protected array $elements = [];
        protected string $action = '';
        protected string $method = 'POST';
        protected string $title = '';

        public function __construct(string $title = '', string $name = '', string $action = '', string $method = 'POST')
        {
            parent::__construct($title, $name);
            $this->title = $title;
            $this->action = $action;
            $this->method = $method;
        }

        public function addElement(XoopsFormElement|string $element, bool $required = false): void
        {
            if ($element instanceof XoopsFormElement) {
                $this->elements[] = $element;
            }
        }

        /** @return XoopsFormElement[] */
        public function getElements(): array
        {
            return $this->elements;
        }

        public function render(): string
        {
            return "<form action=\"{$this->action}\" method=\"{$this->method}\"></form>";
        }
    }

    class XoopsThemeForm extends XoopsForm
    {
        // Same as XoopsForm but themed
    }

    class XoopsSimpleForm extends XoopsForm
    {
        // Same as XoopsForm but simple layout
    }

    class XoopsFormText extends XoopsFormElement
    {
        public function __construct(string $caption = '', string $name = '', int $size = 20, int $maxlength = 255, mixed $value = '')
        {
            parent::__construct($caption, $name);
        }
    }

    class XoopsFormTextArea extends XoopsFormElement
    {
        public function __construct(string $caption = '', string $name = '', mixed $value = '', int $rows = 5, int $cols = 50)
        {
            parent::__construct($caption, $name);
        }
    }

    class XoopsFormSelect extends XoopsFormElement
    {
        /** @var array<string|int, string> */
        private array $options = [];

        public function __construct(string $caption = '', string $name = '', mixed $value = null, int $size = 1, bool $multiple = false)
        {
            parent::__construct($caption, $name);
        }

        /** @param array<string|int, string> $options */
        public function addOptionArray(array $options): void
        {
            $this->options = array_merge($this->options, $options);
        }

        public function addOption(string|int $value, string $name = ''): void
        {
            $this->options[$value] = $name !== '' ? $name : (string) $value;
        }
    }

    class XoopsFormCheckBox extends XoopsFormElement
    {
        /** @var array<string|int, string> */
        public array $options = [];

        public function __construct(string $caption = '', string $name = '', public mixed $checked = null, string $delimeter = '&nbsp;')
        {
            parent::__construct($caption, $name);
        }

        public function addOption(string|int $value, string $name = ''): void
        {
            $this->options[$value] = $name;
        }
    }

    class XoopsFormHidden extends XoopsFormElement
    {
        public function __construct(string $name = '', mixed $value = '')
        {
            parent::__construct('', $name);
        }
    }

    class XoopsFormButton extends XoopsFormElement
    {
        public function __construct(string $caption = '', string $name = '', mixed $value = '', string $type = 'button')
        {
            parent::__construct($caption, $name);
        }
    }

    class XoopsFormPassword extends XoopsFormElement
    {
        public function __construct(string $caption = '', string $name = '', int $size = 25, int $maxlength = 255, string $value = '')
        {
            parent::__construct($caption, $name);
        }
    }
}

// ─── ModuleAdmin ────────────────────────────────────────────────────────────

if (!class_exists('ModuleAdmin')) {
    class ModuleAdmin
    {
        public function addConfigBoxLine(mixed $value = '', string $type = 'default'): bool { return true; }
        public function addInfoBox(string $title): bool { return true; }
        public function addInfoBoxLine(string $title, string $text = '', string $extra = '', string $color = 'inherit', string $type = 'default'): bool { return true; }
        public function addItemButton(string $title, string $link, string $icon = 'add', string $extra = ''): bool { return true; }
        public function renderButton(string $position = 'right', string $delimiter = '&nbsp;'): string { return ''; }
        public function renderInfoBox(): string { return ''; }
        public function renderIndex(): string { return ''; }
        public function addNavigation(string $menu = ''): string { return ''; }
        public function renderAbout(string $paypal = '', bool $logo_xoops = true): string { return ''; }
    }
}

// ─── Global Helper Functions ────────────────────────────────────────────────

if (!function_exists('xoops_getHandler')) {
    /** @var array<string, XoopsObjectHandler> */
    $GLOBALS['xoops_test_handlers'] = [];

    function xoops_getHandler(string $name, bool $optional = false): XoopsObjectHandler|false
    {
        if (isset($GLOBALS['xoops_test_handlers'][$name])) {
            return $GLOBALS['xoops_test_handlers'][$name];
        }
        if ($name === 'module') {
            return new XoopsModuleHandler();
        }
        if ($name === 'config') {
            return new XoopsConfigHandler();
        }
        if ($name === 'groupperm') {
            return new XoopsGrouppermHandler();
        }
        if ($optional) {
            return false;
        }
        return new XoopsObjectHandler();
    }

    /** Register a handler for testing */
    function xoops_test_registerHandler(string $name, XoopsObjectHandler $handler): void
    {
        $GLOBALS['xoops_test_handlers'][$name] = $handler;
    }

    /** Clear all test handlers */
    function xoops_test_clearHandlers(): void
    {
        $GLOBALS['xoops_test_handlers'] = [];
    }
}

if (!function_exists('formatTimestamp')) {
    function formatTimestamp(int $time, string $format = 'l', int $timeoffset = 0): string
    {
        return match ($format) {
            's', 'short'  => date('Y-m-d', $time),
            'm', 'medium' => date('Y-m-d H:i', $time),
            'l', 'long'   => date('Y-m-d H:i:s', $time),
            'c', 'custom' => date('c', $time),
            default       => date($format, $time),
        };
    }
}

if (!class_exists('XoopsUserUtility')) {
    class XoopsUserUtility
    {
        public static function getUnameFromId(int $uid, int $usereal = 0): string
        {
            return "User_{$uid}";
        }
    }
}

if (!function_exists('xoops_getModuleHandler')) {
    function xoops_getModuleHandler(string $name, string $dirname = ''): XoopsPersistableObjectHandler|false
    {
        $key = $dirname !== '' ? "{$dirname}/{$name}" : $name;
        if (isset($GLOBALS['xoops_test_handlers'][$key])) {
            return $GLOBALS['xoops_test_handlers'][$key];
        }
        return false;
    }
}

// ─── $GLOBALS['xoopsDB'] convenience ────────────────────────────────────────

if (!isset($GLOBALS['xoopsDB'])) {
    $GLOBALS['xoopsDB'] = XoopsDatabaseFactory::getDatabaseConnection();
}
