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
 * CriteriaTranslator — the CONSTRAINED Criteria → TranslatedCriteria bridge
 * spine (Pillar B).
 *
 * Handles the common lookup subset:
 *  - null (unfiltered), single Criteria, one-level CriteriaCompo of Criteria
 *  - operators =, !=, <>, <, <=, >, >=, LIKE, IN
 *  - sort / order / limit / start
 *
 * Everything else throws a PRECISE LogicException naming the unsupported
 * feature — a bridged module fails loudly at the seam instead of silently
 * returning wrong rows. Nested compos, SQL functions, prefixes, and GROUP BY
 * are deliberately out of scope: migrate those call sites to the modern
 * repository API instead.
 *
 * Works against both real XOOPS Criteria classes (public properties) and the
 * XMF behavioral test stubs (accessor methods).
 *
 * @tier extended
 */
final class CriteriaTranslator
{
    public function translate(?\CriteriaElement $criteria): TranslatedCriteria
    {
        if ($criteria === null) {
            return TranslatedCriteria::all();
        }

        $this->assertNoGroupBy($criteria);

        $conditions = [];
        if ($criteria instanceof \CriteriaCompo) {
            foreach ($this->compoEntries($criteria) as $entry) {
                $element = $entry['element'];
                if ($element instanceof \CriteriaCompo) {
                    throw new \LogicException(
                        'CriteriaTranslator: nested CriteriaCompo is not representable — '
                        . 'flatten the criteria or migrate this call site to the repository API.'
                    );
                }
                if (!$element instanceof \Criteria) {
                    throw new \LogicException(sprintf(
                        'CriteriaTranslator: unsupported criteria element %s.',
                        get_debug_type($element),
                    ));
                }
                if (null !== ($c = $this->condition($element, $entry['condition']))) {
                    $conditions[] = $c;
                }
            }
        } elseif ($criteria instanceof \Criteria) {
            if (null !== ($c = $this->condition($criteria, 'AND'))) {
                $conditions[] = $c;
            }
        } else {
            // Bare CriteriaElement carries only sort/limit — no conditions.
        }

        return new TranslatedCriteria(
            conditions: $conditions,
            sort: (string) $criteria->getSort(),
            order: strtoupper((string) $criteria->getOrder()) === 'DESC' ? 'DESC' : 'ASC',
            limit: (int) $criteria->getLimit(),
            start: (int) $criteria->getStart(),
        );
    }

    /**
     * @return array{column: string, operator: string, value: mixed, condition: 'AND'|'OR'}|null
     */
    private function condition(\Criteria $criteria, string $connective): ?array
    {
        $column = $this->read($criteria, 'column', 'getColumn');
        $operator = strtoupper(trim((string) $this->read($criteria, 'operator', 'getOperator')));
        $value = $this->read($criteria, 'value', 'getValue');

        // #14 — classic drops an empty-column predicate outright
        // (criteria.php:495), regardless of allowEmptyValue: an empty column
        // name is never a valid predicate. Must precede the prefix/operator
        // checks and the empty-value gate below.
        if (trim((string) $column) === '') {
            return null;
        }

        $prefix = (string) $this->read($criteria, 'prefix', 'getPrefix');
        $function = (string) ($this->read($criteria, 'function', 'getFunction') ?? '');
        if ($prefix !== '' || $function !== '') {
            throw new \LogicException(
                'CriteriaTranslator: column prefixes and SQL functions are not representable — '
                . 'migrate this call site to the repository API.'
            );
        }

        if (!in_array($operator, TranslatedCriteria::OPERATORS, true)) {
            throw new \LogicException(sprintf(
                'CriteriaTranslator: operator "%s" is not in the supported subset (%s).',
                $operator,
                implode(', ', TranslatedCriteria::OPERATORS),
            ));
        }

        if ($operator === 'IN' && is_string($value)) {
            // Legacy renders IN ('a','b') from a string like "('a,b','c')".
            // Split on TOP-LEVEL commas only, respecting '...'/"..." grouping so
            // a comma INSIDE a quoted literal is not a separator (classic parity,
            // criteria.php:347-370 preserves quoted segments).
            $value = $this->parseInList($value);
        }

        // #14 — classic empty-value gate (criteria.php:564-567): a '' value with
        // allowEmptyValue=false emits NO predicate. IN is exempt (handled earlier
        // in classic render()).
        if ($operator !== 'IN' && is_string($value) && trim($value) === '' && !$this->allowEmptyValue($criteria)) {
            return null;
        }

        // #15 — classic LIKE hardening (criteria.php:575-607).
        if ($operator === 'LIKE' && is_string($value)) {
            // All-% pattern → matches everything → no predicate (criteria.php:579).
            if ($value !== '' && strspn($value, '%') === strlen($value)) {
                return null;
            }
            if (!$this->allowInnerWildcards($criteria)) {
                $value = $this->escapeInnerWildcards($value);
            }
        }

        return [
            'column' => (string) $column,
            'operator' => $operator,
            'value' => $value,
            'condition' => strtoupper($connective) === 'OR' ? 'OR' : 'AND',
        ];
    }

