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

namespace Xmf\Bridge;

/**
 * TranslatedCriteria — the constrained, driver-neutral form of a legacy
 * CriteriaElement tree (strangler-fig bridge, Pillar B).
 *
 * One flat condition list (each row: column / operator / value / AND|OR
 * connective to the previous row) plus sort and paging. Repositories map it
 * onto QueryBuilder, SQL, or in-memory filtering; anything the translator
 * cannot represent throws before it gets here.
 *
 * @tier extended
 */
final readonly class TranslatedCriteria
{
    public const OPERATORS = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'IN'];

    /**
     * PCRE flags for LIKE emulation:
     *   i — case-insensitive: mirrors MySQL's default *_ci collation
     *       (drop `i` to model a binary / *_bin / *_cs column).
     *   u — UTF-8 aware: `_` matches ONE multibyte code point, like SQL.
     *   s — dot-all: `%`/`_` span newlines, matching SQL wildcard semantics.
     */
    public const LIKE_FLAGS = 'ius';

    /**
     * @param list<array{column: string, operator: string, value: mixed, condition: 'AND'|'OR'}> $conditions
     */
    public function __construct(
        public array $conditions = [],
        public string $sort = '',
        public string $order = 'ASC',
        public int $limit = 0,
        public int $start = 0,
    ) {
        foreach ($this->conditions as $condition) {
            $operator = $condition['operator'] ?? '';
            if (!in_array($operator, self::OPERATORS, true)) {
                throw new \LogicException(sprintf(
                    'TranslatedCriteria: operator "%s" is not in the supported subset (%s).',
                    is_string($operator) ? $operator : get_debug_type($operator),
                    implode(', ', self::OPERATORS),
                ));
            }
            $joiner = $condition['condition'] ?? 'AND';
            if ($joiner !== 'AND' && $joiner !== 'OR') {
                throw new \LogicException(sprintf(
                    'TranslatedCriteria: condition joiner "%s" must be AND or OR.',
                    is_string($joiner) ? $joiner : get_debug_type($joiner),
                ));
            }
        }
    }

    public static function all(): self
    {
        return new self();
    }

    public function isUnfiltered(): bool
    {
        return $this->conditions === [];
    }

    /**
     * Evaluate a row against the conditions (left-to-right, the same loose
     * precedence legacy Criteria rendering produces). Used by in-memory
     * repositories and tests; SQL-backed repositories translate instead.
     *
     * @param array<string, mixed> $row
     */
    public function matches(array $row): bool
    {
        if ($this->conditions === []) {
            return true;
        }

        // Two-level fold: OR of AND-runs, matching MySQL's AND>OR precedence
        // (the emitted SQL and classic CriteriaCompo::render are both
        // unparenthesized, so `A OR B AND C` binds as `A OR (B AND C)`).
        $orResult = false;
        $andRun   = true;
        $started  = false;

        foreach ($this->conditions as $condition) {
            $test = $this->evaluate($row, $condition);
            if ($started && $condition['condition'] === 'OR') {
                $orResult = $orResult || $andRun;   // close current AND-run
                $andRun   = $test;                  // begin a new one
            } else {
                $andRun = $started ? ($andRun && $test) : $test;
            }
            $started = true;
        }

        return $orResult || $andRun;
    }

    /** @param array{column: string, operator: string, value: mixed, condition: string} $condition */
    private function evaluate(array $row, array $condition): bool
    {
        $actual = $row[$condition['column']] ?? null;
        $expected = $condition['value'];

        return match ($condition['operator']) {
            '=' => self::looseEquals($actual, $expected),
            '!=', '<>' => $actual !== null && $expected !== null && !self::looseEquals($actual, $expected),
            '<' => $actual !== null && $expected !== null && $actual < $expected,
            '<=' => $actual !== null && $expected !== null && $actual <= $expected,
            '>' => $actual !== null && $expected !== null && $actual > $expected,
            '>=' => $actual !== null && $expected !== null && $actual >= $expected,
            'LIKE' => $actual !== null && $expected !== null && $this->like((string) $actual, (string) $expected),
            'IN' => $actual !== null && in_array($actual, (array) $expected, false),
            default => throw new \LogicException("Unsupported operator {$condition['operator']}"),
        };
    }

    /**
     * Emulate MySQL's `=` type juggling for the typed row data the bridge sees.
     * MySQL keys on operand TYPE, not value: number-vs-number and number-vs-string
     * compare numerically (the string is cast to a number), string-vs-string
     * compares exactly. NULL is never equal to anything (SQL three-valued logic),
     * so an absent column or NULL side matches nothing.
     */
    private static function looseEquals(mixed $a, mixed $b): bool
    {
        if ($a === null || $b === null) {
            return false;
        }
        $aNum = is_int($a) || is_float($a);
        $bNum = is_int($b) || is_float($b);

        return match (true) {
            $aNum && $bNum => $a == $b,                      // number vs number
            $aNum || $bNum => (float) $a === (float) $b,     // number vs string → MySQL numeric coercion
            default        => (string) $a === (string) $b,   // string vs string → byte-exact
        };
    }

    private function like(string $actual, string $pattern): bool
    {
        $regex = '';
        $len = strlen($pattern);
        for ($i = 0; $i < $len; $i++) {
            $ch = $pattern[$i];
            if ($ch === '\\' && $i + 1 < $len) {
                $next = $pattern[$i + 1];
                if ($next === '%' || $next === '_' || $next === '\\') {
                    $regex .= preg_quote($next, '/');
                    $i++;
                    continue;
                }
                $regex .= preg_quote('\\', '/');
                continue;
            }
            $regex .= match ($ch) {
                '%' => '.*',
                '_' => '.',
                default => preg_quote($ch, '/'),
            };
        }
        return (bool) preg_match('/^' . $regex . '$/' . self::LIKE_FLAGS, $actual);
    }
}
