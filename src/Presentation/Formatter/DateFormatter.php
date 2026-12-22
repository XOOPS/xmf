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
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return Cell::text((new \DateTimeImmutable('@' . $value))->format($this->format));
        }
        if (is_string($value) && '' !== trim($value)) {
            try {
                return Cell::text((new \DateTimeImmutable($value))->format($this->format));
            } catch (\Exception) {
                return Cell::text($value);
            }
        }

        return Cell::text(null);
    }
}
