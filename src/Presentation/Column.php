<?php

declare(strict_types=1);

namespace Xmf\Presentation;

use Xmf\Presentation\Formatter\BooleanFormatter;
use Xmf\Presentation\Formatter\CallableFormatter;
use Xmf\Presentation\Formatter\DateFormatter;
use Xmf\Presentation\Formatter\LinkFormatter;
use Xmf\Presentation\Formatter\StatusFormatter;

final readonly class Column
{
    public string $sortField;

    public function __construct(
        public string $key,
        public string $label,
        public bool $sortable = false,
        ?string $sortField = null,
        public ?FormatterInterface $formatter = null,
    ) {
        if ('' === trim($key)) {
            throw new \InvalidArgumentException('A table column key cannot be empty.');
        }
        $this->sortField = $sortField ?? $key;
    }

    public static function text(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public static function date(string $key, string $label, string $format = 'Y-m-d'): self
    {
        return new self($key, $label, formatter: new DateFormatter($format));
    }

    public static function boolean(string $key, string $label, string $trueLabel, string $falseLabel): self
    {
        return new self($key, $label, formatter: new BooleanFormatter($trueLabel, $falseLabel));
    }

    /** @param array<int|string, array{label: string, variant?: string}> $statusMap */
    public static function status(string $key, string $label, array $statusMap): self
    {
        return new self($key, $label, formatter: new StatusFormatter($statusMap));
    }

    public static function link(string $key, string $label, string $urlPattern, string $idField = 'id'): self
    {
        return new self($key, $label, formatter: new LinkFormatter($urlPattern, $idField));
    }

    public static function custom(string $key, string $label, FormatterInterface|callable $formatter): self
    {
        return new self(
            $key,
            $label,
            formatter: $formatter instanceof FormatterInterface ? $formatter : new CallableFormatter($formatter),
        );
    }

    public function sortable(?string $sortField = null): self
    {
        return new self($this->key, $this->label, true, $sortField ?? $this->sortField, $this->formatter);
    }

    public function withFormatter(FormatterInterface|callable $formatter): self
    {
        return new self(
            $this->key,
            $this->label,
            $this->sortable,
            $this->sortField,
            $formatter instanceof FormatterInterface ? $formatter : new CallableFormatter($formatter),
        );
    }

    /** @param array<string, mixed> $row */
    public function format(mixed $value, array $row = []): Cell
    {
        return null === $this->formatter ? Cell::text($value) : $this->formatter->format($value, $row);
    }

    /** @return array{key: string, label: string, sortable: bool, sortField: string} */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'sortable' => $this->sortable,
            'sortField' => $this->sortField,
        ];
    }
}
