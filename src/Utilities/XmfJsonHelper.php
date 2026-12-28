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

namespace Xmf\Utilities;

/** @tier extended  @source SmartObject  @requires PHP 8.3+ */
final class XmfJsonHelper
{
    public static function encode(mixed $value, int $flags = 0): string
    {
        $result = json_encode($value, $flags | JSON_THROW_ON_ERROR);

        return $result;
    }

    public static function decode(string $json, bool $assoc = true): mixed
    {
        return json_decode($json, $assoc, 512, JSON_THROW_ON_ERROR);
    }

    public static function isValid(string $json): bool
    {
        if (function_exists('json_validate')) {
            return json_validate($json);
        }

        json_decode($json);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
