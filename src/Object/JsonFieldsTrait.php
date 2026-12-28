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
 * JSON field extraction with json_validate() (PHP 8.3) safety.
 *
 * @tier     core
 * @source   Userlog
 * @requires PHP 8.3+
 */
trait JsonFieldsTrait
{
    public function getJsonField(string $key): array
    {
        $raw = $this->getVar($key);

        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $isValid = function_exists('json_validate') ? json_validate($raw) : (json_decode($raw) !== null || $raw === 'null');
        if (!$isValid) {
            return [];
        }

        return json_decode($raw, true) ?? [];
    }

    public function setJsonField(string $key, array $data): void
    {
        $this->setVar($key, json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function mergeJsonField(string $key, array $data): void
    {
        $existing = $this->getJsonField($key);
        $merged = array_merge($existing, $data);
        $this->setJsonField($key, $merged);
    }
}
