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

    public static function datetime(string $key, string $label, string $format = 'Y-m-d H:i'): self
    {
        return self::date($key, $label, $format);
    }

    public static function number(string $key, string $label, int $decimals = 0): self
    {
        return self::custom($key, $label, static fn(mixed $value): string => number_format(is_numeric($value) ? (float) $value : 0.0, $decimals));
    }

    public static function currency(string $key, string $label, string $symbol = '$'): self
    {
        return self::custom($key, $label, static fn(mixed $value): string => $symbol . number_format(is_numeric($value) ? (float) $value : 0.0, 2));
    }

    /** Text without tags, shortened to $maxLength characters. */
    public static function truncate(string $key, string $label, int $maxLength = 50): self
    {
        return self::custom($key, $label, static function (mixed $value) use ($maxLength): string {
            $text = strip_tags(is_scalar($value) ? (string) $value : '');

            return mb_strlen($text, 'UTF-8') <= $maxLength ? $text : mb_substr($text, 0, $maxLength, 'UTF-8') . '…';
        });
    }

    public static function boolean(string $key, string $label, string $trueLabel = 'Yes', string $falseLabel = 'No'): self
    {
        return new self($key, $label, formatter: new BooleanFormatter($trueLabel, $falseLabel));
    }

    /** @param array<int|string, array{label: string, variant?: string}> $statusMap */
    public static function status(string $key, string $label, array $statusMap = []): self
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
