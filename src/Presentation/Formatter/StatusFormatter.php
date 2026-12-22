<?php

declare(strict_types=1);

namespace Xmf\Presentation\Formatter;

use Xmf\Presentation\Cell;
use Xmf\Presentation\FormatterInterface;

final readonly class StatusFormatter implements FormatterInterface
{
    /** @param array<int|string, array{label: string, variant?: string}> $statusMap */
    public function __construct(private array $statusMap)
    {
    }

    public function format(mixed $value, array $row = []): Cell
    {
        $key = is_int($value) ? $value : (is_scalar($value) ? (string) $value : '');
        $entry = $this->statusMap[$key] ?? null;
        if (null === $entry) {
            return Cell::text($value);
        }

        return Cell::status($entry['label'], $entry['variant'] ?? 'default');
    }
}
