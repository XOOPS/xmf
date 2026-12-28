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

namespace Xmf\Object;

/**
 * Domain-aware accessor wrappers: formatted timestamps, username lookup.
 *
 * @tier     core
 * @source   WF Workflow
 * @requires PHP 8.1+
 */
trait AccessorsTrait
{
    public function getTimestampFormatted(string $field, string $format = 'm'): string
    {
        $timestamp = (int) $this->getVar($field);
        if ($timestamp === 0) {
            return '';
        }

        return formatTimestamp($timestamp, $format);
    }

    public function getUsernameFor(string $uidField, bool $useReal = false, bool $linked = true): string
    {
        $uid = (int) $this->getVar($uidField);
        if ($uid === 0) {
            return '';
        }

        return \XoopsUserUtility::getUnameFromId($uid, $useReal ? 1 : 0);
    }

    public function getTruncated(string $field, int $maxLength = 100, string $suffix = '...'): string
    {
        $value = (string) $this->getVar($field);

        if (mb_strlen($value) <= $maxLength) {
            return $value;
        }

        return mb_substr($value, 0, $maxLength - mb_strlen($suffix)) . $suffix;
    }
}
