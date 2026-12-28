<?php

declare(strict_types=1);

namespace Xmf\Presentation\Formatter;

use Xmf\Presentation\Cell;
use Xmf\Presentation\FormatterInterface;

/**
 * Formats a date for a table cell.
 *
 * A timestamp is shown in the time zone of the visitor, as formatTimestamp() of
 * XOOPS does; without a running XOOPS, in UTC. A date written as text and a
 * DateTimeInterface keep their own time.
 */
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
        if (0 === $value || '0' === $value) {
            return Cell::text(null); // 0 stands for "never" in the tables of XOOPS, not for 1970
        }
        if (is_int($value) || (is_string($value) && '' !== trim($value))) {
            $isTimestamp = is_int($value) || ctype_digit($value);
            try {
                $date = new \DateTimeImmutable($isTimestamp ? '@' . $value : $value);
                $config = $GLOBALS['xoopsConfig'] ?? null;
                if ($isTimestamp && is_array($config) && isset($config['server_TZ']) && \function_exists('xoops_getUserTimestamp')) {
                    $local = \xoops_getUserTimestamp((int) $value);

                    return Cell::text(date($this->format, is_numeric($local) ? (int) $local : (int) $value));
                }

                return Cell::text($date->format($this->format));
            } catch (\Throwable) {
                return Cell::text((string) $value);
            }
        }

        return Cell::text(null);
    }
}
