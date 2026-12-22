<?php

declare(strict_types=1);

// The engine must load without XOOPS: this suite defines no XOOPS constant or class,
// and EnginePurityTest checks that.
define('XMF_I18N_ENGINE_SUITE', true);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
