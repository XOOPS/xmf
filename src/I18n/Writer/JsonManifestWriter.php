<?php

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

declare(strict_types=1);

namespace Xmf\I18n\Writer;

/**
 * Emits the companion `{module}_lang.json` manifest so a migrated module is
 * immediately ready for Crowdin / Weblate / Poedit.
 *
 * Structure:
 *   {
 *     "meta": { "module": "...", "domain": "...", "locale": "...", "generatedAt": "..." },
 *     "strings": { "KEY": { "text": "...", "note": "...", "plural": {...} } }
 *   }
 *
 * @category  Xmf\I18n\Writer\JsonManifestWriter
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class JsonManifestWriter
{
    /**
     * @param array<string,string|array<string,string>> $entries
     * @param array<string,string>                       $notes
     * @param array<string,string>                       $meta    extra meta (module, domain, locale, generatedAt)
     *
     * @throws \JsonException when a text is not valid UTF-8
     */
    public function render(array $entries, array $notes = [], array $meta = []): string
    {
        uksort($entries, 'strnatcasecmp');

        $strings = [];
        foreach ($entries as $key => $value) {
            $record = [];
            if (is_array($value)) {
                $record['text']   = $value['other'] ?? array_values($value)[0] ?? '';
                $record['plural'] = $value;
            } else {
                $record['text'] = $value;
            }
            if (isset($notes[$key]) && '' !== $notes[$key]) {
                $record['note'] = $notes[$key];
            }
            $strings[$key] = $record;
        }

        $payload = [
            'meta'    => $meta,
            'strings' => $strings,
        ];

        return json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }
}
