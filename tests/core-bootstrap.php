<?php

declare(strict_types=1);

// Keep the checkout ahead of any version bundled with the core test harness.
$loader = require dirname(__DIR__) . '/vendor/autoload.php';
$bootstrap = getenv('XOOPS_CORE_BOOTSTRAP');
if (!$bootstrap || !is_file($bootstrap)) {
    throw new RuntimeException('Set XOOPS_CORE_BOOTSTRAP to the core tests/bootstrap.php file.');
}
require $bootstrap;
$loader->unregister();
$loader->register(true);
