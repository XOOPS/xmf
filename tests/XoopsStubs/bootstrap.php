<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

// Behavioral XOOPS stubs and the SQLite-backed XoopsDatabase. This suite runs in its own
// process, because the unit suite defines smaller stubs of the same classes.
require_once __DIR__ . '/stubs/xoops_bootstrap.php';
require_once __DIR__ . '/stubs/XoopsSqliteDatabase.php';
