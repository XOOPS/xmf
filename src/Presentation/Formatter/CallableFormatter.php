<?php

declare(strict_types=1);

namespace Xmf\Presentation\Formatter;

use Xmf\Presentation\Cell;
use Xmf\Presentation\FormatterInterface;

final readonly class CallableFormatter implements FormatterInterface
{
    /** @var \Closure(mixed, array<string, mixed>): (Cell|scalar|null) */
    private \Closure $callback;

    /** @param callable(mixed, array<string, mixed>): (Cell|scalar|null) $callback */
    public function __construct(callable $callback)
    {
        $this->callback = $callback(...);
    }

    public function format(mixed $value, array $row = []): Cell
    {
        $formatted = ($this->callback)($value, $row);

        return $formatted instanceof Cell ? $formatted : Cell::text($formatted);
    }
}
