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
 * Multi-language field support (title_en, title_fr, etc.).
 *
 * @tier     core
 * @source   SmartObject (SmartMlObject)
 * @requires PHP 8.1+
 */
trait MultiLingualTrait
{
    public function getLocalizedVar(string $field, ?string $lang = null): string
    {
        if ($lang === null) {
            $lang = defined('XOOPS_LANGUAGE') ? XOOPS_LANGUAGE : 'en';
        }

        $localizedKey = $field . '_' . $lang;
        $value = $this->getVar($localizedKey);
        if ($value !== null && $value !== '') {
            return (string) $value;
        }

        return (string) ($this->getVar($field) ?? '');
    }

    public function setLocalizedVar(string $field, string $value, string $lang): void
    {
        $localizedKey = $field . '_' . $lang;
        $this->setVar($localizedKey, $value);
    }

    /** @return string[] */
    public function getAvailableLanguages(): array
    {
        $languages = [];
        foreach ($this->localizableFieldKeys() as $key) {
            if (preg_match('/^[a-z]+_([a-z]{2})$/', $key, $matches)) {
                $languages[$matches[1]] = true;
            }
        }

        return array_keys($languages);
    }

    /**
     * The field keys to scan for a language suffix.
     *
     * A \XoopsObject host exposes them as $vars. An attribute entity has no
     * $vars at all — it exposes its columns through Xmf\Repository\EntityBridge
     * — and reading the missing property would silently yield no languages.
     *
     * @return list<string>
     */
    private function localizableFieldKeys(): array
    {
        if (property_exists($this, 'vars') && is_array($this->vars)) {
            return array_map(strval(...), array_keys($this->vars));
        }

        if (method_exists($this, 'getVars')) {
            return array_map(strval(...), array_keys($this->getVars()));
        }

        return [];
    }
}
