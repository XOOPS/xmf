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

namespace Xmf\I18n\Parser;

/**
 * What the catalog parsers share: reading a file and decoding a string literal.
 *
 * @internal
 *
 * @category  Xmf\I18n\Parser\PhpLiteral
 * @package   Xmf
 * @author    XOOPS Development Team
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class PhpLiteral
{
    private const ENCODING = 'UTF-8';

    private const ESCAPES = [
        'n' => "\n", 't' => "\t", 'r' => "\r", 'v' => "\v", 'e' => "\e", 'f' => "\f",
        '\\' => '\\', '$' => '$', '"' => '"',
    ];

    /**
     * @param string $path the file to read
     *
     * @return string its content
     *
     * @throws ParseException when the file cannot be read
     */
    public static function readFile(string $path): string
    {
        $code = is_file($path) && is_readable($path) ? @file_get_contents($path) : false;
        if (false === $code) {
            throw new ParseException('Cannot read file: ' . basename($path));
        }

        return $code;
    }

    /**
     * The value of a quoted PHP string without variables, by the rules of PHP
     * and without running it.
     *
     * @param string $literal the literal with its quotes
     *
     * @return string the decoded text
     */
    public static function decode(string $literal): string
    {
        $inner = substr($literal, 1, -1);
        if (!str_starts_with($literal, '"')) {
            return strtr($inner, ['\\\\' => '\\', "\\'" => "'"]);
        }

        return (string) preg_replace_callback(
            '/\\\\(?:([ntrvef\\\\$"])|([0-7]{1,3})|x([0-9A-Fa-f]{1,2})|u\{([0-9A-Fa-f]+)\})/',
            static function (array $match): string {
                if (isset($match[4])) {
                    return (string) mb_chr((int) hexdec($match[4]), self::ENCODING);
                }
                if (isset($match[3])) {
                    return chr((int) hexdec($match[3]) & 0xFF);
                }
                if (isset($match[2])) {
                    return chr((int) octdec($match[2]) & 0xFF);
                }

                return self::ESCAPES[$match[1]];
            },
            $inner
        );
    }
}
