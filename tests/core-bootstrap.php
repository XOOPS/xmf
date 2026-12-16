<?php

declare(strict_types=1);

// Keep the checkout ahead of any version bundled with the core test harness.
require_once dirname(__DIR__) . '/vendor/autoload.php';
$bootstrap = getenv('XOOPS_CORE_BOOTSTRAP');
if (!$bootstrap || !is_file($bootstrap)) {
    throw new InvalidArgumentException('Set XOOPS_CORE_BOOTSTRAP to the core tests/bootstrap.php file.');
}
require_once $bootstrap;
$loader = new Composer\Autoload\ClassLoader();
$loader->addPsr4('Xmf\\', dirname(__DIR__) . '/src');
$loader->register(true);
