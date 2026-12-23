<?php

declare(strict_types=1);

/** The conversion of XOOPS 2.7 and 2.8, for a visitor at UTC-5. */
function xoops_getUserTimestamp(mixed $time): int // NOSONAR: the name is that of the core
{
    return (int) $time + (-5 - $GLOBALS['xoopsConfig']['server_TZ']) * 3600;
}
