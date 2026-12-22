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

namespace Xmf\I18n\Parser;

/**
 * Parser for modern `return ['KEY' => 'Value'];` array catalogs.
 *
 * Reads the catalog **without executing it**: the file is tokenised with
 * `token_get_all()` and only a literal `return [...]` of string keys mapping
 * to string values (or one level of `['one' => '…', 'other' => '…']` plural
 * maps) is accepted. Anything dynamic — a constant, variable, function call,
 * concatenation with non-literals — is *rejected* (ParseException), never
 * run. Used by tooling/validator, NOT the runtime loader (which validates
 * shape but does execute the file — see FilesystemLoader).
 *
 * @category  Xmf\I18n\Parser\ArrayCatalogParser
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class ArrayCatalogParser
{
    /**
     * @return array<string,string|array<string,string>>
     *
     * @throws ParseException
     */
    public function parseFile(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ParseException("Cannot read file: {$path}");
        }

        return $this->parseCode((string) file_get_contents($path), $path);
    }

    /**
     * Parse catalog source text (used by parseFile and directly testable).
     *
     * @return array<string,string|array<string,string>>
     *
     * @throws ParseException
     */
    public function parseCode(string $code, string $path = '(string)'): array
    {
        $stream = $this->tokenize($code);
        $count  = count($stream);

        // Advance to the (first) top-level `return`.
        $i     = 0;
        $found = false;
        for (; $i < $count; $i++) {
            if (T_RETURN === $stream[$i][0]) {
                $i++;
                $found = true;
                break;
            }
        }
        if (!$found) {
            throw new ParseException("Not an array-return catalog: {$path}");
        }

        $value = $this->parseValue($stream, $i, $path);
        if (!is_array($value)) {
            throw new ParseException("Catalog did not return an array: {$path}");
        }

        return CatalogShape::normalize($value);
    }

    /**
     * Convert parsed entries into a simple key=>value map (plural maps kept).
     *
     * @param list<ParsedEntry> $entries
     *
     * @return array<string,string>
     */
    public static function entriesToMap(array $entries): array
    {
        $map = [];
        foreach ($entries as $entry) {
            $map[$entry->key] = $entry->value;
        }

        return $map;
    }

    /**
     * Tokenise to a flat list of [tokenId|null, text] pairs, dropping whitespace,
     * comments, and the PHP open/close tags.
     *
     * @return list<array{0:int|null,1:string}>
     */
    private function tokenize(string $code): array
    {
        $skip   = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG, T_CLOSE_TAG, T_OPEN_TAG_WITH_ECHO];
        $stream = [];
        foreach (token_get_all($code) as $token) {
            if (is_array($token)) {
                if (in_array($token[0], $skip, true)) {
                    continue;
                }
                $stream[] = [$token[0], $token[1]];
            } else {
                $stream[] = [null, $token];
            }
        }

        return $stream;
    }

    /**
     * @param list<array{0:int|null,1:string}> $stream
     *
     * @return string|array<array-key,mixed> the raw literal value (shape enforced later by CatalogShape)
     *
     * @throws ParseException
     */
    private function parseValue(array $stream, int &$i, string $path): string|array
    {
        $token = $stream[$i] ?? null;
        if (null === $token) {
            throw new ParseException("Unexpected end of catalog: {$path}");
        }

        // Array literal: `[ ... ]` or `array( ... )`.
        if ('[' === $token[1] || T_ARRAY === $token[0]) {
            return $this->parseArray($stream, $i, $path);
        }

        // String literal (with optional `.`-concatenation of further literals).
        if (T_CONSTANT_ENCAPSED_STRING === $token[0]) {
            return $this->parseStringConcat($stream, $i, $path);
        }

        // Anything else (constant, variable, call, number) is not a literal catalog
        // value — reject rather than execute.
        throw new ParseException("Non-literal value in catalog ({$token[1]}): {$path}");
    }

    /**
     * @param list<array{0:int|null,1:string}> $stream
     *
     * @return array<array-key,mixed> the raw literal array (shape enforced later by CatalogShape)
     *
     * @throws ParseException
     */
    private function parseArray(array $stream, int &$i, string $path): array
    {
        if (T_ARRAY === $stream[$i][0]) {
            $i++; // consume `array`
            if (($stream[$i][1] ?? '') !== '(') {
                throw new ParseException("Malformed array() in catalog: {$path}");
            }
        }
        $open  = $stream[$i][1]; // `[` or `(`
        $close = '[' === $open ? ']' : ')';
        $i++;

        $result = [];
        $count  = count($stream);
        while ($i < $count && ($stream[$i][1] ?? '') !== $close) {
            $keyToken = $stream[$i];
            if (T_CONSTANT_ENCAPSED_STRING !== $keyToken[0]) {
                throw new ParseException("Non-string catalog key ({$keyToken[1]}): {$path}");
            }
            $key = $this->unquote($keyToken[1]);
            $i++;

            if (T_DOUBLE_ARROW !== ($stream[$i][0] ?? null)) {
                throw new ParseException("Expected => after key '{$key}': {$path}");
            }
            $i++;

            $result[$key] = $this->parseValue($stream, $i, $path);

            if ($i < $count && ',' === ($stream[$i][1] ?? '')) {
                $i++; // optional trailing/separating comma
            }
        }
        $i++; // consume the closing bracket

        return $result;
    }

    /**
     * @param list<array{0:int|null,1:string}> $stream
     *
     * @throws ParseException
     */
    private function parseStringConcat(array $stream, int &$i, string $path): string
    {
        $value = $this->unquote($stream[$i][1]);
        $i++;
        $count = count($stream);
        while ($i + 1 < $count && '.' === ($stream[$i][1] ?? '')) {
            $next = $stream[$i + 1];
            if (T_CONSTANT_ENCAPSED_STRING !== $next[0]) {
                throw new ParseException("Concatenation with a non-literal in catalog: {$path}");
            }
            $value .= $this->unquote($next[1]);
            $i += 2;
        }

        return $value;
    }

    /** Decode a single/double-quoted PHP string literal without executing it. */
    private function unquote(string $literal): string
    {
        if ('' === $literal) {
            return '';
        }
        $quote = $literal[0];
        $inner = substr($literal, 1, -1);
        if ("'" === $quote) {
            return strtr($inner, ['\\\\' => '\\', "\\'" => "'"]);
        }
        if ('"' === $quote) {
            return stripcslashes($inner); // \n \t \" \\ … — never interprets $vars/code
        }

        return $literal;
    }
}
