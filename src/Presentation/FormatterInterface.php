<?php

declare(strict_types=1);

namespace Xmf\Presentation;

interface FormatterInterface
{
    /** @param array<string, mixed> $row */
    public function format(mixed $value, array $row = []): Cell;
}
