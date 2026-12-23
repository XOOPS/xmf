<?php

declare(strict_types=1);

namespace Xmf\Presentation\Formatter;

use Xmf\Presentation\Cell;
use Xmf\Presentation\FormatterInterface;

final readonly class DateFormatter implements FormatterInterface
{
    public function __construct(private string $format = 'Y-m-d')
    {
    }

    public function format(mixed $value, array $row = []): Cell
    {
        if ($value instanceof \DateTimeInterface) {
            return Cell::text($value->format($this->format));
        }
        if (is_int($value) || (is_string($value) && '' !== trim($value))) {
            $isTimestamp = is_int($value) || ctype_digit($value);
            try {
                return Cell::text((new \DateTimeImmutable($isTimestamp ? '@' . $value : $value))->format($this->format));
            } catch (\Throwable) {
                return Cell::text((string) $value);
            }
        }

        return Cell::text(null);
    }
}
