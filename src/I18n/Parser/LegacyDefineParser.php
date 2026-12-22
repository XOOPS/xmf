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
 * Tokenizer-based parser for legacy `define('_KEY', 'Value');` language files.
 *
 * Using token_get_all() means multi-line strings, escaped quotes,
 * concatenation of string literals, and interleaved comments are handled
 * correctly, and arbitrary code in the file is NEVER executed (unlike
 * `include`). Comments immediately preceding a define are captured as
 * translator notes.
 *
 * Only `define('LITERAL', <string-literal-expression>)` calls are extracted.
 * Dynamic defines (computed name or value) are skipped and reported via
 * skippedDynamic(), so the P5 migration UI can flag them for manual review.
 *
 * @category  Xmf\I18n\Parser\LegacyDefineParser
 * @package   Xmf
 * @author    MAMBA <mambax7@gmail.com>
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 * @link      https://xoops.org
 */
final class LegacyDefineParser
{
    /** @var list<array{name:string,line:int}> */
    private array $skipped = [];

    /**
     * @return list<ParsedEntry>
     *
     * @throws ParseException
     */
    public function parseFile(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ParseException("Cannot read file: {$path}");
        }

        return $this->parseString((string) file_get_contents($path));
    }

    /**
     * @return list<ParsedEntry>
     *
     * @throws ParseException
     */
    public function parseString(string $code): array
    {
        $this->skipped = [];
        // TOKEN_PARSE throws \ParseError/\CompileError on invalid PHP (it does not
        // return false); catch that rather than suppressing with @.
        try {
            $tokens = token_get_all($code, TOKEN_PARSE);
        } catch (\Throwable $e) {
            throw new ParseException('Unable to tokenise source: ' . $e->getMessage(), 0, $e);
        }
        $count = count($tokens);

        $entries     = [];
        $pendingNote = null;

        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];

            if (is_array($tok) && (T_COMMENT === $tok[0] || T_DOC_COMMENT === $tok[0])) {
                $note = $this->extractNote($tok[1]);
                if (null !== $note) {
                    $pendingNote = $note;
                }
                continue;
            }
            // whitespace doesn't clear a pending note (comment may sit a line above)
            if (is_array($tok) && T_WHITESPACE === $tok[0]) {
                continue;
            }

            if (
                is_array($tok)
                && in_array($tok[0], [T_STRING, T_NAME_FULLY_QUALIFIED], true)
                && 'define' === strtolower(ltrim($tok[1], '\\'))
            ) {
                $previous = $i - 1;
                while (
                    $previous >= 0 && is_array($tokens[$previous])
                    && in_array($tokens[$previous][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)
                ) {
                    --$previous;
                }
                if (
                    $previous >= 0 && is_array($tokens[$previous])
                    && in_array($tokens[$previous][0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION], true)
                ) {
                    $pendingNote = null;
                    continue;
                }
                $line  = $tok[2];
                $entry = $this->readDefine($tokens, $i, $count, $pendingNote, $line);
                if (null !== $entry) {
                    $entries[] = $entry;
                }
                $pendingNote = null;
                continue;
            }

            $pendingNote = null;
        }

        return $entries;
    }

    /** @return list<array{name:string,line:int}> dynamic defines skipped */
    public function skippedDynamic(): array
    {
        return $this->skipped;
    }

    /**
     * @param array<int,array{0:int,1:string,2:int}|string> $tokens
     */
    private function readDefine(array $tokens, int &$i, int $count, ?string $note, int $line): ?ParsedEntry
    {
        $j = $this->nextSignificant($tokens, $i + 1, $count);
        if (null === $j || '(' !== $tokens[$j]) {
            return null;
        }

        // first argument: the constant name (must be a single string literal)
        $k = $this->nextSignificant($tokens, $j + 1, $count);
        if (null === $k || !is_array($tokens[$k]) || T_CONSTANT_ENCAPSED_STRING !== $tokens[$k][0]) {
            $this->skipped[] = ['name' => '(dynamic)', 'line' => $line];

            return null;
        }
        $name = $this->unquote($tokens[$k][1]);

        // comma
        $c = $this->nextSignificant($tokens, $k + 1, $count);
        if (null === $c || ',' !== $tokens[$c]) {
            return null;
        }

        // value: one or more string literals joined by '.'
        $value    = '';
        $pos      = $this->nextSignificant($tokens, $c + 1, $count);
        $isString = true;
        while (null !== $pos) {
            $t = $tokens[$pos];
            if (is_array($t) && T_CONSTANT_ENCAPSED_STRING === $t[0]) {
                $value .= $this->unquote($t[1]);
            } else {
                $isString = false;
                break;
            }
            $next = $this->nextSignificant($tokens, $pos + 1, $count);
            if (null !== $next && '.' === $tokens[$next]) {
                $pos = $this->nextSignificant($tokens, $next + 1, $count);
                continue;
            }
            $pos = $next;
            break;
        }

        if (!$isString || null === $pos || !in_array($tokens[$pos], [')', ','], true)) {
            $this->skipped[] = ['name' => $name, 'line' => $line];
            // advance the cursor past this call to avoid re-reading
            $i = $pos ?? $i;

            return null;
        }

        $i = $pos ?? $i;

        return new ParsedEntry($name, $value, $note, $line);
    }

    /**
     * @param array<int,array{0:int,1:string,2:int}|string> $tokens
     */
    private function nextSignificant(array $tokens, int $start, int $count): ?int
    {
        for ($i = $start; $i < $count; $i++) {
            $t = $tokens[$i];
            if (is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return $i;
        }

        return null;
    }

    /** Decode a PHP single/double-quoted string literal to its runtime value. */
    private function unquote(string $literal): string
    {
        $quote = $literal[0] ?? "'";
        $inner = substr($literal, 1, -1);
        if ("'" === $quote) {
            return str_replace(["\\\\", "\\'"], ["\\", "'"], $inner);
        }
        // double-quoted: decode common escapes without executing interpolation
        return stripcslashes($inner);
    }

    private function extractNote(string $comment): ?string
    {
        $text = trim($comment, "/#* \t\r\n");
        if (1 === preg_match('/^translators?\s*:\s*(.+)$/is', $text, $m)) {
            return trim($m[1]);
        }

        return null;
    }
}