    /**
     * Split a legacy IN string like "('a,b','c')" into its literal values,
     * honouring single/double-quote grouping. One outer paren layer is
     * stripped; commas inside quotes are not separators; one layer of matching
     * surrounding quotes is removed per value.
     *
     * @return list<string>
     */
    private function parseInList(string $raw): array
    {
        $raw = trim($raw);
        if (str_starts_with($raw, '(') && str_ends_with($raw, ')')) {
            $raw = substr($raw, 1, -1);
        }

        $values = [];
        $buf = '';
        $quote = null;
        $len = strlen($raw);
        for ($i = 0; $i < $len; $i++) {
            $ch = $raw[$i];
            if ($quote !== null) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $buf .= $raw[$i + 1];
                    $i++;
                } elseif ($ch === $quote) {
                    $quote = null;
                } else {
                    $buf .= $ch;
                }
                continue;
            }
            if ($ch === '\'' || $ch === '"') {
                $quote = $ch;
            } elseif ($ch === ',') {
                $values[] = trim($buf);
                $buf = '';
            } else {
                $buf .= $ch;
            }
        }
        $values[] = trim($buf);

        return $values;
    }

    private function allowEmptyValue(\Criteria $criteria): bool
    {
        return method_exists($criteria, 'getAllowEmptyValue') && $criteria->getAllowEmptyValue();
    }

    private function allowInnerWildcards(\Criteria $criteria): bool
    {
        return method_exists($criteria, 'getAllowInnerWildcards') && $criteria->getAllowInnerWildcards();
    }

    /** Mirror classic criteria.php:583-607 inner %/_ escaping (leading/trailing % preserved). */
    private function escapeInnerWildcards(string $pattern): string
    {
        $len   = strlen($pattern);
        $lead  = strspn($pattern, '%');
        $trail = strspn(strrev($pattern), '%');
        $coreLen = $len - $lead - $trail;

        if ($coreLen <= 0) {
            return $pattern;
        }

        $left  = $lead > 0 ? substr($pattern, 0, $lead) : '';
        $core  = substr($pattern, $lead, $coreLen);
        $right = $trail > 0 ? substr($pattern, -$trail) : '';

        $core = str_replace('\\', '\\\\', $core);
        $core = strtr($core, ['%' => '\\%', '_' => '\\_']);

        return $left . $core . $right;
    }

    /**
     * @return list<array{element: \CriteriaElement, condition: string}>
     */
    private function compoEntries(\CriteriaCompo $compo): array
    {
        // XMF behavioral stub shape.
        if (method_exists($compo, 'getElements')) {
            return $compo->getElements();
        }

        // Real XOOPS shape: parallel public arrays.
        $elements = $compo->criteriaElements ?? [];
        $conditions = $compo->conditions ?? [];

        $entries = [];
        foreach ($elements as $i => $element) {
            if ($element === null) {
                continue;
            }
            $entries[] = [
                'element' => $element,
                'condition' => strtoupper((string) ($conditions[$i] ?? 'AND')),
            ];
        }
        return $entries;
    }

    private function read(\Criteria $criteria, string $property, string $accessor): mixed
    {
        if (method_exists($criteria, $accessor)) {
            return $criteria->{$accessor}();
        }
        return $criteria->{$property} ?? null;
    }

    private function assertNoGroupBy(\CriteriaElement $criteria): void
    {
        if (method_exists($criteria, 'getGroupBy') && trim((string) $criteria->getGroupBy()) !== '') {
            throw new \LogicException(
                'CriteriaTranslator: GROUP BY is not representable — use the repository API for aggregation.'
            );
        }
    }
}
