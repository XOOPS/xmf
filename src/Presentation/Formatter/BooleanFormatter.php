<?php

declare(strict_types=1);

namespace Xmf\Presentation\Formatter;

use Xmf\Presentation\Cell;
use Xmf\Presentation\FormatterInterface;

final readonly class BooleanFormatter implements FormatterInterface
{
    public function __construct(
        private string $trueLabel = 'Yes',
        private string $falseLabel = 'No',
    ) {
    }

    public function format(mixed $value, array $row = []): Cell
    {
        return Cell::status((bool) $value ? $this->trueLabel : $this->falseLabel, (bool) $value ? 'success' : 'muted');
    }
}
