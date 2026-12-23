<?php

declare(strict_types=1);

namespace Xmf\Presentation\Formatter;

use Xmf\Presentation\Cell;
use Xmf\Presentation\FormatterInterface;

final readonly class LinkFormatter implements FormatterInterface
{
    public function __construct(
        private string $urlPattern,
        private string $idField = 'id',
    ) {
    }

    public function format(mixed $value, array $row = []): Cell
    {
        $text = is_scalar($value) ? (string) $value : '';
        $id = is_scalar($row[$this->idField] ?? null) ? (string) $row[$this->idField] : '';
        $url = str_replace(
            ['{value}', '{id}'],
            [rawurlencode($text), rawurlencode($id)],
            $this->urlPattern,
        );

        return Cell::link($text, $url);
    }
}
